<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('waiting_time_settings')) {
            if (! Schema::hasTable('fuel_advance_applications')) {
                Schema::create('fuel_advance_applications', function (Blueprint $table): void {
                    $table->id();
                    $table->foreignId('fuel_advance_id')->constrained()->restrictOnDelete();
                    $table->foreignId('fuel_movement_id')->constrained()->restrictOnDelete();
                    $table->decimal('gallons_applied', 10, 2);
                    $table->decimal('amount_applied', 12, 2);
                    $table->timestamps();
                    $table->unique(['fuel_advance_id', 'fuel_movement_id'], 'fuel_advance_movement_unique');
                    $table->index('fuel_movement_id');
                });
            }

            if (! Schema::hasIndex('fuel_advance_applications', 'fuel_advance_movement_unique')) {
                Schema::table('fuel_advance_applications', function (Blueprint $table): void {
                    $table->unique(['fuel_advance_id', 'fuel_movement_id'], 'fuel_advance_movement_unique');
                });
            }

            return;
        }

        Schema::create('waiting_time_settings', function (Blueprint $table): void {
            $table->id();
            $table->decimal('hourly_rate', 12, 4);
            $table->unsignedSmallInteger('grace_minutes')->default(0);
            $table->boolean('is_billable')->default(true);
            $table->boolean('is_internal_cost')->default(false);
            $table->boolean('is_taxable')->default(false);
            $table->boolean('is_active')->default(true);
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['is_active', 'effective_from']);
        });

        Schema::create('flight_waiting_times', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flight_id')->constrained()->restrictOnDelete();
            $table->foreignId('waiting_time_setting_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('ended_at');
            $table->unsignedInteger('total_minutes');
            $table->unsignedInteger('grace_minutes');
            $table->unsignedInteger('billable_minutes');
            $table->decimal('billable_hours', 10, 4);
            $table->decimal('hourly_rate', 12, 4);
            $table->decimal('total_amount', 12, 2);
            $table->boolean('is_billable')->default(true);
            $table->boolean('is_internal_cost')->default(false);
            $table->boolean('is_taxable')->default(false);
            $table->text('notes')->nullable();
            $table->json('snapshot');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['flight_id', 'started_at']);
        });

        Schema::create('flight_operational_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flight_id')->constrained()->restrictOnDelete();
            $table->foreignId('airport_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('category', 64);
            $table->string('description');
            $table->date('expense_date');
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_amount', 12, 4);
            $table->decimal('total_amount', 12, 2);
            $table->boolean('is_billable')->default(false);
            $table->boolean('is_internal_cost')->default(true);
            $table->boolean('is_included')->default(false);
            $table->boolean('is_taxable')->default(false);
            $table->string('receipt_path')->nullable();
            $table->string('reference_number', 128)->nullable();
            $table->text('notes')->nullable();
            $table->json('snapshot');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['flight_id', 'expense_date']);
            $table->index(['flight_id', 'category']);
        });

        Schema::create('collection_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('flight_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('paid_on');
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 64);
            $table->string('reference_number', 128)->nullable();
            $table->string('status', 32)->default('valid');
            $table->string('receipt_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('void_notes')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['paid_on', 'status']);
            $table->index(['quote_id', 'status']);
            $table->index(['flight_id', 'status']);
        });

        Schema::create('fuel_advances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fuel_location_id')->constrained('fuel_locations')->restrictOnDelete();
            $table->string('supplier');
            $table->date('paid_on');
            $table->decimal('amount_paid', 12, 2);
            $table->decimal('credited_gallons', 10, 2);
            $table->decimal('unit_cost', 12, 4);
            $table->string('receipt_path')->nullable();
            $table->string('reference_number', 128)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 32)->default('active');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['fuel_location_id', 'status', 'paid_on']);
        });

        Schema::create('fuel_tanker_loads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fuel_location_id')->constrained('fuel_locations')->restrictOnDelete();
            $table->foreignId('fuel_advance_id')->nullable()->constrained('fuel_advances')->restrictOnDelete();
            $table->string('supplier');
            $table->date('received_on');
            $table->string('load_number', 128);
            $table->decimal('gallons', 10, 2);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('unit_cost', 12, 4);
            $table->string('receipt_path')->nullable();
            $table->string('reference_number', 128)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['fuel_location_id', 'supplier', 'load_number'], 'fuel_tanker_load_number_unique');
            $table->index(['fuel_location_id', 'received_on']);
        });

        Schema::create('fuel_advance_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fuel_advance_id')->constrained()->restrictOnDelete();
            $table->foreignId('fuel_movement_id')->constrained()->restrictOnDelete();
            $table->decimal('gallons_applied', 10, 2);
            $table->decimal('amount_applied', 12, 2);
            $table->timestamps();
            $table->unique(['fuel_advance_id', 'fuel_movement_id'], 'fuel_advance_movement_unique');
            $table->index('fuel_movement_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_advance_applications');
        Schema::dropIfExists('fuel_tanker_loads');
        Schema::dropIfExists('fuel_advances');
        Schema::dropIfExists('collection_payments');
        Schema::dropIfExists('flight_operational_expenses');
        Schema::dropIfExists('flight_waiting_times');
        Schema::dropIfExists('waiting_time_settings');
    }
};
