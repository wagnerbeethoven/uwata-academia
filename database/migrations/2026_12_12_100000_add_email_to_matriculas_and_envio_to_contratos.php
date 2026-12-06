<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matriculas', function (Blueprint $table) {
            // E-mail do aluno para enviar o contrato. Criptografado como telefone e CPF: é dado pessoal e nunca é consultado por valor.
            $table->text('email')->nullable()->after('telefone');
        });
        Schema::table('contratos', function (Blueprint $table) {
            $table->timestamp('enviado_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table) {
            $table->dropColumn('enviado_em');
        });
        Schema::table('matriculas', function (Blueprint $table) {
            $table->dropColumn('email');
        });
    }
};
