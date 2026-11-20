<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmploymentType;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\JobCategory;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LookupController extends Controller
{
    public const TYPES = [
        'industries' => Industry::class,
        'job-categories' => JobCategory::class,
        'employment-types' => EmploymentType::class,
        'experience-levels' => ExperienceLevel::class,
        'skills' => Skill::class,
    ];

    private const OPTIONS = [
        'industries' => ['label' => 'Industries', 'has_active' => true, 'has_sort' => true, 'has_industry' => false, 'has_years' => false],
        'job-categories' => ['label' => 'Job categories', 'has_active' => true, 'has_sort' => true, 'has_industry' => true, 'has_years' => false],
        'employment-types' => ['label' => 'Employment types', 'has_active' => true, 'has_sort' => true, 'has_industry' => false, 'has_years' => false],
        'experience-levels' => ['label' => 'Experience levels', 'has_active' => false, 'has_sort' => true, 'has_industry' => false, 'has_years' => true],
        'skills' => ['label' => 'Skills', 'has_active' => true, 'has_sort' => false, 'has_industry' => false, 'has_years' => false],
    ];

    public function index(Request $request, string $type = 'industries'): View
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

        $editing = old('_editing', $request->query('edit'));
        if ($request->boolean('create')) {
            $editing = 'new';
        }

        $editingItem = null;
        if ($editing === 'new') {
            $editingItem = new $model;
            $editingItem->is_active = true;
            $editingItem->sort_order = 0;
            if ($model === ExperienceLevel::class) {
                $editingItem->min_years = 0;
            }
        } elseif ($editing !== null && $editing !== '') {
            $editingItem = $model::query()->findOrFail($editing);
        }

        return view('admin.lookups.index', [
            'type' => $type,
            'types' => self::OPTIONS,
            'config' => self::OPTIONS[$type],
            'items' => $items,
            'industries' => Industry::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'editing' => $editing,
            'editingItem' => $editingItem,
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $model = $this->model($type);
        $data = $request->validate($this->rules($type));
        $data['slug'] = $this->uniqueSlug($model, $data['name'], $data['slug'] ?? null);

        $model::create($data);

        return redirect()->route('admin.lookups.index', ['type' => $type])->with('status', 'Lookup entry created.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $model = $this->model($type);
        /** @var Model $item */
        $item = $model::query()->findOrFail($id);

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

        return redirect()->route('admin.lookups.index', ['type' => $type])->with('status', 'Lookup entry updated.');
    }

    public function toggle(Request $request, string $type, int $id): RedirectResponse
    {
        abort_unless(self::OPTIONS[$type]['has_active'] ?? false, 404);

        $model = $this->model($type);
        /** @var Model $item */
        $item = $model::query()->findOrFail($id);

        $request->validate(['is_active' => ['required', 'boolean']]);

        $item->update(['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.lookups.index', ['type' => $type])
            ->with('status', $request->boolean('is_active') ? 'Lookup entry activated.' : 'Lookup entry deactivated.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $model = $this->model($type);
        $model::query()->findOrFail($id)->delete();

        return redirect()->route('admin.lookups.index', ['type' => $type])->with('status', 'Lookup entry deleted.');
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
