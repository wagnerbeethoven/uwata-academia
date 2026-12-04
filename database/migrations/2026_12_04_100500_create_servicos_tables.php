<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->restrictOnDelete();
            $table->string('nome', 120);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // O que cada plano inclui (musculação, aulas coletivas). Não tem preço próprio: o preço é do plano.
        Schema::create('plano_servico', function (Blueprint $table) {
            $table->foreignId('plano_id')->constrained('planos')->cascadeOnDelete();
            $table->foreignId('servico_id')->constrained('servicos')->restrictOnDelete();
            $table->primary(['plano_id', 'servico_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plano_servico');
        Schema::dropIfExists('servicos');
    }
};
