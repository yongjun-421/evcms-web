<?php

namespace Tests\Integration;

use App\Models\Member;
use App\Services\PromotionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Run against the migrated local PostgreSQL database with Scripts/Test-LocalRegistration.ps1.
// Each test rolls back its accounts, tokens, wallets, and audit records.
class MobileRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame('evcms_local', DB::connection()->getDatabaseName());
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Registration Check',
            'email' => 'registration-check@example.test',
            'password' => 'LocalTestPassword123!',
            'password_confirmation' => 'LocalTestPassword123!',
        ], $overrides);
    }

    public function test_registration_without_referral_creates_account_data_and_can_log_in(): void
    {
        $this->mock(PromotionService::class, function ($mock) {
            $mock->shouldReceive('handleTrigger')->once()->with('ON_REGISTRATION', \Mockery::type(Member::class));
        });
        $result = $this->postJson('/api/mobile/auth/register', $this->payload());
        $result->assertCreated()->assertJsonStructure(['data' => ['member' => ['id'], 'token']]);
        $member = Member::findOrFail($result->json('data.member.id'));
        $this->assertTrue(Hash::check($this->payload()['password'], $member->password));
        $this->assertNull($member->referrer_id);
        $this->assertNotNull($member->wallet);
        $this->assertEquals(0, $member->wallet->balance);
        $this->assertNotNull($member->points);
        $this->assertNotNull($member->notificationSettings);
        $this->postJson('/api/mobile/auth/login', $this->payload())
            ->assertOk()->assertJsonStructure(['data' => ['token']]);
        $this->postJson('/api/mobile/auth/login', $this->payload(['password' => 'WrongPassword123!']))
            ->assertUnauthorized();
    }

    public function test_registration_accepts_null_referral_from_mobile_app(): void
    {
        $this->postJson('/api/mobile/auth/register', $this->payload(['refer_code' => null]))->assertCreated();
    }

    public function test_valid_referral_links_the_referrer(): void
    {
        $first = $this->postJson('/api/mobile/auth/register', $this->payload());
        $first->assertCreated();
        $this->postJson('/api/mobile/auth/register', $this->payload([
            'email' => 'referred-check@example.test',
            'refer_code' => $first->json('data.member.refer_code'),
        ]))->assertCreated()->assertJsonPath('data.member.referrer_id', $first->json('data.member.id'));
    }

    public function test_invalid_referral_and_duplicate_email_are_rejected(): void
    {
        $this->postJson('/api/mobile/auth/register', $this->payload(['refer_code' => 'DOESNOTEXIST']))
            ->assertUnprocessable()->assertJsonValidationErrors('refer_code');
        $this->postJson('/api/mobile/auth/register', $this->payload())->assertCreated();
        $this->postJson('/api/mobile/auth/register', $this->payload())
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_new_account_can_load_all_profile_sections_without_external_keys(): void
    {
        $result = $this->postJson('/api/mobile/auth/register', $this->payload())->assertCreated();
        $this->withToken($result->json('data.token'));
        foreach (['my-plan', 'membership-tiers', 'my-tier', 'my-points', 'wallet', 'my-vouchers'] as $path) {
            $response = $this->getJson('/api/mobile/'.$path);
            $this->assertSame(200, $response->status(), $path.': '.$response->getContent());
        }
        $this->getJson('/api/mobile/my-tier')->assertJsonPath('data', null);
    }

    public function test_device_token_updates_settings_by_member_id(): void
    {
        $result = $this->postJson('/api/mobile/auth/register', $this->payload())->assertCreated();
        $member = Member::findOrFail($result->json('data.member.id'));
        $settings = $member->notificationSettings;
        // Setting primary keys are independent of account primary keys.
        $settings->id += 1000000;
        $settings->save();
        $this->withToken($result->json('data.token'))
            ->postJson('/api/mobile/store-device-token', ['device_token' => 'test-device-token'])
            ->assertOk();
        $this->assertSame('test-device-token', $settings->fresh()->device_token);
    }

    public function test_device_token_requires_a_login(): void
    {
        $this->postJson('/api/mobile/store-device-token', ['device_token' => 'test-device-token'])
            ->assertUnauthorized();
    }
}
