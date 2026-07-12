<?php

use App\Enums\Customers\CustomerType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'customer_type')) {
                $table->string('customer_type', 16)
                    ->default(CustomerType::Person->value)
                    ->after('id');
            }

            if (! Schema::hasColumn('customers', 'identification_type')) {
                $table->string('identification_type', 32)->nullable()->after('customer_type');
            }

            if (! Schema::hasColumn('customers', 'identification_number')) {
                $table->string('identification_number', 64)->nullable()->after('identification_type');
            }

            if (! Schema::hasColumn('customers', 'first_name')) {
                $table->string('first_name')->nullable()->after('identification_number');
            }

            if (! Schema::hasColumn('customers', 'last_name')) {
                $table->string('last_name')->nullable()->after('first_name');
            }

            if (! Schema::hasColumn('customers', 'legal_name')) {
                $table->string('legal_name')->nullable()->after('last_name');
            }

            if (! Schema::hasColumn('customers', 'trade_name')) {
                $table->string('trade_name')->nullable()->after('legal_name');
            }

            if (! Schema::hasColumn('customers', 'address')) {
                $table->text('address')->nullable()->after('phone');
            }

            $table->unique('identification_number', 'customers_identification_number_unique');
        });

        if (! Schema::hasTable('billing_profiles')) {
            Schema::create('billing_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
                $table->string('profile_type', 16)->default(CustomerType::Person->value);
                $table->string('identification_type', 32)->nullable();
                $table->string('identification_number', 64)->nullable();
                $table->string('billing_name');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_default')->default(false);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['customer_id', 'is_active']);
                $table->index(['customer_id', 'is_default']);
            });
        }

        Schema::table('quotes', function (Blueprint $table) {
            if (! Schema::hasColumn('quotes', 'billing_profile_id')) {
                $table->foreignId('billing_profile_id')
                    ->nullable()
                    ->after('customer_id')
                    ->constrained('billing_profiles')
                    ->restrictOnDelete();
            }

            if (! Schema::hasColumn('quotes', 'billing_snapshot')) {
                $table->json('billing_snapshot')->nullable()->after('pricing_snapshot');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            if (Schema::hasColumn('quotes', 'billing_profile_id')) {
                $table->dropConstrainedForeignId('billing_profile_id');
            }

            if (Schema::hasColumn('quotes', 'billing_snapshot')) {
                $table->dropColumn('billing_snapshot');
            }
        });

        Schema::dropIfExists('billing_profiles');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique('customers_identification_number_unique');

            foreach ([
                'address',
                'trade_name',
                'legal_name',
                'last_name',
                'first_name',
                'identification_number',
                'identification_type',
                'customer_type',
            ] as $column) {
                if (Schema::hasColumn('customers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
