<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->unsignedSmallInteger('passenger_count')->default(0)->after('flight_type_id');
        });

        Schema::create('quote_cost_concepts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('category', 64);
            $table->boolean('is_billable_by_default')->default(true);
            $table->boolean('is_internal_cost_by_default')->default(false);
            $table->boolean('is_taxable_by_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'category']);
        });

        Schema::create('quote_associated_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->restrictOnDelete();
            $table->foreignId('quote_cost_concept_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->string('category', 64);
            $table->string('description')->nullable();
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_amount', 12, 4);
            $table->decimal('total_amount', 12, 2);
            $table->boolean('is_billable')->default(true);
            $table->boolean('is_internal_cost')->default(false);
            $table->boolean('is_taxable')->default(false);
            $table->text('notes')->nullable();
            $table->json('snapshot')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['quote_id', 'sort_order']);
            $table->index(['quote_id', 'is_billable']);
        });

        Schema::create('quote_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->restrictOnDelete();
            $table->string('type', 32);
            $table->unsignedSmallInteger('version');
            $table->string('filename');
            $table->string('path');
            $table->string('mime_type', 128)->default('application/pdf');
            $table->boolean('is_current')->default(true);
            $table->foreignId('generated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('generated_at');
            $table->json('snapshot');
            $table->timestamps();

            $table->unique(['quote_id', 'type', 'version'], 'quote_document_version_unique');
            $table->index(['quote_id', 'type', 'is_current']);
        });

        DB::table('quote_cost_concepts')->insert([
            ['code' => 'airport_fee', 'name' => 'Tasa aeroportuaria', 'category' => 'airport_fee', 'is_billable_by_default' => true, 'is_internal_cost_by_default' => false, 'is_taxable_by_default' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'waiting_time', 'name' => 'Hora de espera', 'category' => 'waiting_time', 'is_billable_by_default' => true, 'is_internal_cost_by_default' => false, 'is_taxable_by_default' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'per_diem', 'name' => 'Viático', 'category' => 'per_diem', 'is_billable_by_default' => false, 'is_internal_cost_by_default' => true, 'is_taxable_by_default' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'refill', 'name' => 'Refill', 'category' => 'refill', 'is_billable_by_default' => false, 'is_internal_cost_by_default' => true, 'is_taxable_by_default' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'miscellaneous', 'name' => 'Gasto varios', 'category' => 'miscellaneous', 'is_billable_by_default' => false, 'is_internal_cost_by_default' => true, 'is_taxable_by_default' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_documents');
        Schema::dropIfExists('quote_associated_costs');
        Schema::dropIfExists('quote_cost_concepts');

        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn('passenger_count');
        });
    }
};
