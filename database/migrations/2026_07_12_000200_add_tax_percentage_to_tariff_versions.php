<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tariff_versions', function (Blueprint $table) {
            if (! Schema::hasColumn('tariff_versions', 'tax_percentage')) {
                $table->decimal('tax_percentage', 6, 3)
                    ->nullable()
                    ->after('currency');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tariff_versions', function (Blueprint $table) {
            if (Schema::hasColumn('tariff_versions', 'tax_percentage')) {
                $table->dropColumn('tax_percentage');
            }
        });
    }
};
