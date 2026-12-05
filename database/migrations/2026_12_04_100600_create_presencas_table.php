<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Registro de entrada na recepção. Não se apaga: é histórico de frequência.
        Schema::create('presencas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->restrictOnDelete();
            $table->foreignId('filial_id')->constrained('filiais')->restrictOnDelete();
            $table->foreignId('matricula_id')->constrained('matriculas')->restrictOnDelete();
            $table->unsignedBigInteger('uwata_user_id');
            $table->foreignId('registrada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('entrada_em');
            $table->timestamps();

            $table->index(['academia_id', 'filial_id', 'entrada_em']);
            $table->index(['matricula_id', 'entrada_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presencas');
    }
};
