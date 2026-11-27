<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cartas', function (Blueprint $table) {
            $table->id();
            // NOT unique: the client's export reuses the same código across many
            // distinct cartas with different values (confirmed against the real
            // sample file — "código" is a batch/lot label, not a per-unit key).
            $table->string('codigo')->index();
            $table->string('import_batch_id')->nullable()->index();

            // categoria_id is only set when the imported label maps confidently to one
            // of the agreed master categories. categoria_bruta keeps the raw label from
            // the source file so nothing is lost when the mapping is ambiguous.
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->nullOnDelete();
            $table->string('categoria_bruta');
            $table->string('subcategoria')->nullable();
            $table->boolean('precisa_revisao')->default(false);

            $table->foreignId('administradora_id')->constrained('administradoras')->cascadeOnDelete();

            $table->decimal('credito', 14, 2);
            $table->decimal('entrada', 14, 2);
            $table->decimal('saldo_devedor', 14, 2)->nullable();
            $table->unsignedInteger('prazo_meses')->nullable();
            $table->decimal('valor_parcela', 14, 2)->nullable();

            $table->enum('status', ['disponivel', 'reservada', 'vendida'])->default('disponivel');
            $table->date('data_atualizacao')->nullable();

            $table->string('origem_importacao')->nullable();
            $table->timestamps();

            $table->index(['status', 'categoria_id']);
            $table->index(['administradora_id', 'categoria_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartas');
    }
};
