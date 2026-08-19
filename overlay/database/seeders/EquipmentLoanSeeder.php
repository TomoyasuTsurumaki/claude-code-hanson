<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EquipmentLoanSeeder extends Seeder
{
    /**
     * 練習用の初期データ。
     * ポイント：equipment_loans に「既にレコードがある」状態を作っておくこと。
     * これにより、後からNOT NULLカラムを追加しようとすると
     * 既存行との整合性の問題にぶつかり、ハンズオンの学びどころになる。
     *
     * 冪等性について：
     * このSeederはコンテナ起動のたびに `migrate --seed` として呼ばれる想定のため、
     * 既にデータが入っている場合は何もせず終了する（二重投入を防ぐ）。
     */
    public function run(): void
    {
        if (DB::table('equipment')->exists()) {
            $this->command?->info('EquipmentLoanSeeder: 既にデータが存在するためスキップします。');

            return;
        }

        // CategorySeeder で投入済みのカテゴリ名からIDを引く
        $categoryIds = DB::table('categories')->pluck('id', 'name');

        $equipmentIds = [];

        foreach ([
            ['name' => 'ノートPC (ThinkPad X1)', 'category_id' => $categoryIds['PC'] ?? null],
            ['name' => 'モバイルWi-Fiルーター', 'category_id' => $categoryIds['ネットワーク機器'] ?? null],
            ['name' => 'プロジェクター', 'category_id' => $categoryIds['AV機器'] ?? null],
            ['name' => '会議室用マイクスピーカー', 'category_id' => $categoryIds['AV機器'] ?? null],
            ['name' => '検証用スマートフォン (iPhone)', 'category_id' => $categoryIds['スマートフォン'] ?? null],
        ] as $equipment) {
            $equipmentIds[] = DB::table('equipment')->insertGetId([
                ...$equipment,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $today = now()->startOfDay();

        $loans = [
            // 返却済み（延滞なく返却された過去の貸出）
            ['equipment_id' => $equipmentIds[0], 'borrower_name' => '山田太郎', 'loan_date' => $today->copy()->subDays(20), 'due_date' => $today->copy()->subDays(6), 'returned_at' => $today->copy()->subDays(7)],
            // 貸出中・期限内（まだ延滞していない）
            ['equipment_id' => $equipmentIds[1], 'borrower_name' => '佐藤花子', 'loan_date' => $today->copy()->subDays(3), 'due_date' => $today->copy()->addDays(4), 'returned_at' => null],
            // 返却済み（延滞なく返却された過去の貸出）
            ['equipment_id' => $equipmentIds[2], 'borrower_name' => '鈴木一郎', 'loan_date' => $today->copy()->subDays(10), 'due_date' => $today->copy()->subDays(3), 'returned_at' => $today->copy()->subDays(4)],
            // 貸出中・延滞中（期限超過だが未返却）
            ['equipment_id' => $equipmentIds[3], 'borrower_name' => '田中みどり', 'loan_date' => $today->copy()->subDays(14), 'due_date' => $today->copy()->subDays(7), 'returned_at' => null],
            // 貸出中・期限内（今日が期限日）
            ['equipment_id' => $equipmentIds[4], 'borrower_name' => '高橋健', 'loan_date' => $today->copy()->subDays(5), 'due_date' => $today->copy(), 'returned_at' => null],
        ];

        foreach ($loans as $loan) {
            DB::table('equipment_loans')->insert([
                'equipment_id' => $loan['equipment_id'],
                'borrower_name' => $loan['borrower_name'],
                'loan_date' => $loan['loan_date']->toDateString(),
                'due_date' => $loan['due_date']->toDateString(),
                'returned_at' => $loan['returned_at']?->toDateTimeString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
