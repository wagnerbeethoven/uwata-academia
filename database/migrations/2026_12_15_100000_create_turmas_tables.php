<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('turmas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->cascadeOnDelete();
            $table->foreignId('filial_id')->constrained('filiais')->cascadeOnDelete();
            $table->string('nome', 120);
            $table->unsignedTinyInteger('dia_semana');
            $table->string('inicio', 5);
            $table->string('fim', 5);
            $table->unsignedSmallInteger('capacidade');
            $table->boolean('ativa')->default(true);
            $table->timestamps();

            $table->index(['academia_id', 'ativa']);
        });

        Schema::create('turma_inscricoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->cascadeOnDelete();
            $table->foreignId('turma_id')->constrained('turmas')->cascadeOnDelete();
            $table->foreignId('matricula_id')->constrained('matriculas')->cascadeOnDelete();
            $table->string('situacao', 20);
            $table->timestamps();

            // Uma matrícula ocupa no máximo um lugar por turma, confirmado ou na espera.
            $table->unique(['turma_id', 'matricula_id']);
            $table->index(['turma_id', 'situacao', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turma_inscricoes');
        Schema::dropIfExists('turmas');
    }
};
