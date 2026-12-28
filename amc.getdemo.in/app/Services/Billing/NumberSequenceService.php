<?php

namespace App\Services\Billing;

use App\Models\NumberSequence;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Gap-free, concurrency-safe document numbers, e.g. AI/SAAS/2026-27/00001.
 * Must be called inside a database transaction.
 */
class NumberSequenceService
{
    public function next(?int $companyId, string $key, string $prefix, ?string $financialYear, int $padding = 5, string $separator = '/'): string
    {
        $row = NumberSequence::where('company_id', $companyId)->where('sequence_key', $key)
            ->where('financial_year', $financialYear)->lockForUpdate()->first();

        if (! $row) {
            $row = new NumberSequence(['company_id' => $companyId, 'sequence_key' => $key, 'prefix' => $prefix,
                'financial_year' => $financialYear, 'next_number' => 1, 'padding' => $padding]);
            $row->save();
            $row = NumberSequence::whereKey($row->id)->lockForUpdate()->first();
        }

        $number = (int) $row->next_number;
        $row->forceFill(['next_number' => $number + 1])->save();

        return implode($separator, array_filter([$row->prefix, $financialYear])).$separator.str_pad((string) $number, (int) $row->padding, '0', STR_PAD_LEFT);
    }

    /** Indian financial year (April–March), e.g. "2026-27". */
    public static function financialYear(CarbonInterface $date): string
    {
        $start = $date->month >= 4 ? $date->year : $date->year - 1;

        return $start.'-'.substr((string) ($start + 1), -2);
    }

    public function inTransaction(callable $fn): mixed
    {
        return DB::transaction($fn);
    }
}
