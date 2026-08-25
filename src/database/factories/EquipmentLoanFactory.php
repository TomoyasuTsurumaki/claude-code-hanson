<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentLoan>
 */
class EquipmentLoanFactory extends Factory
{
    protected $model = EquipmentLoan::class;

    /**
     * 既定は「貸出中（期限まで7日）」の状態。
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'equipment_id' => Equipment::factory(),
            'borrower_name' => fake()->name(),
            'loan_date' => today()->subDays(3),
            'due_date' => today()->addDays(7),
            'returned_at' => null,
        ];
    }

    /**
     * 返却期限を「今日から $days 日後」に設定する（負の値で過去日）。
     */
    public function dueInDays(int $days): static
    {
        return $this->state(fn (): array => [
            'due_date' => today()->addDays($days),
        ]);
    }

    /**
     * 未返却かつ期限を $days 日超過した状態。
     */
    public function overdue(int $days = 3): static
    {
        return $this->state(fn (): array => [
            'due_date' => today()->subDays($days),
            'returned_at' => null,
        ]);
    }

    /**
     * 返却済みの状態。
     */
    public function returned(): static
    {
        return $this->state(fn (): array => [
            'returned_at' => now(),
        ]);
    }
}
