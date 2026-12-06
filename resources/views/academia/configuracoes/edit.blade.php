<x-layouts.app :title="'Configurações'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading><div><h1>Configurações</h1><p class="ac-head__sub">Dados da academia.</p></div></header>
            <x-ui.form-errors :errors="$errors" />
            <section class="ac-card ac-pad">
<form method="post" action="{{ route('academia.configuracoes.update', $academia) }}" class="uwata-stack-form">
                @csrf @method('PUT')
                <label for="nome">Nome
                    <input id="nome" name="nome" type="text" maxlength="120" required value="{{ old('nome', $academia->nome) }}" @error('nome') aria-invalid="true" @enderror>
                    @error('nome')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <label for="documento">CNPJ (opcional)
                    <input id="documento" name="documento" type="text" maxlength="18" value="{{ old('documento', $academia->documento) }}" @error('documento') aria-invalid="true" @enderror>
                    @error('documento')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <label for="cor_primaria">Cor principal (opcional, #RRGGBB)
                    <input id="cor_primaria" name="cor_primaria" type="text" maxlength="7" value="{{ old('cor_primaria', $academia->cor_primaria) }}" @error('cor_primaria') aria-invalid="true" @enderror>
                    @error('cor_primaria')<p class="uwata-field-error">{{ $message }}</p>@enderror
                </label>
                <label for="avisos_por_email" class="ac-check">
                    <input id="avisos_por_email" name="avisos_por_email" type="checkbox" value="1" @checked(old('avisos_por_email', $academia->avisos_por_email))>
                    Avisar o aluno por e-mail: lembrete 3 dias antes do vencimento e aviso 1 e 7 dias depois
                </label>
                <p class="ac-sub">Só sai para matrícula ativa com e-mail cadastrado, e uma vez por cobrança. O servidor precisa estar com o e-mail e o agendador configurados.</p>
                <x-layout.actions><x-ui.button type="submit" action="save">Salvar</x-ui.button></x-layout.actions>
            </form>
</section>
            <section class="ac-card ac-pad" aria-labelledby="titulo-catraca">
                <h2 id="titulo-catraca">Catraca</h2>
                <p>Qualquer catraca (ou o software dela) pode validar a entrada pela carteirinha do aluno. Ela envia o código lido (ou, no leitor facial, o número cadastrado na matrícula) e a chave abaixo; a resposta diz se libera.</p>
                @if(session('catraca_chave'))
                    <x-ui.notice variant="success" live>Chave gerada. Copie agora: ela não aparece de novo. <strong class="ac-chave">{{ session('catraca_chave') }}</strong></x-ui.notice>
                @endif
                <p class="ac-sub">@if($academia->catraca_token_gerado_em)Chave ativa, gerada em {{ $academia->catraca_token_gerado_em->format('d/m/Y \à\s H:i') }}.@else Nenhuma chave ativa.@endif Mensalidade em atraso não barra a entrada: a resposta traz <code>"atraso": true</code> para a catraca avisar.</p>
                <details class="ac-recolhe">
                    <summary>Como configurar a catraca</summary>
                    <p class="ac-sub">Envie uma chamada <code>POST</code> com o cabeçalho <code>Authorization: Bearer &lt;chave&gt;</code>. Com QR use <code>codigo</code>; com leitor facial use <code>id_externo</code> (o número informado na matrícula).</p>
                    <pre class="ac-codigo">POST {{ url('/catraca/entrada') }}
{"codigo": "UA1...", "filial_id": 1}
{"id_externo": "8841", "filial_id": 1}</pre>
                </details>
                <x-layout.actions align="start">
                    <form method="post" action="{{ route('academia.configuracoes.catraca.gerar', $academia) }}">@csrf<x-ui.button type="submit" variant="secondary" :icon="false">{{ $academia->catraca_token_hash ? 'Gerar chave nova (invalida a atual)' : 'Gerar chave' }}</x-ui.button></form>
                    @if($academia->catraca_token_hash)
                        <form method="post" action="{{ route('academia.configuracoes.catraca.revogar', $academia) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="text" :icon="false">Revogar chave</x-ui.button></form>
                    @endif
                </x-layout.actions>
            </section>
            <section class="ac-card ac-pad">
                <h2>Contrato de matrícula</h2>
                <p>O texto que o aluno assina ao se matricular, com as suas regras de pagamento e cancelamento.</p>
                <x-layout.actions align="start"><x-ui.button variant="secondary" :icon="false" :href="route('academia.contrato-modelo.edit', $academia)">Editar o modelo</x-ui.button></x-layout.actions>
            </section>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
