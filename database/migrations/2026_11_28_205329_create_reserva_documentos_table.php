<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reserva_documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->cascadeOnDelete();
            // rg | comprovante_renda | comprovante_residencia (ver
            // App\Models\ReservaDocumento::TIPOS) — os 3 confirmados pelo
            // cliente, nenhum outro tipo é aceito.
            $table->string('tipo');
            $table->string('path');
            $table->string('nome_original');
            $table->timestamps();

            // Um documento de cada tipo por reserva; reenviar substitui o anterior.
            $table->unique(['reserva_id', 'tipo']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reserva_documentos');
    }
};
