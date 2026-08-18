<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_passengers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->restrictOnDelete();
            $table->string('document_type', 32);
            $table->string('document_number', 64);
            $table->string('names');
            $table->timestamps();

            $table->unique(['quote_id', 'document_type', 'document_number'], 'quote_passenger_document_unique');
            $table->index('quote_id');
        });

        Schema::create('flight_passengers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_id')->constrained()->restrictOnDelete();
            $table->foreignId('quote_passenger_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('document_type', 32);
            $table->string('document_number', 64);
            $table->string('names');
            $table->timestamps();

            $table->unique(['flight_id', 'document_type', 'document_number'], 'flight_passenger_document_unique');
            $table->index('flight_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_passengers');
        Schema::dropIfExists('quote_passengers');
    }
};
