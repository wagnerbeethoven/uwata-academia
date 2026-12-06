<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tipo do alvo e a tabela onde ele guarda a academia, para preencher os eventos antigos. */
    private const ALVOS = [
        'App\Models\Matricula' => 'matriculas',
        'App\Models\Cobranca' => 'cobrancas',
        'App\Models\Presenca' => 'presencas',
        'App\Models\Professor' => 'professores',
        'App\Models\Convite' => 'convites',
    ];

    public function up(): void
    {
        Schema::table('auditoria_eventos', function (Blueprint $table) {
            // Sem a academia no evento não dá para mostrar a atividade só de quem a vê. Evento sem academia é do painel interno.
            $table->foreignId('academia_id')->nullable()->after('id')->constrained('academias')->nullOnDelete();
            $table->index(['academia_id', 'created_at']);
        });

        DB::table('auditoria_eventos')->where('alvo_tipo', 'App\Models\Academia')->whereNull('academia_id')->update(['academia_id' => DB::raw('alvo_id')]);

        foreach (self::ALVOS as $tipo => $tabela) {
            if (! Schema::hasTable($tabela)) {
                continue;
            }
            DB::table('auditoria_eventos')->where('alvo_tipo', $tipo)->whereNull('academia_id')
                ->update(['academia_id' => DB::raw("(select {$tabela}.academia_id from {$tabela} where {$tabela}.id = auditoria_eventos.alvo_id)")]);
        }
    }

    public function down(): void
    {
        Schema::table('auditoria_eventos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('academia_id');
        });
    }
};
