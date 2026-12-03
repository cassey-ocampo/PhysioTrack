<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->decimal('target_weight', 6, 2)->nullable();
            $table->decimal('target_bmi', 5, 2)->nullable();
            $table->unsignedInteger('daily_calories')->default(2000);
            $table->unsignedInteger('daily_protein_g')->default(100);
            $table->unsignedInteger('daily_carbs_g')->default(250);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};