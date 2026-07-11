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
        Schema::create('aircraft_models', function (Blueprint $table) {
            $table->id();
            $table->string('manufacturer');
            $table->string('name');
            $table->string('variant')->nullable();
            $table->string('icao_type_code', 16)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['manufacturer', 'name', 'variant']);
        });

        Schema::create('aircraft', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_model_id')->constrained('aircraft_models')->restrictOnDelete();
            $table->string('registration')->unique();
            $table->string('serial_number')->nullable()->unique();
            $table->string('display_name')->nullable();
            $table->decimal('current_hobbs_hours', 10, 2)->default(0);
            $table->decimal('current_flight_hours', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['aircraft_model_id', 'is_active']);
        });

        Schema::create('pilots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->string('license_number')->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'name']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('document_reference')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'name']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'name']);
        });

        Schema::create('airports', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'code']);
        });

        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('origin_airport_id')->constrained('airports')->restrictOnDelete();
            $table->foreignId('destination_airport_id')->constrained('airports')->restrictOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['origin_airport_id', 'destination_airport_id']);
            $table->index(['is_active', 'name']);
        });

        Schema::create('flight_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->boolean('is_training')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'is_training']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flight_types');
        Schema::dropIfExists('routes');
        Schema::dropIfExists('airports');
        Schema::dropIfExists('students');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('pilots');
        Schema::dropIfExists('aircraft');
        Schema::dropIfExists('aircraft_models');
    }
};
