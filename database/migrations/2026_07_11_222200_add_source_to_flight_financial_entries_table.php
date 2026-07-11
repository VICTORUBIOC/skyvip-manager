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
        Schema::table('flight_financial_entries', function (Blueprint $table) {
            $table->string('source')->nullable()->after('category');
            $table->unique(['flight_id', 'category', 'source'], 'flight_financial_entries_source_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('flight_financial_entries', function (Blueprint $table) {
            $table->dropUnique('flight_financial_entries_source_unique');
            $table->dropColumn('source');
        });
    }
};
