@php
    $money = fn (string $amount): string => '$'.number_format((float) $amount, 2);
    $kilos = fn (string $kg): string => number_format((float) $kg, 3).' kg';
    $signed = fn (string $amount): string => ((float) $amount > 0 ? '+' : ((float) $amount < 0 ? '−' : '')).'$'.number_format(abs((float) $amount), 2);
    $tone = fn (string $amount): string => (float) $amount > 0 ? 'red' : ((float) $amount < 0 ? 'emerald' : 'zinc');
    $sourceName = $source === 'exits' ? 'salidas del periodo' : 'existencia actual';
    $topValue = max(1, ...array_map(fn (array $row): float => (float) $row['value'], $rows ?: [['value' => '1']]));
@endphp

<section class="w-full space-y-6">
    <x-page-header icon="scale" title="Precio promedio ponderado" description="Cuánto cuesta en realidad el kilo de cada producto.">
        <flux:button icon="arrow-down-tray" wire:click="export">Exportar CSV</flux:button>
    </x-page-header>

    {{-- Headline figures --}}
    <div class="grid gap-4 lg:grid-cols-4">
        <div class="relative overflow-hidden rounded-2xl bg-accent p-6 text-accent-foreground shadow-sm lg:col-span-2" data-test="weighted-total">
            <flux:icon.scale class="pointer-events-none absolute -bottom-6 -right-4 size-40 opacity-10" />
            <div class="text-xs font-semibold uppercase tracking-wider opacity-80">Promedio ponderado general · {{ $sourceName }}</div>
            <div class="mt-2 text-4xl font-bold tabular-nums sm:text-5xl">{{ $totals['average'] === null ? '—' : $money($totals['average']) }}<span class="ms-2 text-lg font-medium opacity-80">por kg</span></div>
            <div class="mt-2 text-sm opacity-80">{{ number_format(count($rows)) }} {{ count($rows) === 1 ? 'producto' : 'productos' }} considerados</div>
        </div>

        @foreach ([['cube', 'Kilos', $kilos($totals['kg'])], ['banknotes', 'Importe', $money($totals['value'])]] as [$icon, $label, $figure])
            <div class="flex flex-col justify-center rounded-2xl border border-zinc-200 bg-white p-6 shadow-xs dark:border-zinc-700 dark:bg-zinc-800">
                <div class="flex size-10 items-center justify-center rounded-xl bg-accent/10 text-accent-content">
                    <flux:icon :name="$icon" class="size-5" />
                </div>
                <div class="mt-3 text-xs font-semibold uppercase tracking-wider text-zinc-500">{{ $label }}</div>
                <div class="text-2xl font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $figure }}</div>
            </div>
        @endforeach
    </div>

    {{-- How it is calculated, folded by default --}}
    <div x-data="{ open: false }" class="rounded-2xl border border-accent/30 bg-accent/5 dark:border-zinc-700 dark:bg-zinc-800" data-test="weighted-definition">
        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="flex w-full items-center justify-between gap-3 px-5 py-3 text-start">
            <span class="flex items-center gap-2 text-sm font-medium text-zinc-900 dark:text-white">
                <flux:icon.information-circle class="size-5 text-accent-content" />
                ¿Cómo se calcula?
            </span>
            <flux:icon.chevron-down class="size-4 text-zinc-500 transition-transform" x-bind:class="open && 'rotate-180'" />
        </button>
        <div x-show="open" x-cloak class="space-y-3 px-5 pb-5">
            <div class="inline-block rounded-lg bg-white px-4 py-2 font-medium text-zinc-900 shadow-xs dark:bg-zinc-900 dark:text-white">Promedio ponderado = Σ (kilos × precio por kg) ÷ Σ kilos</div>
            <flux:text>Cada precio pesa según los kilos comprados a ese precio. Si compraste 90 kg a $100 y 10 kg a $200, el promedio simple da $150, pero el ponderado da $110, que es lo que de verdad costó cada kilo.</flux:text>
        </div>
    </div>

    {{-- Table with its own toolbar --}}
    <div class="rounded-2xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-700 dark:bg-zinc-800">
        <div class="space-y-4 border-b border-zinc-200 p-4 dark:border-zinc-700">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex flex-wrap rounded-lg border border-zinc-200 bg-white p-1 shadow-xs dark:border-zinc-700 dark:bg-zinc-800" data-test="weighted-source">
                    <flux:button size="sm" :variant="$source === 'stock' ? 'primary' : 'ghost'" icon="archive-box" wire:click="$set('source', 'stock')" data-test="weighted-source-stock">Existencia actual</flux:button>
                    <flux:button size="sm" :variant="$source === 'exits' ? 'primary' : 'ghost'" icon="arrow-up-tray" wire:click="$set('source', 'exits')" data-test="weighted-source-exits">Salidas del periodo</flux:button>
                </div>

                @if ($hasFilters)
                    <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">Limpiar filtros</flux:button>
                @endif
            </div>

            @include('livewire.reports.filters', [
                'show' => $source === 'exits' ? ['dates', 'chamber', 'category', 'product'] : ['chamber', 'category', 'product'],
                'gridClass' => $source === 'exits' ? 'sm:grid-cols-2 xl:grid-cols-5' : 'sm:grid-cols-3',
            ])
        </div>

        <div class="px-4" data-test="weighted-table">
            <flux:table container:class="overflow-x-auto">
                <flux:table.columns>
                    <flux:table.column sortable :sorted="$sortBy === 'name'" :direction="$sortDirection" wire:click="sort('name')">Producto</flux:table.column>
                    <flux:table.column align="end" sortable :sorted="$sortBy === 'kg'" :direction="$sortDirection" wire:click="sort('kg')">Kilos</flux:table.column>
                    <flux:table.column align="end" sortable :sorted="$sortBy === 'value'" :direction="$sortDirection" wire:click="sort('value')">Importe</flux:table.column>
                    <flux:table.column align="end" class="max-xl:hidden">Rango de precios</flux:table.column>
                    <flux:table.column align="end" class="max-lg:hidden">Promedio simple</flux:table.column>
                    <flux:table.column align="end" sortable :sorted="$sortBy === 'average'" :direction="$sortDirection" wire:click="sort('average')">Ponderado</flux:table.column>
                    <flux:table.column align="end" sortable :sorted="$sortBy === 'difference'" :direction="$sortDirection" wire:click="sort('difference')">Diferencia</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($pageRows as $row)
                        <flux:table.row wire:key="weighted-{{ $row['product_id'] }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-700/40">
                            <flux:table.cell>
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $row['name'] }}</div>
                                <div class="text-xs text-zinc-500">{{ $row['category'] }} · {{ count($row['lots']) }} {{ count($row['lots']) === 1 ? 'precio' : 'precios' }}</div>
                            </flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ number_format((float) $row['kg'], 3) }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">
                                <div>{{ $money($row['value']) }}</div>
                                <div class="ms-auto mt-1 h-1 w-24 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-700">
                                    <div class="ms-auto h-full rounded-full bg-accent" style="width: {{ round((float) $row['value'] / $topValue * 100, 1) }}%"></div>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums text-zinc-500 max-xl:hidden">{{ $row['min'] === $row['max'] ? $money($row['min']) : $money($row['min']).' – '.$money($row['max']) }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums text-zinc-500 max-lg:hidden">{{ $money($row['simple']) }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums text-base font-semibold text-zinc-900 dark:text-white">{{ $money($row['average']) }}</flux:table.cell>
                            <flux:table.cell align="end"><flux:badge size="sm" :color="$tone($row['difference'])" class="tabular-nums">{{ $signed($row['difference']) }}</flux:badge></flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:button size="sm" variant="ghost" icon="eye" wire:click="select({{ $row['product_id'] }})" data-test="weighted-open">Detalle</flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-12 text-center text-zinc-500">No hay kilos que coincidan con los filtros.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
            <div class="flex items-center gap-2 text-sm text-zinc-500">
                <span>Filas por página</span>
                <flux:select wire:model.live="perPage" size="sm" class="w-20!" aria-label="Filas por página" data-test="weighted-per-page">
                    @foreach ($perPageOptions as $option)
                        <flux:select.option :value="$option">{{ $option }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="min-w-0 flex-1" data-test="weighted-pagination">
                <flux:pagination :paginator="$pageRows" class="border-t-0! pt-0!" />
            </div>
        </div>
    </div>

    {{-- Detail of one product --}}
    <flux:modal name="weighted-detail" variant="flyout" class="w-full max-w-2xl">
        @if ($selected)
            <div class="space-y-6" data-test="weighted-detail" wire:key="detail-{{ $selected['product_id'] }}">
                <div>
                    <flux:heading size="xl">{{ $selected['name'] }}</flux:heading>
                    <flux:text>{{ $selected['category'] }} · {{ $kilos($selected['kg']) }} en {{ number_format($selected['boxes']) }} {{ $selected['boxes'] === 1 ? 'caja' : 'cajas' }} · {{ $sourceName }}</flux:text>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl bg-accent p-4 text-accent-foreground">
                        <div class="text-xs uppercase tracking-wide opacity-80">Ponderado</div>
                        <div class="text-2xl font-bold tabular-nums">{{ $money($selected['average']) }}</div>
                    </div>
                    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="text-xs uppercase tracking-wide text-zinc-500">Simple</div>
                        <div class="text-2xl font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $money($selected['simple']) }}</div>
                    </div>
                    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="text-xs uppercase tracking-wide text-zinc-500">Diferencia</div>
                        <div class="text-2xl font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $signed($selected['difference']) }}</div>
                    </div>
                </div>

                <div class="space-y-3" data-test="weighted-lots">
                    <flux:heading>Lotes por precio</flux:heading>
                    @foreach ($selected['lots'] as $lot)
                        <div class="rounded-xl border border-zinc-200 p-4 tabular-nums dark:border-zinc-700">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <div class="font-semibold text-zinc-900 dark:text-white">{{ $money($lot['price']) }} /kg</div>
                                <div class="text-sm text-zinc-500">{{ number_format($lot['boxes']) }} {{ $lot['boxes'] === 1 ? 'caja' : 'cajas' }} · {{ $kilos($lot['kg']) }} · {{ $money($lot['value']) }}</div>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-700">
                                <div class="h-full rounded-full bg-accent" style="width: {{ $lot['weight'] }}%"></div>
                            </div>
                            <div class="mt-1 flex justify-between text-xs text-zinc-500">
                                <span>{{ $lot['weight'] }} % de los kilos</span>
                                <span>Aporta {{ $money($lot['contribution']) }} al promedio</span>
                            </div>
                        </div>
                    @endforeach
                    <div class="rounded-xl bg-zinc-50 px-4 py-3 text-sm tabular-nums text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $money($selected['value']) }} ÷ {{ $kilos($selected['kg']) }} = <strong>{{ $money($selected['average']) }} por kg</strong></div>
                </div>

                @if ($source === 'stock')
                    <div class="space-y-3 rounded-xl border border-dashed border-zinc-300 p-4 dark:border-zinc-600" data-test="weighted-simulator">
                        <div>
                            <flux:heading>Simulador de compra</flux:heading>
                            <flux:text class="text-xs">Escribe una compra hipotética para ver cómo movería el promedio. No guarda nada.</flux:text>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <flux:input wire:model.live.debounce.300ms="simKg" type="number" min="0" step="0.001" label="Kilos a comprar" data-test="weighted-sim-kg" />
                            <flux:input wire:model.live.debounce.300ms="simPrice" type="number" min="0" step="0.01" label="Precio por kg (MXN)" data-test="weighted-sim-price" />
                        </div>
                        <div data-test="weighted-sim-result">
                            @if ($simulation)
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="text-sm text-zinc-500">Nuevo promedio</span>
                                    <span class="text-2xl font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $money($simulation['average']) }} /kg</span>
                                    <flux:badge size="sm" :color="$tone($simulation['change'])" class="tabular-nums">{{ $signed($simulation['change']) }}</flux:badge>
                                </div>
                            @else
                                <flux:text class="text-xs">Captura kilos y precio para ver el nuevo promedio.</flux:text>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </flux:modal>
</section>
