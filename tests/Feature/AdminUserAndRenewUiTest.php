<?php

namespace Tests\Feature;

use App\Constants\UserRole;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\VpsInstance;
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
}
