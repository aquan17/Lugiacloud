<?php

namespace Tests\Feature;

use App\Constants\UserRole;
use App\Models\CloudSunnyAccount;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VpsInstance;
use App\Services\CloudSunnyApiService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class RevenueAccountingTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'is_admin' => UserRole::ADMIN,
            'email_verified_at' => now(),
        ]);
    }

    private function createVpsForUser(User $user, CloudSunnyAccount $account, int $providerVpsId = 9001): VpsInstance
    {
        return VpsInstance::create([
            'user_id' => $user->id,
            'cloudsunny_account_id' => $account->id,
            'provider_vps_id' => $providerVpsId,
            'label' => 'vps-test-' . $providerVpsId,
            'plan_id' => 'lg-4',
            'region' => 'VN',
            'cpu' => 2,
            'ram' => 4,
            'disk' => 30,
            'public_ip' => '103.10.20.30',
            'root_password' => 'Secret#123',
            'status' => 'Sẵn sàng',
            'cost_monthly_usd' => 3.5,
            'hourly_price_usd' => 0.005,
            'provider_cost' => 81000,
            'paid_amount' => 120000,
            'expires_at' => now()->addDays(20),
        ]);
    }

    public function test_bank_cancel_refund_deducts_net_revenue_and_cost_without_crediting_customer_wallet(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create([
            'email_verified_at' => now(),
            'balance' => 10000,
        ]);
        $account = CloudSunnyAccount::create([
            'label' => 'Primary',
            'api_username' => 'agency_demo',
            'api_app' => 'app_key',
            'api_secret' => 'secret_key',
            'credit_vnd' => 500000,
            'is_active' => true,
        ]);
        $vps = $this->createVpsForUser($customer, $account, 9101);

        Transaction::create([
            'user_id' => $customer->id,
            'vps_instance_id' => $vps->id,
            'type' => 'buy',
            'status' => 'completed',
            'amount' => 120000,
            'provider_cost' => 81000,
            'description' => 'Mua VPS LG-4',
        ]);

        $mockApi = Mockery::mock(CloudSunnyApiService::class);
        $mockApi->shouldReceive('forAccount')->once()->andReturnSelf();
        $mockApi->shouldReceive('cancelRefundVps')->with(9101)->once()->andReturn([
            'refund_amount' => 54000,
            'credit_after' => 554000,
        ]);
        $this->app->instance(CloudSunnyApiService::class, $mockApi);

        $this->actingAs($admin)
            ->post(route('admin.instances.cancelRefund', $vps), [
                'refund_method' => 'bank',
                'customer_refund_amount' => 70000,
                'mark_as_test_order' => false,
                'refund_note' => 'Bank VCB truc tiep',
            ])
            ->assertRedirect();

        // Ví khách giữ nguyên 10.000đ (không bị cộng), VPS chuyển sang 'Đã xóa'
        $this->assertSame(10000, (int) $customer->fresh()->balance);
        $this->assertSame('Đã xóa', $vps->fresh()->status);

        $year = (int) date('Y');
        $month = (int) date('n');

        $this->actingAs($admin)
            ->get(route('admin.revenue.index', ['year' => $year, 'month' => $month]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Revenue/Index')
                ->where('periodMetrics.gross_revenue', 120000)
                ->where('periodMetrics.refund_revenue', 70000)
                ->where('periodMetrics.net_revenue', 50000)
                ->where('periodMetrics.net_cost', 27000)
                ->where('periodMetrics.net_profit', 23000)
            );
    }

    public function test_mark_as_test_order_excludes_original_revenue_and_never_double_subtracts_failed_refunds(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create([
            'email_verified_at' => now(),
            'balance' => 300000,
        ]);
        $account = CloudSunnyAccount::create([
            'label' => 'Primary',
            'api_username' => 'agency_demo',
            'api_app' => 'app_key',
            'api_secret' => 'secret_key',
            'credit_vnd' => 500000,
            'is_active' => true,
        ]);

        // 1. Đơn mua lỗi được hệ thống tự hoàn tiền (WalletService::refundTransaction)
        $wallet = app(WalletService::class);
        $failedBuy = $wallet->debit($customer, 120000, [
            'type' => 'buy',
            'provider_cost' => 81000,
            'description' => 'Đơn mua VPS lỗi cấp phát',
        ]);
        $wallet->refundTransaction($failedBuy, 'API timeout');

        // 2. Đơn mua test nội bộ sau đó hủy chọn mark_as_test_order = true
        $testVps = $this->createVpsForUser($customer, $account, 9102);
        $testTxn = Transaction::create([
            'user_id' => $customer->id,
            'vps_instance_id' => $testVps->id,
            'type' => 'buy',
            'status' => 'completed',
            'amount' => 120000,
            'provider_cost' => 81000,
            'description' => 'Mua VPS cho khách test',
        ]);

        $mockApi = Mockery::mock(CloudSunnyApiService::class);
        $mockApi->shouldReceive('forAccount')->once()->andReturnSelf();
        $mockApi->shouldReceive('cancelRefundVps')->with(9102)->once()->andReturn([
            'refund_amount' => 81000,
            'credit_after' => 581000,
        ]);
        $this->app->instance(CloudSunnyApiService::class, $mockApi);

        $this->actingAs($admin)
            ->post(route('admin.instances.cancelRefund', $testVps), [
                'refund_method' => 'bank',
                'customer_refund_amount' => 0,
                'mark_as_test_order' => true,
            ])
            ->assertRedirect();

        $this->assertSame('excluded', $testTxn->fresh()->status);

        // Cả đơn lỗi và đơn test đều cho tổng doanh thu = 0đ (tuyệt đối không bị âm hay trừ 2 lần!)
        $year = (int) date('Y');
        $this->actingAs($admin)
            ->get(route('admin.revenue.index', ['year' => $year]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('periodMetrics.gross_revenue', 0)
                ->where('periodMetrics.refund_revenue', 0)
                ->where('periodMetrics.net_revenue', 0)
                ->where('periodMetrics.net_cost', 0)
                ->where('periodMetrics.net_profit', 0)
            );

        // Bấm toggle-exclude để tính lại đơn test -> doanh thu quay lại 120k, lãi 39k
        $this->actingAs($admin)
            ->post(route('admin.revenue.toggle-exclude', $testTxn))
            ->assertRedirect();

        $this->assertSame('completed', $testTxn->fresh()->status);

        $this->actingAs($admin)
            ->get(route('admin.revenue.index', ['year' => $year]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Revenue/Index')
                ->where('periodMetrics.net_revenue', 120000)
                ->where('periodMetrics.net_cost', 81000)
                ->where('periodMetrics.net_profit', 39000)
            );

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['year' => $year]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports/Index')
                ->where('periodMetrics.net_revenue', 120000)
                ->has('monthlyChart', 12)
                ->has('yearlySummary')
            );
    }

    public function test_reassigned_vps_shows_actual_customer_owner_in_revenue_and_is_searchable(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create([
            'name' => 'Khach Hang A',
            'email' => 'khachhang-a@example.com',
            'email_verified_at' => now(),
        ]);
        $account = CloudSunnyAccount::create([
            'label' => 'Primary',
            'api_username' => 'agency_demo',
            'api_app' => 'app_key',
            'api_secret' => 'secret_key',
            'credit_vnd' => 500000,
            'is_active' => true,
        ]);

        // Admin mua hộ VPS rồi gán sang cho khách
        $vps = $this->createVpsForUser($admin, $account, 9103);
        Transaction::create([
            'user_id' => $admin->id,
            'vps_instance_id' => $vps->id,
            'type' => 'buy',
            'status' => 'completed',
            'amount' => 120000,
            'provider_cost' => 81000,
            'description' => 'Admin mua hộ VPS LG-4',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.instances.reassign', $vps), [
                'user_id' => $customer->id,
                'disable_auto_renew' => true,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.revenue.index', ['year' => (int) date('Y'), 'search' => 'khachhang-a@example.com']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Revenue/Index')
                ->has('transactions.data', 1)
                ->where('transactions.data.0.user_id', $customer->id)
                ->where('transactions.data.0.user_email', 'khachhang-a@example.com')
                ->where('transactions.data.0.purchased_by.id', $admin->id)
            );
    }

    public function test_revenue_defaults_to_current_month_and_active_orders_only(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create(['email_verified_at' => now()]);

        Transaction::create([
            'user_id' => $customer->id,
            'type' => 'buy',
            'status' => 'completed',
            'amount' => 120000,
            'provider_cost' => 81000,
            'description' => 'Đơn hợp lệ tháng này',
        ]);
        Transaction::create([
            'user_id' => $customer->id,
            'type' => 'buy',
            'status' => 'excluded',
            'amount' => 55000,
            'provider_cost' => 38000,
            'description' => 'Đơn test tháng này',
        ]);

        // Mở mặc định /admin/revenue -> tự lọc tháng hiện tại & Đơn hợp lệ (chỉ hiện 1 đơn hợp lệ)
        $this->actingAs($admin)
            ->get(route('admin.revenue.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('year', (int) date('Y'))
                ->where('month', (int) date('n'))
                ->where('filters.status', 'active')
                ->has('transactions.data', 1)
            );

        // Chọn Cả năm + Tất cả -> hiện đủ 2 đơn
        $this->actingAs($admin)
            ->get(route('admin.revenue.index', ['year' => (int) date('Y'), 'month' => 'all', 'status' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('month', null)
                ->where('filters.status', 'all')
                ->has('transactions.data', 2)
            );
    }

    public function test_sanitize_error_message_blocks_sql_php_and_upstream_api_leaks(): void
    {
        $leaks = [
            'SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry',
            'Call to a member function update() on null in /www/wwwroot/lugiacloud.com/app/Http/Controllers/StoreController.php:120',
            'Attempt to read property "balance" on null',
            'cURL error 28: Connection timed out after 15000 ms for https://api.cloudsunny.net/api/agency/buy',
            '{"error":1,"message":"Mailjet API key invalid"}',
        ];

        foreach ($leaks as $raw) {
            $safe = CloudSunnyApiService::sanitizeErrorMessage($raw);
            $this->assertStringNotContainsStringIgnoringCase('SQLSTATE', $safe);
            $this->assertStringNotContainsStringIgnoringCase('cloudsunny', $safe);
            $this->assertStringNotContainsStringIgnoringCase('/www/wwwroot', $safe);
            $this->assertStringNotContainsStringIgnoringCase('Call to a member', $safe);
            $this->assertStringNotContainsStringIgnoringCase('cURL error', $safe);
            $this->assertStringNotContainsStringIgnoringCase('Mailjet', $safe);
        }
    }
}
