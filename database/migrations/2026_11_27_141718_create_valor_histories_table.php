<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('valor_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carta_id')->constrained('cartas')->cascadeOnDelete();
            $table->string('campo');
            $table->string('valor_antigo')->nullable();
            $table->string('valor_novo')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('origem');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['carta_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('valor_histories');
    }
};
