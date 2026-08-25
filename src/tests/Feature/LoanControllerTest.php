<?php

namespace Tests\Feature;

use App\Models\EquipmentLoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_shows_all_loans(): void
    {
        EquipmentLoan::factory()->create();
        EquipmentLoan::factory()->returned()->create();
        EquipmentLoan::factory()->overdue()->create();

        $response = $this->get('/loans');

        $response->assertStatus(200);
        $response->assertViewHas('loans', fn ($loans) => $loans->count() === 3);
    }

    public function test_index_filters_by_lending(): void
    {
        EquipmentLoan::factory()->create(['due_date' => today()->addDay()]);
        EquipmentLoan::factory()->returned()->create();

        $response = $this->get('/loans?status=lending');

        $response->assertStatus(200);
        $response->assertViewHas('loans', fn ($loans) => $loans->count() === 1);
    }

    public function test_index_filters_by_returned(): void
    {
        EquipmentLoan::factory()->create();
        EquipmentLoan::factory()->returned()->create();

        $response = $this->get('/loans?status=returned');

        $response->assertStatus(200);
        $response->assertViewHas('loans', fn ($loans) => $loans->count() === 1);
    }

    public function test_index_filters_by_overdue(): void
    {
        EquipmentLoan::factory()->create(['due_date' => today()->addDay()]);
        EquipmentLoan::factory()->returned()->create();
        EquipmentLoan::factory()->overdue()->create();

        $response = $this->get('/loans?status=overdue');

        $response->assertStatus(200);
        $response->assertViewHas('loans', fn ($loans) => $loans->count() === 1);
    }

    public function test_overdue_loan_shows_overdue_label(): void
    {
        EquipmentLoan::factory()->overdue()->create();

        $response = $this->get('/loans');

        $response->assertStatus(200);
        $response->assertSee('延滞中');
    }

    public function test_filter_nav_shows_active_status(): void
    {
        $response = $this->get('/loans?status=lending');

        $response->assertStatus(200);
        $response->assertSee('貸出中');
    }
}
