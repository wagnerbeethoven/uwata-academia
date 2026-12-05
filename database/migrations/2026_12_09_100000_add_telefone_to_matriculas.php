<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matriculas', function (Blueprint $table) {
            // WhatsApp do aluno para a régua de contato. Criptografado como o CPF: é dado pessoal e nunca é consultado por valor.
            $table->text('telefone')->nullable()->after('aluno_nome');
        });
    }

    public function down(): void
    {
        Schema::table('matriculas', function (Blueprint $table) {
            $table->dropColumn('telefone');
        });
    }
};
