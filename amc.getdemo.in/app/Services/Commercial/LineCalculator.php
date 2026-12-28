<?php

namespace App\Services\Commercial;

use App\Domain\Billing\GstCalculator;
use App\Exceptions\ApiException;

/**
 * GST totals for quotation / invoice lines, in integer paise.
 * Each line: base = qty × rate − line discount; GST per line at its own rate.
 * Intra-state (company state = place of supply) → CGST + SGST, else IGST.
 * Exclusive mode adds GST on top; inclusive mode extracts it from the price.
 */
final class LineCalculator
{
    /**
     * @param  list<array{description:string, quantity?:mixed, rate:mixed, discount?:mixed, tax_rate?:mixed}>  $items
     * @return array{items: list<array<string,mixed>>, totals: array<string,string>}
     */
    public static function calculate(array $items, string $mode, bool $intraState, mixed $headerDiscount = 0): array
    {
        if ($items === []) {
            throw ApiException::validation(['items' => ['Add at least one line.']]);
        }
        $sum = ['subtotal' => 0, 'discount' => 0, 'taxable' => 0, 'cgst' => 0, 'sgst' => 0, 'igst' => 0, 'tax' => 0, 'total' => 0];
        $out = [];
        $headerPaise = self::paise($headerDiscount);
        $gross = [];
        foreach (array_values($items) as $i => $it) {
            $qtyH = self::paise($it['quantity'] ?? 1); // hundredths of a unit
            $rate = self::paise($it['rate']);
            $disc = self::paise($it['discount'] ?? 0);
            $lineGross = intdiv($qtyH * $rate + 50, 100);
            if ($qtyH <= 0) {
                throw ApiException::validation(["items.{$i}.quantity" => ['Quantity must be more than zero.']]);
            }
            if ($disc > $lineGross) {
                throw ApiException::validation(["items.{$i}.discount" => ['Discount cannot be more than the line amount.']]);
            }
            $gross[$i] = $lineGross - $disc;
        }
        $grossTotal = array_sum($gross);
        if ($headerPaise > $grossTotal) {
            throw ApiException::validation(['discount' => ['Discount cannot be more than the total.']]);
        }
        // Spread the overall discount across lines in proportion (last line takes the rounding).
        $alloc = [];
        $left = $headerPaise;
        $keys = array_keys($gross);
        foreach ($keys as $n => $i) {
            $alloc[$i] = $n === count($keys) - 1 ? $left : ($grossTotal > 0 ? intdiv($gross[$i] * $headerPaise, $grossTotal) : 0);
            $left -= $alloc[$i];
        }

        foreach (array_values($items) as $i => $it) {
            $bp = (int) round(((float) ($it['tax_rate'] ?? 18)) * 100);
            if ($bp < 0 || $bp > 2800) {
                throw ApiException::validation(["items.{$i}.tax_rate" => ['GST rate must be between 0 and 28%.']]);
            }
            $base = $gross[$i] - $alloc[$i];
            $g = $mode === 'inclusive' ? GstCalculator::fromInclusive($base, $bp, $intraState) : GstCalculator::fromExclusive($base, $bp, $intraState);
            $lineDisc = self::paise($it['discount'] ?? 0);
            $sum['subtotal'] += $gross[$i] + $lineDisc;
            $sum['discount'] += $lineDisc + $alloc[$i];
            foreach (['cgst', 'sgst', 'igst'] as $k) {
                $sum[$k] += $g[$k];
            }
            $sum['taxable'] += $g['taxable'];
            $sum['tax'] += $g['gst'];
            $sum['total'] += $g['inclusive'];
            $out[] = [
                'equipment_id' => $it['equipment_id'] ?? null, 'description' => trim((string) $it['description']), 'hsn_sac' => $it['hsn_sac'] ?? null,
                'quantity' => GstCalculator::format(self::paise($it['quantity'] ?? 1)), 'unit' => $it['unit'] ?? null,
                'rate' => GstCalculator::format(self::paise($it['rate'])), 'discount' => GstCalculator::format($lineDisc),
                'tax_rate' => number_format($bp / 100, 2, '.', ''), 'taxable_amount' => GstCalculator::format($g['taxable']),
                'tax_amount' => GstCalculator::format($g['gst']), 'total' => GstCalculator::format($g['inclusive']), 'sort_order' => $i + 1,
            ];
        }

        return ['items' => $out, 'totals' => array_map(fn ($v) => GstCalculator::format($v), $sum)];
    }

    /** Accepts 12, "12", "12.5", 12.5 → paise/hundredths. */
    public static function paise(mixed $v): int
    {
        if ($v === null || $v === '') {
            return 0;
        }
        if (is_float($v)) {
            $v = number_format($v, 2, '.', '');
        }
        $s = trim((string) $v);
        if (! preg_match('/^\d+(\.\d{1,2})?$/', $s)) {
            if (preg_match('/^\d+\.\d+$/', $s)) {
                $s = number_format((float) $s, 2, '.', '');
            } else {
                throw ApiException::validation(['amount' => ["\"{$s}\" is not a valid amount."]]);
            }
        }

        return GstCalculator::toPaise($s);
    }
}
