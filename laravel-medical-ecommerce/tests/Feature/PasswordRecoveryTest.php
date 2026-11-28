<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Otp\QVerifyClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_reset_with_the_current_recovery_request(): void
    {
        $requestId = '8d7f7f59-6e12-4e22-b2a4-0dbf52c5d5fb';
        $user = User::factory()->create([
            'phone' => '963945345844',
            'password' => Hash::make('old-password'),
            'phone_verified_at' => now(),
        ]);
        $user->createToken('existing-session');

        $this->mock(QVerifyClient::class, function (MockInterface $mock) use ($requestId) {
            $mock->shouldReceive('sendOtp')->once()->andReturn([
                'request_id' => $requestId,
                'status' => 'sent',
            ]);
            $mock->shouldReceive('verifyOtp')
                ->once()
                ->with('12345', $requestId, null, null)
                ->andReturn(['verified' => true, 'status' => 'verified']);
        });

        $this->postJson('/api/auth/forgot-password', [
            'phone' => '+963945345844',
        ])->assertAccepted()->assertJsonPath('request_id', $requestId);

        $this->postJson('/api/auth/reset-password', [
            'phone' => '+963945345844',
            'otp' => '12345',
            'request_id' => $requestId,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        $user->refresh();
        $this->assertTrue(Hash::check('new-password', $user->password));
        $this->assertNull($user->qverify_request_id);
        $this->assertCount(0, $user->tokens);
    }

    public function test_password_is_not_reset_with_a_stale_request_id(): void
    {
        $user = User::factory()->create([
            'phone' => '963945345844',
            'password' => Hash::make('old-password'),
            'qverify_request_id' => '8d7f7f59-6e12-4e22-b2a4-0dbf52c5d5fb',
            'qverify_expires_at' => now()->addMinutes(5),
        ]);

        $this->mock(QVerifyClient::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('verifyOtp');
        });

        $this->postJson('/api/auth/reset-password', [
            'phone' => '+963945345844',
            'otp' => '12345',
            'request_id' => '7c645a02-434b-43a6-8c7d-a2a80cfe46a9',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertUnprocessable();

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }
}
