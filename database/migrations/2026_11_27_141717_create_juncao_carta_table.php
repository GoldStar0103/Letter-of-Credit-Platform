<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('juncao_carta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('juncao_id')->constrained('juncoes')->cascadeOnDelete();
            $table->foreignId('carta_id')->constrained('cartas')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['juncao_id', 'carta_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('juncao_carta');
    }
};
