<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\HasReportFilters;
use App\Support\CsvExport;
use App\Support\Decimal;
use App\Support\WeightedPrice;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Precio promedio ponderado')]
class WeightedPriceReport extends Component
{
    use HasReportFilters;

    private const SORTABLE = ['name', 'kg', 'value', 'average', 'difference'];

    private const PER_PAGE_OPTIONS = [10, 25, 50];

    public int $perPage = 10;

    /** stock | exits */
    public string $source = 'stock';

    public string $sortBy = 'value';

    public string $sortDirection = 'desc';

    public ?int $selectedProductId = null;

    public string $simKg = '';

    public string $simPrice = '';

    /** The period only applies to exits and starts on the last 90 days. */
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

    /** Any filter goes back to the first page; typing in the simulator keeps the current one. */
    public function updated(string $property): void
    {
        if (in_array($property, ['simKg', 'simPrice'], true)) {
            return;
        }

        if ($property === 'categoryId') {
            $this->productId = null;
        }

        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('source', 'chamberId', 'categoryId', 'productId', 'simKg', 'simPrice');
        $this->resetPeriod();
        $this->resetPage();
    }

    public function sort(string $column): void
    {
        if (! in_array($column, self::SORTABLE, true)) {
            return;
        }

        $this->sortDirection = $this->sortBy === $column
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : ($column === 'name' ? 'asc' : 'desc');
        $this->sortBy = $column;
        $this->resetPage();
    }

    public function select(int $productId): void
    {
        $this->selectedProductId = $productId;
        $this->reset('simKg', 'simPrice');
        Flux::modal('weighted-detail')->show();
    }

    /**
     * Available boxes, each one counting for the kilos it still holds.
     */
    private function stockQuery(): Builder
    {
        $query = DB::table('boxes')
            ->join('products', 'products.id', '=', 'boxes.product_id')
            ->where('boxes.status', 'available')
            ->whereNull('boxes.voided_at')
            ->when($this->chamberId, fn (Builder $query, int $id) => $query->where('boxes.current_chamber_id', $id))
            ->selectRaw('sum(boxes.current_weight_kg) as kg, sum(boxes.current_weight_kg * boxes.price_per_kg_mxn) as value');

        $this->limitToVisibleChambers($query, ['boxes.current_chamber_id']);

        return $query;
    }

    /**
     * What left the chambers in the period, without transfers between chambers nor reversed exits.
     */
    private function exitsQuery(): Builder
    {
        $to = rescue(fn (): CarbonImmutable => CarbonImmutable::parse($this->dateTo), CarbonImmutable::today(), false);
        $from = rescue(fn (): CarbonImmutable => CarbonImmutable::parse($this->dateFrom), $to->subDays(89), false);

        $query = DB::table('exit_items')
            ->join('exits', 'exits.id', '=', 'exit_items.exit_id')
            ->join('boxes', 'boxes.id', '=', 'exit_items.box_id')
            ->join('products', 'products.id', '=', 'boxes.product_id')
            ->where('exits.status', 'confirmed')
            ->where('exit_items.is_active', true)
            ->whereNull('exits.dest_chamber_id')
            ->where('exits.occurred_at', '>=', $from->format('Y-m-d').' 00:00:00')
            ->where('exits.occurred_at', '<=', $to->format('Y-m-d').' 23:59:59')
            ->when($this->chamberId, fn (Builder $query, int $id) => $query->where('exits.origin_chamber_id', $id))
            ->selectRaw('sum(exit_items.weight_out_kg) as kg, sum(exit_items.cost_out_mxn) as value');

        $this->limitToVisibleChambers($query, ['exits.origin_chamber_id']);

        return $query;
    }

