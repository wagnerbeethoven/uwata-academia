<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interessados', function (Blueprint $table) {
            $table->foreignId('indicado_por_matricula_id')->nullable()->after('origem')->constrained('matriculas')->nullOnDelete();
            // Quando a academia deu o benefício combinado a quem indicou. O valor do benefício é combinação da academia, não do sistema.
            $table->timestamp('beneficio_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('interessados', function (Blueprint $table) {
            $table->dropConstrainedForeignId('indicado_por_matricula_id');
            $table->dropColumn('beneficio_em');
        });
    }
};
