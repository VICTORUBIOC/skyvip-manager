<?php

use App\Enums\Alerts\AlertSeverity;
use App\Enums\Finance\FinancialCategory;
use App\Enums\Fuel\FuelMovementType;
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
        Schema::create('student_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('target_flight_hours', 8, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('name');
            $table->index('is_active');
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_program_id')->constrained('student_programs')->restrictOnDelete();
            $table->date('started_on');
            $table->date('completed_on')->nullable();
            $table->string('status')->default('active');
            $table->decimal('credited_flight_hours', 8, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['student_program_id', 'status']);
        });

        Schema::create('student_flight_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->restrictOnDelete();
            $table->foreignId('flight_id')->constrained('flights')->restrictOnDelete();
            $table->decimal('credited_flight_hours', 8, 2);
            $table->timestamp('credited_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['student_enrollment_id', 'flight_id'], 'student_credit_enrollment_flight_unique');
        });

        Schema::create('fuel_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('airport_id')->nullable()->constrained('airports')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('name');
            $table->index('is_active');
        });

        Schema::create('fuel_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fuel_location_id')->constrained('fuel_locations')->restrictOnDelete();
            $table->foreignId('flight_id')->nullable()->constrained('flights')->restrictOnDelete();
            $table->foreignId('aircraft_id')->nullable()->constrained('aircraft')->restrictOnDelete();
            $table->string('type')->default(FuelMovementType::Issue->value);
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_cost', 12, 4)->nullable();
            $table->char('currency', 3)->default('USD');
            $table->timestamp('occurred_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['fuel_location_id', 'occurred_at']);
            $table->index(['flight_id', 'type']);
            $table->index(['aircraft_id', 'occurred_at']);
        });

        Schema::create('maintenance_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_model_id')->nullable()->constrained('aircraft_models')->restrictOnDelete();
            $table->foreignId('aircraft_id')->nullable()->constrained('aircraft')->restrictOnDelete();
            $table->string('name');
            $table->string('counter_basis')->nullable();
            $table->decimal('interval_hours', 10, 2)->nullable();
            $table->unsignedInteger('interval_days')->nullable();
            $table->boolean('blocks_aircraft')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['aircraft_id', 'is_active']);
            $table->index(['aircraft_model_id', 'is_active']);
        });

        Schema::create('maintenance_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_rule_id')->nullable()->constrained('maintenance_rules')->restrictOnDelete();
            $table->foreignId('aircraft_id')->constrained('aircraft')->restrictOnDelete();
            $table->foreignId('flight_id')->nullable()->constrained('flights')->restrictOnDelete();
            $table->string('status')->default('open');
            $table->string('title');
            $table->decimal('due_hobbs_hours', 10, 2)->nullable();
            $table->decimal('due_flight_hours', 10, 2)->nullable();
            $table->date('due_on')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['aircraft_id', 'status']);
            $table->index(['maintenance_rule_id', 'status']);
        });

        Schema::create('flight_financial_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_id')->constrained('flights')->restrictOnDelete();
            $table->string('category')->default(FinancialCategory::DirectCost->value);
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('USD');
            $table->json('snapshot')->nullable();
            $table->timestamps();

            $table->index(['flight_id', 'category']);
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->string('severity')->default(AlertSeverity::Info->value);
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('status')->default('open');
            $table->foreignId('flight_id')->nullable()->constrained('flights')->restrictOnDelete();
            $table->foreignId('aircraft_id')->nullable()->constrained('aircraft')->restrictOnDelete();
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['severity', 'status']);
            $table->index(['flight_id', 'status']);
            $table->index(['aircraft_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('flight_financial_entries');
        Schema::dropIfExists('maintenance_events');
        Schema::dropIfExists('maintenance_rules');
        Schema::dropIfExists('fuel_movements');
        Schema::dropIfExists('fuel_locations');
        Schema::dropIfExists('student_flight_credits');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('student_programs');
    }
};
