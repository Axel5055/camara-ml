<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresSuperAdmin;
use App\Models\AuditLog;
use App\Models\Box;
use App\Models\Chamber;
use App\Models\ChamberSection;
use App\Models\EntryItem;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Plano de la cámara')]
class ChamberPlan extends Component
{
    use RequiresSuperAdmin;

    public Chamber $chamber;

    public int $planColumns = 10;

    public int $planRows = 10;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $name = '';

    public int $gridColumn = 1;

    public int $gridRow = 1;

    public int $columnSpan = 1;

    public int $rowSpan = 1;

    /** A rectangle was drawn on the plan and waits to be saved as a new section. */
    public bool $drafting = false;

    public function mount(Chamber $chamber): void
    {
        $this->chamber = $chamber->refresh();
        $this->planColumns = $chamber->plan_columns;
        $this->planRows = $chamber->plan_rows;
    }

    public function savePlanSize(): void
    {
        $this->validate([
            'planColumns' => ['required', 'integer', 'min:1', 'max:30'],
            'planRows' => ['required', 'integer', 'min:1', 'max:30'],
        ], [], ['planColumns' => 'las columnas', 'planRows' => 'las filas']);

        $outside = $this->chamber->sections()
            ->where(fn ($query) => $query
                ->whereRaw('grid_column + column_span - 1 > ?', [$this->planColumns])
                ->orWhereRaw('grid_row + row_span - 1 > ?', [$this->planRows]))
            ->value('name');

        if ($outside !== null) {
            $this->addError('planColumns', "La sección {$outside} quedaría fuera del plano. Muévela o redúcela primero.");

            return;
        }

        $old = ['plan_columns' => $this->chamber->plan_columns, 'plan_rows' => $this->chamber->plan_rows];
        $this->chamber->update(['plan_columns' => $this->planColumns, 'plan_rows' => $this->planRows]);
        AuditLog::record(Auth::user(), 'chamber.plan_resized', $this->chamber, $old, ['plan_columns' => $this->planColumns, 'plan_rows' => $this->planRows]);

        Flux::toast(text: 'Tamaño del plano guardado.', variant: 'success');
    }

    /**
     * One column or row more or less, from the buttons above the plan.
     */
    public function stepPlan(string $axis, int $delta): void
    {
        $this->resetErrorBag();
        $this->planColumns = $this->chamber->plan_columns;
        $this->planRows = $this->chamber->plan_rows;

        $property = $axis === 'rows' ? 'planRows' : 'planColumns';
        $this->{$property} = max(1, min(30, $this->{$property} + ($delta <=> 0)));

        $this->savePlanSize();
    }

    /**
     * A rectangle drawn on empty cells: it fills the form with its place and a suggested name, ready to save.
     */
    public function drawSection(int $column, int $row, int $columnSpan, int $rowSpan): void
    {
        $this->newSection();

        if (($error = $this->placementError($column, $row, $columnSpan, $rowSpan, null)) !== null) {
            $this->addError('operation', $error);

            return;
        }

        [$this->gridColumn, $this->gridRow, $this->columnSpan, $this->rowSpan] = [$column, $row, $columnSpan, $rowSpan];
        $this->name = $this->suggestedName();
        $this->drafting = true;
    }

    /**
     * A section dragged or stretched on the plan; it is saved right away.
     */
    public function placeSection(int $id, int $column, int $row, int $columnSpan, int $rowSpan): void
    {
        $this->resetErrorBag();
        $section = $this->chamber->sections()->findOrFail($id);

        if (($error = $this->placementError($column, $row, $columnSpan, $rowSpan, $section->id)) !== null) {
            $this->addError('operation', $error);

            return;
        }

        $section->update(['grid_column' => $column, 'grid_row' => $row, 'column_span' => $columnSpan, 'row_span' => $rowSpan]);

        if ($section->wasChanged()) {
            AuditLog::record(Auth::user(), 'chamber_section.updated', $section, null, $section->getChanges());
        }

        if ($this->editingId === $section->id) {
            $this->edit($section->id);
        }
    }

    /**
     * Why a rectangle cannot hold a section, or null when it is free.
     */
    private function placementError(int $column, int $row, int $columnSpan, int $rowSpan, ?int $ignoreId): ?string
    {
        if (min($column, $row, $columnSpan, $rowSpan) < 1
            || $column + $columnSpan - 1 > $this->chamber->plan_columns
            || $row + $rowSpan - 1 > $this->chamber->plan_rows) {
            return 'La sección se sale del plano.';
        }

        $clash = $this->chamber->sections()->get()
            ->first(fn (ChamberSection $other): bool => $other->id !== $ignoreId && $other->overlaps($column, $row, $columnSpan, $rowSpan));

        return $clash === null ? null : "Se encima con la sección {$clash->name}.";
    }

