<?php

namespace Tests\Feature\Admin;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCandidateApplicationPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->admin->assignRole('Recruitment Admin');
    }

    public function test_admin_can_view_candidates_and_download_cv(): void
    {
        Storage::fake(config('maximus.cv.disk'));

        $user = User::factory()->create([
            'name' => 'Jane Candidate',
            'email' => 'jane@example.com',
        ]);
        $candidate = Candidate::factory()->create([
            'user_id' => $user->id,
            'headline' => 'Senior Laravel Developer',
            'location' => 'Dubai, UAE',
            'cv_path' => 'cvs/jane.pdf',
            'cv_original_name' => 'jane.pdf',
        ]);
        Storage::disk(config('maximus.cv.disk'))->put($candidate->cv_path, 'pdf-content');

        $this->actingAs($this->admin)
            ->get(route('admin.candidates.index'))
            ->assertOk()
            ->assertViewIs('admin.candidates.index')
            ->assertSee('Jane Candidate')
            ->assertSee('jane@example.com');

        $this->actingAs($this->admin)
            ->get(route('admin.candidates.show', $candidate))
            ->assertOk()
            ->assertViewIs('admin.candidates.show')
            ->assertSee('Senior Laravel Developer')
            ->assertSee('Dubai, UAE');

        $this->actingAs($this->admin)
            ->get(route('admin.candidates.cv', $candidate))
            ->assertOk()
            ->assertDownload('jane.pdf');
    }

    public function test_admin_can_view_application_update_status_and_add_note(): void
    {
        Storage::fake(config('maximus.cv.disk'));

        $candidateUser = User::factory()->create(['name' => 'Jane Candidate']);
        $candidate = Candidate::factory()->create([
            'user_id' => $candidateUser->id,
            'headline' => 'Backend Engineer',
        ]);

        $job = Job::factory()->published()->create([
            'title' => 'Laravel Engineer',
            'published_at' => now()->subMinute(),
        ]);

        $application = Application::create([
            'job_id' => $job->id,
            'candidate_id' => $candidate->id,
            'cv_snapshot_path' => 'applications/jane.pdf',
            'cv_original_name' => 'jane.pdf',
            'cover_letter' => 'I would love to join the team.',
            'status' => ApplicationStatus::Applied->value,
            'status_updated_at' => now(),
        ]);
        Storage::disk(config('maximus.cv.disk'))->put($application->cv_snapshot_path, 'pdf-content');

        $this->actingAs($this->admin)
            ->get(route('admin.applications.index'))
            ->assertOk()
            ->assertViewIs('admin.applications.index')
            ->assertSee($application->application_id)
            ->assertSee('Jane Candidate')
            ->assertSee('Laravel Engineer');

        $this->actingAs($this->admin)
            ->get(route('admin.applications.show', $application))
            ->assertOk()
            ->assertViewIs('admin.applications.show')
            ->assertSee('I would love to join the team.')
            ->assertSee('Backend Engineer');

        $this->actingAs($this->admin)
            ->get(route('admin.applications.cv', $application))
            ->assertOk()
            ->assertDownload('jane.pdf');

        $this->actingAs($this->admin)
            ->post(route('admin.applications.notes.store', $application), [
                'note' => 'Strong technical background.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('application_notes', [
            'application_id' => $application->id,
            'admin_id' => $this->admin->id,
            'note' => 'Strong technical background.',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.applications.status', $application), [
                'status' => ApplicationStatus::UnderReview->value,
                'note' => 'Moved to review.',
            ])
            ->assertRedirect();

        $this->assertSame(ApplicationStatus::UnderReview, $application->fresh()->status);
        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'from_status' => ApplicationStatus::Applied->value,
            'to_status' => ApplicationStatus::UnderReview->value,
        ]);
    }
}
