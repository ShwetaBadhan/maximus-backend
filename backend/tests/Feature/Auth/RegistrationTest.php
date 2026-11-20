<?php

namespace Tests\Feature\Auth;

use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        $category = JobCategory::query()->firstOrCreate(
            ['slug' => 'software-engineering'],
            ['name' => 'Software Engineering', 'is_active' => true]
        );

        return array_merge([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '+971500000000',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'location' => 'Dubai, UAE',
            'professional_category_id' => $category->id,
        ], $overrides);
    }

    public function test_candidate_can_register(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/v1/auth/register', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'jane@example.com')
            ->assertJsonPath('data.user_type', 'candidate')
            ->assertJsonPath('data.email_verified', false);

        $this->assertDatabaseHas('users', [
            'email' => 'jane@example.com',
            'user_type' => 'candidate',
            'account_status' => 'active',
        ]);

        $user = User::where('email', 'jane@example.com')->firstOrFail();

        $this->assertDatabaseHas('candidates', [
            'user_id' => $user->id,
            'location' => 'Dubai, UAE',
        ]);
        $this->assertDatabaseHas('candidate_notification_settings', [
            'candidate_id' => $user->candidate->id,
        ]);
        $this->assertDatabaseHas('candidate_job_preferences', [
            'candidate_id' => $user->candidate->id,
        ]);

        Mail::assertNothingQueued();
    }

    public function test_registration_accepts_mobile_alias_for_phone(): void
    {
        Mail::fake();

        $payload = $this->payload([
            'phone' => null,
            'mobile' => '+971500000001',
        ]);

        $this->postJson('/api/v1/auth/register', $payload)->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'jane@example.com', 'phone' => '+971500000001']);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors('email');
    }

    public function test_professional_category_is_required(): void
    {
        $payload = $this->payload();
        unset($payload['professional_category_id']);

        $this->postJson('/api/v1/auth/register', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('professional_category_id');
    }

    public function test_password_must_be_confirmed(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload([
            'password_confirmation' => 'something-else',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }
}
