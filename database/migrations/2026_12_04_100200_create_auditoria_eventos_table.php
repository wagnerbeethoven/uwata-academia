<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ação administrativa e de cobrança grava ator e ids, sem corpo de requisição (padroes.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria_eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('acao');
            $table->string('alvo_tipo');
            $table->unsignedBigInteger('alvo_id');
            $table->json('dados')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['alvo_tipo', 'alvo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria_eventos');
    }
};
