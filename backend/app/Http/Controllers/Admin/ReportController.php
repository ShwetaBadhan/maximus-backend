<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return view('admin.reports.index', [
            'report' => $this->reportService->overview($filters),
            'filters' => $filters,
            'exportTypes' => ['applications', 'candidates', 'jobs', 'interviews', 'email_logs'],
        ]);
    }

    public function export(Request $request, string $type)
    {
        abort_unless(in_array($type, ['applications', 'candidates', 'jobs', 'interviews', 'email_logs'], true), 404);

        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        [$headers, $rows] = $this->reportService->export($type, $filters);
        $filename = $type.'-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            if ($headers !== []) {
                fputcsv($handle, $headers);
            }

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
