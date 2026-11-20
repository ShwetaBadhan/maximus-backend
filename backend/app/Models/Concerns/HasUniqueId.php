<?php

namespace App\Models\Concerns;

use App\Services\UniqueIdService;
use Illuminate\Database\Eloquent\Model;

trait HasUniqueId
{
    protected static function bootHasUniqueId(): void
    {
        static::creating(function (Model $model): void {
            $column = $model->getUniqueIdColumn();

            if (blank($model->{$column})) {
                $model->{$column} = app(UniqueIdService::class)->next($model->getUniqueIdEntity());
            }
        });

        static::updating(function (Model $model): void {
            $column = $model->getUniqueIdColumn();

            if ($model->isDirty($column)) {
                $model->{$column} = $model->getOriginal($column);
            }
        });
    }

    public function getUniqueIdColumn(): string
    {
        return $this->uniqueIdColumn ?? 'public_id';
    }

    public function getUniqueIdEntity(): string
    {
        return $this->uniqueIdEntity ?? $this->getTable();
    }
}
