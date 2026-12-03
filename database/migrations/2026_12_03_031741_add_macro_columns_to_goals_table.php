<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goals', function (Blueprint $table) {
            if (! Schema::hasColumn('goals', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('goals', 'goal_type')) {
                $table->string('goal_type', 30)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('goals', 'daily_calories')) {
                $table->unsignedInteger('daily_calories')->nullable();
            }
            if (! Schema::hasColumn('goals', 'daily_protein_g')) {
                $table->unsignedInteger('daily_protein_g')->nullable();
            }
            if (! Schema::hasColumn('goals', 'daily_carbs_g')) {
                $table->unsignedInteger('daily_carbs_g')->nullable();
            }
            if (! Schema::hasColumn('goals', 'daily_fats_g')) {
                $table->unsignedInteger('daily_fats_g')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('goals', function (Blueprint $table) {
            if (Schema::hasColumn('goals', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
            $columns = array_filter([
                'goal_type',
                'daily_calories',
                'daily_protein_g',
                'daily_carbs_g',
                'daily_fats_g',
            ], fn ($col) => Schema::hasColumn('goals', $col));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};  