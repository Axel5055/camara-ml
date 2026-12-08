<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\HasReportFilters;
use App\Support\AbcClassification;
use App\Support\CsvExport;
use App\Support\Decimal;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Curva ABC')]
class AbcReport extends Component
{
    use HasReportFilters;

    private const MAX_DAYS = 366;

    /** amount | kg */
    public string $metric = 'amount';

    public ?int $destBranchId = null;

    /** The window starts on the last 90 days instead of the current month. */
    protected function defaultsToCurrentMonth(): bool
    {
        return false;
    }

    public function mount(): void
    {
        $this->resetPeriod();
    }

    private function resetPeriod(): void
    {
        $this->dateTo = now()->format('Y-m-d');
        $this->dateFrom = now()->subDays(89)->format('Y-m-d');
    }

    public function clearFilters(): void
    {
        $this->reset('metric', 'chamberId', 'categoryId', 'productId', 'destBranchId');
        $this->resetPeriod();
        $this->resetPage();
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function period(): array
    {
        $to = rescue(fn (): CarbonImmutable => CarbonImmutable::parse($this->dateTo)->startOfDay(), CarbonImmutable::today(), false);
        $from = rescue(fn (): CarbonImmutable => CarbonImmutable::parse($this->dateFrom)->startOfDay(), $to->subDays(89), false);

        if ($from->greaterThan($to)) {
            $from = $to;
        }

        if ($from->diffInDays($to) >= self::MAX_DAYS) {
            $from = $to->subDays(self::MAX_DAYS - 1);
        }

        return [$from, $to];
    }

    /**
     * What left the chambers in the period. Exits to another chamber are transfers, not consumption, and reversed
     * exits do not count.
     */
    private function exitsQuery(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        $query = DB::table('exit_items')
            ->join('exits', 'exits.id', '=', 'exit_items.exit_id')
            ->join('boxes', 'boxes.id', '=', 'exit_items.box_id')
            ->join('products', 'products.id', '=', 'boxes.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->where('exits.status', 'confirmed')
            ->where('exit_items.is_active', true)
            ->whereNull('exits.dest_chamber_id')
            ->where('exits.occurred_at', '>=', $from->format('Y-m-d').' 00:00:00')
            ->where('exits.occurred_at', '<=', $to->format('Y-m-d').' 23:59:59')
            ->when($this->chamberId, fn (Builder $query, int $id) => $query->where('exits.origin_chamber_id', $id))
            ->when($this->destBranchId, fn (Builder $query, int $id) => $query->where('exits.dest_branch_id', $id))
            ->when($this->categoryId, fn (Builder $query, int $id) => $query->where('products.category_id', $id))
            ->when($this->productId, fn (Builder $query, int $id) => $query->where('products.id', $id));

        $this->limitToVisibleChambers($query, ['exits.origin_chamber_id']);

        return $query;
    }

    private function stockQuery(): Builder
    {
        $query = DB::table('boxes')
            ->join('products', 'products.id', '=', 'boxes.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->where('boxes.status', 'available')
            ->whereNull('boxes.voided_at')
            ->when($this->chamberId, fn (Builder $query, int $id) => $query->where('boxes.current_chamber_id', $id))
            ->when($this->categoryId, fn (Builder $query, int $id) => $query->where('products.category_id', $id))
            ->when($this->productId, fn (Builder $query, int $id) => $query->where('products.id', $id));

        $this->limitToVisibleChambers($query, ['boxes.current_chamber_id']);

        return $query;
    }

    /**
     * Weighted average price per kilo: the total value over the total kilos, so heavier lots weigh more. Null when
     * there are no kilos.
     */
    private function weightedAverage(string $value, string $kg): ?string
    {
        if (Decimal::cmp($kg, '0', Decimal::WEIGHT_SCALE) <= 0) {
            return null;
        }

        return number_format((float) bcdiv($value, $kg, 6), 2, '.', '');
    }

    /**
     * @return array{rows: list<array<string, mixed>>, days: int}
     */
    private function classified(): array
    {
        [$from, $to] = $this->period();
        $days = (int) $from->diffInDays($to) + 1;

        $out = $this->exitsQuery($from, $to)
            ->selectRaw('products.id as product_id, products.name, categories.name as category, count(*) as boxes, sum(exit_items.weight_out_kg) as kg, sum(exit_items.cost_out_mxn) as amount')
            ->groupBy('products.id', 'products.name', 'categories.name')
            ->get()->keyBy('product_id');

        $stock = $this->stockQuery()
            ->selectRaw('products.id as product_id, products.name, categories.name as category, count(*) as boxes, sum(boxes.current_weight_kg) as kg, sum(boxes.current_weight_kg * boxes.price_per_kg_mxn) as stock_value')
            ->groupBy('products.id', 'products.name', 'categories.name')
            ->get()->keyBy('product_id');

        $products = [];

        foreach ($out->keys()->merge($stock->keys())->unique() as $productId) {
            $moved = $out->get($productId);
            $held = $stock->get($productId);
            $source = $moved ?? $held;

            $products[] = [
                'product_id' => (int) $productId,
                'name' => (string) $source->name,
                'category' => (string) $source->category,
                'out_amount' => $moved ? (string) $moved->amount : '0.00',
                'out_kg' => $moved ? (string) $moved->kg : '0.000',
                'out_boxes' => $moved ? (int) $moved->boxes : 0,
                'stock_kg' => $held ? (string) $held->kg : '0.000',
                'stock_boxes' => $held ? (int) $held->boxes : 0,
            ];
        }

        $rows = array_map(fn (array $row): array => $row + [
            'out_avg_price' => $this->weightedAverage($row['out_amount'], $row['out_kg']),
            'stock_avg_price' => $this->weightedAverage((string) ($stock->get($row['product_id'])->stock_value ?? '0'), $row['stock_kg']),
        ], AbcClassification::classify($products, $this->metric === 'kg' ? 'kg' : 'amount', $days));

        return ['rows' => $rows, 'days' => $days];
    }

    public function export(): StreamedResponse
    {
        ['rows' => $rows] = $this->classified();

        return CsvExport::download(
            'curva-abc-'.now()->format('Ymd-His').'.csv',
            ['Clase', 'Producto', 'Categoría', 'Cajas salidas', 'Kg salidos', 'Importe (MXN)', 'Precio prom. ponderado salidas (MXN/kg)', '% del total', '% acumulado', 'Existencia (cajas)', 'Existencia (kg)', 'Precio prom. ponderado existencia (MXN/kg)', 'Días de cobertura'],
            $rows,
            fn (array $r): array => [$r['class'], $r['name'], $r['category'], $r['out_boxes'], $r['out_kg'], $r['out_amount'], $r['out_avg_price'], $r['share'], $r['cumulative'], $r['stock_boxes'], $r['stock_kg'], $r['stock_avg_price'], $r['coverage_days']],
        );
    }

    public function render(): View
    {
        ['rows' => $rows, 'days' => $days] = $this->classified();
        $key = $this->metric === 'kg' ? 'out_kg' : 'out_amount';
        $classes = [];

        foreach (['A', 'B', 'C', 'D'] as $class) {
            $members = array_filter($rows, fn (array $row): bool => $row['class'] === $class);
            $classes[$class] = [
                'products' => count($members),
                'share' => $class === 'D' ? '0.00' : array_reduce($members, fn (string $sum, array $row): string => bcadd($sum, $row['share'], 2), '0.00'),
                'stock_kg' => array_reduce($members, fn (string $sum, array $row): string => bcadd($sum, $row['stock_kg'], 3), '0.000'),
            ];
        }

        return view('livewire.reports.abc-report', [
            'rows' => $rows,
            'classes' => $classes,
            'days' => $days,
            'isAmount' => $key === 'out_amount',
            'chartRows' => array_values(array_filter($rows, fn (array $row): bool => $row['class'] !== 'D')),
            'hasFilters' => $this->metric !== 'amount' || $this->chamberId || $this->categoryId || $this->productId || $this->destBranchId
                || $this->dateFrom !== now()->subDays(89)->format('Y-m-d') || $this->dateTo !== now()->format('Y-m-d'),
            ...$this->filterOptions(),
        ]);
    }
}
