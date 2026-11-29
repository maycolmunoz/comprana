<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Section;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(ShieldSeeder::class);

        $this->call(SectionSeeder::class);

        $sectionIds = Section::pluck('id')->all();

        Product::factory(40)
            ->make()
            ->each(function (Product $product, int $index) use ($sectionIds): void {
                $product->section_id = $sectionIds[array_rand($sectionIds)];
                $product->stock = in_array($index, [4, 17, 30], true) ? 0 : $product->stock;
                $product->save();
            });

        if (app()->isLocal()) {
            $this->call(DemoUserSeeder::class);
        }
    }
}
