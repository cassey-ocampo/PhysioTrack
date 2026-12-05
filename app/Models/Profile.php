<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'birth_date',
        'height_cm',
        'primary_sensor_id',
    ];
}