    /**
     * Follows the numbering of the last section created (R4 → R5), or starts at A1.
     */
    private function suggestedName(): string
    {
        $names = $this->chamber->sections()->orderBy('id')->pluck('name');
        preg_match('/^(.*?)(\d+)$/u', (string) $names->last(), $parts);
        $prefix = $parts[1] ?? 'A';
        $number = 1;

        while ($names->contains($prefix.$number)) {
            $number++;
        }

        return $prefix.$number;
    }

    public function newSection(): void
    {
        $this->reset('editingId', 'name', 'drafting');
        $this->gridColumn = 1;
        $this->gridRow = 1;
        $this->columnSpan = 1;
        $this->rowSpan = 1;
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $section = $this->chamber->sections()->findOrFail($id);

        $this->editingId = $section->id;
        $this->drafting = false;
        $this->name = $section->name;
        $this->gridColumn = $section->grid_column;
        $this->gridRow = $section->grid_row;
        $this->columnSpan = $section->column_span;
        $this->rowSpan = $section->row_span;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->name = mb_strtoupper(trim($this->name));

        $this->validate([
            'name' => ['required', 'string', 'max:40', Rule::unique('chamber_sections', 'name')->where('chamber_id', $this->chamber->id)->ignore($this->editingId)],
            'gridColumn' => ['required', 'integer', 'min:1', 'max:'.$this->chamber->plan_columns],
            'gridRow' => ['required', 'integer', 'min:1', 'max:'.$this->chamber->plan_rows],
            'columnSpan' => ['required', 'integer', 'min:1', 'max:'.$this->chamber->plan_columns],
            'rowSpan' => ['required', 'integer', 'min:1', 'max:'.$this->chamber->plan_rows],
        ], [], ['name' => 'el nombre', 'gridColumn' => 'la columna', 'gridRow' => 'la fila', 'columnSpan' => 'el ancho', 'rowSpan' => 'el alto']);

        if (($error = $this->placementError($this->gridColumn, $this->gridRow, $this->columnSpan, $this->rowSpan, $this->editingId)) !== null) {
            $this->addError('columnSpan', $error);

            return;
        }

        $attributes = [
            'name' => $this->name,
            'grid_column' => $this->gridColumn,
            'grid_row' => $this->gridRow,
            'column_span' => $this->columnSpan,
            'row_span' => $this->rowSpan,
        ];

        if ($this->editingId !== null) {
            $section = $this->chamber->sections()->findOrFail($this->editingId);
            $section->update($attributes);
            AuditLog::record(Auth::user(), 'chamber_section.updated', $section, null, $section->getChanges());
        } else {
            $section = $this->chamber->sections()->create($attributes);
            AuditLog::record(Auth::user(), 'chamber_section.created', $section, null, $attributes);
        }

        $this->newSection();
        Flux::toast(text: 'Sección guardada.', variant: 'success');
    }

    public function toggle(int $id): void
    {
        $section = $this->chamber->sections()->findOrFail($id);
        $section->update(['is_active' => ! $section->is_active]);
        AuditLog::record(Auth::user(), 'chamber_section.updated', $section, null, ['is_active' => $section->is_active]);
    }

    public function askDelete(int $id): void
    {
        $this->deletingId = $this->chamber->sections()->findOrFail($id)->id;
        Flux::modal('delete-section')->show();
    }

    /**
     * A section can only be deleted while nothing was ever placed in it; otherwise it is deactivated.
     */
    public function delete(): void
    {
        $id = (int) $this->deletingId;
        Flux::modal('delete-section')->close();
        $section = $this->chamber->sections()->findOrFail($id);

        if (Box::query()->where('chamber_section_id', $section->id)->exists() || EntryItem::query()->where('chamber_section_id', $section->id)->exists()) {
            $this->addError('operation', "La sección {$section->name} ya tiene cajas registradas: desactívala en lugar de eliminarla.");

            return;
        }

        AuditLog::record(Auth::user(), 'chamber_section.deleted', $section, $section->only(['name', 'grid_column', 'grid_row', 'column_span', 'row_span']), null);
        $section->delete();

        if ($this->editingId === $id) {
            $this->newSection();
        }

        $this->deletingId = null;
        Flux::toast(text: 'Sección eliminada.', variant: 'success');
    }

    public function render(): View
    {
        $this->chamber->refresh()->load('branch');

        return view('livewire.admin.chamber-plan', [
            'sections' => $this->chamber->sections()->orderBy('grid_row')->orderBy('grid_column')->get(),
            'deleting' => $this->deletingId ? $this->chamber->sections()->find($this->deletingId) : null,
            'counts' => Box::query()
                ->where('current_chamber_id', $this->chamber->id)
                ->where('status', 'available')
                ->whereNotNull('chamber_section_id')
                ->selectRaw('chamber_section_id, count(*) as total')
                ->groupBy('chamber_section_id')
                ->pluck('total', 'chamber_section_id')
                ->map(fn ($total): int => (int) $total)
                ->all(),
        ]);
    }
}
