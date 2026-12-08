<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RecipeCategorySeeder::class);
        $this->call(RecipeDemoSeeder::class);
    }
}
