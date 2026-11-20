<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminCandidateResource;
use App\Models\Candidate;
use App\Services\AuditService;
use App\Services\CandidateImportService;
use App\Services\CandidateService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Validation\Rule;

class CandidateController extends Controller
{
    public function __construct(
        private readonly CandidateService $candidateService,
        private readonly CandidateImportService $candidateImportService,
        private readonly AuditService $auditService,
    ) {
    }

    public function index(Request $request): JsonResponse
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
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $candidates = $this->candidateService->paginate($filters, (int) ($filters['per_page'] ?? 15));

        return ApiResponse::paginated(
            $candidates,
            AdminCandidateResource::collection($candidates->items())
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateCandidate($request);
        $candidate = $this->candidateService->create($data);

        $this->auditService->log('candidate.created', $candidate, 'Candidate created', [
            'email' => $candidate->user?->email,
        ]);

        return ApiResponse::success(
            new AdminCandidateResource($candidate),
            'Candidate created.',
            201
        );
    }

    public function importTemplate(): Response
    {
        return response($this->candidateImportService->template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="candidate-import-template.csv"',
        ]);
    }

    public function importPreview(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $preview = $this->candidateImportService->preview($request->file('file'));

        return ApiResponse::success($preview, 'CSV preview generated.');
    }

    public function import(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:100'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*' => ['integer'],
        ]);

        $result = $this->candidateImportService->commit($data['token'], $data['rows']);

        $this->auditService->log('candidate.imported', null, 'Candidate CSV import completed', [
            'total' => $result['total'],
            'imported' => $result['imported'],
            'skipped' => $result['skipped'],
            'failed' => $result['failed'],
        ]);

        return ApiResponse::success($result, 'Candidate import completed.');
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

    public function show(Candidate $candidate): JsonResponse
    {
        $candidate->load($this->candidateService->detailRelations());

        return ApiResponse::success(new AdminCandidateResource($candidate));
    }

    public function update(Request $request, Candidate $candidate): JsonResponse
    {
        $data = $this->validateCandidate($request, $candidate);
        $candidate = $this->candidateService->update($candidate, $data);

        $this->auditService->log('candidate.updated', $candidate, 'Candidate updated');

        return ApiResponse::success(
            new AdminCandidateResource($candidate),
            'Candidate updated.'
        );
    }

    public function destroy(Candidate $candidate): JsonResponse
    {
        $this->candidateService->delete($candidate);

        return ApiResponse::success(null, 'Candidate deleted.');
    }

    public function archive(Candidate $candidate): JsonResponse
    {
        $candidate = $this->candidateService->archive($candidate);
        $this->auditService->log('candidate.archived', $candidate, 'Candidate archived');

        return ApiResponse::success(
            new AdminCandidateResource($candidate->load('user')),
            'Candidate archived.'
        );
    }

    public function restore(Candidate $candidate): JsonResponse
    {
        $candidate = $this->candidateService->restore($candidate);
        $this->auditService->log('candidate.restored', $candidate, 'Candidate restored');

        return ApiResponse::success(
            new AdminCandidateResource($candidate->load('user')),
            'Candidate restored.'
        );
    }

    public function uploadCv(Request $request, Candidate $candidate): JsonResponse
    {
        $request->validate([
            'cv' => [
                'required',
                'file',
                'mimes:'.implode(',', config('maximus.cv.mimes')),
                'max:'.((int) config('maximus.cv.max_size_mb') * 1024),
            ],
        ]);

        $candidate = $this->candidateService->storeCv($candidate, $request->file('cv'));

        $this->auditService->log('candidate.cv_uploaded', $candidate, 'Candidate CV uploaded');

        return ApiResponse::success(
            new AdminCandidateResource($candidate->load('user')),
            'CV uploaded.'
        );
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

    public function uploadAvatar(Request $request, Candidate $candidate): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $candidate = $this->candidateService->storeAvatar($candidate, $request->file('avatar'));

        $this->auditService->log('candidate.avatar_uploaded', $candidate, 'Candidate avatar uploaded');

        return ApiResponse::success(
            new AdminCandidateResource($candidate->load('user')),
            'Avatar uploaded.'
        );
    }

    public function storeNote(Request $request, Candidate $candidate): JsonResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
        ]);

        $note = $candidate->notes()->create([
            'admin_id' => $request->user()->id,
            'note' => $data['note'],
        ]);

        $this->auditService->log('candidate.note_added', $candidate, 'Candidate note added');

        return ApiResponse::success([
            'id' => $note->id,
            'note' => $note->note,
            'admin' => $request->user()->name,
            'created_at' => $note->created_at?->toIso8601String(),
        ], 'Note added.', 201);
    }

    public function destroyNote(Candidate $candidate, int $noteId): JsonResponse
    {
        $note = $candidate->notes()->findOrFail($noteId);
        $note->delete();

        $this->auditService->log('candidate.note_deleted', $candidate, 'Candidate note deleted');

        return ApiResponse::success(null, 'Note deleted.');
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
            'password' => [$candidate === null ? 'nullable' : 'nullable', 'string', 'min:8', 'max:255'],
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
            'educations.*.end_date' => ['nullable', 'date', 'date'],
            'educations.*.is_current' => ['nullable', 'boolean'],
            'educations.*.grade' => ['nullable', 'string', 'max:50'],
            'educations.*.description' => ['nullable', 'string', 'max:2000'],
            'experiences' => ['sometimes', 'array'],
            'experiences.*.company_name' => ['nullable', 'string', 'max:150'],
            'experiences.*.job_title' => ['nullable', 'string', 'max:150'],
            'experiences.*.employment_type_id' => ['nullable', 'integer', 'exists:employment_types,id'],
            'experiences.*.location' => ['nullable', 'string', 'max:150'],
            'experiences.*.start_date' => ['nullable', 'date'],
            'experiences.*.end_date' => ['nullable', 'date', 'date'],
            'experiences.*.is_current' => ['nullable', 'boolean'],
            'experiences.*.description' => ['nullable', 'string', 'max:3000'],
            'certifications' => ['sometimes', 'array'],
            'certifications.*.name' => ['nullable', 'string', 'max:150'],
            'certifications.*.issuing_organization' => ['nullable', 'string', 'max:150'],
            'certifications.*.issue_date' => ['nullable', 'date'],
            'certifications.*.expiry_date' => ['nullable', 'date', 'date'],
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
        ]);
    }
}
