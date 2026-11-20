<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    public function index(): View
    {
        $overview = $this->dashboardService->overview();

        return view('admin.dashboard', [
            'overview' => $overview,
            'kpis' => $overview['kpis'],
            'charts' => $this->dashboardService->charts(),
        ]);
    }
}
