<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per (administradora, subtipo) pair, from the client's
 * "regras adm imóveis.pdf": for an administradora's Imóveis cartas, which
 * of these 7 usages does it allow (e.g. Porto Bank's imóvel letter can be
 * redirected to quitação de financiamento, CNP - Embracon's can't). A
 * subtipo with no row for an administradora means "not confirmed yet",
 * not "no" — see AdministradoraImovelRegraSeeder for the subtipos list.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('administradora_imovel_regras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('administradora_id')->constrained()->cascadeOnDelete();
            $table->string('subtipo');
            $table->boolean('aceita')->default(false);
            $table->timestamps();

            $table->unique(['administradora_id', 'subtipo']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('administradora_imovel_regras');
    }
};
