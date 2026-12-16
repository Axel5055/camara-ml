@props([
    'rows' => [],
    'metricLabel' => 'importe',
])

@php
    $meta = [
        'A' => ['hex' => '#1abc9c', 'label' => 'A'],
        'B' => ['hex' => '#3498db', 'label' => 'B'],
        'C' => ['hex' => '#e67e22', 'label' => 'C'],
    ];
    $count = count($rows);
    $x = fn (int $k): float => $count > 0 ? $k / $count * 100 : 0;

    // Curve vertices after k products; k = 0 is the origin.
    $curve = [0 => 0.0];
    foreach ($rows as $i => $row) {
        $curve[$i + 1] = (float) $row['cumulative'];
    }

    // Share of products per class, rounded so that the classes present add up to exactly 100 %.
    $perClass = array_count_values(array_column($rows, 'class'));
    $present = array_values(array_filter(['A', 'B', 'C'], fn (string $class): bool => isset($perClass[$class])));
    $percents = [];
    foreach ($present as $n => $class) {
        $percents[$class] = $n === count($present) - 1
            ? 100 - array_sum($percents)
            : (int) round($perClass[$class] / max(1, $count) * 100);
    }

    // Consecutive runs of products of the same class.
    $segments = [];
    foreach ($rows as $i => $row) {
        $last = array_key_last($segments);
        if ($last !== null && $segments[$last]['class'] === $row['class']) {
            $segments[$last]['to'] = $i + 1;
        } else {
            $segments[] = ['class' => $row['class'], 'from' => $i, 'to' => $i + 1];
        }
    }
@endphp

<div {{ $attributes }}>
    <div class="flex gap-2">
        <div class="relative h-72 w-10 shrink-0 text-[10px] tabular-nums text-zinc-500">
            @foreach ([100, 95, 80, 0] as $mark)
                <span class="absolute right-1 -translate-y-1/2" style="top: {{ 100 - $mark }}%">{{ $mark }} %</span>
            @endforeach
        </div>

        <div class="relative h-72 min-w-0 flex-1 border-b border-s border-zinc-300 dark:border-zinc-600">
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 size-full" role="img" aria-label="Curva ABC">
                @foreach ($segments as $segment)
                    @php
                        $path = 'M'.round($x($segment['from']), 3).',100 L';
                        $points = [];
                        for ($k = $segment['from']; $k <= $segment['to']; $k++) {
                            $points[] = round($x($k), 3).','.round(100 - $curve[$k], 3);
                        }
                        $path .= implode(' L', $points).' L'.round($x($segment['to']), 3).',100 Z';
                    @endphp
                    <path d="{{ $path }}" fill="{{ $meta[$segment['class']]['hex'] }}" />
                @endforeach

                @foreach ([95, 80] as $mark)
                    <line x1="0" x2="100" y1="{{ 100 - $mark }}" y2="{{ 100 - $mark }}" stroke="#71717a" stroke-width="1" stroke-dasharray="1 3" vector-effect="non-scaling-stroke" />
                @endforeach

                @foreach ($rows as $i => $row)
                    <rect x="{{ round($x($i), 3) }}" y="0" width="{{ round(100 / max(1, $count), 3) }}" height="100" fill="transparent">
                        <title>{{ $row['name'] }} · clase {{ $row['class'] }} · {{ $row['share'] }} % del {{ $metricLabel }} · acumulado {{ $row['cumulative'] }} %</title>
                    </rect>
                @endforeach
            </svg>

            @foreach (['A', 'B', 'C'] as $class)
                @php
                    $members = array_filter($segments, fn (array $segment): bool => $segment['class'] === $class);
                    $first = $members ? reset($members) : null;
                    $lastMember = $members ? end($members) : null;
                    $classCount = $first ? array_sum(array_map(fn (array $s): int => $s['to'] - $s['from'], $members)) : 0;
                @endphp
                @if ($first)
                    <div class="pointer-events-none absolute bottom-4 flex -translate-x-1/2 flex-col items-center leading-none text-white drop-shadow-sm" style="left: {{ round(($x($first['from']) + $x($lastMember['to'])) / 2, 2) }}%">
                        <span class="text-3xl font-bold sm:text-5xl">{{ $class }}</span>
                        <span class="mt-1 text-xs sm:text-sm">{{ $percents[$class] }}%</span>
                    </div>
                @endif
            @endforeach
        </div>
    </div>

    <div class="mt-1 ps-12 text-center text-xs text-zinc-500">Productos, de mayor a menor {{ $metricLabel }} ({{ number_format($count) }})</div>
</div>
