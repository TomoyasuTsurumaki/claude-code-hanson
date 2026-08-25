<?php

namespace Tests\Feature;

use App\Models\EquipmentLoan;
use Carbon\Carbon;
use Tests\TestCase;

class EquipmentLoanTest extends TestCase
{
    public function test_overdue_when_unreturned_and_past_due(): void
    {
        $loan = new EquipmentLoan();
        $loan->returned_at = null;
        $loan->due_date = Carbon::yesterday();

        $this->assertTrue($loan->isOverdue());
    }

    public function test_not_overdue_when_unreturned_and_due_in_future(): void
    {
        $loan = new EquipmentLoan();
        $loan->returned_at = null;
        $loan->due_date = Carbon::tomorrow();

        $this->assertFalse($loan->isOverdue());
    }

    public function test_not_overdue_when_returned_even_if_past_due(): void
    {
        $loan = new EquipmentLoan();
        $loan->returned_at = Carbon::now();
        $loan->due_date = Carbon::yesterday();

        $this->assertFalse($loan->isOverdue());
    }
}
