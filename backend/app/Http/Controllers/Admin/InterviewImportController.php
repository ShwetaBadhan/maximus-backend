<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\InterviewImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InterviewImportController extends Controller
{
    public function __construct(private readonly InterviewImportService $importService)
    {
    }

    public function index(Request $request): View
    {
        $token = session('interview_import.token');
        $step = (int) session('interview_import.step', 1);
        $rows = session('interview_import.rows', []);
        $summary = session('interview_import.summary');
        $result = session('interview_import.result');
        $errors = session('interview_import.errors', []);

        if ($token && $summary === null && $result === null) {
            $token = null;
            $rows = [];
            $step = 1;
        }

        return view('admin.interviews.import', [
            'token' => $token,
            'step' => $step,
            'rows' => $rows,
            'summary' => $summary,
            'result' => $result,
            'rowErrors' => $errors,
        ]);
    }

    public function template(): Response
    {
        return response($this->importService->template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="interview-import-template.csv"',
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        try {
            $result = $this->importService->preview($data['file'], (int) $request->user()->id);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.interviews.import')
            ->with('interview_import.token', $result['token'])
            ->with('interview_import.rows', $result['rows'])
            ->with('interview_import.summary', $result['summary'])
            ->with('interview_import.step', 2)
            ->with('success', 'Interview import preview generated.');
    }

    public function validateRows(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:64'],
            'rows' => ['nullable', 'array'],
            'rows.*.row_number' => ['required', 'integer', 'min:1'],
            'rows.*.data' => ['required', 'array'],
            'removed_row_numbers' => ['nullable', 'array'],
            'removed_row_numbers.*' => ['integer', 'min:1'],
            'next_step' => ['nullable', 'integer', 'in:2,3,4'],
        ]);

        try {
            $result = $this->importService->revalidate(
                $data['token'],
                (int) $request->user()->id,
                $data['rows'] ?? [],
                $data['removed_row_numbers'] ?? []
            );
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $step = (int) ($data['next_step'] ?? 2);
        $message = $step >= 3 ? 'Interview import revalidated.' : 'Rows updated.';

        return redirect()
            ->route('admin.interviews.import')
            ->with('interview_import.token', $result['token'])
            ->with('interview_import.rows', $result['rows'])
            ->with('interview_import.summary', $result['summary'])
            ->with('interview_import.step', $step)
            ->with('success', $message);
    }

    public function commit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:64'],
            'notify' => ['nullable', 'boolean'],
        ]);

        try {
            $result = $this->importService->commit(
                $data['token'],
                (int) $request->user()->id,
                (bool) ($data['notify'] ?? true)
            );
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.interviews.import')
            ->with('interview_import.token', $data['token'])
            ->with('interview_import.result', $result)
            ->with('interview_import.summary', session('interview_import.summary'))
            ->with('interview_import.step', 5)
            ->with('success', 'Interview import processed.');
    }

    public function failures(Request $request, string $token): Response|RedirectResponse
    {
        try {
            $content = $this->importService->failuresCsv($token, (int) $request->user()->id);
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($content === null) {
            return back()->with('error', 'There are no failed rows for this import.');
        }

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="interview-import-failures.csv"',
        ]);
    }

    public function resend(Request $request, string $token): RedirectResponse
    {
        try {
            $resend = $this->importService->resendFailures($token, (int) $request->user()->id);
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = sprintf(
            'Failed invitation resend processed. Sent: %d, failed: %d, skipped: %d.',
            $resend['sent'],
            $resend['failed'],
            $resend['skipped']
        );

        $result = $resend['result'];

        return redirect()
            ->route('admin.interviews.import')
            ->with('interview_import.token', $token)
            ->with('interview_import.result', $result)
            ->with('interview_import.step', 5)
            ->with('status', $message);

    }
}
