<x-layouts.app :title="'Equipe'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Equipe</h1><p class="ac-head__sub">Quem trabalha na academia e entra com senha própria.</p></div>
            </header>
            <x-ui.form-errors :errors="$errors" />
            <div class="uwata-table-wrap ac-card">
                <table class="uwata-table uwata-table--stack ac-finance">
                    <thead><tr><th scope="col">Nome</th><th scope="col">E-mail</th><th scope="col">Papel</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                    <tbody>
                    @foreach($membros as $membro)
                        <tr>
                            <td data-label="Nome"><x-ui.pessoa size="sm" :nome="$membro->name" /></td>
                            <td data-label="E-mail">{{ $membro->email }}</td>
                            <td data-label="Papel"><x-ui.badge :tone="$membro->pivot->papel === 'dono' ? 'success' : 'muted'">{{ \App\Enums\PapelNaAcademia::from($membro->pivot->papel)->rotulo() }}</x-ui.badge></td>
                            <td data-label="Ações" class="ac-actions-cell">
                                @if($podeGerir && $membro->pivot->papel !== 'dono')
                                    <form method="post" action="{{ route('academia.equipe.destroy', [$academia, $membro->id]) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm" action="remove">Remover</x-ui.button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if($podeGerir && $convites->isNotEmpty())
            <section class="ac-card ac-pad">
                <h2>Convites pendentes</h2>
                <div class="uwata-table-wrap">
                    <table class="uwata-table uwata-table--stack ac-finance">
                        <thead><tr><th scope="col">E-mail</th><th scope="col">Papel</th><th scope="col">Vale até</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
                        <tbody>
                        @foreach($convites as $convite)
                            <tr>
                                <td data-label="E-mail">{{ $convite->email }}</td>
                                <td data-label="Papel">{{ $convite->papel->rotulo() }}</td>
                                <td data-label="Vale até">{{ $convite->expira_em->format('d/m/Y') }}</td>
                                <td data-label="Ações" class="ac-actions-cell">
                                    <form method="post" action="{{ route('academia.equipe.convites.destroy', [$academia, $convite->id]) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm" action="remove">Cancelar</x-ui.button></form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
            @endif

            @if($podeGerir)
            <section class="ac-card ac-pad">
                <h2>Convidar para a equipe</h2>
                <p>A pessoa recebe um e-mail e cria a própria senha. Não precisa de conta no Uwata. Gestor vê tudo, menos a equipe e as configurações. Recepção só registra frequência e matrículas e consulta alunos e cobranças.</p>
                <form method="post" action="{{ route('academia.equipe.store', $academia) }}" class="uwata-stack-form">
                    @csrf
                    <label for="email_convite">E-mail
                        <input id="email_convite" name="email_convite" type="email" maxlength="255" required value="{{ old('email_convite') }}" @error('email_convite') aria-invalid="true" @enderror>
                        @error('email_convite')<p class="uwata-field-error">{{ $message }}</p>@enderror
                    </label>
                    <label for="papel">Papel
                        <select id="papel" name="papel" required>
                            <option value="recepcao" @selected(old('papel', 'recepcao') === 'recepcao')>Recepção</option>
                            <option value="gestor" @selected(old('papel') === 'gestor')>Gestor</option>
                        </select>
                    </label>
                    <x-layout.actions><x-ui.button type="submit" action="create">Enviar convite</x-ui.button></x-layout.actions>
                </form>
            </section>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
