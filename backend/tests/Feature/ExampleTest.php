<?php

namespace Tests\Feature;

use App\Models\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_root_shows_the_public_home_page(): void
    {
        $job = Job::factory()->published()->create(['title' => 'Platform Engineer']);

        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('public.home')
            ->assertSee($job->title);
    }
}
