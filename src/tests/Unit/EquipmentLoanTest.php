<?php

namespace Tests\Unit;

use App\Models\EquipmentLoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentLoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_lending_loan_has_lending_status(): void
    {
        $loan = EquipmentLoan::factory()->create([
            'due_date' => today()->addDays(3),
        ]);

        $this->assertFalse($loan->is_overdue);
        $this->assertEquals('lending', $loan->status);
    }

    public function test_returned_loan_has_returned_status(): void
    {
        $loan = EquipmentLoan::factory()->returned()->create();

        $this->assertFalse($loan->is_overdue);
        $this->assertEquals('returned', $loan->status);
    }

    public function test_overdue_loan_has_overdue_status(): void
    {
        $loan = EquipmentLoan::factory()->overdue()->create();

        $this->assertTrue($loan->is_overdue);
        $this->assertEquals('overdue', $loan->status);
    }

    public function test_returned_loan_past_due_is_not_overdue(): void
    {
        $loan = EquipmentLoan::factory()->create([
            'due_date' => today()->subDays(3),
            'returned_at' => now(),
        ]);

        $this->assertFalse($loan->is_overdue);
        $this->assertEquals('returned', $loan->status);
    }

    public function test_scope_lending(): void
    {
        EquipmentLoan::factory()->create(['due_date' => today()->addDay()]);
        EquipmentLoan::factory()->returned()->create();
        EquipmentLoan::factory()->overdue()->create();

        $this->assertCount(2, EquipmentLoan::lending()->get());
    }

    public function test_scope_returned(): void
    {
        EquipmentLoan::factory()->create();
        EquipmentLoan::factory()->returned()->create();

        $this->assertCount(1, EquipmentLoan::returned()->get());
    }

    public function test_scope_overdue(): void
    {
        EquipmentLoan::factory()->create(['due_date' => today()->addDay()]);
        EquipmentLoan::factory()->returned()->create();
        EquipmentLoan::factory()->overdue()->create();

        $this->assertCount(1, EquipmentLoan::overdue()->get());
    }
}
