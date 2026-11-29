<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    protected $fillable = [
        'name',
    ];

    public $timestamps = false;

    /**
     * Get all of the products for the Section
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
