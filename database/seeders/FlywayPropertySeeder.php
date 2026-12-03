<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Property;
use Illuminate\Database\Seeder;

/** The five listings the Java database holds after Flyway V3, V4 and V13. */
class FlywayPropertySeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(__DIR__.'/data/flyway_properties.json'), true, 512, JSON_THROW_ON_ERROR);
        $categoryIds = Category::pluck('id', 'slug');

        foreach ($rows as $row) {
            $property = Property::find($row['id']) ?? new Property();
            $property->forceFill([
                'id' => $row['id'],
                'broker_id' => AccountSeeder::BROKER_ID,
                'category_id' => $categoryIds[$row['category']],
                'title' => $row['title'],
                'address' => $row['address'],
                'price' => $row['price'],
                'status' => 'AVAILABLE',
                'attributes' => $row['attributes'],
            ])->save();
        }
    }
}
