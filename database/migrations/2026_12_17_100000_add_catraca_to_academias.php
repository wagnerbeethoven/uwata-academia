<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academias', function (Blueprint $table) {
            // Só o hash (SHA-256) da chave da catraca; a chave em si aparece uma vez, na hora de gerar.
            $table->string('catraca_token_hash', 64)->nullable()->unique();
            $table->timestamp('catraca_token_gerado_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('academias', function (Blueprint $table) {
            $table->dropColumn(['catraca_token_hash', 'catraca_token_gerado_em']);
        });
    }
};
