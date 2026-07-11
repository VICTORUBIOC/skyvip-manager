<?php

use App\Enums\Checklists\ChecklistStatus;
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
        Schema::create('checklist_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_model_id')->nullable()->constrained('aircraft_models')->restrictOnDelete();
            $table->string('name');
            $table->string('phase', 64);
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['name', 'phase', 'version']);
            $table->index(['is_active', 'phase']);
        });

        Schema::create('checklist_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_template_id')->constrained('checklist_templates')->restrictOnDelete();
            $table->string('section')->nullable();
            $table->string('label');
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->boolean('is_critical')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['checklist_template_id', 'sort_order']);
        });

        Schema::create('flight_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_id')->constrained('flights')->restrictOnDelete();
            $table->foreignId('checklist_template_id')->nullable()->constrained('checklist_templates')->restrictOnDelete();
            $table->string('status')->default(ChecklistStatus::Pending->value);
            $table->string('name_snapshot');
            $table->string('phase_snapshot', 64);
            $table->unsignedInteger('version_snapshot')->nullable();
            $table->foreignId('started_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('completed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['flight_id', 'status']);
        });

        Schema::create('flight_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_checklist_id')->constrained('flight_checklists')->restrictOnDelete();
            $table->foreignId('checklist_template_item_id')->nullable()->constrained('checklist_template_items')->restrictOnDelete();
            $table->string('status')->default(ChecklistStatus::Pending->value);
            $table->string('section_snapshot')->nullable();
            $table->string('label_snapshot');
            $table->text('description_snapshot')->nullable();
            $table->boolean('is_required_snapshot')->default(true);
            $table->boolean('is_critical_snapshot')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('completed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['flight_checklist_id', 'status']);
            $table->index(['flight_checklist_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flight_checklist_items');
        Schema::dropIfExists('flight_checklists');
        Schema::dropIfExists('checklist_template_items');
        Schema::dropIfExists('checklist_templates');
    }
};
