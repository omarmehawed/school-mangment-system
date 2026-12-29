<?php

declare(strict_types=1);

namespace App\Modules\Finance\Core;

use Illuminate\Support\Facades\DB;

/**
 * F-7: Concurrency-safe sequential document numbering backed by document_sequences
 * using InnoDB SELECT ... FOR UPDATE (replaces racy max('id') + 1).
 */
final class DocumentNumberService
{
    public function next(string $prefix, int $padLength = 5): string
    {
        $key = strtoupper(trim($prefix));

        $seq = DB::transaction(static function () use ($key): int {
            $row = DB::table('document_sequences')
                ->where('sequence_key', $key)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                DB::table('document_sequences')->insertOrIgnore([
                    'sequence_key' => $key,
                    'next_value' => 1,
                    'updated_at' => now(),
                ]);

                $row = DB::table('document_sequences')
                    ->where('sequence_key', $key)
                    ->lockForUpdate()
                    ->first();
            }

            $current = $row !== null ? (int) $row->next_value : 1;

            DB::table('document_sequences')
                ->where('sequence_key', $key)
                ->update([
                    'next_value' => $current + 1,
                    'updated_at' => now(),
                ]);

            return $current;
        });

        return sprintf('%s-%s-%s', $key, now()->format('Y'), str_pad((string) $seq, $padLength, '0', STR_PAD_LEFT));
    }
}
