<?php

use App\Enums\Quotes\QuoteStatus;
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
        $this->createTableIfMissing('tariff_versions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->char('currency', 3)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'starts_on']);
        });

        $this->createTableIfMissing('aircraft_hourly_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tariff_version_id')->constrained('tariff_versions')->restrictOnDelete();
            $table->foreignId('aircraft_id')->constrained('aircraft')->restrictOnDelete();
            $table->decimal('hourly_rate', 12, 2);
            $table->decimal('minimum_hours', 8, 2)->default(0);
            $table->char('currency', 3)->default('USD');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tariff_version_id', 'aircraft_id'], 'ahr_tariff_aircraft_unique');
        });

        $this->createTableIfMissing('aircraft_route_estimates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tariff_version_id')->constrained('tariff_versions')->restrictOnDelete();
            $table->foreignId('aircraft_id')->constrained('aircraft')->restrictOnDelete();
            $table->foreignId('route_id')->constrained('routes')->restrictOnDelete();
            $table->unsignedSmallInteger('estimated_flight_minutes');
            $table->unsignedSmallInteger('estimated_hobbs_minutes')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tariff_version_id', 'aircraft_id', 'route_id'], 'are_tariff_aircraft_route_unique');
        });

        $this->ensureUniqueIndex(
            'aircraft_route_estimates',
            'are_tariff_aircraft_route_unique',
            ['tariff_version_id', 'aircraft_id', 'route_id'],
        );

        $this->createTableIfMissing('tariff_surcharges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tariff_version_id')->constrained('tariff_versions')->restrictOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->decimal('amount', 12, 2)->nullable();
            $table->decimal('percentage', 6, 3)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tariff_version_id', 'code'], 'tariff_surcharges_tariff_code_unique');
            $table->index(['is_active', 'code']);
        });

        $this->createTableIfMissing('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('tariff_version_id')->nullable()->constrained('tariff_versions')->restrictOnDelete();
            $table->foreignId('aircraft_id')->nullable()->constrained('aircraft')->restrictOnDelete();
            $table->foreignId('route_id')->nullable()->constrained('routes')->restrictOnDelete();
            $table->foreignId('flight_type_id')->nullable()->constrained('flight_types')->restrictOnDelete();
            $table->string('status')->default(QuoteStatus::Draft->value);
            $table->unsignedSmallInteger('quoted_flight_minutes')->nullable();
            $table->unsignedSmallInteger('quoted_hobbs_minutes')->nullable();
            $table->decimal('base_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('surcharge_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->char('currency', 3)->default('USD');
            $table->json('pricing_snapshot')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['customer_id', 'status']);
        });

        $this->createTableIfMissing('quote_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained('quotes')->restrictOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->string('category', 64);
            $table->decimal('amount', 12, 2);
            $table->json('snapshot')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['quote_id', 'category']);
        });

        $this->createTableIfMissing('quote_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained('quotes')->restrictOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['quote_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quote_status_history');
        Schema::dropIfExists('quote_charges');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('tariff_surcharges');
        Schema::dropIfExists('aircraft_route_estimates');
        Schema::dropIfExists('aircraft_hourly_rates');
        Schema::dropIfExists('tariff_versions');
    }

    private function createTableIfMissing(string $tableName, callable $definition): void
    {
        if (Schema::hasTable($tableName)) {
            return;
        }

        Schema::create($tableName, $definition);
    }

    /**
     * @param  list<string>  $columns
     */
    private function ensureUniqueIndex(string $tableName, string $indexName, array $columns): void
    {
        if ($this->indexExists($tableName, $indexName)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
            $table->unique($columns, $indexName);
        });
    }

    private function indexExists(string $tableName, string $indexName): bool
    {
        foreach (Schema::getIndexes($tableName) as $index) {
            if (($index['name'] ?? null) === $indexName) {
                return true;
            }
        }

        return false;
    }
};
