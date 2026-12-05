<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('measurements')) {
            Schema::create('measurements', function (Blueprint $table) {
                $table->id();
                $table->decimal('height', 6, 2);
                $table->decimal('weight', 6, 2);
                $table->decimal('bmi', 5, 2)->nullable();
                $table->string('sensor_id')->default('physiotrack-01');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('measurements');
    }
};
