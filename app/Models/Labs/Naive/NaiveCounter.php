<?php

namespace App\Models\Labs\Naive;

use Database\Factories\Labs\Naive\NaiveCounterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NaiveCounter extends Model
{
    /** @use HasFactory<NaiveCounterFactory> */
    use HasFactory;

    protected $fillable = ['name', 'value'];
}
