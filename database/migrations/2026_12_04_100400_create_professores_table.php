<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academia_id')->constrained('academias')->restrictOnDelete();
            // Referência externa (D3): nome e e-mail ficam no Uwata. O nome guardado é só para listar sem consultar a API.
            $table->unsignedBigInteger('uwata_user_id');
            $table->string('nome');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['academia_id', 'uwata_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professores');
    }
};
