<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EmploymentType;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\JobCategory;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    public function industries(): JsonResponse
    {
        $industries = Industry::query()
            ->active()
            ->get(['id', 'name', 'slug']);

        return ApiResponse::success($industries);
    }

    public function jobCategories(Request $request): JsonResponse
    {
        $categories = JobCategory::query()
            ->active()
            ->when($request->filled('industry_id'), fn ($query) => $query->where('industry_id', $request->integer('industry_id')))
            ->get(['id', 'industry_id', 'name', 'slug']);

        return ApiResponse::success($categories);
    }

    public function employmentTypes(): JsonResponse
    {
        $types = EmploymentType::query()
            ->active()
            ->get(['id', 'name', 'slug']);

        return ApiResponse::success($types);
    }

    public function experienceLevels(): JsonResponse
    {
        $levels = ExperienceLevel::query()
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'min_years', 'max_years']);

        return ApiResponse::success($levels);
    }
}
