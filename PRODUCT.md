# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
Dono e gestor da academia, no dia a dia da recepção e do financeiro: matricular, conferir quem entrou, cobrar, ver quem está atrasado e quem está sumindo. Uso em desktop na recepção e em celular. O professor e o aluno aparecem como pessoas nas telas (com nome e foto), sem login nesta aplicação; a identidade deles é do Uwata.

## Product Purpose
Gestão de academia integrada ao Uwata, o app de acompanhamento de treino. Aqui ficam filiais, planos, matrículas, frequência, cobrança e retenção. Sucesso: a academia opera o dinheiro e a presença sem planilha, e os dados de treino do aluno continuam no Uwata.

## Positioning
A gestão da academia fala com o treino do aluno no Uwata: o mesmo professor, o mesmo aluno, a mesma identidade. Um sistema de gestão genérico não tem esse vínculo.

## Operating Context
Cobrança por Pix e boleto via Asaas, com split (a academia recebe a mensalidade, a Uwata fica com a taxa). Entrada do aluno por QR. Decisões de negócio em `uwata-negocio/academia/decisoes.md` (D1 a D21).

## Capabilities and Constraints
- O Uwata é dono da identidade. A Academia guarda só `uwata_user_id`.
- Foto do aluno: fica num disco privado do Uwata e só sai pela rota `/fotos/{user}`, com checagem de quem pede. A Academia não recebe foto pela API hoje. Decisão: avatar com iniciais agora e encaixe pronto para a foto; pedir ao Uwata um endpoint de foto (escopo do token e consentimento do aluno, D18). Não guardar cópia da foto na Academia.
- Multi-tenant: cada academia só enxerga os próprios dados.
- Stack: Laravel 13, Livewire 4, Flux, Tailwind 4, CSP sem `unsafe-eval`.
- O visual é o do Uwata (UI v2); o nome do produto vem de `config('app.name')` (D5).

## Brand Commitments
Uwata como marca e visual únicos (D5). O nome da academia aparece como contexto, não como marca.

## Evidence on Hand
Banco de demonstração com a academia "Forma Viva" e 20 alunos. Não há fotos reais de alunos disponíveis para a Academia.

## Product Principles
- O Uwata manda na identidade; a Academia mostra, não copia.
- Dinheiro em primeiro plano: quem deve, quanto entrou, quanto vem.
- Pessoas antes de linhas: aluno e professor com rosto e contexto, não só linhas de tabela.
- Uma tela, uma pergunta da recepção respondida em segundos.

## Accessibility & Inclusion
Contraste e foco visíveis, uso por teclado, funcionar em 390 px sem rolagem lateral.
