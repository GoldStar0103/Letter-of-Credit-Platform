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
        Schema::create('administradora_veiculo_regras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('administradora_id')->constrained()->cascadeOnDelete();
            $table->string('subtipo');
            $table->boolean('aceita')->default(false);
            $table->unsignedSmallInteger('limite_ano_fabricacao')->nullable();
            $table->boolean('apenas_novos')->default(false);
            $table->boolean('exige_garantia_extra')->default(false);
            $table->timestamps();

            $table->unique(['administradora_id', 'subtipo']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('administradora_veiculo_regras');
    }
};
