<?php

namespace App\Http\Controllers\Web;

use App\Enums\Availability;
use App\Enums\SalaryPeriod;
use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\JobCategory;
use App\Services\CandidateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CandidateProfileController extends Controller
{
    public function __construct(private readonly CandidateService $candidateService)
    {
    }

    public function edit(Request $request): View
    {
        $candidate = $this->candidate($request);

        $candidate->loadMissing(['user', 'professionalCategory']);

        return view('public.candidate.profile', [
            'candidate' => $candidate,
            'categories' => JobCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'availabilityOptions' => Availability::cases(),
            'salaryPeriods' => SalaryPeriod::cases(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $candidate = $this->candidate($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s\-().]{7,30}$/'],
            'professional_category_id' => ['nullable', 'integer', 'exists:job_categories,id'],
            'headline' => ['nullable', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:150'],
            'expected_salary' => ['nullable', 'numeric', 'min:0'],
            'salary_currency' => ['nullable', 'string', 'size:3'],
            'salary_period' => ['nullable', Rule::enum(SalaryPeriod::class)],
            'availability' => ['nullable', Rule::enum(Availability::class)],
            'cv' => [
                'nullable',
                'file',
                'mimes:'.implode(',', config('maximus.cv.mimes')),
                'max:'.((int) config('maximus.cv.max_size_mb') * 1024),
            ],
        ]);

        $this->candidateService->update($candidate, $data);

        if ($request->hasFile('cv')) {
            $this->candidateService->storeCv($candidate, $request->file('cv'));
        }

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Profile updated.');
    }

    public function downloadCv(Request $request)
    {
        $candidate = $this->candidate($request);

        if (! $candidate->hasCv()) {
            abort(404, 'No CV has been uploaded.');
        }

        $disk = Storage::disk(config('maximus.cv.disk'));

        if (! $disk->exists($candidate->cv_path)) {
            abort(404, 'The stored CV could not be found.');
        }

        return $disk->download(
            $candidate->cv_path,
            $candidate->cv_original_name ?: 'candidate-cv.pdf'
        );
    }

    public function destroyCv(Request $request): RedirectResponse
    {
        $candidate = $this->candidate($request);

        $this->candidateService->deleteCv($candidate);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'CV removed.');
    }

    private function candidate(Request $request): Candidate
    {
        $user = $request->user();

        abort_unless($user?->isCandidate(), 403, 'Only candidates can access their profile.');

        $candidate = $user->candidate;

        abort_if($candidate === null, 403, 'Only candidates can access their profile.');

        return $candidate;
    }
}
