{{-- Current weight per box: the weights of the boxes in stock, or the last one that came in. --}}
@php
    $inStock = $weights->where('in_stock', '>', 0)->values();
    $last = $weights->sortByDesc('last')->first();
    $shown = 3;
@endphp

@if ($inStock->isNotEmpty())
    <div class="space-y-1">
        @if ($inStock->count() > 1)
            <flux:badge size="sm" color="amber">{{ $inStock->count() }} pesos en stock</flux:badge>
        @endif
        <ul class="space-y-0.5">
            @foreach ($inStock->take($shown) as $weight)
                <li>
                    <strong class="whitespace-nowrap font-semibold tabular-nums text-zinc-900 dark:text-white">{{ $weight['weight'] }} kg</strong>
                    <span class="whitespace-nowrap text-xs text-zinc-500">({{ number_format($weight['in_stock']) }} {{ $weight['in_stock'] === 1 ? 'caja' : 'cajas' }}@if ($weight['partial'] > 0), {{ number_format($weight['partial']) }} {{ $weight['partial'] === 1 ? 'parcial' : 'parciales' }}@endif)</span>
                </li>
            @endforeach
        </ul>
        @if ($inStock->count() > $shown)
            <div class="text-xs text-zinc-500">y {{ $inStock->count() - $shown }} más en Historial</div>
        @endif
    </div>
@elseif ($last)
    <div class="text-xs text-zinc-500">Sin stock · el último fue de <span class="whitespace-nowrap tabular-nums">{{ $last['weight'] }} kg</span></div>
@else
    <span class="text-zinc-400">—</span>
@endif
