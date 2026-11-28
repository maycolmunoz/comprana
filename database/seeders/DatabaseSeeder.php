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
            ->each(function ($product) use ($sectionIds) {
                $product->section_id = $sectionIds[array_rand($sectionIds)];
                $product->save();
            });

        if (app()->isLocal()) {
            $this->call(DemoUserSeeder::class);
        }
    }
}
