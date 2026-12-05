<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Measurement extends Model
{
    protected $fillable = [
        'user_id',
        'weight',
        'height',
        'bmi',
        'sensor_id',
    ];
}