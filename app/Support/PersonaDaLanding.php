<?php

namespace App\Support;

use Illuminate\Support\Arr;

/**
 * Personagens da landing de vendas. A cada carregamento a página sorteia um aluno (ou aluna) e um professor,
 * e a foto mostra exatamente essas duas pessoas: nome, gênero e imagem andam juntos.
 *
 * As fotos são ilustrativas, geradas por IA, e ficam em public/img/landing/pessoas.
 */
final class PersonaDaLanding
{
    /**
     * @return array<string, array{slug: string, nome: string, primeiro: string, ela: bool, professor: string, professora: bool, descricao: string}>
     */
    public static function todas(): array
    {
        $lista = [
            ['lucas', 'Lucas Ferraz', false, 'Beatriz Nunes', true, 'um aluno jovem de camiseta laranja e uma professora de cabelo cacheado e regata preta'],
            ['rafael', 'Rafael Teixeira', false, 'Camila Duarte', true, 'um aluno de 40 anos de camiseta preta e uma professora de rabo de cavalo e regata branca'],
            ['juliana', 'Juliana Prado', true, 'Diego Martins', false, 'uma aluna de cabelo grisalho e camiseta branca e um professor de barba e polo preta'],
            ['marcos', 'Marcos Oliveira', false, 'Renata Lima', true, 'um aluno de mais de 60 anos de barba grisalha e polo verde e uma professora de tranças'],
            ['aline', 'Aline Tanaka', true, 'Carlos Ribeiro', false, 'uma aluna jovem de cabelo curto e preto e regata branca e um professor de cabeça raspada e camiseta laranja'],
            ['thiago', 'Thiago Bastos', false, 'Fernanda Alves', true, 'um aluno de camiseta preta e tatuagem no braço e uma professora de cabelo cacheado ruivo e regata verde'],
            ['patricia', 'Patrícia Lopes', true, 'André Costa', false, 'uma aluna de top coral sorrindo com o tablet e um professor de barba e camiseta preta'],
        ];

        $personas = [];

        foreach ($lista as [$slug, $nome, $ela, $professor, $professora, $descricao]) {
            $personas[$slug] = [
                'slug' => $slug,
                'nome' => $nome,
                'primeiro' => explode(' ', $nome)[0],
                'ela' => $ela,
                'professor' => $professor,
                'professora' => $professora,
                'descricao' => $descricao,
            ];
        }

        return $personas;
    }

    /**
     * Sorteia uma persona. $forcada (slug conhecido) fixa a escolha, útil para conferir uma foto; $exceto evita repetir
     * a persona já usada em outro ponto da mesma página.
     *
     * @return array{slug: string, nome: string, primeiro: string, ela: bool, professor: string, professora: bool, descricao: string}
     */
    public static function sortear(?string $forcada = null, ?string $exceto = null): array
    {
        $todas = self::todas();

        if ($forcada !== null && isset($todas[$forcada])) {
            return $todas[$forcada];
        }

        if ($exceto !== null) {
            unset($todas[$exceto]);
        }

        return Arr::random($todas);
    }
}
