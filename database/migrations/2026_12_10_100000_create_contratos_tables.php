<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Modelo da academia. Cada edição é uma versão nova; as antigas ficam, porque contratos já gerados apontam para elas.
        Schema::create('modelos_contrato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->restrictOnDelete();
            $table->unsignedInteger('versao');
            $table->string('titulo', 160);
            $table->text('corpo');
            $table->boolean('ativo')->default(true);
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academia_id', 'versao']);
        });

        // Contrato de uma matrícula. O texto é gravado já preenchido e não muda mais; o hash prova que ninguém mexeu nele.
        Schema::create('contratos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->restrictOnDelete();
            $table->foreignId('matricula_id')->unique()->constrained('matriculas')->restrictOnDelete();
            $table->foreignId('modelo_id')->constrained('modelos_contrato')->restrictOnDelete();
            $table->unsignedInteger('versao_modelo');
            $table->string('titulo', 160);
            $table->text('corpo');
            $table->char('hash', 64);
            $table->string('status', 20)->default('pendente');
            $table->timestamp('assinado_em')->nullable();
            $table->string('forma_aceite', 20)->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academia_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contratos');
        Schema::dropIfExists('modelos_contrato');
    }
};
