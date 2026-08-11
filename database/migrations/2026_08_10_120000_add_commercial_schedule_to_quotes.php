<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table): void {
            if (! Schema::hasColumn('quotes', 'commercial_departure_at')) {
                $table->timestamp('commercial_departure_at')->nullable()->after('is_round_trip');
            }

            if (! Schema::hasColumn('quotes', 'commercial_return_at')) {
                $table->timestamp('commercial_return_at')->nullable()->after('commercial_departure_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table): void {
            if (Schema::hasColumn('quotes', 'commercial_return_at')) {
                $table->dropColumn('commercial_return_at');
            }

            if (Schema::hasColumn('quotes', 'commercial_departure_at')) {
                $table->dropColumn('commercial_departure_at');
            }
        });
    }
};
