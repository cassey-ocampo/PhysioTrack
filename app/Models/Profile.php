<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'birth_date',
        'bmr_sex',
        'height_cm',
        'primary_sensor_id',
        'profile_photo_path',
    ];
}
