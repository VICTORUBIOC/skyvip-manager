<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tariff_payment_methods')) {
            Schema::create('tariff_payment_methods', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tariff_version_id')->constrained('tariff_versions')->restrictOnDelete();
                $table->string('code', 64);
                $table->string('name');
                $table->decimal('discount_percentage', 6, 3)->nullable();
                $table->decimal('surcharge_percentage', 6, 3)->nullable();
                $table->decimal('amount', 12, 2)->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['tariff_version_id', 'code'], 'tariff_payment_methods_tariff_code_unique');
                $table->index(['is_active', 'code']);
            });
        }

        Schema::table('tariff_surcharges', function (Blueprint $table) {
            if (! Schema::hasColumn('tariff_surcharges', 'aircraft_id')) {
                $table->foreignId('aircraft_id')
                    ->nullable()
                    ->after('tariff_version_id')
                    ->constrained('aircraft')
                    ->restrictOnDelete();
            }

            if (! Schema::hasColumn('tariff_surcharges', 'route_id')) {
                $table->foreignId('route_id')
                    ->nullable()
                    ->after('aircraft_id')
                    ->constrained('routes')
                    ->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tariff_payment_methods');

        Schema::table('tariff_surcharges', function (Blueprint $table) {
            if (Schema::hasColumn('tariff_surcharges', 'route_id')) {
                $table->dropConstrainedForeignId('route_id');
            }

            if (Schema::hasColumn('tariff_surcharges', 'aircraft_id')) {
                $table->dropConstrainedForeignId('aircraft_id');
            }
        });
    }
};
