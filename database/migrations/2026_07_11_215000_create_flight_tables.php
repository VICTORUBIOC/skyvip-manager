<?php

use App\Enums\Flights\FlightStatus;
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
        Schema::create('flights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->nullable()->constrained('quotes')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('students')->restrictOnDelete();
            $table->foreignId('aircraft_id')->constrained('aircraft')->restrictOnDelete();
            $table->foreignId('route_id')->nullable()->constrained('routes')->restrictOnDelete();
            $table->foreignId('flight_type_id')->constrained('flight_types')->restrictOnDelete();
            $table->foreignId('pilot_id')->nullable()->constrained('pilots')->restrictOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained('pilots')->restrictOnDelete();
            $table->string('status')->default(FlightStatus::Scheduled->value);
            $table->timestamp('scheduled_departure_at');
            $table->timestamp('scheduled_arrival_at')->nullable();
            $table->timestamp('actual_departure_at')->nullable();
            $table->timestamp('actual_arrival_at')->nullable();
            $table->unsignedSmallInteger('passenger_count')->default(0);
            $table->text('dispatch_notes')->nullable();
            $table->text('operational_notes')->nullable();
            $table->timestamp('operationally_closed_at')->nullable();
            $table->timestamp('administratively_closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'scheduled_departure_at']);
            $table->index(['aircraft_id', 'scheduled_departure_at']);
            $table->index(['pilot_id', 'scheduled_departure_at']);
            $table->index(['instructor_id', 'scheduled_departure_at']);
            $table->unique('quote_id');
        });

        Schema::create('flight_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_id')->constrained('flights')->restrictOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['flight_id', 'created_at']);
        });

        Schema::create('flight_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_id')->constrained('flights')->restrictOnDelete();
            $table->decimal('hobbs_start', 10, 2)->nullable();
            $table->decimal('hobbs_end', 10, 2)->nullable();
            $table->decimal('flight_start', 10, 2)->nullable();
            $table->decimal('flight_end', 10, 2)->nullable();
            $table->unsignedSmallInteger('flight_minutes')->nullable();
            $table->unsignedSmallInteger('hobbs_minutes')->nullable();
            $table->decimal('fuel_before', 10, 2)->nullable();
            $table->decimal('fuel_after', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('flight_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flight_parameters');
        Schema::dropIfExists('flight_status_history');
        Schema::dropIfExists('flights');
    }
};
