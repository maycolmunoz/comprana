<?php

namespace App\Observers;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

class ProductObserver
{
    public function updated(Product $product): void
    {
        $original = $product->getOriginal('images');

        if (is_string($original)) {
            $original = json_decode($original, true);
        }

        $removed = array_diff($original ?? [], $product->images ?? []);

        foreach ($removed as $image) {
            $this->deleteIfUnused($product, $image);
        }
    }

    public function deleting(Product $product): void
    {
        foreach ($product->images ?? [] as $image) {
            $this->deleteIfUnused($product, $image);
        }
    }

    private function deleteIfUnused(Product $product, string $image): void
    {
        $isUsedByAnotherProduct = Product::whereKeyNot($product->id)
            ->whereJsonContains('images', $image)
            ->exists();

        if (! $isUsedByAnotherProduct) {
            Storage::disk('public')->delete($image);
        }
    }
}
