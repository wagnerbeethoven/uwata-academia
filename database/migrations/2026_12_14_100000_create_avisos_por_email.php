<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academias', function (Blueprint $table) {
            // Desligado de origem: mandar e-mail ao aluno em nome da academia é escolha dela.
            $table->boolean('avisos_por_email')->default(false);
        });

        Schema::create('avisos_enviados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->cascadeOnDelete();
            $table->foreignId('cobranca_id')->constrained('cobrancas')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->timestamp('enviado_em');

            // Cada aviso sai uma vez por cobrança: o agendador pode rodar de novo sem repetir e-mail.
            $table->unique(['cobranca_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_enviados');
        Schema::table('academias', function (Blueprint $table) {
            $table->dropColumn('avisos_por_email');
        });
    }
};
