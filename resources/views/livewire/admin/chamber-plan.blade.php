<section class="mx-auto w-full max-w-7xl space-y-6">
    <x-page-header icon="map" :title="'Plano · '.$chamber->name" :description="$chamber->branch->name.' · Dibuja las secciones (racks) vistas desde arriba. Al dar entrada se elige en cuál queda cada grupo de cajas.'">
        <flux:button :href="route('admin.chambers')" wire:navigate icon="arrow-left">Cámaras</flux:button>
    </x-page-header>

    <flux:error name="operation" />

    <div class="flex flex-col gap-6 xl:flex-row xl:items-start">
        <div class="min-w-0 flex-1 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <flux:heading size="lg">Plano ({{ $chamber->plan_columns }} × {{ $chamber->plan_rows }})</flux:heading>
                <div class="flex flex-wrap gap-3" data-test="plan-size">
                    @foreach (['columns' => ['Columnas', $chamber->plan_columns], 'rows' => ['Filas', $chamber->plan_rows]] as $axis => [$label, $size])
                        <div class="flex items-center gap-1">
                            <span class="text-xs text-zinc-500">{{ $label }}</span>
                            <flux:button size="xs" icon="minus" wire:click="stepPlan('{{ $axis }}', -1)" aria-label="Quitar {{ $axis === 'columns' ? 'columna' : 'fila' }}" />
                            <span class="w-6 text-center text-sm font-semibold tabular-nums">{{ $size }}</span>
                            <flux:button size="xs" icon="plus" wire:click="stepPlan('{{ $axis }}', 1)" aria-label="Agregar {{ $axis === 'columns' ? 'columna' : 'fila' }}" />
                        </div>
                    @endforeach
                </div>
            </div>
            <flux:error name="planColumns" />
            <flux:error name="planRows" />

            <div class="flex items-start gap-2 rounded-lg bg-sky-50 p-3 text-sm text-sky-900 dark:bg-sky-500/10 dark:text-sky-200">
                <flux:icon name="cursor-arrow-rays" class="size-5 shrink-0" />
                <span><strong>Arrastra</strong> sobre celdas libres para dibujar una sección, arrastra una sección para <strong>moverla</strong> y jala su esquina para <strong>cambiar su tamaño</strong>. En pantalla táctil, toca una celda y después estira la esquina. El número son las cajas disponibles.</span>
            </div>

            @if ($sections->isEmpty())
                <flux:callout icon="information-circle" color="zinc">
                    <flux:callout.text>Esta cámara aún no tiene secciones; mientras no tenga ninguna activa, las entradas no piden sección.</flux:callout.text>
                </flux:callout>
            @endif

            @if ($drafting)
                <form wire:submit="save" class="space-y-2 rounded-xl border border-emerald-300 bg-emerald-50 p-3 dark:border-emerald-500/40 dark:bg-emerald-500/10" data-test="plan-quick-save">
                    <label for="quick-section-name" class="block text-sm font-medium text-zinc-800 dark:text-white">Nombre de la sección nueva</label>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <flux:input wire:model="name" id="quick-section-name" class="uppercase" required />
                        </div>
                        <flux:button type="submit" variant="primary" icon="check">Guardar</flux:button>
                        <flux:button type="button" variant="ghost" wire:click="newSection">Descartar</flux:button>
                    </div>
                </form>
                <flux:error name="name" />
            @endif

            <div x-data="planEditor" class="overflow-x-auto rounded-xl border border-zinc-200 bg-zinc-50 p-2 dark:border-zinc-700 dark:bg-zinc-900/40" data-test="plan-editor" data-no-drag-scroll>
                <div
                    x-ref="grid"
                    x-on:pointerdown="start($event)"
                    x-on:pointermove="move($event)"
                    x-on:pointerup="end()"
                    x-on:pointercancel="cancel()"
                    data-columns="{{ $chamber->plan_columns }}"
                    data-rows="{{ $chamber->plan_rows }}"
                    class="grid select-none gap-1"
                    style="min-width: {{ $chamber->plan_columns * 3 }}rem; grid-template-columns: repeat({{ $chamber->plan_columns }}, minmax(0, 1fr)); grid-template-rows: repeat({{ $chamber->plan_rows }}, 3.25rem);"
                >
                    @for ($row = 1; $row <= $chamber->plan_rows; $row++)
                        @for ($column = 1; $column <= $chamber->plan_columns; $column++)
                            <div wire:key="cell-{{ $column }}-{{ $row }}" style="grid-column: {{ $column }}; grid-row: {{ $row }};" class="cursor-crosshair rounded-md border border-dashed border-zinc-300 hover:bg-sky-100 dark:border-zinc-700 dark:hover:bg-sky-500/10"></div>
                        @endfor
                    @endfor

                    @foreach ($sections as $section)
                        <button
                            type="button"
                            wire:key="block-{{ $section->id }}"
                            x-on:click="$event.detail === 0 && $wire.edit({{ $section->id }})"
                            data-section="{{ $section->id }}"
                            data-column="{{ $section->grid_column }}"
                            data-row="{{ $section->grid_row }}"
                            data-w="{{ $section->column_span }}"
                            data-h="{{ $section->row_span }}"
                            data-test="plan-section-{{ $section->id }}"
                            aria-pressed="{{ $editingId === $section->id ? 'true' : 'false' }}"
                            style="grid-column: {{ $section->grid_column }} / span {{ $section->column_span }}; grid-row: {{ $section->grid_row }} / span {{ $section->row_span }};"
                            @class([
                                'relative z-10 flex min-w-0 cursor-grab touch-none flex-col items-center justify-center rounded-md border-2 px-1 text-center text-xs font-semibold leading-tight shadow-xs active:cursor-grabbing',
                                'border-accent bg-accent text-accent-foreground' => $editingId === $section->id,
                                'border-sky-400 bg-sky-100 text-sky-900 dark:border-sky-600 dark:bg-sky-900 dark:text-sky-100' => $editingId !== $section->id && $section->is_active,
                                'border-dashed border-zinc-400 bg-zinc-200 text-zinc-500 dark:bg-zinc-800' => $editingId !== $section->id && ! $section->is_active,
                            ])
                        >
                            <span class="max-w-full truncate">{{ $section->name }}</span>
                            <span class="font-normal tabular-nums opacity-80">{{ number_format($counts[$section->id] ?? 0) }}</span>
                            <span data-resize class="absolute bottom-0 end-0 flex size-6 cursor-nwse-resize items-end justify-end p-1" title="Cambiar tamaño">
                                <span class="size-2.5 rounded-br-sm border-b-2 border-e-2 border-current opacity-70"></span>
                            </span>
                        </button>
                    @endforeach

                    @if ($drafting)
                        <div wire:key="draft" style="grid-column: {{ $gridColumn }} / span {{ $columnSpan }}; grid-row: {{ $gridRow }} / span {{ $rowSpan }};" class="pointer-events-none z-10 flex items-center justify-center rounded-md border-2 border-dashed border-emerald-500 bg-emerald-100 text-xs font-semibold text-emerald-900 dark:bg-emerald-500/20 dark:text-emerald-200" data-test="plan-draft">
                            Nueva
                        </div>
                    @endif

                    <div
                        wire:ignore
                        x-show="preview"
                        x-cloak
                        x-bind:style="preview && `grid-column: ${preview.column} / span ${preview.w}; grid-row: ${preview.row} / span ${preview.h};`"
                        x-bind:class="preview?.free ? 'border-emerald-500 bg-emerald-500/30' : 'border-red-500 bg-red-500/30'"
                        class="pointer-events-none z-20 rounded-md border-2"
                    ></div>
                </div>
            </div>
        </div>

        <div class="w-full shrink-0 space-y-4 xl:w-96">
            <form wire:submit="save" class="space-y-4 rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-800">
                <flux:heading size="lg">{{ $editingId ? 'Editar sección' : 'Nueva sección' }}</flux:heading>

                <flux:input wire:model="name" label="Nombre" placeholder="Ej. A1" class="uppercase" required />

                <details wire:ignore.self>
                    <summary class="cursor-pointer text-sm text-zinc-500">Ajustar posición con números</summary>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <flux:input wire:model="gridColumn" type="number" min="1" label="Columna (desde la izquierda)" />
                        <flux:input wire:model="gridRow" type="number" min="1" label="Fila (desde arriba)" />
                        <flux:input wire:model="columnSpan" type="number" min="1" label="Ancho (columnas)" />
                        <flux:input wire:model="rowSpan" type="number" min="1" label="Alto (filas)" />
                    </div>
                </details>
                <flux:error name="gridColumn" />
                <flux:error name="gridRow" />
                <flux:error name="columnSpan" />
                <flux:error name="rowSpan" />

                <div class="flex flex-wrap justify-between gap-2">
                    @if ($editingId || $drafting)
                        <flux:button type="button" variant="ghost" wire:click="newSection">{{ $drafting ? 'Descartar' : 'Nueva' }}</flux:button>
                    @else
                        <span></span>
                    @endif
                    <flux:button type="submit" variant="primary" icon="check">Guardar sección</flux:button>
                </div>
            </form>

            <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800">
                <ul class="divide-y divide-zinc-200 dark:divide-zinc-700" data-test="plan-section-list">
                    @forelse ($sections as $section)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm" wire:key="section-{{ $section->id }}">
                            <div class="min-w-0">
                                <span class="font-medium">{{ $section->name }}</span>
                                @unless ($section->is_active)
                                    <flux:badge size="sm" color="zinc">Inactiva</flux:badge>
                                @endunless
                                <div class="text-xs text-zinc-500">{{ $counts[$section->id] ?? 0 }} cajas disponibles</div>
                            </div>
                            <div class="flex gap-1">
                                <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="edit({{ $section->id }})">Editar</flux:button>
                                <flux:button size="xs" variant="ghost" :icon="$section->is_active ? 'pause' : 'play'" wire:click="toggle({{ $section->id }})">{{ $section->is_active ? 'Desactivar' : 'Activar' }}</flux:button>
                                <flux:button size="xs" variant="ghost" icon="trash" wire:click="askDelete({{ $section->id }})">Eliminar</flux:button>
                            </div>
                        </li>
                    @empty
                        <li class="px-3 py-6 text-center text-sm text-zinc-500">Sin secciones.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <flux:modal name="delete-section" class="w-[calc(100vw-2rem)] md:w-[26rem]" data-test="delete-section-modal">
        <div class="space-y-5">
            <div class="flex items-start gap-3">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-red-500/10 text-red-600 dark:text-red-300">
                    <flux:icon name="trash" class="size-5" />
                </div>
                <div class="min-w-0">
                    <flux:heading size="lg">¿Eliminar la sección {{ $deleting?->name }}?</flux:heading>
                    <flux:text class="text-sm">Se quita del plano. Solo es posible si nunca se registraron cajas en ella; de lo contrario, desactívala.</flux:text>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:modal.close><flux:button variant="ghost" type="button" class="w-full sm:w-auto">Cancelar</flux:button></flux:modal.close>
                <flux:button variant="danger" icon="trash" wire:click="delete" wire:loading.attr="disabled" wire:target="delete" class="w-full sm:w-auto">Sí, eliminar</flux:button>
            </div>
        </div>
    </flux:modal>
</section>
