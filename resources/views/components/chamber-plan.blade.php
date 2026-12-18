@props([
    'chamber',
    'sections',
    'selected' => null,
    'action' => null,
    'counts' => [],
    'highlight' => [],
    'dimOthers' => false,
])

{{-- Plano de la cámara visto desde arriba. Con $action las secciones activas son botones que llaman a ese método de Livewire. --}}
<div class="overflow-x-auto rounded-xl border border-zinc-200 bg-zinc-50 p-2 dark:border-zinc-700 dark:bg-zinc-900/40" data-test="chamber-plan">
    <div
        class="grid gap-1"
        style="min-width: {{ $chamber->plan_columns * 3 }}rem; grid-template-columns: repeat({{ $chamber->plan_columns }}, minmax(0, 1fr)); grid-auto-rows: minmax(2.75rem, auto);"
    >
        @foreach ($sections as $section)
            @php
                $isSelected = $selected === $section->id;
                $isHighlighted = in_array($section->id, $highlight, true);
                $count = $counts[$section->id] ?? null;
                $style = "grid-column: {$section->grid_column} / span {$section->column_span}; grid-row: {$section->grid_row} / span {$section->row_span};";
                $classes = 'flex min-w-0 flex-col items-center justify-center rounded-md border px-1 py-1 text-center text-xs font-semibold leading-tight '.match (true) {
                    ! $section->is_active => 'border-dashed border-zinc-300 bg-zinc-100 text-zinc-400 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-500',
                    $isSelected => 'border-accent bg-accent text-accent-foreground shadow-sm',
                    $isHighlighted => 'border-amber-500 bg-amber-100 text-amber-900 dark:bg-amber-500/20 dark:text-amber-200',
                    $dimOthers => 'border-zinc-200 bg-white text-zinc-400 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-500',
                    default => 'border-sky-300 bg-sky-50 text-sky-900 dark:border-sky-700 dark:bg-sky-500/10 dark:text-sky-200',
                };
            @endphp

            @if ($action && $section->is_active)
                <button type="button" wire:click="{{ $action }}({{ $section->id }})" style="{{ $style }}" @class([$classes, 'cursor-pointer hover:border-accent']) data-test="plan-section-{{ $section->id }}" aria-pressed="{{ $isSelected ? 'true' : 'false' }}">
                    <span class="max-w-full truncate">{{ $section->name }}</span>
                    @if ($count !== null)
                        <span class="font-normal tabular-nums opacity-80">{{ number_format($count) }}</span>
                    @endif
                </button>
            @else
                <div style="{{ $style }}" class="{{ $classes }}" data-test="plan-section-{{ $section->id }}">
                    <span class="max-w-full truncate">{{ $section->name }}</span>
                    @if ($count !== null)
                        <span class="font-normal tabular-nums opacity-80">{{ number_format($count) }}</span>
                    @endif
                </div>
            @endif
        @endforeach
    </div>
</div>
