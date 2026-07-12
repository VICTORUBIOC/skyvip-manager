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
        Schema::table('flights', function (Blueprint $table) {
            $table->timestamp('scheduled_departure_at')->nullable()->change();
        });

        DB::table('quotes')
            ->where('status', 'approved')
            ->update(['status' => 'sent']);

        DB::table('quotes')
            ->whereIn('status', ['rejected', 'cancelled', 'expired'])
            ->update(['status' => 'dismissed']);

        DB::table('quote_status_history')
            ->where('from_status', 'approved')
            ->update(['from_status' => 'sent']);

        DB::table('quote_status_history')
            ->where('to_status', 'approved')
            ->update(['to_status' => 'sent']);

        DB::table('quote_status_history')
            ->whereIn('from_status', ['rejected', 'cancelled', 'expired'])
            ->update(['from_status' => 'dismissed']);

        DB::table('quote_status_history')
            ->whereIn('to_status', ['rejected', 'cancelled', 'expired'])
            ->update(['to_status' => 'dismissed']);
    }
};
