<?php

namespace Database\Factories;

use App\Models\Tax;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaxFactory extends Factory
{
    protected $model = Tax::class;

    public function definition(): array
    {
        return [
            'name' => 'Impuesto '.$this->faker->unique()->word(),
            'code' => strtoupper($this->faker->unique()->lexify('T???')),
            'country_code' => 'CO',
            'type' => Tax::PERCENT,
            'rate' => 10,
            'active' => true,
        ];
    }

    public function fixed(float $amount, string $currency = 'COP'): static
    {
        return $this->state(['type' => Tax::FIXED, 'rate' => null, 'amount' => $amount, 'currency' => $currency]);
    }
}
