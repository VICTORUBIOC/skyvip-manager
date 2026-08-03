<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_movements', function (Blueprint $table) {
            $table->date('movement_date')->nullable()->after('occurred_at');
            $table->decimal('total_cost', 14, 4)->nullable()->after('unit_cost');
            $table->foreignId('created_by')->nullable()->after('aircraft_id')->constrained('users')->restrictOnDelete();
            $table->index(['movement_date', 'type']);
        });
    }

    public function down(): void
    {
        Schema::table('fuel_movements', function (Blueprint $table) {
            $table->dropIndex(['movement_date', 'type']);
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['movement_date', 'total_cost']);
        });
    }
};
