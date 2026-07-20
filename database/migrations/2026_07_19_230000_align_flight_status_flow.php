<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Equivalencias usadas:
     * confirmed -> authorized, porque el tablero ya mostraba ese estado como "Autorizado".
     * in_progress -> in_flight, porque representaba el vuelo activo.
     * completed -> post_flight, porque era el punto previo al cierre operacional.
     * administratively_closed -> closed, porque representaba el cierre final.
     */
    public function up(): void
    {
        $this->replaceStatus('confirmed', 'authorized');
        $this->replaceStatus('in_progress', 'in_flight');
        $this->replaceStatus('completed', 'post_flight');
        $this->replaceStatus('administratively_closed', 'closed');
    }

    public function down(): void
    {
        $this->replaceStatus('authorized', 'confirmed');
        $this->replaceStatus('in_flight', 'in_progress');
        $this->replaceStatus('post_flight', 'completed');
        $this->replaceStatus('closed', 'administratively_closed');
    }

    private function replaceStatus(string $from, string $to): void
    {
        DB::table('flights')
            ->where('status', $from)
            ->update(['status' => $to]);

        DB::table('flight_status_history')
            ->where('from_status', $from)
            ->update(['from_status' => $to]);

        DB::table('flight_status_history')
            ->where('to_status', $from)
            ->update(['to_status' => $to]);
    }
};
