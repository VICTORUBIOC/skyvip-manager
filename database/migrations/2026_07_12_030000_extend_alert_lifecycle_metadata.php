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
        Schema::table('alerts', function (Blueprint $table) {
            $table->string('type')->nullable()->after('id');
            $table->string('fingerprint')->nullable()->after('source')->unique();
            $table->foreignId('flight_checklist_id')
                ->nullable()
                ->after('aircraft_id')
                ->constrained('flight_checklists')
                ->restrictOnDelete();
            $table->timestamp('detected_at')->nullable()->after('assigned_to_user_id');
            $table->foreignId('acknowledged_by_user_id')
                ->nullable()
                ->after('acknowledged_at')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('resolved_by_user_id')
                ->nullable()
                ->after('resolved_at')
                ->constrained('users')
                ->restrictOnDelete();
            $table->text('resolution_notes')->nullable()->after('resolved_by_user_id');

            $table->index(['type', 'status']);
            $table->index(['detected_at']);
        });

        DB::table('alerts')
            ->whereNull('detected_at')
            ->update([
                'type' => DB::raw('source'),
                'fingerprint' => DB::raw('source'),
                'detected_at' => DB::raw('created_at'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->dropIndex(['type', 'status']);
            $table->dropIndex(['detected_at']);
            $table->dropUnique(['fingerprint']);
            $table->dropConstrainedForeignId('flight_checklist_id');
            $table->dropConstrainedForeignId('acknowledged_by_user_id');
            $table->dropConstrainedForeignId('resolved_by_user_id');
            $table->dropColumn([
                'type',
                'fingerprint',
                'detected_at',
                'resolution_notes',
            ]);
        });
    }
};
