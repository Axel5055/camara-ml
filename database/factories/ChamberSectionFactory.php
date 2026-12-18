<?php

namespace Database\Factories;

use App\Models\Chamber;
use App\Models\ChamberSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChamberSection>
 */
class ChamberSectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'chamber_id' => Chamber::factory(),
            'name' => 'S'.fake()->unique()->numberBetween(1, 99999),
            'grid_column' => 1,
            'grid_row' => 1,
            'column_span' => 1,
            'row_span' => 1,
            'is_active' => true,
        ];
    }
}
