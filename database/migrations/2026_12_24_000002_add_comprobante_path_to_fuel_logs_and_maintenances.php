<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_logs', function (Blueprint $table): void {
            $table->string('comprobante_path', 255)->nullable()->after('horometro');
        });

        Schema::table('maintenances', function (Blueprint $table): void {
            $table->string('comprobante_path', 255)->nullable()->after('descripcion');
        });
    }

    public function down(): void
    {
        Schema::table('fuel_logs', function (Blueprint $table): void {
            $table->dropColumn('comprobante_path');
        });

        Schema::table('maintenances', function (Blueprint $table): void {
            $table->dropColumn('comprobante_path');
        });
    }
};
