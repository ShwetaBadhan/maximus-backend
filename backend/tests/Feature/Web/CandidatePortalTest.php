<?php

namespace Tests\Feature\Web;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidatePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_candidate_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('applications.index'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_candidate_can_register(): void
    {
        $category = JobCategory::create([
            'name' => 'Engineering',
            'slug' => 'engineering',
            'is_active' => true,
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'Jane Candidate',
            'email' => 'jane@example.com',
            'phone' => '+971500000000',
            'location' => 'Dubai, UAE',
            'professional_category_id' => $category->id,
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);

        $response->assertRedirect(route('login'));

        $user = User::where('email', 'jane@example.com')->firstOrFail();

        $this->assertTrue($user->isCandidate());
        $this->assertDatabaseHas('candidates', [
            'user_id' => $user->id,
            'location' => 'Dubai, UAE',
        ]);
        $this->assertDatabaseHas('candidate_notification_settings', ['candidate_id' => $user->candidate->id]);
        $this->assertDatabaseHas('candidate_job_preferences', ['candidate_id' => $user->candidate->id]);
    }

    public function test_candidate_can_login_and_open_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'jane@example.com',
            'password' => 'Password@123',
        ]);
        Candidate::factory()->create(['user_id' => $user->id]);

        $this->post(route('login.attempt'), [
            'email' => 'jane@example.com',
            'password' => 'Password@123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('public.candidate.dashboard')
            ->assertSee($user->name);
    }

    public function test_admin_is_sent_to_admin_dashboard_after_public_login(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'Password@123',
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'admin@example.com',
            'password' => 'Password@123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_candidate_can_update_profile_and_upload_cv(): void
    {
        Storage::fake(config('maximus.cv.disk'));

        $category = JobCategory::create([
            'name' => 'Engineering',
            'slug' => 'engineering',
            'is_active' => true,
        ]);

        $user = User::factory()->create(['name' => 'Old Name']);
        $candidate = Candidate::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Updated Name',
                'phone' => '+971500000001',
                'professional_category_id' => $category->id,
                'headline' => 'Senior Laravel Developer',
                'summary' => 'I build reliable web applications.',
                'location' => 'Dubai, UAE',
                'expected_salary' => 12000,
                'salary_currency' => 'USD',
                'salary_period' => 'month',
                'availability' => 'immediately',
                'cv' => UploadedFile::fake()->create('resume.pdf', 200, 'application/pdf'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $candidate->refresh();
        $user->refresh();

        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('Senior Laravel Developer', $candidate->headline);
        $this->assertSame('Dubai, UAE', $candidate->location);
        $this->assertSame('resume.pdf', $candidate->cv_original_name);
        $this->assertNotNull($candidate->cv_path);
        Storage::disk(config('maximus.cv.disk'))->assertExists($candidate->cv_path);
        $this->assertGreaterThan(0, (float) $candidate->profile_completion);

        $this->actingAs($user)
            ->get(route('profile.cv'))
            ->assertOk()
            ->assertDownload('resume.pdf');

        $cvPath = $candidate->cv_path;

        $this->actingAs($user)
            ->delete(route('profile.cv.destroy'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $this->assertNull($candidate->fresh()->cv_path);
        Storage::disk(config('maximus.cv.disk'))->assertMissing($cvPath);
    }

    public function test_candidate_can_apply_and_withdraw(): void
    {
        Storage::fake(config('maximus.cv.disk'));

        $user = User::factory()->create();
        $candidate = Candidate::factory()->create([
            'user_id' => $user->id,
            'cv_path' => 'cvs/jane.pdf',
            'cv_original_name' => 'jane.pdf',
        ]);
        Storage::disk(config('maximus.cv.disk'))->put($candidate->cv_path, 'pdf-content');

        $job = Job::factory()->published()->create([
            'published_at' => now()->subMinute(),
        ]);

        $this->actingAs($user)
            ->post(route('jobs.apply', $job->slug))
            ->assertRedirect(route('jobs.show', $job->slug));

        $application = Application::where('job_id', $job->id)
            ->where('candidate_id', $candidate->id)
            ->firstOrFail();

        $this->assertSame(ApplicationStatus::Applied, $application->status);
        Storage::disk(config('maximus.cv.disk'))->assertExists($application->cv_snapshot_path);

        $this->actingAs($user)
            ->from(route('applications.show', $application))
            ->post(route('applications.withdraw', $application))
            ->assertRedirect(route('applications.show', $application));

        $this->assertSame(ApplicationStatus::Withdrawn, $application->fresh()->status);
        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'to_status' => ApplicationStatus::Withdrawn->value,
        ]);
    }

    public function test_candidate_cannot_apply_twice_or_view_another_candidates_application(): void
    {
        $user = User::factory()->create();
        $candidate = Candidate::factory()->create([
            'user_id' => $user->id,
            'cv_path' => 'cvs/jane.pdf',
            'cv_original_name' => 'jane.pdf',
        ]);

        $job = Job::factory()->published()->create([
            'published_at' => now()->subMinute(),
        ]);

        $application = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $candidate->id,
            'cv_snapshot_path' => 'applications/jane.pdf',
            'cv_original_name' => 'jane.pdf',
            'status' => ApplicationStatus::Applied->value,
            'status_updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->from(route('jobs.show', $job->slug))
            ->post(route('jobs.apply', $job->slug))
            ->assertRedirect(route('jobs.show', $job->slug))
            ->assertSessionHas('error');

        $otherUser = User::factory()->create();
        Candidate::factory()->create(['user_id' => $otherUser->id]);

        $this->actingAs($otherUser)
            ->get(route('applications.show', $application))
            ->assertNotFound();
    }
}
