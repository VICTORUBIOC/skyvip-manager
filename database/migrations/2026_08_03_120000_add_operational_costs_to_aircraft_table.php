<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aircraft', function (Blueprint $table): void {
            $table->decimal('fuel_unit_cost', 12, 4)->nullable()->after('current_flight_hours');
            $table->decimal('aircraft_hourly_cost', 12, 4)->nullable()->after('fuel_unit_cost');
        });
    }

    public function down(): void
    {
        Schema::table('aircraft', function (Blueprint $table): void {
            $table->dropColumn(['fuel_unit_cost', 'aircraft_hourly_cost']);
        });
    }
};
