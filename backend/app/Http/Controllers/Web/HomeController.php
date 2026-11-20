<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Job;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const RELATIONS = ['company.industries', 'industry', 'category', 'employmentType', 'experienceLevel'];

    public function __invoke(): View
    {
        $latestJobs = Job::query()
            ->published()
            ->with(self::RELATIONS)
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return view('public.home', [
            'latestJobs' => $latestJobs,
        ]);
    }
}
