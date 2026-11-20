<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UniqueIdService
{
    private const PREFIXES = [
        'company' => 'COMP-',
        'job' => 'JOB-',
        'candidate' => 'CAN-',
        'application' => 'APP-',
        'interview' => 'INTV-',
    ];

    public function next(string $entity): string
    {
        if (! isset(self::PREFIXES[$entity])) {
            throw new InvalidArgumentException("Unknown ID sequence [{$entity}].");
        }

        return DB::transaction(function () use ($entity) {
            DB::table('id_sequences')->insertOrIgnore([
                'entity' => $entity,
                'last_value' => 0,
            ]);

            $sequence = DB::table('id_sequences')
                ->where('entity', $entity)
                ->lockForUpdate()
                ->first();

            $value = (int) $sequence->last_value + 1;

            DB::table('id_sequences')
                ->where('entity', $entity)
                ->update(['last_value' => $value]);

            return self::PREFIXES[$entity].str_pad((string) $value, 6, '0', STR_PAD_LEFT);
        });
    }

    public function prefix(string $entity): string
    {
        return self::PREFIXES[$entity] ?? '';
    }
}
