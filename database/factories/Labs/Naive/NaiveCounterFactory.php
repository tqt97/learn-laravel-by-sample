<?php

namespace Database\Factories\Labs\Naive;

use App\Models\Labs\Naive\NaiveCounter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NaiveCounter>
 */
class NaiveCounterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Naive Counter',
            'value' => 0,
        ];
    }
}
