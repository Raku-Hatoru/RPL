<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Merchant extends Model
{
    protected $fillable = ['app_id', 'name', 'address'];

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function modifiers(): HasMany
    {
        return $this->hasMany(Modifier::class);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(Table::class);
    }
}
