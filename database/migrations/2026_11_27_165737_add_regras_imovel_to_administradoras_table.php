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
        Schema::table('administradoras', function (Blueprint $table) {
            // Defaults match the client's own example (Porto allows rural,
            // CNP doesn't): urbano is the common case, rural is the
            // exception. The client is sending the real per-administradora
            // rules; until then these are the safe defaults, not final data.
            $table->boolean('aceita_imovel_urbano')->default(true)->after('taxa_transferencia_pct');
            $table->boolean('aceita_imovel_rural')->default(false)->after('aceita_imovel_urbano');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('administradoras', function (Blueprint $table) {
            $table->dropColumn(['aceita_imovel_urbano', 'aceita_imovel_rural']);
        });
    }
};
