<?php

namespace App\Models;

use App\Observers\ProductObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(ProductObserver::class)]
class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'images',
        'price',
        'stock',
        'section_id',
    ];

    protected $casts = [
        'price' => 'int',
        'images' => 'array',
    ];

    /**
     * Get the section that owns the Product
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function scopeSearch(Builder $query, string $search = ''): void
    {
        $query->where('name', 'LIKE', '%'.addcslashes($search, '\\%_').'%');
    }

    protected function inStock(): Attribute
    {
        return Attribute::get(fn (): bool => $this->stock > 0);
    }

    public function imageUrl(?string $image = null): string
    {
        $image ??= $this->images[0] ?? null;

        return $image
            ? asset('storage/'.$image)
            : asset('srcs/product-placeholder.svg');
    }
}
