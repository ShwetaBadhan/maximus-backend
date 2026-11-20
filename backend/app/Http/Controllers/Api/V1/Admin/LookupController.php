<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmploymentType;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\JobCategory;
use App\Models\Skill;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LookupController extends Controller
{
    public const TYPES = [
        'industries' => Industry::class,
        'job-categories' => JobCategory::class,
        'employment-types' => EmploymentType::class,
        'experience-levels' => ExperienceLevel::class,
        'skills' => Skill::class,
    ];

    public function index(string $type): JsonResponse
    {
        $model = $this->model($type);
        $query = $model::query();

        if ($model === JobCategory::class) {
            $query->with('industry');
        }

        if ($model !== Skill::class) {
            $query->orderBy('sort_order');
        }

        $items = $query->orderBy('name')->get();

        return ApiResponse::success($items);
    }

    public function store(Request $request, string $type): JsonResponse
    {
        $model = $this->model($type);
        $data = $request->validate($this->rules($type));
        $data['slug'] = $this->uniqueSlug($model, $data['name'], $data['slug'] ?? null);

        $item = $model::create($data);

        return ApiResponse::success($item, 'Lookup entry created.', 201);
    }

    public function update(Request $request, string $type, int $id): JsonResponse
    {
        $model = $this->model($type);
        /** @var Model $item */
        $item = $model::findOrFail($id);

        $data = $request->validate($this->rules($type, $item->getKey()));

        $nameChanged = array_key_exists('name', $data) && $data['name'] !== $item->name;

        if ($nameChanged || array_key_exists('slug', $data)) {
            $data['slug'] = $this->uniqueSlug(
                $model,
                $data['name'] ?? $item->name,
                $data['slug'] ?? null,
                $item->getKey()
            );
        }

        $item->update($data);

        return ApiResponse::success($item->refresh(), 'Lookup entry updated.');
    }

    public function destroy(string $type, int $id): JsonResponse
    {
        $model = $this->model($type);
        $model::findOrFail($id)->delete();

        return ApiResponse::success(null, 'Lookup entry deleted.');
    }

    private function model(string $type): string
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type];
    }

    private function rules(string $type, ?int $ignoreId = null): array
    {
        $table = match ($type) {
            'industries' => 'industries',
            'job-categories' => 'job_categories',
            'employment-types' => 'employment_types',
            'experience-levels' => 'experience_levels',
            'skills' => 'skills',
        };

        $nameMax = in_array($type, ['industries', 'job-categories'], true) ? 100 : 80;
        $slugMax = $type === 'industries' || $type === 'job-categories' ? 120 : 100;

        $rules = [
            'name' => [
                'required',
                'string',
                'max:'.$nameMax,
                Rule::unique($table, 'name')->ignore($ignoreId),
            ],
            'slug' => [
                'nullable',
                'string',
                'max:'.$slugMax,
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique($table, 'slug')->ignore($ignoreId),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if ($type !== 'skills') {
            $rules['sort_order'] = ['sometimes', 'integer', 'min:0', 'max:65535'];
        }

        if ($type === 'job-categories') {
            $rules['industry_id'] = ['nullable', 'integer', 'exists:industries,id'];
        }

        if ($type === 'experience-levels') {
            $rules['min_years'] = ['sometimes', 'integer', 'min:0', 'max:99'];
            $rules['max_years'] = ['nullable', 'integer', 'min:0', 'max:99', 'gte:min_years'];
        }

        return $rules;
    }

    private function uniqueSlug(string $model, string $name, ?string $slug = null, ?int $ignoreId = null): string
    {
        $base = Str::slug($slug !== null && $slug !== '' ? $slug : $name);
        $candidate = $base;
        $suffix = 1;

        while (
            $model::query()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.(++$suffix);
        }

        return $candidate;
    }
}
