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
        Schema::table('fuel_movements', function (Blueprint $table) {
            $table->string('source')->nullable()->after('type');
            $table->unique(['flight_id', 'source'], 'fuel_movements_flight_source_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fuel_movements', function (Blueprint $table) {
            $table->dropUnique('fuel_movements_flight_source_unique');
            $table->dropColumn('source');
        });
    }
};
