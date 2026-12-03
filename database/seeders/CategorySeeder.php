<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/** Flyway V1 category rows. */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Trọ', 'slug' => 'tro', 'description' => 'Phòng trọ và nhà trọ'],
            ['name' => 'Nhà', 'slug' => 'nha', 'description' => 'Nhà ở, nhà cho thuê và nhà bán'],
            ['name' => 'Đất', 'slug' => 'dat', 'description' => 'Đất ở và các loại đất khác'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
