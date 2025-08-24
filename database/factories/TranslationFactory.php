<?php

namespace Database\Factories;

use App\Models\Translation;
use Illuminate\Database\Eloquent\Factories\Factory;

class TranslationFactory extends Factory
{
    protected $model = Translation::class;

    public function definition(): array
    {
        $locale = $this->faker->randomElement(['en','fr','es']);
        return [
            't_key' => 'key.' . $this->faker->unique()->uuid(),
            'locale' => $locale,
            'content' => $this->faker->sentence(),
        ];
        }
}
