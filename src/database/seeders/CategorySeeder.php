<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    /**
     * 冪等性について：
     * コンテナ起動のたびに `migrate --seed` として呼ばれる想定のため、
     * 既にデータが入っている場合は何もせず終了する（二重投入を防ぐ）。
     */
    public function run(): void
    {
        if (DB::table('categories')->exists()) {
            $this->command?->info('CategorySeeder: 既にデータが存在するためスキップします。');

            return;
        }

        foreach (['PC', 'ネットワーク機器', 'AV機器', 'スマートフォン'] as $name) {
            DB::table('categories')->insert([
                'name' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
