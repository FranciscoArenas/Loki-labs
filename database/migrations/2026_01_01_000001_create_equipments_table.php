<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipments', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_interno', 50)->unique();
            $table->string('tipo', 30)->index();
            $table->string('patente', 20)->nullable()->index();
            $table->string('marca', 100);
            $table->string('modelo', 100);
            $table->decimal('horometro_actual', 10, 2)->default(0);
            $table->string('estado', 30)->default('operativo')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipments');
    }
};
