<?php

namespace App\Models\Labs\Production;

use Database\Factories\Labs\Production\ProductionCounterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductionCounter extends Model
{
    /** @use HasFactory<ProductionCounterFactory> */
    use HasFactory;

    protected $fillable = ['name', 'value'];
}
