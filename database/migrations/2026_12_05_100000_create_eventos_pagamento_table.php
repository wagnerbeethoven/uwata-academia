<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Avisos de gateway já recebidos. Sem academia: o aviso chega antes de sabermos de quem é. Só ids e estado. */
    public function up(): void
    {
        Schema::create('eventos_pagamento', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 40);
            $table->string('evento_id', 120);
            $table->string('tipo', 20);
            $table->string('resultado', 30);
            $table->foreignId('cobranca_id')->nullable()->constrained('cobrancas')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['gateway', 'evento_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_pagamento');
    }
};
