<?php

use App\Models\Product;
use App\Models\Section;
use Database\Seeders\SectionSeeder;

it('can run the section seeder more than once', function () {
    $this->seed(SectionSeeder::class);
    $this->seed(SectionSeeder::class);

    expect(Section::count())->toBe(10);
});

it('seeds a few products without stock and spreads them out', function () {
    $this->seed();

    $outOfStockIds = Product::where('stock', 0)->orderBy('id')->pluck('id');
    $latestIds = Product::orderByDesc('id')->limit(3)->pluck('id');

    expect($outOfStockIds)->toHaveCount(3)
        ->and($outOfStockIds->intersect($latestIds))->toBeEmpty();
});
