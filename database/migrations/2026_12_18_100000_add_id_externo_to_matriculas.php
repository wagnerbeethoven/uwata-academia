<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matriculas', function (Blueprint $table) {
            // Número com que o aluno foi cadastrado no leitor facial ou na catraca. A face em si fica só no equipamento.
            $table->string('id_externo', 40)->nullable();
            $table->unique(['academia_id', 'id_externo']);
        });
    }

    public function down(): void
    {
        Schema::table('matriculas', function (Blueprint $table) {
            $table->dropUnique(['academia_id', 'id_externo']);
            $table->dropColumn('id_externo');
        });
    }
};