    /**
     * One row per product, with its lots grouped by price per kilo.
     *
     * @return list<array<string, mixed>>
     */
    private function rows(): array
    {
        $lots = ($this->source === 'exits' ? $this->exitsQuery() : $this->stockQuery())
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->when($this->categoryId, fn (Builder $query, int $id) => $query->where('products.category_id', $id))
            ->when($this->productId, fn (Builder $query, int $id) => $query->where('products.id', $id))
            ->selectRaw('products.id as product_id, products.name, categories.name as category, boxes.price_per_kg_mxn as price, count(*) as boxes')
            ->groupBy('products.id', 'products.name', 'categories.name', 'boxes.price_per_kg_mxn')
            ->get();

        $rows = [];

        foreach ($lots->groupBy('product_id') as $productId => $group) {
            $summary = WeightedPrice::summarize(array_values($group->map(fn (object $lot): array => [
                'price' => (string) $lot->price,
                'kg' => (string) $lot->kg,
                'value' => (string) $lot->value,
                'boxes' => (int) $lot->boxes,
            ])->all()));

            if ($summary !== null) {
                $first = $group->first();
                $rows[] = ['product_id' => (int) $productId, 'name' => (string) $first->name, 'category' => (string) $first->category] + $summary;
            }
        }

        $direction = $this->sortDirection === 'asc' ? 1 : -1;
        $column = in_array($this->sortBy, self::SORTABLE, true) ? $this->sortBy : 'value';

        usort($rows, fn (array $a, array $b): int => $direction * ($column === 'name'
            ? strcmp($a['name'], $b['name'])
            : Decimal::cmp($a[$column], $b[$column])) ?: strcmp($a['name'], $b['name']));

        return $rows;
    }

    /**
     * The new average of the selected product if the typed purchase were added; null until both numbers are valid.
     *
     * @param  array<string, mixed>|null  $product
     * @return array{average: string, change: string}|null
     */
    private function simulation(?array $product): ?array
    {
        $kg = trim($this->simKg);
        $price = trim($this->simPrice);

        // A purchase changes what is in stock, not what already left.
        if ($this->source !== 'stock' || $product === null || ! preg_match('/^\d{1,7}(\.\d{1,3})?$/', $kg) || ! preg_match('/^\d{1,7}(\.\d{1,2})?$/', $price) || Decimal::cmp($kg, '0') <= 0) {
            return null;
        }

        $average = WeightedPrice::withPurchase($product['value'], $product['kg'], $kg, $price);

        return ['average' => $average, 'change' => Decimal::sub($average, $product['average'], Decimal::MONEY_SCALE)];
    }

    /**
     * The current page of the table. A page past the end (after filtering) falls back to the last one.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginated(array $rows): LengthAwarePaginator
    {
        $perPage = in_array($this->perPage, self::PER_PAGE_OPTIONS, true) ? $this->perPage : self::PER_PAGE_OPTIONS[0];
        $page = max(1, min((int) $this->getPage(), (int) ceil(count($rows) / $perPage)));

        if ($page !== (int) $this->getPage()) {
            $this->setPage($page);
        }

        return new LengthAwarePaginator(array_slice($rows, ($page - 1) * $perPage, $perPage), count($rows), $perPage, $page);
    }

    public function export(): StreamedResponse
    {
        $lines = [];

        foreach ($this->rows() as $row) {
            foreach ($row['lots'] as $lot) {
                $lines[] = [$row['name'], $row['category'], $lot['price'], $lot['boxes'], $lot['kg'], $lot['value'], $lot['weight'], $row['average'], $row['simple']];
            }
        }

        return CsvExport::download(
            'promedio-ponderado-'.now()->format('Ymd-His').'.csv',
            ['Producto', 'Categoría', 'Precio del lote (MXN/kg)', 'Cajas', 'Kg', 'Importe (MXN)', '% de los kg', 'Promedio ponderado (MXN/kg)', 'Promedio simple (MXN/kg)'],
            $lines,
            fn (array $line): array => array_values($line),
        );
    }

    public function render(): View
    {
        $rows = $this->rows();
        $selected = collect($rows)->firstWhere('product_id', $this->selectedProductId) ?? ($rows[0] ?? null);
        $kg = $value = '0';

        foreach ($rows as $row) {
            $kg = Decimal::add($kg, $row['kg'], Decimal::WEIGHT_SCALE);
            $value = Decimal::add($value, $row['value'], Decimal::MONEY_SCALE);
        }

        return view('livewire.reports.weighted-price-report', [
            'rows' => $rows,
            'pageRows' => $this->paginated($rows),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'selected' => $selected,
            'simulation' => $this->simulation($selected),
            'totals' => [
                'kg' => $kg,
                'value' => $value,
                'average' => $rows === [] ? null : Decimal::share($value, '1', $kg, Decimal::MONEY_SCALE),
            ],
            'hasFilters' => $this->source !== 'stock' || $this->chamberId || $this->categoryId || $this->productId
                || $this->dateFrom !== now()->subDays(89)->format('Y-m-d') || $this->dateTo !== now()->format('Y-m-d'),
            ...$this->filterOptions(),
        ]);
    }
}
