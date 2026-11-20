<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Models\Company;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CompanyService
{
    private const FIELDS = [
        'name',
        'website',
        'email',
        'contact_number',
        'address',
        'short_introduction',
        'status',
    ];

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Company::query()
            ->with('industries')
            ->withCount(['jobs']);

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('company_id', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhereHas('industries', fn ($industry) => $industry->where('name', 'like', $search));
            });
        }

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['industry_id'])) {
            $query->whereHas('industries', fn ($industry) => $industry->whereKey($filters['industry_id']));
        } elseif (! empty($filters['industry_ids']) && is_array($filters['industry_ids'])) {
            $query->whereHas('industries', fn ($industry) => $industry->whereIn('industries.id', $filters['industry_ids']));
        } elseif (! empty($filters['industry'])) {
            $query->whereHas('industries', fn ($industry) => $industry->where('name', 'like', '%'.$filters['industry'].'%'));
        }

        $sort = $filters['sort'] ?? 'latest';
        $direction = strtolower($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        match ($sort) {
            'name' => $query->orderBy('name', $direction),
            'jobs' => $query->orderBy('jobs_count', $direction),
            default => $query->orderBy('created_at', $direction),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    public function create(array $data, ?UploadedFile $logo = null): Company
    {
        return DB::transaction(function () use ($data, $logo) {
            $company = Company::query()->create($this->attributes($data));
            $this->syncIndustries($company, $data);

            if ($logo) {
                $company->logo_path = $this->storeLogo($company, $logo);
                $company->save();
            }

            return $company->load('industries');
        });
    }

    public function update(Company $company, array $data, ?UploadedFile $logo = null): Company
    {
        return DB::transaction(function () use ($company, $data, $logo) {
            $company->update($this->attributes($data));
            $this->syncIndustries($company, $data);

            if ($logo) {
                $this->deleteLogo($company);
                $company->logo_path = $this->storeLogo($company, $logo);
                $company->save();
            }

            return $company->refresh()->load('industries');
        });
    }

    public function delete(Company $company): void
    {
        if ($company->jobs()->exists()) {
            throw ValidationException::withMessages([
                'company' => ['This company cannot be deleted because jobs are still assigned to it.'],
            ]);
        }

        DB::transaction(function () use ($company) {
            $this->deleteLogo($company);
            $company->delete();
        });
    }

    /**
     * @return array<int, array{id: int, company_id: string, name: string, logo_url: string|null, industries: array<int, array{id: int, name: string, slug: string}>}>
     */
    public function options(bool $activeOnly = true): array
    {
        $query = Company::query()
            ->select(['id', 'company_id', 'name', 'logo_path'])
            ->with('industries:id,name,slug');

        if ($activeOnly) {
            $query->where('status', CompanyStatus::Active->value);
        }

        return $query->orderBy('name')->get()->map(fn (Company $company) => [
            'id' => $company->id,
            'company_id' => $company->company_id,
            'name' => $company->name,
            'logo_url' => $company->logoUrl(),
            'industries' => $company->industries->map(fn ($industry) => [
                'id' => $industry->id,
                'name' => $industry->name,
                'slug' => $industry->slug,
            ])->all(),
        ])->all();
    }

    public function storeLogo(Company $company, UploadedFile $logo): string
    {
        return $logo->store('companies/'.$company->id, 'public');
    }

    private function deleteLogo(Company $company): void
    {
        if (filled($company->logo_path) && Storage::disk('public')->exists($company->logo_path)) {
            Storage::disk('public')->delete($company->logo_path);
        }
    }

    private function attributes(array $data): array
    {
        $attributes = array_intersect_key($data, array_flip(self::FIELDS));
        $attributes['status'] ??= CompanyStatus::Active->value;

        return $attributes;
    }

    private function syncIndustries(Company $company, array $data): void
    {
        $industryIds = $this->industryIds($data);

        if ($industryIds === null) {
            return;
        }

        $company->industries()->sync($industryIds);
    }

    /**
     * @return array<int, int>|null
     */
    private function industryIds(array $data): ?array
    {
        if (array_key_exists('industry_ids', $data) || filter_var($data['industry_ids_present'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return collect($data['industry_ids'] ?? [])
                ->filter(fn ($id) => filled($id))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        if (array_key_exists('industry_id', $data)) {
            return filled($data['industry_id']) ? [(int) $data['industry_id']] : [];
        }

        return null;
    }
}
