<?php

namespace App\Services;

class DocumentCalculator
{
    /**
     * Calculate line items and document totals using exact decimal arithmetic (bcmath).
     *
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     subtotal: string,
     *     discount_amount: string,
     *     net_total: string,
     *     tax_total: string,
     *     total: string
     * }
     */
    public static function calculate(array $rawItems, string|float|int $documentDiscountPercent = 0): array
    {
        $docDiscountRate = self::round2((string) $documentDiscountPercent);
        $preparedLines = [];
        $afterLineDiscountSum = '0.00';
        $rawSubtotalSum = '0.00';

        foreach ($rawItems as $index => $item) {
            $qty = self::format((string) ($item['quantity'] ?? 1), 2);
            $unitPrice = self::format((string) ($item['unit_price'] ?? 0), 2);
            $lineDiscPct = self::format((string) ($item['discount_percent'] ?? 0), 2);
            $taxRate = self::format((string) ($item['tax_rate'] ?? 18), 2);

            $lineSubtotal = self::round2(bcmul($qty, $unitPrice, 6));
            $lineDiscAmount = self::round2(bcdiv(bcmul($lineSubtotal, $lineDiscPct, 6), '100', 6));
            $afterLineDisc = bcsub($lineSubtotal, $lineDiscAmount, 2);

            $rawSubtotalSum = bcadd($rawSubtotalSum, $afterLineDisc, 2);
            $afterLineDiscountSum = bcadd($afterLineDiscountSum, $afterLineDisc, 2);

            $preparedLines[] = [
                'index' => $index,
                'product_service_id' => $item['product_service_id'] ?? null,
                'item_code' => $item['item_code'] ?? null,
                'name' => $item['name'],
                'description' => $item['description'] ?? null,
                'unit' => $item['unit'] ?? 'njësi',
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'discount_percent' => $lineDiscPct,
                'tax_rate' => $taxRate,
                'line_subtotal' => $lineSubtotal,
                'base_after_line_discount' => $afterLineDisc,
                'line_only_discount' => $lineDiscAmount,
                'sort_order' => $index,
            ];
        }

        // Distribute document-level discount proportionally across lines;
        // assign any rounding remainder to the last valid (positive-base) line.
        $targetDocDiscount = bccomp($docDiscountRate, '0.00', 2) > 0 && bccomp($afterLineDiscountSum, '0.00', 2) > 0
            ? self::round2(bcdiv(bcmul($afterLineDiscountSum, $docDiscountRate, 6), '100', 6))
            : '0.00';

        $distributedDocDiscount = '0.00';
        $lastPositiveIdx = null;
        foreach ($preparedLines as $idx => $line) {
            if (bccomp($line['base_after_line_discount'], '0.00', 2) > 0) {
                $lastPositiveIdx = $idx;
            }
        }

        $finalItems = [];
        $netTotal = '0.00';
        $taxTotal = '0.00';

        foreach ($preparedLines as $idx => $line) {
            $docShare = '0.00';
            if (bccomp($targetDocDiscount, '0.00', 2) > 0 && bccomp($afterLineDiscountSum, '0.00', 2) > 0) {
                if ($idx === $lastPositiveIdx) {
                    $docShare = bcsub($targetDocDiscount, $distributedDocDiscount, 2);
                } else {
                    $ratio = bcdiv($line['base_after_line_discount'], $afterLineDiscountSum, 10);
                    $docShare = self::round2(bcmul($targetDocDiscount, $ratio, 6));
                    $distributedDocDiscount = bcadd($distributedDocDiscount, $docShare, 2);
                }
            }

            $lineNet = bcsub($line['base_after_line_discount'], $docShare, 2);
            $lineTax = self::round2(bcdiv(bcmul($lineNet, $line['tax_rate'], 6), '100', 6));
            $lineTotal = bcadd($lineNet, $lineTax, 2);
            $totalLineDiscount = bcadd($line['line_only_discount'], $docShare, 2);

            $netTotal = bcadd($netTotal, $lineNet, 2);
            $taxTotal = bcadd($taxTotal, $lineTax, 2);

            $finalItems[] = [
                'product_service_id' => $line['product_service_id'],
                'item_code' => $line['item_code'],
                'name' => $line['name'],
                'description' => $line['description'],
                'unit' => $line['unit'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'discount_percent' => $line['discount_percent'],
                'tax_rate' => $line['tax_rate'],
                'line_subtotal' => $line['line_subtotal'],
                'line_discount' => $totalLineDiscount,
                'line_net' => $lineNet,
                'line_tax' => $lineTax,
                'line_total' => $lineTotal,
                'sort_order' => $line['sort_order'],
            ];
        }

        $total = bcadd($netTotal, $taxTotal, 2);

        return [
            'items' => $finalItems,
            'subtotal' => $rawSubtotalSum,
            'discount_amount' => $targetDocDiscount,
            'net_total' => $netTotal,
            'tax_total' => $taxTotal,
            'total' => $total,
        ];
    }

    private static function round2(string $value): string
    {
        $negative = str_starts_with(trim($value), '-');
        $abs = ltrim(trim($value), '+-');
        // Half-up rounding to 2 decimals using bcadd
        $rounded = bcadd($abs, '0.005', 2);

        return $negative && bccomp($rounded, '0.00', 2) !== 0 ? '-'.$rounded : $rounded;
    }

    private static function format(string $value, int $scale): string
    {
        return bcadd(trim($value), '0', $scale);
    }
}
