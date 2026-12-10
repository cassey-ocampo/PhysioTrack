<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('measurements', function (Blueprint $table): void {
            $table->unsignedTinyInteger('age')->nullable()->after('user_id');
            $table->decimal('height', 6, 2)->nullable()->change();
            $table->decimal('weight', 6, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('measurements')->whereNull('height')->orWhereNull('weight')->exists()) {
            throw new RuntimeException('Cannot make sensor measurements required while failed readings remain stored.');
        }

        Schema::table('measurements', function (Blueprint $table): void {
            $table->dropColumn('age');
            $table->decimal('height', 6, 2)->nullable(false)->change();
            $table->decimal('weight', 6, 2)->nullable(false)->change();
        });
    }
};
