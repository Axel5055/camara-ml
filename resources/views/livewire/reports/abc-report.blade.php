@php
    $classMeta = [
        'A' => ['color' => 'emerald', 'hex' => '#10b981', 'label' => 'Clase A', 'hint' => 'Hasta 80 % del total'],
        'B' => ['color' => 'amber', 'hex' => '#f59e0b', 'label' => 'Clase B', 'hint' => 'Del 80 % al 95 %'],
        'C' => ['color' => 'sky', 'hex' => '#0ea5e9', 'label' => 'Clase C', 'hint' => 'El 5 % restante'],
        'D' => ['color' => 'zinc', 'hex' => '#a1a1aa', 'label' => 'Sin movimiento', 'hint' => 'Con existencia y sin salidas'],
    ];
    $metricName = $isAmount ? 'importe' : 'kilos';
@endphp

<section class="w-full space-y-6">
    <x-page-header icon="chart-pie" title="Curva ABC" description="Clasificación de productos según lo que salió de las cámaras en el periodo (sin traslados entre cámaras ni salidas revertidas).">
        <flux:button icon="arrow-down-tray" wire:click="export">Exportar CSV</flux:button>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($classMeta as $class => $meta)
            <div class="flex items-center gap-4 rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-700 dark:bg-zinc-800" data-test="abc-class-{{ $class }}">
                <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-{{ $meta['color'] }}-500/10 text-xl font-bold text-{{ $meta['color'] }}-600 dark:text-{{ $meta['color'] }}-300">{{ $class }}</div>
                <div class="min-w-0">
                    <div class="text-xs font-medium uppercase tracking-wide text-zinc-500">{{ $meta['label'] }}</div>
                    <div class="truncate text-2xl font-semibold text-zinc-900 dark:text-white">{{ number_format($classes[$class]['products']) }} productos</div>
                    <div class="truncate text-xs text-zinc-500">
                        @if ($class === 'D')
                            {{ number_format((float) $classes[$class]['stock_kg'], 3) }} kg en existencia
                        @else
                            {{ $classes[$class]['share'] }} % del {{ $metricName }} · {{ $meta['hint'] }}
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-700 dark:bg-zinc-800">
        @include('livewire.reports.filters', ['show' => ['dates', 'chamber', 'category'], 'chamberLabel' => 'Cámara de origen', 'gridClass' => 'sm:grid-cols-2 xl:grid-cols-4'])

        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-product-search :products="$products" placeholder="Todos los productos" emptyMessage="No hay productos con ese nombre." data-test="report-product-search" wire:key="report-product-search-{{ $categoryId }}" />
            <flux:select wire:model.live="destBranchId" label="Sucursal de destino">
                <flux:select.option value="">Todas</flux:select.option>
                @foreach ($branches as $branch)
                    <flux:select.option :value="$branch->id">{{ $branch->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="metric" label="Clasificar por">
                <flux:select.option value="amount">Importe (MXN)</flux:select.option>
                <flux:select.option value="kg">Kilogramos</flux:select.option>
            </flux:select>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <flux:text class="text-xs">Periodo de {{ $days }} {{ $days === 1 ? 'día' : 'días' }} (máximo 366).</flux:text>
            @if ($hasFilters)
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">Limpiar filtros</flux:button>
            @endif
        </div>
    </div>

    @if ($chartRows !== [])
        <div class="space-y-3 rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-700 dark:bg-zinc-800" data-test="abc-chart">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <flux:heading size="lg">Curva ABC</flux:heading>
            </div>

            <x-abc-chart :rows="$chartRows" :metric-label="$metricName" />
            <flux:text class="text-xs">El alto de la curva es el % acumulado del {{ $metricName }}; el ancho de cada color, el % de productos de esa clase. Las líneas punteadas marcan el 80 % y el 95 %.</flux:text>
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-accent/30 bg-white shadow-xs dark:border-zinc-700 dark:bg-zinc-800" data-test="abc-table">
        <flux:table container:class="overflow-x-auto">
            <flux:table.columns>
                <flux:table.column align="center">Clase</flux:table.column>
                <flux:table.column>Producto</flux:table.column>
                <flux:table.column align="end">Cajas salidas</flux:table.column>
                <flux:table.column align="end">Kg salidos</flux:table.column>
                <flux:table.column align="end">Importe</flux:table.column>
                <flux:table.column align="end">Precio prom. ponderado</flux:table.column>
                <flux:table.column align="end">% del total</flux:table.column>
                <flux:table.column align="end">% acumulado</flux:table.column>
                <flux:table.column align="end">Existencia</flux:table.column>
                <flux:table.column align="end">Cobertura</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($rows as $row)
                    <flux:table.row wire:key="abc-{{ $row['product_id'] }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-700/40">
                        <flux:table.cell align="center"><flux:badge size="sm" :color="$classMeta[$row['class']]['color']">{{ $row['class'] }}</flux:badge></flux:table.cell>
                        <flux:table.cell>
                            <div class="font-medium text-zinc-900 dark:text-white">{{ $row['name'] }}</div>
                            <div class="text-xs text-zinc-500">{{ $row['category'] }}</div>
                        </flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums">{{ number_format($row['out_boxes']) }}</flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums">{{ number_format((float) $row['out_kg'], 3) }}</flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums font-medium">${{ number_format((float) $row['out_amount'], 2) }}</flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums" data-test="abc-avg-price">
                            <div>{{ $row['out_avg_price'] !== null ? '$'.number_format((float) $row['out_avg_price'], 2).' /kg' : '—' }}</div>
                            @if ($row['stock_avg_price'] !== null)
                                <div class="text-xs text-zinc-500">${{ number_format((float) $row['stock_avg_price'], 2) }} /kg en stock</div>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums">{{ $row['class'] === 'D' ? '—' : $row['share'].' %' }}</flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums">{{ $row['class'] === 'D' ? '—' : $row['cumulative'].' %' }}</flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums">
                            <div>{{ number_format($row['stock_boxes']) }} cajas</div>
                            <div class="text-xs text-zinc-500">{{ number_format((float) $row['stock_kg'], 3) }} kg</div>
                        </flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums">{{ $row['coverage_days'] !== null ? number_format((float) $row['coverage_days'], 1).' días' : '—' }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="10" class="py-10 text-center text-zinc-500">No hay salidas ni existencias que coincidan con los filtros.</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>
</section>
