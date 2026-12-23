<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipments')->cascadeOnDelete();
            $table->string('tipo', 30);
            $table->date('fecha');
            $table->decimal('horometro', 10, 2);
            $table->unsignedInteger('costo_clp');
            $table->text('descripcion');
            $table->timestamps();

            $table->index(['equipment_id', 'fecha']);
            $table->index(['equipment_id', 'tipo', 'horometro']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenances');
    }
};
