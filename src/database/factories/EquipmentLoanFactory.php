<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use Illuminate\Database\Eloquent\Factories\Factory;

class EquipmentLoanFactory extends Factory
{
    protected $model = EquipmentLoan::class;

    public function definition(): array
    {
        return [
            'equipment_id' => Equipment::factory(),
            'borrower_name' => fake()->name(),
            'loan_date' => today()->subDays(7),
            'due_date' => today()->addDays(7),
            'returned_at' => null,
        ];
    }

    public function returned(): static
    {
        return $this->state([
            'returned_at' => now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state([
            'due_date' => today()->subDay(),
            'returned_at' => null,
        ]);
    }
}
