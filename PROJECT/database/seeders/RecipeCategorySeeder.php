<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class RecipeCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Món chính', 'Món khai vị', 'Món ăn vặt', 'Món chay', 'Tráng miệng', 'Đồ uống'] as $name) {
            Category::query()->firstOrCreate(['TENDANHMUC' => $name]);
        }
    }
}
