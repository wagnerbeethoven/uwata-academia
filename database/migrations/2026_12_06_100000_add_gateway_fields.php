<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academias', function (Blueprint $table) {
            // Carteira da academia no gateway (split, D17): recebe o valor líquido da mensalidade.
            $table->string('gateway_carteira_id', 100)->nullable();
        });
        Schema::table('matriculas', function (Blueprint $table) {
            // CPF ou CNPJ do pagador, criptografado; só existe para cobrar por Pix e boleto.
            $table->text('cpf_cnpj')->nullable();
            $table->string('gateway_cliente_id', 100)->nullable();
        });
        Schema::table('cobrancas', function (Blueprint $table) {
            // Taxa paga pelo aluno por cima da mensalidade (D17) e o link de pagamento do gateway.
            $table->unsignedInteger('taxa_centavos')->nullable();
            $table->string('link_pagamento', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cobrancas', fn (Blueprint $t) => $t->dropColumn(['taxa_centavos', 'link_pagamento']));
        Schema::table('matriculas', fn (Blueprint $t) => $t->dropColumn(['cpf_cnpj', 'gateway_cliente_id']));
        Schema::table('academias', fn (Blueprint $t) => $t->dropColumn('gateway_carteira_id'));
    }
};
