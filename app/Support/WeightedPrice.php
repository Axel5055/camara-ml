<?php

namespace App\Support;

/**
 * Weighted average price per kilo of a set of lots: the total value over the total kilos, so a lot with more kilos
 * pulls the average more than a small one.
 */
final class WeightedPrice
{
    private const SCALE = 6;

    /**
     * @param  list<array{price: string, kg: string, value: string, boxes: int}>  $lots  one per distinct price per kilo
     * @return array{kg: string, value: string, boxes: int, average: string, simple: string, difference: string, min: string, max: string, lots: list<array{price: string, kg: string, value: string, boxes: int, weight: string, contribution: string}>}|null null when there are no kilos
     */
    public static function summarize(array $lots): ?array
    {
        $lots = array_values(array_filter($lots, fn (array $lot): bool => Decimal::cmp($lot['kg'], '0') > 0));

        if ($lots === []) {
            return null;
        }

        usort($lots, fn (array $a, array $b): int => Decimal::cmp($a['price'], $b['price']));

        $kg = $value = $prices = '0';

        foreach ($lots as $lot) {
            $kg = Decimal::add($kg, $lot['kg'], self::SCALE);
            $value = Decimal::add($value, $lot['value'], self::SCALE);
            $prices = Decimal::add($prices, $lot['price'], self::SCALE);
        }

        $average = Decimal::share($value, '1', $kg, Decimal::MONEY_SCALE);
        $simple = Decimal::share($prices, '1', (string) count($lots), Decimal::MONEY_SCALE);

        return [
            'kg' => Decimal::add($kg, '0', Decimal::WEIGHT_SCALE),
            'value' => Decimal::share($value, '1', '1', Decimal::MONEY_SCALE),
            'boxes' => array_sum(array_column($lots, 'boxes')),
            'average' => $average,
            'simple' => $simple,
            'difference' => Decimal::sub($average, $simple, Decimal::MONEY_SCALE),
            'min' => Decimal::add($lots[0]['price'], '0', Decimal::MONEY_SCALE),
            'max' => Decimal::add($lots[count($lots) - 1]['price'], '0', Decimal::MONEY_SCALE),
            'lots' => array_map(fn (array $lot): array => [
                'price' => Decimal::add($lot['price'], '0', Decimal::MONEY_SCALE),
                'kg' => Decimal::add($lot['kg'], '0', Decimal::WEIGHT_SCALE),
                'value' => Decimal::share($lot['value'], '1', '1', Decimal::MONEY_SCALE),
                'boxes' => $lot['boxes'],
                'weight' => Decimal::share('100', $lot['kg'], $kg, 2),
                'contribution' => Decimal::share($lot['value'], '1', $kg, Decimal::MONEY_SCALE),
            ], $lots),
        ];
    }

    /**
     * The average that would result from adding $kg kilos bought at $price per kilo.
     */
    public static function withPurchase(string $currentValue, string $currentKg, string $kg, string $price): string
    {
        $value = Decimal::add($currentValue, Decimal::mul($kg, $price, self::SCALE), self::SCALE);

        return Decimal::share($value, '1', Decimal::add($currentKg, $kg, self::SCALE), Decimal::MONEY_SCALE);
    }
}
