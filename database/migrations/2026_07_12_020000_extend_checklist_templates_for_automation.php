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
        Schema::table('checklist_templates', function (Blueprint $table) {
            $table->foreignId('flight_type_id')
                ->nullable()
                ->after('aircraft_model_id')
                ->constrained('flight_types')
                ->restrictOnDelete();
            $table->string('responsible_role', 64)->nullable()->after('phase');

            $table->index(['is_active', 'aircraft_model_id', 'flight_type_id'], 'checklist_templates_compatibility_index');
        });

        Schema::table('checklist_template_items', function (Blueprint $table) {
            $table->string('responsible_role', 64)->nullable()->after('description');
            $table->string('data_type', 32)->default('confirmation')->after('responsible_role');
        });

        Schema::table('flight_checklists', function (Blueprint $table) {
            $table->string('responsible_role_snapshot', 64)->nullable()->after('phase_snapshot');
            $table->unique('flight_id', 'flight_checklists_flight_id_unique');
        });

        Schema::table('flight_checklist_items', function (Blueprint $table) {
            $table->string('responsible_role_snapshot', 64)->nullable()->after('description_snapshot');
            $table->string('data_type_snapshot', 32)->default('confirmation')->after('responsible_role_snapshot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('flight_checklist_items', function (Blueprint $table) {
            $table->dropColumn(['responsible_role_snapshot', 'data_type_snapshot']);
        });

        Schema::table('flight_checklists', function (Blueprint $table) {
            $table->dropUnique('flight_checklists_flight_id_unique');
            $table->dropColumn('responsible_role_snapshot');
        });

        Schema::table('checklist_template_items', function (Blueprint $table) {
            $table->dropColumn(['responsible_role', 'data_type']);
        });

        Schema::table('checklist_templates', function (Blueprint $table) {
            $table->dropIndex('checklist_templates_compatibility_index');
            $table->dropConstrainedForeignId('flight_type_id');
            $table->dropColumn('responsible_role');
        });
    }
};
