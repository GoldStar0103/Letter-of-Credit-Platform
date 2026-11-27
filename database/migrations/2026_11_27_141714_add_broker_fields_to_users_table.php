<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'corretor'])->default('corretor')->after('email');
            $table->decimal('comissao_padrao', 5, 2)->nullable()->after('role');
            $table->foreignId('categoria_interesse_id')->nullable()->after('comissao_padrao')
                ->constrained('categorias')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('categoria_interesse_id');
            $table->dropColumn(['role', 'comissao_padrao']);
        });
    }
};
