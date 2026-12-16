@php
    // Full class names, so Tailwind finds them when it builds the styles.
    $classMeta = [
        'A' => ['color' => 'teal', 'label' => 'Clase A', 'hint' => 'Hasta 80 % del total', 'tile' => 'bg-[#1abc9c]/10 text-[#1abc9c]', 'bar' => 'bg-[#1abc9c]', 'ring' => 'border-[#1abc9c] ring-2 ring-[#1abc9c]/30'],
        'B' => ['color' => 'blue', 'label' => 'Clase B', 'hint' => 'Del 80 % al 95 %', 'tile' => 'bg-[#3498db]/10 text-[#3498db]', 'bar' => 'bg-[#3498db]', 'ring' => 'border-[#3498db] ring-2 ring-[#3498db]/30'],
        'C' => ['color' => 'orange', 'label' => 'Clase C', 'hint' => 'El 5 % restante', 'tile' => 'bg-[#e67e22]/10 text-[#e67e22]', 'bar' => 'bg-[#e67e22]', 'ring' => 'border-[#e67e22] ring-2 ring-[#e67e22]/30'],
        'D' => ['color' => 'zinc', 'label' => 'Sin movimiento', 'hint' => 'Con existencia y sin salidas', 'tile' => 'bg-zinc-500/10 text-zinc-600 dark:text-zinc-300', 'bar' => 'bg-zinc-400', 'ring' => 'border-zinc-500 ring-2 ring-zinc-500/30'],
    ];
    $metricName = $isAmount ? 'importe' : 'kilos';
@endphp

