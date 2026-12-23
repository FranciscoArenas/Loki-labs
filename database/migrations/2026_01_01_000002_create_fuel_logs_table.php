<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipments')->cascadeOnDelete();
            $table->dateTime('fecha_hora');
            $table->decimal('litros', 10, 2);
            $table->unsignedInteger('monto_clp');
            $table->decimal('horometro', 10, 2);
            $table->timestamps();

            $table->index(['equipment_id', 'fecha_hora']);
            $table->index(['equipment_id', 'horometro']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_logs');
    }
};
