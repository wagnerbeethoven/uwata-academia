<?php

namespace Database\Seeders;

use App\Enums\InteressadoStatus;
use App\Enums\MatriculaStatus;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Interessado;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Turma;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Dados de demonstração só para desenvolvimento local: uma academia com equipe, planos, alunos, turma e interessados.
 * Senha e segredo do autenticador são fixos e públicos de propósito; por isso o seeder se recusa a rodar fora do ambiente local.
 *
 * Uso: php artisan db:seed --class=DemoLocalSeeder
 */
class DemoLocalSeeder extends Seeder
{
    public const SENHA = 'senha-local-12345';

    /** Segredo TOTP fixo: cadastre no aplicativo autenticador para testar o login com código. */
    public const SEGREDO_2FA = 'JBSWY3DPEHPK3PXP';

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('O DemoLocalSeeder só roda em ambiente local.');
        }

        $conta = fn (string $email, string $nome, bool $super = false): User => User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $nome, 'password' => Hash::make(self::SENHA), 'email_verified_at' => now(), 'two_factor_secret' => self::SEGREDO_2FA, 'is_super_admin' => $super],
        );

        $conta('equipe@academia.test', 'Equipe Uwata', super: true);
        $dono = $conta('dono@academia.test', 'Dona Demo');
        $gestor = $conta('gestor@academia.test', 'Gestor Demo');
        $recepcao = $conta('recepcao@academia.test', 'Recepção Demo');

        $academia = Academia::query()->firstOrCreate(['slug' => 'academia-demo'], ['nome' => 'Academia Demo', 'status' => 'ativa']);
        foreach ([[$dono, 'dono'], [$gestor, 'gestor'], [$recepcao, 'recepcao']] as [$usuario, $papel]) {
            $academia->usuarios()->syncWithoutDetaching([$usuario->id => ['papel' => $papel]]);
        }

        app(Tenant::class)->executarSemEscopo(function () use ($academia): void {
            $filial = Filial::query()->firstOrCreate(['academia_id' => $academia->id, 'nome' => 'Unidade Centro'], ['ativa' => true]);
            $mensal = Plano::query()->firstOrCreate(['academia_id' => $academia->id, 'nome' => 'Mensal'], ['preco_centavos' => 12990, 'ciclo' => 'mensal', 'status' => 'ativo']);
            $trimestral = Plano::query()->firstOrCreate(['academia_id' => $academia->id, 'nome' => 'Trimestral'], ['preco_centavos' => 34900, 'ciclo' => 'trimestral', 'status' => 'ativo']);

            foreach ([['Ana Souza', 9001, $mensal, 12990], ['Bruno Lima', 9002, $mensal, 12990], ['Carla Dias', 9003, $trimestral, 34900]] as [$nome, $uwataId, $plano, $preco]) {
                Matricula::query()->firstOrCreate(['academia_id' => $academia->id, 'uwata_user_id' => $uwataId, 'plano_id' => $plano->id], [
                    'filial_id' => $filial->id, 'aluno_nome' => $nome, 'status' => MatriculaStatus::Ativa, 'inicio' => now()->subMonth()->toDateString(), 'preco_centavos' => $preco,
                ]);
            }

            Turma::query()->firstOrCreate(['academia_id' => $academia->id, 'nome' => 'Spinning'], ['filial_id' => $filial->id, 'dia_semana' => 1, 'inicio' => '07:00', 'fim' => '08:00', 'capacidade' => 15, 'ativa' => true]);

            foreach ([['Daniel Rocha', InteressadoStatus::Novo], ['Elisa Prado', InteressadoStatus::AulaAgendada]] as [$nome, $status]) {
                Interessado::query()->firstOrCreate(['academia_id' => $academia->id, 'nome' => $nome], ['telefone' => '11912345678', 'origem' => 'instagram', 'status' => $status]);
            }
        });
    }
}
