<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('quote_flight_patterns')) {
        Schema::create('quote_flight_patterns', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->boolean('is_round_trip')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_round_trip', 'is_active']);
        });
        }

        if (! Schema::hasTable('quote_flight_pattern_legs')) {
        Schema::create('quote_flight_pattern_legs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_flight_pattern_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('route_strategy', 32);
            $table->timestamps();
            $table->unique(['quote_flight_pattern_id', 'sequence'], 'quote_flight_pattern_leg_sequence_unique');
        });
        }

        if (! Schema::hasTable('flight_operations')) {
        Schema::create('flight_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->restrictOnDelete()->unique();
            $table->foreignId('quote_flight_pattern_id')->constrained()->restrictOnDelete();
            $table->timestamps();
        });
        }

        if (! Schema::hasColumn('quotes', 'is_round_trip')) {
            Schema::table('quotes', function (Blueprint $table) {
                $table->boolean('is_round_trip')->default(false)->after('flight_type_id');
            });
        }

        if (! Schema::hasColumn('flights', 'flight_operation_id')) {
            Schema::table('flights', function (Blueprint $table) {
                $table->dropForeign(['quote_id']);
                $table->dropUnique('flights_quote_id_unique');
                $table->index('quote_id');
                $table->foreign('quote_id')->references('id')->on('quotes')->restrictOnDelete();
                $table->foreignId('flight_operation_id')->nullable()->after('quote_id')->constrained('flight_operations')->restrictOnDelete();
                $table->unsignedSmallInteger('leg_number')->nullable()->after('flight_operation_id');
                $table->unique(['flight_operation_id', 'leg_number'], 'flight_operation_leg_unique');
            });
        }

        if (! Schema::hasColumn('flight_parameters', 'no_incidents_declared')) {
            Schema::table('flight_parameters', function (Blueprint $table) {
                $table->boolean('no_incidents_declared')->default(false)->after('notes');
            });
        }

        if (! Schema::hasColumn('fuel_movements', 'reference_number')) {
            Schema::table('fuel_movements', function (Blueprint $table) {
                $table->string('reference_number', 128)->nullable()->after('total_cost');
            });
        }

        DB::table('quote_flight_patterns')->upsert([
            ['code' => 'one_way', 'name' => 'Solo ida', 'is_round_trip' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'round_trip', 'name' => 'Ida y regreso', 'is_round_trip' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ], ['code'], ['name', 'is_round_trip', 'is_active', 'updated_at']);

        $patterns = DB::table('quote_flight_patterns')->pluck('id', 'code');
        DB::table('quote_flight_pattern_legs')->upsert([
            ['quote_flight_pattern_id' => $patterns['one_way'], 'sequence' => 1, 'route_strategy' => 'quoted_route', 'created_at' => now(), 'updated_at' => now()],
            ['quote_flight_pattern_id' => $patterns['round_trip'], 'sequence' => 1, 'route_strategy' => 'quoted_route', 'created_at' => now(), 'updated_at' => now()],
            ['quote_flight_pattern_id' => $patterns['round_trip'], 'sequence' => 2, 'route_strategy' => 'reverse_route', 'created_at' => now(), 'updated_at' => now()],
        ], ['quote_flight_pattern_id', 'sequence'], ['route_strategy', 'updated_at']);
    }

    public function down(): void
    {
        Schema::table('fuel_movements', function (Blueprint $table) {
            $table->dropColumn('reference_number');
        });

        Schema::table('flight_parameters', function (Blueprint $table) {
            $table->dropColumn('no_incidents_declared');
        });

        Schema::table('flights', function (Blueprint $table) {
            $table->dropUnique('flight_operation_leg_unique');
            $table->dropConstrainedForeignId('flight_operation_id');
            $table->dropColumn('leg_number');
            $table->unique('quote_id');
        });

        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn('is_round_trip');
        });

        Schema::dropIfExists('flight_operations');
        Schema::dropIfExists('quote_flight_pattern_legs');
        Schema::dropIfExists('quote_flight_patterns');
    }
};
