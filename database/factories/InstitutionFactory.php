<?php

namespace Database\Factories;

use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Institution>
 */
class InstitutionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Dinas '.fake()->unique()->words(2, true);

        return [
            'name' => $name,
            'name_key' => Institution::keyFor($name),
            'pic_name' => fake()->name(),
            'pic_email' => fake()->safeEmail(),
            'pic_phone' => '08'.fake()->numerify('##########'),
        ];
    }
}
