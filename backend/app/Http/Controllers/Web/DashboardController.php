<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        abort_unless($user->candidate !== null, 403, 'Only candidates can access the candidate dashboard.');

        return view('public.candidate.dashboard', [
            'user' => $user->loadMissing(['candidate', 'roles']),
            'roles' => $user->getRoleNames(),
        ]);
    }
}
