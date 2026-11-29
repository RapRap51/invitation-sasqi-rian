<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Pencarian teks yang aman dan tidak membedakan huruf besar/kecil.
 * - "bUdI   sAnToSo" menemukan "Budi Santoso" (spasi berlebih dirapikan)
 * - % dan _ dicari sebagai huruf biasa, bukan wildcard
 */
class Search
{
    public static function normalize(?string $term): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $term));
    }

    public static function apply(Builder $query, array $columns, ?string $term): Builder
    {
        $term = self::normalize($term);
        if ($term === '') {
            return $query;
        }

        $pattern = '%' . strtr(mb_strtolower($term), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';

        return $query->where(function (Builder $q) use ($columns, $pattern) {
            foreach ($columns as $column) {
                $q->orWhereRaw('LOWER(' . $q->getQuery()->getGrammar()->wrap($column) . ") LIKE ? ESCAPE '!'", [$pattern]);
            }
        });
    }
}
