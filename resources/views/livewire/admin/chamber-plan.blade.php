<section class="mx-auto w-full max-w-7xl space-y-6">
    <x-page-header icon="map" :title="'Plano · '.$chamber->name" :description="$chamber->branch->name.' · Dibuja las secciones (racks) vistas desde arriba. Al dar entrada se elige en cuál queda cada grupo de cajas.'">
        <flux:button :href="route('admin.chambers')" wire:navigate icon="arrow-left">Cámaras</flux:button>
    </x-page-header>

    <flux:error name="operation" />

    <div class="flex flex-col gap-6 xl:flex-row xl:items-start">
        <div class="min-w-0 flex-1 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <flux:heading size="lg">Plano ({{ $chamber->plan_columns }} × {{ $chamber->plan_rows }})</flux:heading>
                <flux:text class="text-xs">Toca una sección para editarla. El número es la cantidad de cajas disponibles.</flux:text>
            </div>

            @if ($sections->isEmpty())
                <flux:callout icon="information-circle" color="zinc">
                    <flux:callout.text>Esta cámara aún no tiene secciones; mientras no tenga ninguna activa, las entradas no piden sección.</flux:callout.text>
                </flux:callout>
            @endif

            <x-chamber-plan :chamber="$chamber" :sections="$sections" :selected="$editingId" action="edit" :counts="$counts" />

            <div class="space-y-2 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-800">
                <div class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Tamaño del plano (cuadrícula)</div>
                <form wire:submit="savePlanSize" class="flex flex-wrap items-end gap-3">
                    <flux:input wire:model="planColumns" type="number" min="1" max="30" label="Columnas" class="w-28" />
                    <flux:input wire:model="planRows" type="number" min="1" max="30" label="Filas" class="w-28" />
                    <flux:button type="submit" icon="check">Guardar tamaño</flux:button>
                </form>
                <flux:error name="planColumns" />
                <flux:error name="planRows" />
            </div>
        </div>

        <div class="w-full shrink-0 space-y-4 xl:w-96">
            <form wire:submit="save" class="space-y-4 rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-700 dark:bg-zinc-800">
                <flux:heading size="lg">{{ $editingId ? 'Editar sección' : 'Nueva sección' }}</flux:heading>

                <flux:input wire:model="name" label="Nombre" placeholder="Ej. A1" class="uppercase" required />

                <div class="grid grid-cols-2 gap-3">
                    <flux:input wire:model="gridColumn" type="number" min="1" label="Columna (desde la izquierda)" />
                    <flux:input wire:model="gridRow" type="number" min="1" label="Fila (desde arriba)" />
                    <flux:input wire:model="columnSpan" type="number" min="1" label="Ancho (columnas)" />
                    <flux:input wire:model="rowSpan" type="number" min="1" label="Alto (filas)" />
                </div>
                <flux:error name="gridColumn" />
                <flux:error name="gridRow" />
                <flux:error name="columnSpan" />
                <flux:error name="rowSpan" />

                <div class="flex flex-wrap justify-between gap-2">
                    @if ($editingId)
                        <flux:button type="button" variant="ghost" wire:click="newSection">Nueva</flux:button>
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
