<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $table) {
            $table->id();

            // A reserva locks either a single carta or a juncao, never both.
            $table->morphs('reservavel');

            $table->foreignId('corretor_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('comissao_pct', 5, 2)->default(0);
            $table->decimal('entrada_final', 14, 2);
            $table->enum('status', ['ativa', 'expirada', 'concluida', 'cancelada'])->default('ativa');
            $table->timestamp('expira_em');
            $table->timestamps();

            $table->index(['status', 'expira_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};
