<?php

namespace App\Livewire\Reports;

use App\Models\Category;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Precios por kilo')]
class PriceReport extends Component
{
    use WithPagination;

    private const PER_PAGE = 20;

    public ?int $productId = null;

    public ?int $categoryId = null;

    public ?int $historyProductId = null;

    /**
     * Livewire boot hook: runs on the first load and on every later request of the component.
     */
    public function bootPriceReport(): void
    {
        abort_unless(Gate::allows('view-price-report'), 403);
    }

    public function updatedProductId(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryId(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('productId', 'categoryId');
        $this->resetPage();
    }

    public function showHistory(int $productId): void
    {
        $this->historyProductId = Product::query()->findOrFail($productId)->id;
        Flux::modal('price-history')->show();
    }

    /**
     * Every box that carries a price: from entries, additions and adjustments, leaving out the ones of reversed entries.
     */
    private function pricedBoxes(): Builder
    {
        return DB::table('boxes')
            ->leftJoin('entry_items', 'entry_items.id', '=', 'boxes.entry_item_id')
            ->leftJoin('entries', 'entries.id', '=', 'entry_items.entry_id')
            ->where(fn (Builder $query) => $query->whereNull('entries.id')->orWhere('entries.status', 'confirmed'));
    }

    /**
     * Price changes of the given products, oldest first: one row each time the price per kilo differs from the one
     * before, with the day it first appeared and the change against the previous price.
     *
     * @param  array<int, int>  $productIds
     * @return Collection<int|string, list<array{price: numeric-string, since: string, previous: numeric-string|null, change: numeric-string|null}>>
     */
    private function historyOf(array $productIds): Collection
    {
        if ($productIds === []) {
            return collect();
        }

        $days = $this->pricedBoxes()
            ->whereIn('boxes.product_id', $productIds)
            ->groupBy('boxes.product_id', DB::raw('date(boxes.entered_at)'), 'boxes.price_per_kg_mxn')
            ->orderBy('boxes.product_id')->orderBy(DB::raw('date(boxes.entered_at)'))->orderBy(DB::raw('max(boxes.id)'))
            ->selectRaw('boxes.product_id, date(boxes.entered_at) as day, boxes.price_per_kg_mxn as price')
            ->get();

        return $days->groupBy('product_id')->map(function (Collection $rows): array {
            $changes = [];
            $previous = null;

            foreach ($rows as $row) {
                $price = number_format((float) $row->price, 2, '.', '');

                if ($price === $previous) {
                    continue;
                }

                $changes[] = [
                    'price' => $price,
                    'since' => (string) $row->day,
                    'previous' => $previous,
                    'change' => $previous === null ? null : bcsub($price, $previous, 2),
                ];
                $previous = $price;
            }

            return $changes;
        });
    }

    /**
     * Box weights each product has come in: every weight with the days it entered, how many boxes arrived and how
     * many are still available. Boxes with partial withdrawals stay under their original weight. Weights with stock
     * come first (the ones with more boxes before), then the past ones from the most recent.
     *
     * @param  array<int, int>  $productIds
     * @return Collection<int|string, list<array{weight: string, first: string, last: string, entered: int, in_stock: int, partial: int}>>
     */
    private function weightsOf(array $productIds): Collection
    {
        if ($productIds === []) {
            return collect();
        }

        $rows = $this->pricedBoxes()
            ->whereNull('boxes.voided_at')
            ->whereIn('boxes.product_id', $productIds)
            ->groupBy('boxes.product_id', 'boxes.initial_weight_kg')
            ->orderByRaw("sum(case when boxes.status = 'available' then 1 else 0 end) desc")
            ->orderByRaw('max(boxes.entered_at) desc')
            ->orderByRaw('max(boxes.id) desc')
            ->selectRaw("boxes.product_id, boxes.initial_weight_kg as weight, min(date(boxes.entered_at)) as first_day, max(date(boxes.entered_at)) as last_day, count(*) as entered, sum(case when boxes.status = 'available' then 1 else 0 end) as in_stock, sum(case when boxes.status = 'available' and boxes.current_weight_kg < boxes.initial_weight_kg then 1 else 0 end) as partial")
            ->get();

        return $rows->groupBy('product_id')->map(fn (Collection $weights): array => array_values($weights->map(fn (object $row): array => [
            'weight' => number_format((float) $row->weight, 3, '.', ''),
            'first' => (string) $row->first_day,
            'last' => (string) $row->last_day,
            'entered' => (int) $row->entered,
            'in_stock' => (int) $row->in_stock,
            'partial' => (int) $row->partial,
        ])->all()));
    }

    /**
     * Weighted average price per kilo of what is in stock now: every available box counts for its current weight,
     * so a lot with more kilos pulls the average more than a small one. Products without stock have no entry.
     *
     * @param  array<int, int>  $productIds
     * @return Collection<int, array{average: string, kg: string}>
     */
    private function weightedAveragesOf(array $productIds): Collection
    {
        if ($productIds === []) {
            return collect();
        }

        return $this->pricedBoxes()
            ->where('boxes.status', 'available')
            ->whereNull('boxes.voided_at')
            ->whereIn('boxes.product_id', $productIds)
            ->groupBy('boxes.product_id')
            ->havingRaw('sum(boxes.current_weight_kg) > 0')
            ->selectRaw('boxes.product_id, sum(boxes.current_weight_kg * boxes.price_per_kg_mxn) as total_value, sum(boxes.current_weight_kg) as total_kg')
            ->get()
            ->mapWithKeys(fn (object $row): array => [(int) $row->product_id => [
                'average' => number_format((float) bcdiv((string) $row->total_value, (string) $row->total_kg, 6), 2, '.', ''),
                'kg' => number_format((float) $row->total_kg, 3, '.', ''),
            ]]);
    }

    public function render(): View
    {
        $products = Product::query()
            ->with('category:id,name')
            ->when($this->productId, fn ($query, int $id) => $query->whereKey($id))
            ->when($this->categoryId, fn ($query, int $id) => $query->where('category_id', $id))
            ->orderBy('name')
            ->paginate(self::PER_PAGE, ['id', 'name', 'code', 'category_id', 'is_active']);

        $histories = $this->historyOf($products->pluck('id')->all());
        $weights = $this->weightsOf($products->pluck('id')->all());
        $averages = $this->weightedAveragesOf($products->pluck('id')->all());
        $products->getCollection()->each(function (Product $product) use ($histories, $weights, $averages): void {
            $product->setAttribute('weighted_average', $averages->get($product->id));
            $product->setAttribute('price_changes', collect($histories->get($product->id, [])));
            $product->setAttribute('box_weights', collect($weights->get($product->id, [])));
        });

        $history = $this->historyProductId === null ? null : collect($this->historyOf([$this->historyProductId])->get($this->historyProductId, []))->reverse()->values();

        return view('livewire.reports.price-report', [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'allProducts' => Product::query()->orderBy('name')->get(['id', 'name', 'code']),
            'historyProduct' => $this->historyProductId === null ? null : Product::query()->with('category:id,name')->find($this->historyProductId),
            'history' => $history,
            'weightHistory' => $this->historyProductId === null ? collect() : collect($this->weightsOf([$this->historyProductId])->get($this->historyProductId, [])),
            'hasFilters' => $this->productId !== null || $this->categoryId !== null,
        ]);
    }
}
