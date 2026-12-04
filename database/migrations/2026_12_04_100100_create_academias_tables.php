<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academias', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('slug')->unique();
            $table->string('documento', 18)->nullable();
            $table->string('status')->default('ativa');
            // D5: porta do whitelabel aberta, sem interface.
            $table->string('logo')->nullable();
            $table->string('cor_primaria', 7)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('academia_usuarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('papel');
            $table->timestamps();

            $table->unique(['academia_id', 'user_id']);
        });

        Schema::create('filiais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->restrictOnDelete();
            $table->string('nome');
            $table->string('endereco')->nullable();
            $table->boolean('ativa')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('academia_id');
        });

        Schema::create('planos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->restrictOnDelete();
            $table->string('nome');
            $table->text('descricao')->nullable();
            // Dinheiro em centavos inteiros, nunca float.
            $table->unsignedInteger('preco_centavos');
            $table->string('ciclo');
            $table->string('status')->default('ativo');
            $table->timestamps();
            $table->softDeletes();

            $table->index('academia_id');
        });

        Schema::create('matriculas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->restrictOnDelete();
            $table->foreignId('filial_id')->constrained('filiais')->restrictOnDelete();
            $table->foreignId('plano_id')->constrained('planos')->restrictOnDelete();
            $table->unsignedBigInteger('uwata_user_id');
            $table->string('status');
            $table->date('inicio');
            // Colunas nulas: o vencimento é calculado do plano e a suspensão é explícita (não repetir o LaraGym).
            $table->date('fim')->nullable();
            $table->timestamp('suspensa_em')->nullable();
            // Preço do plano no momento da matrícula; reajuste do plano não muda matrícula antiga.
            $table->unsignedInteger('preco_centavos');
            // Preenchida só enquanto a matrícula ocupa a vaga: garante uma por aluno e plano.
            $table->string('vaga_key')->nullable()->unique();
            $table->timestamps();

            $table->index(['academia_id', 'uwata_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matriculas');
        Schema::dropIfExists('planos');
        Schema::dropIfExists('filiais');
        Schema::dropIfExists('academia_usuarios');
        Schema::dropIfExists('academias');
    }
};
