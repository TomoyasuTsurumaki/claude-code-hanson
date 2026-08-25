<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentLoan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LoanIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // 日付依存のロジックなので「今日」を固定する
        Carbon::setTestNow('2026-08-25 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * 指定した返却期限を持つ未返却の貸出を作る。
     */
    private function lendingDueOn(string $dueDate, string $equipmentName): EquipmentLoan
    {
        return EquipmentLoan::factory()->create([
            'equipment_id' => Equipment::factory()->create(['name' => $equipmentName]),
            'due_date' => $dueDate,
            'returned_at' => null,
        ]);
    }

    public function test_期限が前日の未返却は延滞中になる(): void
    {
        $loan = $this->lendingDueOn('2026-08-24', '延滞PC');

        $this->assertTrue($loan->isOverdue());
        $this->assertSame(EquipmentLoan::STATUS_OVERDUE, $loan->status);
        $this->assertSame(1, $loan->overdue_days);
    }

    public function test_期限が当日の未返却は貸出中になる(): void
    {
        $loan = $this->lendingDueOn('2026-08-25', '当日PC');

        $this->assertFalse($loan->isOverdue());
        $this->assertSame(EquipmentLoan::STATUS_LENDING, $loan->status);
        $this->assertSame(0, $loan->overdue_days);
    }

    public function test_期限が翌日の未返却は貸出中になる(): void
    {
        $loan = $this->lendingDueOn('2026-08-26', '翌日PC');

        $this->assertFalse($loan->isOverdue());
        $this->assertSame(EquipmentLoan::STATUS_LENDING, $loan->status);
    }

    public function test_期限を過ぎて返却されたものは返却済み扱いになる(): void
    {
        $loan = EquipmentLoan::factory()->overdue(10)->returned()->create();

        $this->assertFalse($loan->isOverdue());
        $this->assertSame(EquipmentLoan::STATUS_RETURNED, $loan->status);
        $this->assertSame(0, $loan->overdue_days);
    }

    public function test_超過日数が返却期限からの日数になる(): void
    {
        $loan = $this->lendingDueOn('2026-08-18', '7日超過PC');

        $this->assertSame(7, $loan->overdue_days);
        $this->assertStringContainsString('延滞中（7日超過）', $this->get('/loans')->getContent());
    }

    public function test_絞り込みなしで全件表示される(): void
    {
        $this->createOneOfEach();

        $response = $this->get('/loans');

        $response->assertOk()
            ->assertSee('延滞PC')
            ->assertSee('期限内PC')
            ->assertSee('返却済みPC');
    }

    public function test_不正なステータスは全件表示になる(): void
    {
        $this->createOneOfEach();

        $response = $this->get('/loans?status=foo');

        $response->assertOk()
            ->assertSee('延滞PC')
            ->assertSee('期限内PC')
            ->assertSee('返却済みPC');
    }

    public function test_空のステータスは全件表示になる(): void
    {
        $this->createOneOfEach();

        $response = $this->get('/loans?status=');

        $response->assertOk()
            ->assertSee('延滞PC')
            ->assertSee('期限内PC')
            ->assertSee('返却済みPC');
    }

    public function test_延滞中で絞り込むと延滞のみ表示される(): void
    {
        $this->createOneOfEach();

        $response = $this->get('/loans?status=overdue');

        $response->assertOk()
            ->assertSee('延滞PC')
            ->assertDontSee('期限内PC')
            ->assertDontSee('返却済みPC');
    }

    public function test_貸出中で絞り込むと期限内のみ表示される(): void
    {
        $this->createOneOfEach();

        $response = $this->get('/loans?status=lending');

        $response->assertOk()
            ->assertSee('期限内PC')
            ->assertDontSee('延滞PC')
            ->assertDontSee('返却済みPC');
    }

    public function test_返却済みで絞り込むと返却済みのみ表示される(): void
    {
        $this->createOneOfEach();

        $response = $this->get('/loans?status=returned');

        $response->assertOk()
            ->assertSee('返却済みPC')
            ->assertDontSee('延滞PC')
            ->assertDontSee('期限内PC');
    }

    public function test_該当0件のときメッセージが表示される(): void
    {
        $this->lendingDueOn('2026-08-26', '期限内PC');

        $this->get('/loans?status=overdue')
            ->assertOk()
            ->assertSee('該当する貸出はありません。');
    }

    public function test_選択肢の件数が全体の集計値になる(): void
    {
        $this->createOneOfEach();
        // 絞り込んでも件数は全体の集計のまま
        $this->lendingDueOn('2026-08-20', '延滞PC2');

        $content = $this->get('/loans?status=returned')->getContent();

        $this->assertStringContainsString('すべて (4)', $content);
        $this->assertStringContainsString('貸出中 (1)', $content);
        $this->assertStringContainsString('延滞中 (2)', $content);
        $this->assertStringContainsString('返却済み (1)', $content);
    }

    public function test_返却後のリダイレクト先に絞り込みが引き継がれる(): void
    {
        $loan = $this->lendingDueOn('2026-08-18', '延滞PC');

        $this->post("/loans/{$loan->id}/return", ['status' => 'overdue'])
            ->assertRedirect('/loans?status=overdue');

        $this->assertNotNull($loan->fresh()->returned_at);
    }

    public function test_返却時に不正な絞り込み値はallに正規化される(): void
    {
        $loan = $this->lendingDueOn('2026-08-18', '延滞PC');

        $this->post("/loans/{$loan->id}/return", ['status' => 'foo'])
            ->assertRedirect('/loans?status=all');
    }

    /**
     * 延滞中 / 期限内 / 返却済み を1件ずつ作る。
     */
    private function createOneOfEach(): void
    {
        $this->lendingDueOn('2026-08-18', '延滞PC');
        $this->lendingDueOn('2026-08-26', '期限内PC');

        EquipmentLoan::factory()->returned()->create([
            'equipment_id' => Equipment::factory()->create(['name' => '返却済みPC']),
            'due_date' => '2026-08-20',
        ]);
    }
}
