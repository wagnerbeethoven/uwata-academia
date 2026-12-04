<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matriculas', function (Blueprint $table) {
            // Nome do aluno no momento da matrícula, só para listar sem chamar o Uwata a cada linha (dado mínimo, #9).
            $table->string('aluno_nome')->nullable()->after('uwata_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('matriculas', function (Blueprint $table) {
            $table->dropColumn('aluno_nome');
        });
    }
};
