<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('profiles', 'height_cm')) {
                $table->decimal('height_cm', 6, 2)->nullable();
            }
            if (! Schema::hasColumn('profiles', 'primary_sensor_id')) {
                $table->string('primary_sensor_id')->default('physiotrack-01');
            }
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            if (Schema::hasColumn('profiles', 'height_cm')) {
                $table->dropColumn('height_cm');
            }
            if (Schema::hasColumn('profiles', 'primary_sensor_id')) {
                $table->dropColumn('primary_sensor_id');
            }
        });
    }
};