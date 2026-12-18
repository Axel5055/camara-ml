<?php

namespace App\Models;

use Database\Factories\ChamberSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A rectangle of a chamber's floor plan (one or several racks) where boxes are placed.
 *
 * @property int $id
 * @property int $chamber_id
 * @property string $name
 * @property int $grid_column
 * @property int $grid_row
 * @property int $column_span
 * @property int $row_span
 * @property bool $is_active
 * @property-read Chamber $chamber
 */
#[Fillable(['chamber_id', 'name', 'grid_column', 'grid_row', 'column_span', 'row_span', 'is_active'])]
class ChamberSection extends Model
{
    /** @use HasFactory<ChamberSectionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return BelongsTo<Chamber, $this>
     */
    public function chamber(): BelongsTo
    {
        return $this->belongsTo(Chamber::class);
    }

    /**
     * @return HasMany<Box, $this>
     */
    public function boxes(): HasMany
    {
        return $this->hasMany(Box::class);
    }

    /**
     * Where the given boxes are on the plan, as "A1 (3), B2 (1)"; empty when none of them has a section. A section
     * only counts while the box is still in the chamber it belongs to.
     *
     * @param  Builder<Box>  $boxes
     */
    public static function locationsOf(Builder $boxes): string
    {
        ['sections' => $sections, 'counts' => $counts, 'unplaced' => $unplaced] = self::placementOf($boxes);

        if ($counts === []) {
            return '';
        }

        $parts = $sections->sortBy('name', SORT_NATURAL)->map(fn (self $section): string => "{$section->name} ({$counts[$section->id]})")->values()->all();

        return implode(', ', $unplaced > 0 ? [...$parts, "sin sección ({$unplaced})"] : $parts);
    }

    /**
     * The sections holding any of the given boxes, how many each one holds (by section id) and how many boxes are
     * outside the plan.
     *
     * @param  Builder<Box>  $boxes
     * @return array{sections: Collection<int, self>, counts: array<int, int>, unplaced: int}
     */
    public static function placementOf(Builder $boxes): array
    {
        $rows = $boxes->toBase()->reorder()
            ->selectRaw('chamber_section_id as section_id, current_chamber_id as chamber_id, count(*) as boxes')
            ->groupBy('chamber_section_id', 'current_chamber_id')
            ->get();

        $sections = self::query()->findMany($rows->pluck('section_id')->filter()->all(), ['id', 'chamber_id', 'name'])->keyBy('id');
        $counts = [];
        $unplaced = 0;

        foreach ($rows as $row) {
            $section = $sections->get($row->section_id);

            if ($section !== null && $section->chamber_id === (int) $row->chamber_id) {
                $counts[$section->id] = (int) $row->boxes;
            } else {
                $unplaced += (int) $row->boxes;
            }
        }

        return ['sections' => $sections->only(array_keys($counts))->values(), 'counts' => $counts, 'unplaced' => $unplaced];
    }

    /**
     * Whether this section covers any cell that the given rectangle (1-based grid coordinates) also covers.
     */
    public function overlaps(int $column, int $row, int $columnSpan, int $rowSpan): bool
    {
        return $column < $this->grid_column + $this->column_span
            && $this->grid_column < $column + $columnSpan
            && $row < $this->grid_row + $this->row_span
            && $this->grid_row < $row + $rowSpan;
    }
}
