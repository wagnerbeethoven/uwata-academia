<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interessados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->cascadeOnDelete();
            $table->foreignId('filial_id')->nullable()->constrained('filiais')->nullOnDelete();
            $table->string('nome', 120);
            // Contato do interessado: dado pessoal, criptografado e nunca consultado por valor.
            $table->text('telefone')->nullable();
            $table->text('email')->nullable();
            $table->string('origem', 30);
            $table->string('status', 30)->default('novo');
            $table->dateTime('aula_em')->nullable();
            $table->text('observacao')->nullable();
            $table->string('motivo_perda', 160)->nullable();
            $table->foreignId('matricula_id')->nullable()->constrained('matriculas')->nullOnDelete();
            $table->timestamps();

            $table->index(['academia_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interessados');
    }
};
