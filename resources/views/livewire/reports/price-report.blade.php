<section class="w-full space-y-6">
    <x-page-header icon="currency-dollar" title="Precios por kilo" description="Precio por kilo más reciente y peso por caja en stock de cada producto, con su historial." />

    <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-700 dark:bg-zinc-800">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-product-search :products="$allProducts" placeholder="Todos los productos" emptyMessage="No hay productos con ese nombre." data-test="price-product-search" wire:key="price-product-search" />
            <flux:select wire:model.live="categoryId" label="Categoría" data-test="price-category">
                <flux:select.option value="">Todas</flux:select.option>
                @foreach ($categories as $category)
                    <flux:select.option :value="$category->id">{{ $category->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        @if ($hasFilters)
            <div class="mt-4 flex justify-end">
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">Limpiar filtros</flux:button>
            </div>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-accent/30 bg-white shadow-xs dark:border-zinc-700 dark:bg-zinc-800" data-test="price-table">
        <flux:table :paginate="$products" container:class="overflow-x-auto">
            <flux:table.columns>
                <flux:table.column>Producto</flux:table.column>
                <flux:table.column align="end">Precio<span class="max-sm:hidden">&nbsp;por kg actual</span></flux:table.column>
                <flux:table.column align="end" class="max-md:hidden">Promedio ponderado</flux:table.column>
                <flux:table.column class="max-lg:hidden">Peso por caja actual</flux:table.column>
                <flux:table.column class="max-xl:hidden">Desde</flux:table.column>
                <flux:table.column class="max-xl:hidden">Cambio</flux:table.column>
                <flux:table.column align="end" class="max-2xl:hidden">Cambios de precio</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($products as $product)
                    @php
                        $latest = $product->price_changes->last();
                    @endphp
                    <flux:table.row wire:key="price-{{ $product->id }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-700/40">
                        <flux:table.cell class="whitespace-normal!">
                            <div class="font-medium text-zinc-900 dark:text-white">{{ $product->name }}@unless ($product->is_active) <flux:badge size="sm" color="zinc" class="ms-1">Inactivo</flux:badge>@endunless</div>
                            <div class="text-xs text-zinc-500"><span class="font-mono">{{ $product->code }}</span> · {{ $product->category->name }}</div>
                            @if ($product->weighted_average)
                                <div class="mt-2 md:hidden" data-test="price-weighted-mobile">
                                    <span class="text-[11px] uppercase tracking-wide text-zinc-500">Promedio ponderado</span>
                                    <span class="ms-1 font-medium tabular-nums">${{ number_format((float) $product->weighted_average['average'], 2) }}</span>
                                </div>
                            @endif
                            @if ($latest)
                                <div class="mt-2 lg:hidden">
                                    <div class="text-[11px] uppercase tracking-wide text-zinc-500">Peso por caja actual</div>
                                    @include('livewire.reports.partials.box-weights', ['weights' => $product->box_weights])
                                </div>
                            @endif
                        </flux:table.cell>
                        @if ($latest)
                            <flux:table.cell align="end" data-test="price-current"><flux:badge size="sm" color="emerald" class="tabular-nums">${{ number_format((float) $latest['price'], 2) }}</flux:badge></flux:table.cell>
                            <flux:table.cell align="end" class="max-md:hidden" data-test="price-weighted">
                                @if ($product->weighted_average)
                                    <flux:badge size="sm" color="sky" class="tabular-nums">${{ number_format((float) $product->weighted_average['average'], 2) }}</flux:badge>
                                    <div class="mt-0.5 text-xs text-zinc-500 tabular-nums">{{ number_format((float) $product->weighted_average['kg'], 3) }} kg en stock</div>
                                @else
                                    <span class="text-xs text-zinc-400">Sin existencias</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="max-lg:hidden" data-test="price-weights">@include('livewire.reports.partials.box-weights', ['weights' => $product->box_weights])</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap text-zinc-500 max-xl:hidden">{{ \Illuminate\Support\Carbon::parse($latest['since'])->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap max-xl:hidden">
                                @if ($latest['change'] === null)
                                    <span class="text-zinc-400">Primer precio</span>
                                @elseif ((float) $latest['change'] > 0)
                                    <flux:badge size="sm" color="red" icon="arrow-trending-up" class="tabular-nums">+${{ number_format((float) $latest['change'], 2) }}</flux:badge>
                                @else
                                    <flux:badge size="sm" color="green" icon="arrow-trending-down" class="tabular-nums">-${{ number_format(abs((float) $latest['change']), 2) }}</flux:badge>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums max-2xl:hidden">{{ number_format($product->price_changes->count()) }}</flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:button size="sm" variant="ghost" icon="clock" wire:click="showHistory({{ $product->id }})" aria-label="Historial" data-test="price-history-open"><span class="max-sm:hidden">Historial</span></flux:button>
                            </flux:table.cell>
                        @else
                            <flux:table.cell class="whitespace-normal! text-end text-zinc-400">Sin precio registrado todavía.</flux:table.cell>
                            <flux:table.cell class="max-md:hidden"></flux:table.cell>
                            <flux:table.cell class="max-lg:hidden"></flux:table.cell>
                            <flux:table.cell class="max-xl:hidden"></flux:table.cell>
                            <flux:table.cell class="max-xl:hidden"></flux:table.cell>
                            <flux:table.cell class="max-2xl:hidden"></flux:table.cell>
                            <flux:table.cell></flux:table.cell>
                        @endif
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="8" class="py-10 text-center text-zinc-500">Ningún producto coincide con los filtros.</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal name="price-history" class="w-[calc(100vw-2rem)] md:w-[32rem]" data-test="price-history-modal">
        @if ($historyProduct)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">Historial de precios y pesos</flux:heading>
                    <flux:text class="mt-1">{{ $historyProduct->name }} · {{ $historyProduct->category->name }}</flux:text>
                </div>

                <flux:heading>Precio por kg</flux:heading>

                @if ($history->isEmpty())
                    <flux:text class="text-zinc-500">Este producto todavía no tiene precios registrados.</flux:text>
                @else
                    <div class="max-h-[30vh] overflow-y-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
                        <table class="w-full text-xs sm:text-sm" data-test="price-history-table">
                            <thead class="sticky top-0 bg-accent text-accent-foreground">
                                <tr>
                                    <th class="px-2 py-2 text-start font-semibold sm:px-4">Desde</th>
                                    <th class="px-1 py-2 text-end font-semibold sm:px-3">Precio<span class="max-sm:hidden">&nbsp;por kg</span></th>
                                    <th class="px-2 py-2 text-end font-semibold sm:px-4">Cambio</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($history as $change)
                                    <tr class="even:bg-amber-100/70 dark:even:bg-zinc-700/40">
                                        <td class="px-2 py-2 sm:whitespace-nowrap sm:px-4">
                                            {{ \Illuminate\Support\Carbon::parse($change['since'])->format('d/m/Y') }}
                                            @if ($loop->first)
                                                <flux:badge size="sm" color="sky" class="ms-1">Actual</flux:badge>
                                            @endif
                                        </td>
                                        <td class="px-1 py-2 text-end sm:px-3"><flux:badge size="sm" color="emerald" class="tabular-nums">${{ number_format((float) $change['price'], 2) }}</flux:badge></td>
                                        <td class="whitespace-nowrap px-2 py-2 text-end sm:px-4">
                                            @if ($change['change'] === null)
                                                <span class="text-zinc-400">Primer precio</span>
                                            @elseif ((float) $change['change'] > 0)
                                                <flux:badge size="sm" color="red" icon="arrow-trending-up" class="tabular-nums">+${{ number_format((float) $change['change'], 2) }}</flux:badge>
                                            @else
                                                <flux:badge size="sm" color="green" icon="arrow-trending-down" class="tabular-nums">-${{ number_format(abs((float) $change['change']), 2) }}</flux:badge>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($weightHistory->isNotEmpty())
                    <flux:heading>Peso por caja</flux:heading>

                    <div class="max-h-[30vh] overflow-y-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
                        <table class="w-full text-xs sm:text-sm" data-test="weight-history-table">
                            <thead class="sticky top-0 bg-accent text-accent-foreground">
                                <tr>
                                    <th class="px-2 py-2 text-start font-semibold sm:px-3">Peso</th>
                                    <th class="px-2 py-2 text-start font-semibold">Entradas</th>
                                    <th class="px-2 py-2 text-end font-semibold max-sm:hidden">Entraron</th>
                                    <th class="px-2 py-2 text-end font-semibold sm:px-3">En stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($weightHistory as $weight)
                                    <tr class="align-top even:bg-amber-100/70 dark:even:bg-zinc-700/40">
                                        <td class="px-2 py-2 sm:px-3">
                                            <div class="whitespace-nowrap font-semibold tabular-nums">{{ $weight['weight'] }} kg</div>
                                            <flux:badge size="sm" :color="$weight['in_stock'] > 0 ? 'sky' : 'zinc'">{{ $weight['in_stock'] > 0 ? 'Vigente' : 'Anterior' }}</flux:badge>
                                        </td>
                                        <td class="px-2 py-2 tabular-nums">
                                            <div class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($weight['first'])->format('d/m/Y') }}</div>
                                            @if ($weight['last'] !== $weight['first'])
                                                <div class="whitespace-nowrap text-zinc-500">al {{ \Illuminate\Support\Carbon::parse($weight['last'])->format('d/m/Y') }}</div>
                                            @endif
                                            <div class="text-zinc-500 sm:hidden">Entraron {{ number_format($weight['entered']) }}</div>
                                        </td>
                                        <td class="px-2 py-2 text-end tabular-nums max-sm:hidden">{{ number_format($weight['entered']) }}</td>
                                        <td class="px-2 py-2 text-end tabular-nums sm:px-3">
                                            <div class="font-semibold">{{ number_format($weight['in_stock']) }}</div>
                                            @if ($weight['partial'] > 0)
                                                <div class="text-xs text-zinc-500">{{ number_format($weight['partial']) }} {{ $weight['partial'] === 1 ? 'parcial' : 'parciales' }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="flex justify-end">
                    <flux:modal.close><flux:button variant="ghost">Cerrar</flux:button></flux:modal.close>
                </div>
            </div>
        @endif
    </flux:modal>
</section>
