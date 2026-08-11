<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_reschedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quote_id')->constrained()->restrictOnDelete();
            $table->foreignId('changed_by_user_id')->constrained('users')->restrictOnDelete();
            $table->json('previous_schedule');
            $table->json('new_schedule');
            $table->string('reason');
            $table->text('notes')->nullable();
            $table->timestamp('rescheduled_at');
            $table->timestamps();

            $table->index(['quote_id', 'rescheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_reschedules');
    }
};
