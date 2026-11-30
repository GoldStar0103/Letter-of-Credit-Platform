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
        Schema::table('reservas', function (Blueprint $table) {
            // Token do link de upload de documentos (RG, comprovante de
            // renda, comprovante de residência) que o corretor manda pro
            // cliente final — ver brief: "link de formulário para receber
            // os documentos dos clientes".
            $table->string('documentos_token', 40)->nullable()->unique()->after('expira_em');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn('documentos_token');
        });
    }
};
