<?php

namespace Database\Factories\Labs\Production;

use App\Models\Labs\Production\ProductionCounter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionCounter>
 */
class ProductionCounterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Production Counter',
            'value' => 0,
        ];
    }
}
