<x-layouts.app :title="'Leitor de carteirinha'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Leitor de carteirinha</h1><p class="ac-head__sub">Aponte o leitor de QR para a carteirinha do aluno. A entrada é registrada na hora.</p></div>
                <x-layout.actions align="start"><x-ui.button variant="text" :icon="false" :href="route('academia.presencas.index', $academia)">Voltar à frequência</x-ui.button></x-layout.actions>
            </header>
            @if(session('status'))
                <div class="ac-leitor__resultado {{ session('atraso') ? 'is-atraso' : 'is-ok' }}" role="status">
                    <span class="ac-leitor__icone" aria-hidden="true">{{ session('atraso') ? '!' : '✓' }}</span>
                    <strong>{{ session('atraso') ? 'Entrada liberada, mas há mensalidade em atraso' : 'Entrada liberada' }}</strong>
                    <span>{{ session('status') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div class="ac-leitor__resultado is-erro" role="alert">
                    <span class="ac-leitor__icone" aria-hidden="true">✕</span>
                    <strong>Entrada não registrada</strong>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif
            <section class="ac-card ac-pad">
                <form method="post" action="{{ route('academia.carteirinha.ler', $academia) }}" class="uwata-stack-form" data-leitor>
                    @csrf
                    <label for="filial_id">Filial
                        <select id="filial_id" name="filial_id" required>
                            @foreach($filiais as $filial)
                                <option value="{{ $filial->id }}" @selected((int) old('filial_id') === $filial->id)>{{ $filial->nome }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label for="codigo">Código da carteirinha
                        <input id="codigo" name="codigo" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" required autofocus data-leitor-codigo>
                    </label>
                    <x-layout.actions>
                        <x-ui.button type="submit" action="save">Registrar entrada</x-ui.button>
                        <x-ui.button type="button" variant="secondary" :icon="false" data-leitor-camera hidden>Usar a câmera</x-ui.button>
                    </x-layout.actions>
                    <video data-leitor-video class="ac-leitor__video" playsinline muted hidden></video>
                </form>
                <p class="ac-sub">Leitor de código de barras USB funciona como teclado: deixe o cursor no campo e leia. Sem leitor, use a câmera do celular ou do computador.</p>
            </section>
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