<section class="w-full space-y-6">
    <x-page-header icon="chart-pie" title="Curva ABC" description="Qué productos concentran lo que sale de las cámaras (sin traslados entre cámaras ni salidas revertidas).">
        <flux:button icon="arrow-down-tray" wire:click="export">Exportar CSV</flux:button>
    </x-page-header>

    {{-- Filters --}}
    <div class="space-y-4 rounded-2xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-700 dark:bg-zinc-800">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap rounded-lg border border-zinc-200 bg-white p-1 shadow-xs dark:border-zinc-700 dark:bg-zinc-800" data-test="abc-metric">
                <flux:button size="sm" :variant="$metric === 'amount' ? 'primary' : 'ghost'" icon="banknotes" wire:click="$set('metric', 'amount')" data-test="abc-metric-amount">Por importe</flux:button>
                <flux:button size="sm" :variant="$metric === 'kg' ? 'primary' : 'ghost'" icon="scale" wire:click="$set('metric', 'kg')" data-test="abc-metric-kg">Por kilos</flux:button>
            </div>

            <div class="flex items-center gap-3">
                <flux:text class="text-xs">Periodo de {{ $days }} {{ $days === 1 ? 'día' : 'días' }} (máximo 366)</flux:text>
                @if ($hasFilters)
                    <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">Limpiar filtros</flux:button>
                @endif
            </div>
        </div>

        @include('livewire.reports.filters', ['show' => ['dates', 'chamber', 'category'], 'chamberLabel' => 'Cámara de origen', 'gridClass' => 'sm:grid-cols-2 xl:grid-cols-4'])

        <div class="grid gap-3 sm:grid-cols-2">
            <x-product-search :products="$products" placeholder="Todos los productos" emptyMessage="No hay productos con ese nombre." data-test="report-product-search" wire:key="report-product-search-{{ $categoryId }}" />
            <flux:select wire:model.live="destBranchId" label="Sucursal de destino">
                <flux:select.option value="">Todas</flux:select.option>
                @foreach ($branches as $branch)
                    <flux:select.option :value="$branch->id">{{ $branch->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    {{-- One card per class; clicking it filters the table --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($classMeta as $class => $meta)
            <button type="button" wire:click="filterClass('{{ $class }}')" aria-pressed="{{ $classFilter === $class ? 'true' : 'false' }}" data-test="abc-class-{{ $class }}"
                class="rounded-2xl border bg-white p-4 text-start shadow-xs transition hover:-translate-y-0.5 hover:shadow-md dark:bg-zinc-800 {{ $classFilter === $class ? $meta['ring'] : 'border-zinc-200 dark:border-zinc-700' }}">
                <div class="flex items-center gap-4">
                    <div class="flex size-12 shrink-0 items-center justify-center rounded-xl text-xl font-bold {{ $meta['tile'] }}">{{ $class }}</div>
                    <div class="min-w-0">
                        <div class="text-xs font-semibold uppercase tracking-wider text-zinc-500">{{ $meta['label'] }}</div>
                        <div class="truncate text-2xl font-semibold tabular-nums text-zinc-900 dark:text-white">{{ number_format($classes[$class]['products']) }} {{ $classes[$class]['products'] === 1 ? 'producto' : 'productos' }}</div>
                    </div>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-700">
                    <div class="h-full rounded-full {{ $meta['bar'] }}" style="width: {{ $class === 'D' ? ($classes[$class]['products'] > 0 ? 100 : 0) : min(100, (float) $classes[$class]['share']) }}%"></div>
                </div>
                <div class="mt-2 text-xs text-zinc-500">
                    @if ($class === 'D')
                        {{ number_format((float) $classes[$class]['stock_kg'], 3) }} kg en existencia sin salir
                    @else
                        {{ $classes[$class]['share'] }} % del {{ $metricName }} · {{ $meta['hint'] }}
                    @endif
                </div>
            </button>
        @endforeach
    </div>

    @if ($chartRows !== [])
        <div class="space-y-3 rounded-2xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-800" data-test="abc-chart">
            <div>
                <flux:heading size="lg">Curva ABC</flux:heading>
                <flux:text class="text-xs">El alto es el % acumulado del {{ $metricName }}; el ancho de cada color, el % de productos de esa clase. Las líneas punteadas marcan el 80 % y el 95 %.</flux:text>
            </div>

            <x-abc-chart :rows="$chartRows" :metric-label="$metricName" />
        </div>
    @endif

    {{-- Table --}}
    <div class="rounded-2xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-700 dark:bg-zinc-800">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
            <flux:heading size="lg">{{ $classFilter === '' ? 'Todos los productos' : $classMeta[$classFilter]['label'] }}</flux:heading>
            @if ($classFilter !== '')
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="filterClass('{{ $classFilter }}')">Ver todas las clases</flux:button>
            @else
                <flux:text class="text-xs">Toca una tarjeta de clase para filtrar</flux:text>
            @endif
        </div>

        <div class="px-4" data-test="abc-table">
            <flux:table container:class="overflow-x-auto">
                <flux:table.columns>
                    <flux:table.column align="center">Clase</flux:table.column>
                    <flux:table.column>Producto</flux:table.column>
                    <flux:table.column align="end" class="max-xl:hidden">Cajas salidas</flux:table.column>
                    <flux:table.column align="end">Kg salidos</flux:table.column>
                    <flux:table.column align="end">Importe</flux:table.column>
                    <flux:table.column align="end">% del total</flux:table.column>
                    <flux:table.column align="end" class="max-lg:hidden">% acumulado</flux:table.column>
                    <flux:table.column align="end">Existencia</flux:table.column>
                    <flux:table.column align="end">Cobertura</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($pageRows as $row)
                        <flux:table.row wire:key="abc-{{ $row['product_id'] }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-700/40">
                            <flux:table.cell align="center"><flux:badge size="sm" :color="$classMeta[$row['class']]['color']">{{ $row['class'] }}</flux:badge></flux:table.cell>
                            <flux:table.cell>
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $row['name'] }}</div>
                                <div class="text-xs text-zinc-500">{{ $row['category'] }}</div>
                            </flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums max-xl:hidden">{{ number_format($row['out_boxes']) }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ number_format((float) $row['out_kg'], 3) }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums font-medium">${{ number_format((float) $row['out_amount'], 2) }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">
                                @if ($row['class'] === 'D')
                                    —
                                @else
                                    <div>{{ $row['share'] }} %</div>
                                    <div class="ms-auto mt-1 h-1 w-20 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-700">
                                        <div class="h-full rounded-full {{ $classMeta[$row['class']]['bar'] }}" style="width: {{ min(100, (float) $row['share']) }}%"></div>
                                    </div>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums text-zinc-500 max-lg:hidden">{{ $row['class'] === 'D' ? '—' : $row['cumulative'].' %' }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">
                                <div>{{ number_format($row['stock_boxes']) }} cajas</div>
                                <div class="text-xs text-zinc-500">{{ number_format((float) $row['stock_kg'], 3) }} kg</div>
                            </flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ $row['coverage_days'] !== null ? number_format((float) $row['coverage_days'], 1).' días' : '—' }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="9" class="py-12 text-center text-zinc-500">No hay salidas ni existencias que coincidan con los filtros.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
            <div class="flex items-center gap-2 text-sm text-zinc-500">
                <span>Filas por página</span>
                <flux:select wire:model.live="perPage" size="sm" class="w-20!" aria-label="Filas por página" data-test="abc-per-page">
                    @foreach (\App\Livewire\Reports\AbcReport::PER_PAGE_OPTIONS as $option)
                        <flux:select.option :value="$option">{{ $option }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="min-w-0 flex-1" data-test="abc-pagination">
                <flux:pagination :paginator="$pageRows" class="border-t-0! pt-0!" />
            </div>
        </div>
    </div>
</section>
