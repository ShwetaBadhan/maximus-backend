<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Availability;
use App\Enums\LanguageProficiency;
use App\Enums\SalaryPeriod;
use App\Enums\SkillProficiency;
use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CandidateNote;
use App\Models\EmploymentType;
use App\Models\JobCategory;
use App\Models\Skill;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CandidateImportService;
use App\Services\CandidateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CandidateController extends Controller
{
    public function __construct(
        private readonly CandidateService $candidateService,
        private readonly CandidateImportService $candidateImportService,
        private readonly AuditService $auditService,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer'],
            'location' => ['nullable', 'string', 'max:150'],
            'availability' => ['nullable', 'string', 'max:30'],
            'profile_status' => ['nullable', 'in:complete,incomplete,cv,no_cv'],
            'archived' => ['nullable', 'in:active,archived,all'],
            'sort' => ['nullable', 'in:latest,name,completion,experience'],
            'direction' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return view('admin.candidates.index', [
            'candidates' => $this->candidateService->paginate($filters, (int) ($filters['per_page'] ?? 15)),
            'categories' => JobCategory::query()->orderBy('name')->get(),
            'options' => $this->formOptions(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.candidates.create', [
            'candidate' => new Candidate([
                'salary_currency' => 'USD',
                'salary_period' => 'year',
                'availability' => Availability::Immediately->value,
            ]),
            'mode' => 'create',
            'options' => $this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCandidate($request);
        $candidate = $this->candidateService->create($data);

        $this->syncNotifications($candidate, $data);
        $this->auditService->log('candidate.created', $candidate, 'Candidate created', [
            'email' => $candidate->user?->email,
        ]);

        return redirect()->route('admin.candidates.show', $candidate)
            ->with('status', 'Candidate created.')
            ->with('success', 'Candidate created.');
    }

    public function edit(Candidate $candidate): View
    {
        $candidate->load($this->candidateService->detailRelations());

        return view('admin.candidates.edit', [
            'candidate' => $candidate,
            'mode' => 'edit',
            'options' => $this->formOptions(),
        ]);
    }

    public function update(Request $request, Candidate $candidate): RedirectResponse
    {
        $data = $this->validateCandidate($request, $candidate);
        $candidate = $this->candidateService->update($candidate, $data);

        $this->syncNotifications($candidate, $data);
        $this->auditService->log('candidate.updated', $candidate, 'Candidate updated');

        return redirect()->route('admin.candidates.show', $candidate)
            ->with('status', 'Candidate updated.')
            ->with('success', 'Candidate updated.');
    }

    public function destroy(Candidate $candidate): RedirectResponse
    {
        $this->candidateService->delete($candidate);
        $this->auditService->log('candidate.deleted', $candidate, 'Candidate deleted');

        return redirect()->route('admin.candidates.index')
            ->with('status', 'Candidate deleted.')
            ->with('success', 'Candidate deleted.');
    }

    public function show(Candidate $candidate): View
    {
        $candidate->load($this->candidateService->detailRelations());

        return view('admin.candidates.show', [
            'candidate' => $candidate,
        ]);
    }

    public function import(): View
    {
        return view('admin.candidates.import', [
            'preview' => null,
            'result' => null,
            'headers' => CandidateImportService::HEADERS,
        ]);
    }

    public function importTemplate(): Response
    {
        return response($this->candidateImportService->template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="candidate-import-template.csv"',
        ]);
    }

    public function importPreview(Request $request): View
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        return view('admin.candidates.import', [
            'preview' => $this->candidateImportService->preview($data['file']),
            'result' => null,
            'headers' => CandidateImportService::HEADERS,
        ]);
    }

    public function importCommit(Request $request): View
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:100'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*' => ['integer'],
            'corrections' => ['nullable', 'array'],
            'corrections.*' => ['array'],
        ]);

        $this->applyCorrections($data['token'], $data['corrections'] ?? []);
        $preview = $this->cachedPreview($data['token']);

        $result = $this->candidateImportService->commit($data['token'], $data['rows']);

        $this->auditService->log('candidate.imported', null, 'Candidate CSV import completed', [
            'total' => $result['total'],
            'imported' => $result['imported'],
            'skipped' => $result['skipped'],
            'failed' => $result['failed'],
        ]);

        return view('admin.candidates.import', [
            'preview' => $preview,
            'result' => $result,
            'headers' => CandidateImportService::HEADERS,
        ]);
    }

    public function export(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer'],
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer'],
        ]);

        $csv = $this->candidateImportService->export($filters, $filters['ids'] ?? []);

        $this->auditService->log('candidate.exported', null, 'Candidate CSV export completed', [
            'filters' => $filters,
        ]);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="candidates-export.csv"',
        ]);
    }

    public function uploadCv(Request $request, Candidate $candidate): RedirectResponse
    {
        $data = $request->validate([
            'cv' => [
                'required',
                'file',
                'mimes:'.implode(',', config('maximus.cv.mimes')),
                'max:'.((int) config('maximus.cv.max_size_mb') * 1024),
            ],
        ]);

        $this->candidateService->storeCv($candidate, $data['cv']);
        $this->auditService->log('candidate.cv_uploaded', $candidate, 'Candidate CV uploaded');

        return back()->with('status', 'CV uploaded.')->with('success', 'CV uploaded.');
    }

    public function uploadAvatar(Request $request, Candidate $candidate): RedirectResponse
    {
        $data = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $this->candidateService->storeAvatar($candidate, $data['avatar']);
        $this->auditService->log('candidate.avatar_uploaded', $candidate, 'Candidate avatar uploaded');

        return back()->with('status', 'Avatar uploaded.')->with('success', 'Avatar uploaded.');
    }

    public function downloadCv(Candidate $candidate)
    {
        if (! $candidate->hasCv()) {
            abort(404, 'No CV available for this candidate.');
        }

        $disk = Storage::disk(config('maximus.cv.disk'));

        if (! $disk->exists($candidate->cv_path)) {
            abort(404, 'The stored CV could not be found.');
        }

        $this->auditService->log('candidate.cv_downloaded', $candidate, 'Candidate CV downloaded');

        return $disk->download(
            $candidate->cv_path,
            $candidate->cv_original_name ?: 'candidate-cv.pdf'
        );
    }

    public function storeNote(Request $request, Candidate $candidate): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
        ]);

        $candidate->notes()->create([
            'admin_id' => $request->user()->id,
            'note' => $data['note'],
        ]);

        $this->auditService->log('candidate.note_added', $candidate, 'Candidate note added');

        return back()->with('status', 'Note added.')->with('success', 'Note added.');
    }

    public function destroyNote(Candidate $candidate, int $note): RedirectResponse
    {
        $record = CandidateNote::query()->whereKey($note)->where('candidate_id', $candidate->id)->firstOrFail();
        $record->delete();

        $this->auditService->log('candidate.note_deleted', $candidate, 'Candidate note deleted');

        return back()->with('status', 'Note deleted.')->with('success', 'Note deleted.');
    }

    public function archive(Candidate $candidate): RedirectResponse
    {
        $candidate = $this->candidateService->archive($candidate, auth()->id());
        $this->auditService->log('candidate.archived', $candidate, 'Candidate archived');

        return back()->with('status', 'Candidate archived.')->with('success', 'Candidate archived.');
    }

    public function restore(Candidate $candidate): RedirectResponse
    {
        $this->candidateService->restore($candidate);
        $this->auditService->log('candidate.restored', $candidate, 'Candidate restored');

        return back()->with('status', 'Candidate restored.')->with('success', 'Candidate restored.');
    }

    private function validateCandidate(Request $request, ?Candidate $candidate = null): array
    {
        $userId = $candidate?->user_id;

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'account_status' => ['nullable', 'in:active,suspended'],
            'professional_category_id' => ['nullable', 'integer', 'exists:job_categories,id'],
            'headline' => ['nullable', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'max:20'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:150'],
            'expected_salary' => ['nullable', 'numeric', 'min:0'],
            'salary_currency' => ['nullable', 'string', 'size:3'],
            'salary_period' => ['nullable', 'in:year,month,hour'],
            'availability' => ['nullable', 'in:immediately,2_weeks,1_month,2_months,3_months,flexible'],
            'skills' => ['sometimes', 'array'],
            'skills.*.name' => ['nullable', 'string', 'max:80'],
            'skills.*.id' => ['nullable', 'integer', 'exists:skills,id'],
            'skills.*.proficiency' => ['nullable', 'in:beginner,intermediate,advanced,expert'],
            'skills.*.years_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'educations' => ['sometimes', 'array'],
            'educations.*.institution' => ['nullable', 'string', 'max:150'],
            'educations.*.qualification' => ['nullable', 'string', 'max:120'],
            'educations.*.field_of_study' => ['nullable', 'string', 'max:120'],
            'educations.*.start_date' => ['nullable', 'date'],
            'educations.*.end_date' => ['nullable', 'date'],
            'educations.*.is_current' => ['nullable', 'boolean'],
            'educations.*.grade' => ['nullable', 'string', 'max:50'],
            'educations.*.description' => ['nullable', 'string', 'max:2000'],
            'experiences' => ['sometimes', 'array'],
            'experiences.*.company_name' => ['nullable', 'string', 'max:150'],
            'experiences.*.job_title' => ['nullable', 'string', 'max:150'],
            'experiences.*.employment_type_id' => ['nullable', 'integer', 'exists:employment_types,id'],
            'experiences.*.location' => ['nullable', 'string', 'max:150'],
            'experiences.*.start_date' => ['nullable', 'date'],
            'experiences.*.end_date' => ['nullable', 'date'],
            'experiences.*.is_current' => ['nullable', 'boolean'],
            'experiences.*.description' => ['nullable', 'string', 'max:3000'],
            'certifications' => ['sometimes', 'array'],
            'certifications.*.name' => ['nullable', 'string', 'max:150'],
            'certifications.*.issuing_organization' => ['nullable', 'string', 'max:150'],
            'certifications.*.issue_date' => ['nullable', 'date'],
            'certifications.*.expiry_date' => ['nullable', 'date'],
            'certifications.*.credential_id' => ['nullable', 'string', 'max:120'],
            'certifications.*.credential_url' => ['nullable', 'url', 'max:255'],
            'languages' => ['sometimes', 'array'],
            'languages.*.language' => ['nullable', 'string', 'max:60'],
            'languages.*.proficiency' => ['nullable', 'in:basic,conversational,professional,fluent,native'],
            'preferences' => ['sometimes', 'array'],
            'preferences.job_category_id' => ['nullable', 'integer', 'exists:job_categories,id'],
            'preferences.employment_type_id' => ['nullable', 'integer', 'exists:employment_types,id'],
            'preferences.preferred_location' => ['nullable', 'string', 'max:150'],
            'preferences.preferred_locations' => ['nullable', 'array'],
            'preferences.preferred_locations.*' => ['string', 'max:150'],
            'preferences.preferred_job_category_ids' => ['nullable', 'array'],
            'preferences.preferred_job_category_ids.*' => ['integer', 'exists:job_categories,id'],
            'preferences.preferred_employment_type_ids' => ['nullable', 'array'],
            'preferences.preferred_employment_type_ids.*' => ['integer', 'exists:employment_types,id'],
            'preferences.minimum_salary' => ['nullable', 'numeric', 'min:0'],
            'preferences.salary_currency' => ['nullable', 'string', 'size:3'],
            'preferences.salary_period' => ['nullable', 'in:year,month,hour'],
            'preferences.is_open_to_relocate' => ['nullable', 'boolean'],
            'preferences.availability' => ['nullable', 'in:immediately,2_weeks,1_month,2_months,3_months,flexible'],
            'notifications' => ['sometimes', 'array'],
            'notifications.application_updates' => ['nullable', 'boolean'],
            'notifications.interview_updates' => ['nullable', 'boolean'],
            'notifications.job_alerts' => ['nullable', 'boolean'],
            'notifications.marketing' => ['nullable', 'boolean'],
        ]);
    }

    private function formOptions(): array
    {
        return [
            'categories' => JobCategory::query()->orderBy('name')->get(),
            'skills' => Skill::query()->active()->get(),
            'employmentTypes' => EmploymentType::query()->active()->get(),
            'locations' => Candidate::query()
                ->whereNotNull('location')
                ->distinct()
                ->orderBy('location')
                ->limit(100)
                ->pluck('location')
                ->filter()
                ->values()
                ->all(),
            'availability' => collect(Availability::cases())->mapWithKeys(
                fn (Availability $case) => [$case->value => $case->label()]
            )->all(),
            'skillProficiency' => collect(SkillProficiency::cases())->mapWithKeys(
                fn (SkillProficiency $case) => [$case->value => $case->label()]
            )->all(),
            'languageProficiency' => collect(LanguageProficiency::cases())->mapWithKeys(
                fn (LanguageProficiency $case) => [$case->value => $case->label()]
            )->all(),
            'salaryPeriods' => collect(SalaryPeriod::cases())->mapWithKeys(
                fn (SalaryPeriod $case) => [$case->value => $case->label()]
            )->all(),
            'currencies' => ['USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP', 'AED' => 'AED', 'SAR' => 'SAR'],
            'genders' => ['female' => 'Female', 'male' => 'Male', 'other' => 'Other', 'prefer_not_to_say' => 'Prefer not to say'],
            'accountStatuses' => ['active' => 'Active', 'suspended' => 'Suspended'],
        ];
    }

    private function syncNotifications(Candidate $candidate, array $data): void
    {
        if (! array_key_exists('notifications', $data) || ! is_array($data['notifications'])) {
            return;
        }

        $candidate->notificationSetting()->updateOrCreate(
            ['candidate_id' => $candidate->id],
            [
                'application_updates' => (bool) ($data['notifications']['application_updates'] ?? false),
                'interview_updates' => (bool) ($data['notifications']['interview_updates'] ?? false),
                'job_alerts' => (bool) ($data['notifications']['job_alerts'] ?? false),
                'marketing' => (bool) ($data['notifications']['marketing'] ?? false),
            ]
        );
    }

    private function cachedPreview(string $token): ?array
    {
        $preview = Cache::get('candidate-import:'.$token);

        return is_array($preview) ? $preview : null;
    }

    private function applyCorrections(string $token, array $corrections): void
    {
        $preview = $this->cachedPreview($token);

        if ($preview === null) {
            return;
        }

        foreach ($preview as $index => $row) {
            $rowNumber = (int) $row['row'];

            if (! isset($corrections[$rowNumber]) || ! is_array($corrections[$rowNumber])) {
                continue;
            }

            foreach (CandidateImportService::HEADERS as $header) {
                if (array_key_exists($header, $corrections[$rowNumber])) {
                    $preview[$index]['data'][$header] = $corrections[$rowNumber][$header];
                }
            }
        }

        Cache::put('candidate-import:'.$token, $this->revalidatePreview($preview), now()->addMinutes(30));
    }

    private function revalidatePreview(array $preview): array
    {
        $existingEmails = User::query()->withTrashed()->pluck('email')
            ->map(fn ($email) => mb_strtolower((string) $email))->all();
        $existingPhones = User::query()->withTrashed()->whereNotNull('phone')->pluck('phone')
            ->map(fn ($phone) => (string) $phone)->all();
        $seenEmails = [];
        $seenPhones = [];

        foreach ($preview as $index => $row) {
            $data = $row['data'];
            $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
            $mobile = trim((string) ($data['mobile'] ?? ''));
            $errors = [];

            foreach (['name', 'email'] as $field) {
                if (blank($data[$field] ?? null)) {
                    $errors[] = "The {$field} field is required.";
                }
            }

            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'The email address is invalid.';
            }

            if ($mobile !== '' && ! preg_match('/^[0-9+\-\s()]{7,20}$/', $mobile)) {
                $errors[] = 'The mobile number is invalid.';
            }

            if ($email !== '') {
                if (in_array($email, $existingEmails, true) || isset($seenEmails[$email])) {
                    $errors[] = 'Duplicate email address.';
                }
                $seenEmails[$email] = true;
            }

            if ($mobile !== '') {
                if (in_array($mobile, $existingPhones, true) || isset($seenPhones[$mobile])) {
                    $errors[] = 'Duplicate mobile number.';
                }
                $seenPhones[$mobile] = true;
            }

            $preview[$index]['status'] = $errors === [] ? 'valid' : 'failed';
            $preview[$index]['errors'] = $errors;
        }

        return $preview;
    }
}
