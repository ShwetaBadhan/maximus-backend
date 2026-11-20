<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_url_verifies_email(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_invalid_hash_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1('wrong@example.com'),
        ]);

        $this->getJson($url)->assertStatus(403);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unsigned_url_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $this->getJson('/email/verify/'.$user->id.'/'.sha1($user->getEmailForVerification()))
            ->assertStatus(403);
    }

    public function test_unverified_user_can_request_new_verification_email(): void
    {
        Mail::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/email/verification-notification')
            ->assertOk()
            ->assertJsonPath('success', true);

        Mail::assertNothingQueued();
    }

    public function test_verified_user_gets_already_verified_message(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/email/verification-notification')
            ->assertOk()
            ->assertJsonPath('message', 'Your email address is already verified.');

        Mail::assertNothingQueued();
    }
}
