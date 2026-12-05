<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Histórico financeiro: nunca se apaga nem se reescreve o valor; corrige-se cancelando e gerando outra.
        Schema::create('cobrancas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->restrictOnDelete();
            $table->foreignId('matricula_id')->constrained('matriculas')->restrictOnDelete();
            // Início do ciclo que a cobrança paga. Uma cobrança por matrícula e ciclo.
            $table->date('competencia');
            $table->unsignedInteger('valor_centavos');
            $table->date('vencimento');
            $table->string('status', 20)->default('pendente');
            $table->dateTime('pago_em')->nullable();
            $table->string('forma_pagamento', 20)->nullable();
            // Preenchidos quando houver gateway (D9); vazios no registro manual.
            $table->string('gateway', 30)->nullable();
            $table->string('gateway_id', 100)->nullable();
            $table->foreignId('registrada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['matricula_id', 'competencia']);
            $table->unique(['gateway', 'gateway_id']);
            $table->index(['academia_id', 'status', 'vencimento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cobrancas');
    }
};
