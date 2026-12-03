<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goals', function (Blueprint $table) {
            if (! Schema::hasColumn('goals', 'target_weight')) {
                $table->decimal('target_weight', 5, 1)->nullable()->after('goal_type');
            }
            if (! Schema::hasColumn('goals', 'target_bmi')) {
                $table->decimal('target_bmi', 4, 1)->nullable()->after('target_weight');
            }
        });
    }

    public function down(): void
    {
        Schema::table('goals', function (Blueprint $table) {
            $columns = array_filter([
                'target_weight',
                'target_bmi',
            ], fn ($col) => Schema::hasColumn('goals', $col));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};