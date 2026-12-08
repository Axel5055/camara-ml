<?php

namespace App\Support;

/**
 * Pareto (ABC) classification of products by how much of them left the chambers.
 *
 * A: the products that add up to the first 80 % of the total; B: up to 95 %; C: the rest. Products with stock but
 * no movement in the period are D. A product stays in the class where its cumulative share starts, so the one that
 * crosses a cut belongs to the better class.
 */
final class AbcClassification
{
    public const CUT_A = '80';

    public const CUT_B = '95';

    /**
     * @param  list<array{product_id: int, name: string, category: string, out_amount: string, out_kg: string, out_boxes: int, stock_kg: string, stock_boxes: int}>  $products
     * @param  'amount'|'kg'  $metric
     * @return list<array{product_id: int, name: string, category: string, class: string, out_amount: string, out_kg: string, out_boxes: int, stock_kg: string, stock_boxes: int, share: string, cumulative: string, coverage_days: string|null}>
     */
    public static function classify(array $products, string $metric, int $periodDays): array
    {
        $key = $metric === 'kg' ? 'out_kg' : 'out_amount';
        $scale = $metric === 'kg' ? Decimal::WEIGHT_SCALE : Decimal::MONEY_SCALE;
        $moving = array_values(array_filter($products, fn (array $row): bool => Decimal::cmp($row[$key], '0', $scale) > 0));
        $idle = array_values(array_filter($products, fn (array $row): bool => Decimal::cmp($row[$key], '0', $scale) <= 0 && Decimal::cmp($row['stock_kg'], '0', Decimal::WEIGHT_SCALE) > 0));

        usort($moving, fn (array $a, array $b): int => Decimal::cmp($b[$key], $a[$key], $scale) ?: strcmp($a['name'], $b['name']));
        usort($idle, fn (array $a, array $b): int => Decimal::cmp($b['stock_kg'], $a['stock_kg'], Decimal::WEIGHT_SCALE) ?: strcmp($a['name'], $b['name']));

        $total = '0';

        foreach ($moving as $row) {
            $total = Decimal::add($total, $row[$key], $scale);
        }

        $result = [];
        $running = '0';

        foreach ($moving as $row) {
            $before = Decimal::share('100', $running, $total, 2);
            $running = Decimal::add($running, $row[$key], $scale);

            $result[] = [
                ...$row,
                'class' => match (true) {
                    Decimal::cmp($before, self::CUT_A, 2) < 0 => 'A',
                    Decimal::cmp($before, self::CUT_B, 2) < 0 => 'B',
                    default => 'C',
                },
                'share' => Decimal::share('100', $row[$key], $total, 2),
                'cumulative' => Decimal::share('100', $running, $total, 2),
                'coverage_days' => Decimal::cmp($row['out_kg'], '0', Decimal::WEIGHT_SCALE) > 0
                    ? Decimal::share($row['stock_kg'], (string) $periodDays, $row['out_kg'], 1)
                    : null,
            ];
        }

        foreach ($idle as $row) {
            $result[] = [...$row, 'class' => 'D', 'share' => '0.00', 'cumulative' => '100.00', 'coverage_days' => null];
        }

        return $result;
    }
}
