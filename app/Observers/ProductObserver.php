<?php

namespace App\Observers;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

class ProductObserver
{
    public function deleting(Product $product): void
    {
        foreach ($product->images ?? [] as $image) {
            $isUsedByAnotherProduct = Product::whereKeyNot($product->id)
                ->whereJsonContains('images', $image)
                ->exists();

            if (! $isUsedByAnotherProduct) {
                Storage::disk('public')->delete($image);
            }
        }
    }
}
