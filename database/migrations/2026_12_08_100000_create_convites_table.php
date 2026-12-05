<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('convites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('papel', 20);
            // Só o hash do token fica no banco: quem lê a tabela não consegue aceitar um convite.
            $table->string('token_hash', 64)->unique();
            $table->foreignId('convidado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expira_em');
            $table->timestamp('aceito_em')->nullable();
            $table->timestamps();

            $table->index(['academia_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('convites');
    }
};
