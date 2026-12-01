<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Measurement extends Model
{
    protected $fillable = [
        'height_cm',
        'weight_kg',
        'bmi',
    ];

    protected $casts = [
        'height_cm' => 'float',
        'weight_kg' => 'float',
        'bmi' => 'float',
    ];
}