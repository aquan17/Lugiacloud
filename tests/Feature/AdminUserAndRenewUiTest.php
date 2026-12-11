<?php

namespace Tests\Feature;

use App\Constants\UserRole;
use App\Models\Coupon;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\VpsInstance;
use App\Services\FlashSaleService;
use App\Services\PromotionEngine;
use App\Services\WelcomeOfferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUserAndRenewUiTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'is_admin' => UserRole::ADMIN,
            'email_verified_at' => now(),
        ]);
    }

    public function test_admin_can_view_full_user_profile_and_manually_verify_email(): void
    {
        $admin = $this->createAdmin();
        $referrer = User::factory()->create(['email_verified_at' => now()]);
        $member = User::factory()->unverified()->create([
            'phone' => '0912345678',
            'referred_by' => $referrer->id,
            'balance' => 250000,
        ]);

        $welcomeOffer = app(WelcomeOfferService::class);
        $welcomeOffer->grantToNewUser($member);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $member))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users/Show')
                ->where('member.id', $member->id)
                ->where('member.phone', '0912345678')
                ->where('member.email_verified', false)
                ->where('member.referrer.id', $referrer->id)
                ->has('vouchers', 1)
                ->where('vouchers.0.code', 'WELCOME10')
                ->where('vouchers.0.is_usable', true)
            );

        $this->actingAs($admin)
            ->post(route('admin.users.verify-email', $member))
            ->assertRedirect();

        $this->assertNotNull($member->fresh()->email_verified_at);
    }

    public function test_admin_revoking_welcome_voucher_blocks_both_wallet_banner_and_manual_code(): void
    {
        $admin = $this->createAdmin();
        $member = User::factory()->create(['email_verified_at' => now()]);

        $welcomeOffer = app(WelcomeOfferService::class);
        $uv = $welcomeOffer->grantToNewUser($member);
        $this->assertNotNull($uv);
        $this->assertNotNull($welcomeOffer->getActiveOfferForUser($member));

        $this->actingAs($admin)
            ->post(route('admin.users.vouchers.revoke', [$member, $uv]))
            ->assertRedirect();

        $uv->refresh();
        $this->assertNotNull($uv->used_at);
        $this->assertTrue($uv->expires_at->isPast());
        $this->assertNull($welcomeOffer->getActiveOfferForUser($member));

        $promo = app(PromotionEngine::class);
        $check = $promo->validateCoupon('WELCOME10', $member, 200000, 'vps', false, 1);
        $this->assertFalse($check['valid']);
    }

    public function test_admin_revoke_welcome_offer_blocks_new_user_even_without_existing_voucher_row(): void
    {
        $admin = $this->createAdmin();
        $member = User::factory()->create(['email_verified_at' => now()]);

        $welcomeOffer = app(WelcomeOfferService::class);
        $welcomeOffer->syncWelcomeCoupon();
        $this->assertSame(0, UserVoucher::where('user_id', $member->id)->count());

        $promo = app(PromotionEngine::class);
        $before = $promo->validateCoupon('WELCOME10', $member, 200000, 'vps', false, 1);
        $this->assertTrue($before['valid']);

        $this->actingAs($admin)
            ->post(route('admin.users.revoke-welcome', $member))
            ->assertRedirect();

        $this->assertSame(1, UserVoucher::where('user_id', $member->id)->whereNotNull('used_at')->count());
        $after = $promo->validateCoupon('WELCOME10', $member, 200000, 'vps', false, 1);
        $this->assertFalse($after['valid']);
    }

    public function test_vps_show_exposes_cycle_discount_and_original_price_on_renew_quotes(): void
    {
        $member = User::factory()->create([
            'email_verified_at' => now(),
            'balance' => 1000000,
        ]);

        $vps = VpsInstance::create([
            'user_id' => $member->id,
            'label' => 'vps-test-renew',
            'plan_id' => 'lg-2',
            'region' => 'VN',
            'cpu' => 2,
            'ram' => 4,
            'disk' => 50,
            'public_ip' => '103.1.2.3',
            'root_password' => 'TestPass#123',
            'status' => 'running',
            'cost_monthly_usd' => 5.0,
            'hourly_price_usd' => 0.007,
            'paid_amount' => 120000,
            'expires_at' => now()->addDays(15),
        ]);

        $this->actingAs($member)
            ->get(route('vps.show', $vps))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/VpsShow')
                ->has('renewQuotes.monthly', fn (Assert $q) => $q
                    ->has('original_price')
                    ->has('final_price')
                    ->has('monthly_equivalent')
                    ->where('cycle_discount_percent', 0)
                    ->etc()
                )
                ->has('renewQuotes.quarterly', fn (Assert $q) => $q
                    ->where('cycle_discount_percent', fn ($pct) => $pct > 0)
                    ->where('original_price', fn ($orig) => $orig > 0)
                    ->where('monthly_equivalent', fn ($m) => $m > 0)
                    ->etc()
                )
            );
    }

    public function test_campaign_can_exclude_users_with_personal_discount(): void
    {
        \App\Models\PromotionCampaign::create([
            'name' => 'Sale 12.12',
            'slug' => 'sale-12-12',
            'event_tag' => 'seasonal',
            'badge_text' => '12.12 -15%',
            'is_active' => true,
            'priority' => 10,
            'discount_type' => 'percent',
            'discount_value' => 15,
            'max_discount_amount' => 300000,
            'target_scope' => 'all',
            'min_months' => 1,
            'apply_on_renew' => true,
            'stack_with_user_discount' => false,
            'exclude_discounted_users' => true,
            'protect_cost_floor' => false,
            'topup_bonus_percent' => 0,
        ]);
        $engine = app(PromotionEngine::class);
        $engine->flushCache();

        $normal = User::factory()->create(['discount_percent' => 0, 'proxy_discount_percent' => 0]);
        $agent = User::factory()->create(['discount_percent' => 10, 'proxy_discount_percent' => 0]);

        $base = [
            'service_type' => 'vps',
            'plan_slug' => 'lg-4',
            'list_price' => 120000,
            'provider_cost' => 81000,
            'months' => 1,
            'protect_cost_floor' => false,
        ];

        $q1 = $engine->quoteOrder($base + ['user' => $normal]);
        $this->assertSame(102000, $q1['final_price']);
        $this->assertNotNull($q1['campaign']);

        $q2 = $engine->quoteOrder($base + ['user' => $agent]);
        $this->assertNull($q2['campaign']);
        $this->assertSame(108000, $q2['final_price']); // chỉ hưởng 10% chiết khấu riêng

        // Proxy: user có VPS discount nhưng proxy_discount_percent = 0 vẫn được hưởng sự kiện
        $q3 = $engine->quoteOrder(array_merge($base, ['service_type' => 'proxy', 'user' => $agent]));
        $this->assertNotNull($q3['campaign']);
    }

    public function test_renew_only_coupon_blocks_new_orders_and_allows_renewals(): void
    {
        $admin = $this->createAdmin();
        $member = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($admin)
            ->post(route('admin.promotions.coupons.store'), [
                'code' => 'RENEWONLY8',
                'description' => 'Chỉ gia hạn giảm 8%',
                'discount_type' => 'percent',
                'discount_value' => 8,
                'max_discount_amount' => 150000,
                'min_order_amount' => 50000,
                'applies_to' => 'all',
                'apply_on_renew' => false,
                'renew_only' => true,
                'protect_cost_floor' => true,
                'max_uses' => 30,
                'max_uses_per_user' => 1,
                'is_huntable' => true,
                'is_active' => true,
            ])
            ->assertRedirect();

        $coupon = Coupon::where('code', 'RENEWONLY8')->firstOrFail();
        $this->assertTrue($coupon->renew_only);
        $this->assertTrue($coupon->apply_on_renew);

        UserVoucher::create([
            'user_id' => $member->id,
            'coupon_id' => $coupon->id,
            'claimed_at' => now(),
        ]);

        $promo = app(PromotionEngine::class);
        $newOrderCheck = $promo->validateCoupon('RENEWONLY8', $member, 120000, 'vps', false, 1);
        $this->assertFalse($newOrderCheck['valid']);
        $this->assertStringContainsString('chỉ áp dụng cho đơn gia hạn', $newOrderCheck['message']);

        $renewCheck = $promo->validateCoupon('RENEWONLY8', $member, 120000, 'vps', true, 1);
        $this->assertTrue($renewCheck['valid']);

        $flash = app(FlashSaleService::class);
        $this->assertCount(0, $flash->getUserClaimedVouchers($member, 'vps', false));
        $this->assertCount(1, $flash->getUserClaimedVouchers($member, 'vps', true));
    }
}
