<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Goal extends Model
{
    protected $fillable = [
        'user_id',
        'goal_type',
        'target_weight',
        'target_bmi',
        'daily_calories',
        'daily_protein_g',
        'daily_carbs_g',
        'daily_fats_g',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}