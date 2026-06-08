<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class SequentialDocumentNumber
{
    public static function next(Builder $query, string $column, string $prefix, string $date, int $padding): string
    {
        $padding = max(1, $padding);
        $pattern = '/^' . preg_quote($prefix, '/') . '-' . preg_quote($date, '/') . '-(\d+)$/';

        $lastNumber = (clone $query)
            ->where($column, 'like', $prefix . '-' . $date . '-%')
            ->pluck($column)
            ->reduce(function (int $max, ?string $documentNumber) use ($pattern): int {
                if (! is_string($documentNumber) || ! preg_match($pattern, $documentNumber, $matches)) {
                    return $max;
                }

                return max($max, (int) $matches[1]);
            }, 0);

        $nextNumber = $lastNumber + 1;

        do {
            $documentNumber = $prefix . '-' . $date . '-' . str_pad((string) $nextNumber, $padding, '0', STR_PAD_LEFT);
            $exists = (clone $query)->where($column, $documentNumber)->exists();
            $nextNumber++;
        } while ($exists);

        return $documentNumber;
    }
}
