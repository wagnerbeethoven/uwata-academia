@php
    $agenda = config('services.agenda.url') ?: 'https://uwata.app.br/contact';
    $nome = config('app.name');
    $imagem = fn (string $arquivo): string => asset('img/landing/'.$arquivo);
    // Um aluno diferente a cada carregamento; a foto, o nome e o texto andam juntos. ?persona=<slug> fixa a escolha.
    $persona = \App\Support\PersonaDaLanding::sortear(request()->query('persona'));
    $fecho = \App\Support\PersonaDaLanding::sortear(null, $persona['slug']);
    $Ela = $persona['ela'] ? 'Ela' : 'Ele';
    $aluno = $persona['ela'] ? 'aluna' : 'aluno';
    $professor = $persona['professora'] ? 'professora' : 'professor';
@endphp
<x-layouts.landing :title="$nome.': gestão de academia ligada ao treino do aluno'" description="Aluno que some é mensalidade que some. Matrícula, frequência, cobrança por Pix e boleto e retenção num lugar só, ligados ao Uwata, o app que o professor já usa." :image="$imagem('painel.jpg')">
    <header class="lp-top">
        <a class="lp-brand" href="{{ route('home') }}" aria-label="{{ $nome }}, início"><x-app-logo-icon class="lp-brand__mark" /><span>{{ $nome }}</span></a>
        <nav class="lp-top__nav" aria-label="Principal">
            <a href="#jornada">Como funciona</a>
            <a href="#preco">Preço</a>
            <a href="{{ route('login') }}">Entrar</a>
            <a class="lp-btn lp-btn--small" href="{{ $agenda }}">Agendar reunião</a>
        </nav>
    </header>

    <main id="conteudo">
        <section class="lp-hero lp-fundo" aria-labelledby="titulo">
            <x-landing.foto :persona="$persona" :eager="true" sizes="(min-width: 1024px) 62vw, 100vw" class="lp-fundo__foto" />
            <div class="lp-hero__texto">
                <h1 id="titulo">Aluno que some é mensalidade que some. Veja antes.</h1>
                <p class="lp-hero__sub">Matrícula, entrada, cobrança por Pix e boleto e retenção num lugar só, ligadas ao treino que o professor já acompanha no Uwata. Chega de planilha, caderno e cobrança perdida no WhatsApp.</p>
                <p class="lp-hero__acoes">
                    <a class="lp-btn" href="{{ $agenda }}">Agendar reunião</a>
                    <a class="lp-link" href="#jornada">Ver como funciona</a>
                </p>
                <p class="lp-hero__preco"><strong>R$ 180</strong> por mês, até 100 alunos por professor. <span>Larga o sistema atual? O primeiro ano é grátis.</span></p>
            </div>
        </section>

        <section class="lp-produto" aria-labelledby="titulo-produto">
            <h2 id="titulo-produto">Quem entrou, quem pagou, quem sumiu. Numa tela só.</h2>
            <div class="lp-hero__visual">
                <figure class="lp-janela lp-hero__painel">
                    <span class="lp-janela__barra"><i></i><i></i><i></i></span>
                    <img src="{{ $imagem('painel.jpg') }}" width="1180" height="760" loading="lazy" alt="Painel da academia com receita do mês, cobranças em atraso e fluxo de caixa dos últimos seis meses">
                </figure>
                <figure class="lp-celular lp-hero__celular">
                    <img src="{{ $imagem('cobrancas-celular.jpg') }}" width="390" height="844" loading="lazy" alt="Lista de cobranças no celular, com o valor e a situação de cada aluno">
                </figure>
            </div>
        </section>

        <section class="lp-jornada" id="jornada" aria-labelledby="titulo-jornada">
            <div class="lp-jornada__intro">
                <h2 id="titulo-jornada">Conheça {{ $persona['primeiro'] }}. Veja tudo que acontece com {{ $persona['ela'] ? 'ela' : 'ele' }} na sua academia, todo mês.</h2>
                <p>Cada passo abaixo é uma tela real do sistema, com dados de demonstração.</p>
                <p class="lp-jornada__quem"><strong>{{ $persona['nome'] }}</strong>, {{ $aluno }}, com {{ $professor === 'professora' ? 'a professora' : 'o professor' }} {{ $persona['professor'] }}.</p>
            </div>

            <ol class="lp-atos">
                <li class="lp-ato">
                    <div class="lp-ato__texto">
                        <h3>{{ $Ela }} se matricula. Sem recadastrar.</h3>
                        <p>Plano, filial e preço combinado numa tela só. {{ $persona['primeiro'] }} já tem conta no Uwata: a recepção busca pelo e-mail e matricula. Nada de digitar tudo de novo.</p>
                    </div>
                    <figure class="lp-janela"><span class="lp-janela__barra"><i></i><i></i><i></i></span><img src="{{ $imagem('matriculas.jpg') }}" width="924" height="620" loading="lazy" alt="Lista de matrículas com plano, filial, valor, vencimento e situação de cada aluno"></figure>
                </li>
                <li class="lp-ato lp-ato--inverso">
                    <div class="lp-ato__texto">
                        <h3>{{ $Ela }} entra. Você sabe.</h3>
                        <p>A recepção registra a entrada de {{ $persona['primeiro'] }}. Mensalidade atrasada? O sistema avisa a recepção, que decide. Cada entrada vira frequência, e frequência é o primeiro sinal de quem vai embora.</p>
                    </div>
                    <figure class="lp-janela"><span class="lp-janela__barra"><i></i><i></i><i></i></span><img src="{{ $imagem('frequencia.jpg') }}" width="924" height="620" loading="lazy" alt="Tela de frequência com o registro de entrada e as entradas do dia por filial"></figure>
                </li>
                <li class="lp-ato">
                    <div class="lp-ato__texto">
                        <h3>{{ $Ela }} paga. Ou entra na lista dos atrasados.</h3>
                        <p>Pix ou boleto, com link de pagamento. Pagou, a cobrança baixa sozinha. Não pagou, sobe para o topo da lista, com quantos dias de atraso e quanto soma.</p>
                    </div>
                    <figure class="lp-janela"><span class="lp-janela__barra"><i></i><i></i><i></i></span><img src="{{ $imagem('cobrancas.jpg') }}" width="924" height="620" loading="lazy" alt="Tela de cobranças com recebido no mês, a receber, em atraso e a lista por situação"></figure>
                </li>
                <li class="lp-ato lp-ato--inverso">
                    <div class="lp-ato__texto">
                        <h3>{{ $professor === 'professora' ? 'A professora' : 'O professor' }} no mesmo cadastro do aluno.</h3>
                        <p>{{ $professor === 'professora' ? 'A professora que monta' : 'O professor que monta' }} o treino de {{ $persona['primeiro'] }} no Uwata é {{ $professor === 'professora' ? 'a mesma' : 'o mesmo' }} que a academia cadastra. Você vê quem acompanha quem e quem do grupo está sumindo.</p>
                    </div>
                    <figure class="lp-par" aria-label="Exemplo de vínculo entre professor e aluno">
                        <span class="lp-par__pessoa"><img class="lp-par__rosto" src="{{ asset('img/landing/pessoas/'.$persona['slug'].'-aluno.webp') }}" width="240" height="240" loading="lazy" alt="Rosto de {{ $persona['nome'] }}, {{ $aluno }}, sorrindo e olhando para {{ explode(' ', $persona['professor'])[0] }}"><strong>{{ $persona['nome'] }}</strong><small>{{ $persona['ela'] ? 'Aluna' : 'Aluno' }}</small></span>
                        <span class="lp-par__fio" aria-hidden="true"></span>
                        <span class="lp-par__pessoa"><img class="lp-par__rosto" src="{{ asset('img/landing/pessoas/'.$persona['slug'].'-prof.webp') }}" width="240" height="240" loading="lazy" alt="Rosto de {{ $persona['professor'] }}, {{ $professor }}, sorrindo e olhando para {{ $persona['primeiro'] }}"><strong>{{ $persona['professor'] }}</strong><small>{{ $professor === 'professora' ? 'Professora' : 'Professor' }}</small></span>
                    </figure>
                </li>
                <li class="lp-ato">
                    <div class="lp-ato__texto">
                        <h3>{{ $Ela }} para de vir. Você descobre antes de perder.</h3>
                        <p>O painel de retenção lista quem está há dias sem vir e mostra quantos alunos de cada mês de início continuam ativos. Um contato a tempo pode segurar o aluno.</p>
                    </div>
                    <figure class="lp-janela"><span class="lp-janela__barra"><i></i><i></i><i></i></span><img src="{{ $imagem('retencao.jpg') }}" width="924" height="620" loading="lazy" alt="Painel de retenção com alunos em risco e o percentual de ativos por mês de início"></figure>
                </li>
                <li class="lp-ato lp-ato--inverso">
                    <div class="lp-ato__texto">
                        <h3>O dia fecha batendo. O mês também.</h3>
                        <p>Ao fim do dia, tudo que entrou, por forma de pagamento, para conferir o caixa. Ao fim do mês, receita, inadimplência e quanto vence nos próximos dias.</p>
                    </div>
                    <figure class="lp-janela"><span class="lp-janela__barra"><i></i><i></i><i></i></span><img src="{{ $imagem('caixa.jpg') }}" width="924" height="500" loading="lazy" alt="Caixa do dia com o total recebido e a divisão por forma de pagamento"></figure>
                </li>
            </ol>
        </section>

        <section class="lp-uwata" aria-labelledby="titulo-uwata">
            <div class="lp-uwata__texto">
                <p class="lp-uwata__marca"><x-app-logo-icon class="lp-brand__mark" /> Uwata</p>
                <h2 id="titulo-uwata">O treino mora no Uwata. O dinheiro e a gestão, aqui. Tudo ligado.</h2>
                <p>O Uwata é o app de acompanhamento de treino: o professor monta o treino, o aluno registra cada sessão e os dois enxergam a evolução. O {{ $nome }} liga esse mundo ao seu caixa.</p>
            </div>
            <ul class="lp-uwata__lista">
                <li><strong>Mesma conta.</strong> O aluno e o professor entram com a conta do Uwata. A academia não cria senha nem duplica cadastro.</li>
                <li><strong>Mesmo professor.</strong> Quem acompanha o treino é quem aparece na lista de alunos da academia.</li>
                <li><strong>Dados separados.</strong> Cada academia vê só os próprios alunos, cobranças e relatórios.</li>
            </ul>
        </section>

        <section class="lp-preco" id="preco" aria-labelledby="titulo-preco">
            <h2 id="titulo-preco">R$ 180 por mês, com até 100 alunos por professor.</h2>
            <div class="lp-preco__painel">
                <p class="lp-preco__valor"><strong>R$ 180</strong><span>por mês, por academia</span></p>
                <div class="lp-preco__detalhe">
                    <p><strong>R$ 390 de setup</strong>, uma vez. Cobre cadastro, reunião de entrada, importação dos seus dados, instruções de uso e o suporte previsto.</p>
                    <p class="lp-preco__promo"><strong>Larga o sistema atual?</strong> Você não paga mensalidade no primeiro ano. Paga só o setup.</p>
                    <p class="lp-preco__nota">Depois do primeiro ano, R$ 180 por mês, combinado na reunião.</p>
                    <p><a class="lp-btn" href="{{ $agenda }}">Agendar reunião</a></p>
                </div>
            </div>
        </section>

        <section class="lp-faq" aria-labelledby="titulo-faq">
            <h2 id="titulo-faq">Antes de assinar, pergunte. A gente responde.</h2>
            <div class="lp-faq__lista">
                <details><summary>Como faço para sair do meu sistema atual?</summary><p>Na reunião de entrada a gente cadastra a academia, importa os seus dados e mostra como a equipe usa o dia a dia. É o que o setup cobre.</p></details>
                <details><summary>O dinheiro dos alunos passa pelo Uwata?</summary><p>Não. A Uwata não guarda o dinheiro de terceiros: a cobrança é dividida na origem e a mensalidade vai para a conta da academia.</p></details>
                <details><summary>Meus alunos precisam ter conta no Uwata?</summary><p>Sim. A academia matricula quem já tem conta, e o professor também entra com a conta dele. É isso que liga a gestão ao treino.</p></details>
                <details><summary>Posso bloquear a entrada de quem está em atraso?</summary><p>Hoje o sistema avisa a recepção e a decisão é dela. O bloqueio automático pode virar opção se a sua academia pedir.</p></details>
                <details><summary>Meus dados ficam misturados com os de outras academias?</summary><p>Não. Cada academia enxerga só os próprios alunos, matrículas, cobranças e relatórios.</p></details>
            </div>
        </section>

        <section class="lp-fim lp-fundo" aria-labelledby="titulo-fim">
            <x-landing.foto :persona="$fecho" sizes="(min-width: 1024px) 62vw, 100vw" class="lp-fundo__foto" />
            <div class="lp-fim__texto">
                <h2 id="titulo-fim">Chega de perder aluno sem saber. Vamos falar?</h2>
                <p>Uma reunião curta. Você vê o sistema funcionando e sai sabendo o que muda na sua recepção.</p>
                <p><a class="lp-btn" href="{{ $agenda }}">Agendar reunião</a></p>
            </div>
        </section>
    </main>

    <footer class="lp-rodape">
        <span>© {{ date('Y') }} {{ $nome }}</span>
        <a href="{{ route('login') }}">Entrar</a>
    </footer>
</x-layouts.landing>
