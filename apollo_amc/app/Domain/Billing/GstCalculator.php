<?php

namespace App\Domain\Billing;

use InvalidArgumentException;

/**
 * GST maths on integer paise (no floats, no bcmath dependency).
 *
 * Apollo SaaS prices are GST-inclusive: tax is extracted, never added on top.
 *   taxable = round_half_up(inclusive / (1 + rate))
 *   gst     = inclusive - taxable
 * Intra-state supplies split GST into CGST (rounded half) + SGST (remainder);
 * inter-state supplies charge IGST.
 *
 * Rates are passed in basis points (18% = 1800) so 0.25% / 2.5% etc. are exact.
 */
final class GstCalculator
{
    /** @return array{inclusive:int,taxable:int,gst:int,cgst:int,sgst:int,igst:int,rate_bp:int} */
    public static function fromInclusive(int $inclusivePaise, int $rateBp, bool $intraState): array
    {
        self::guard($inclusivePaise, $rateBp);
        $taxable = self::divRoundHalfUp($inclusivePaise * 10000, 10000 + $rateBp);
        $gst = $inclusivePaise - $taxable;

        return self::split($taxable, $gst, $rateBp, $intraState);
    }

    /** For companies' own GST-exclusive quotations (Phase 5). */
    public static function fromExclusive(int $taxablePaise, int $rateBp, bool $intraState): array
    {
        self::guard($taxablePaise, $rateBp);
        $gst = self::divRoundHalfUp($taxablePaise * $rateBp, 10000);

        return self::split($taxablePaise, $gst, $rateBp, $intraState);
    }

    /** "799.00" | "799" | 799 -> 79900 (no float parsing). */
    public static function toPaise(string|int $amount): int
    {
        if (is_int($amount)) {
            return $amount * 100;
        }
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', trim($amount), $m)) {
            throw new InvalidArgumentException("Invalid money amount: {$amount}");
        }

        return ((int) $m[1]) * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    public static function format(int $paise): string
    {
        $sign = $paise < 0 ? '-' : '';
        $paise = abs($paise);

        return $sign.intdiv($paise, 100).'.'.str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);
    }

    private static function split(int $taxable, int $gst, int $rateBp, bool $intraState): array
    {
        $cgst = $intraState ? self::divRoundHalfUp($gst, 2) : 0;
        $sgst = $intraState ? $gst - $cgst : 0;

        return [
            'inclusive' => $taxable + $gst,
            'taxable' => $taxable,
            'gst' => $gst,
            'cgst' => $cgst,
            'sgst' => $sgst,
            'igst' => $intraState ? 0 : $gst,
            'rate_bp' => $rateBp,
        ];
    }

    private static function divRoundHalfUp(int $numerator, int $denominator): int
    {
        return intdiv(2 * $numerator + $denominator, 2 * $denominator);
    }

    private static function guard(int $amount, int $rateBp): void
    {
        if ($amount < 0) {
            throw new InvalidArgumentException('Amount must not be negative.');
        }
        if ($rateBp < 0 || $rateBp > 10000) {
            throw new InvalidArgumentException('Tax rate must be between 0% and 100%.');
        }
    }
}
