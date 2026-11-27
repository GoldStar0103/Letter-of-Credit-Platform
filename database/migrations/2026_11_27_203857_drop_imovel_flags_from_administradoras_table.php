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
        // Superseded by administradora_imovel_regras: the client's real rules
        // (regras adm imóveis.pdf) cover 7 product subtypes, not just
        // urbano/rural, so a fixed pair of boolean columns isn't enough.
        Schema::table('administradoras', function (Blueprint $table) {
            $table->dropColumn(['aceita_imovel_urbano', 'aceita_imovel_rural']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('administradoras', function (Blueprint $table) {
            $table->boolean('aceita_imovel_urbano')->default(true)->after('taxa_transferencia_pct');
            $table->boolean('aceita_imovel_rural')->default(false)->after('aceita_imovel_urbano');
        });
    }
};
