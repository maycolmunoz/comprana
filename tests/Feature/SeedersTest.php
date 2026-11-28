<?php

use App\Models\Section;
use Database\Seeders\SectionSeeder;

it('can run the section seeder more than once', function () {
    $this->seed(SectionSeeder::class);
    $this->seed(SectionSeeder::class);

    expect(Section::count())->toBe(10);
});
