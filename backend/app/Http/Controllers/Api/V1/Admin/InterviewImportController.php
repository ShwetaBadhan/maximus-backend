<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\InterviewImportService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InterviewImportController extends Controller
{
    public function __construct(private readonly InterviewImportService $importService)
    {
    }

    public function template(): Response
    {
        return response($this->importService->template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="interview-import-template.csv"',
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $result = $this->importService->preview($data['file'], (int) $request->user()->id);

        return ApiResponse::success($result, 'Interview import preview generated.');
    }

    public function validateRows(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:64'],
            'rows' => ['nullable', 'array'],
            'rows.*.row_number' => ['required', 'integer', 'min:1'],
            'rows.*.data' => ['required', 'array'],
            'removed_row_numbers' => ['nullable', 'array'],
            'removed_row_numbers.*' => ['integer', 'min:1'],
        ]);

        $result = $this->importService->revalidate(
            $data['token'],
            (int) $request->user()->id,
            $data['rows'] ?? [],
            $data['removed_row_numbers'] ?? []
        );

        return ApiResponse::success($result, 'Interview import revalidated.');
    }

    public function commit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:64'],
            'notify' => ['nullable', 'boolean'],
        ]);

        $result = $this->importService->commit(
            $data['token'],
            (int) $request->user()->id,
            (bool) ($data['notify'] ?? true)
        );

        return ApiResponse::success($result, 'Interview import processed.');
    }

    public function failures(Request $request, string $token): Response
    {
        $content = $this->importService->failuresCsv($token, (int) $request->user()->id);

        if ($content === null) {
            abort(404, 'There are no failed rows for this import.');
        }

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="interview-import-failures.csv"',
        ]);
    }

    public function resend(Request $request, string $token): JsonResponse
    {
        $result = $this->importService->resendFailures($token, (int) $request->user()->id);

        return ApiResponse::success($result, 'Failed interview invitations processed.');
    }
}
