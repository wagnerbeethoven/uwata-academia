<x-layouts.app :title="'Equipe'">
    <x-layout.page width="medium">
        <x-layout.stack>
            <header class="ac-head" data-page-heading>
                <div><h1>Equipe</h1><p class="ac-head__sub">Quem gerencia a academia.</p></div>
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
                            <td data-label="Papel"><x-ui.badge :tone="$membro->pivot->papel === 'dono' ? 'success' : 'muted'">{{ $membro->pivot->papel === 'dono' ? 'Dono' : 'Gestor' }}</x-ui.badge></td>
                            <td data-label="Ações" class="ac-actions-cell">
                                @if($podeGerir && $membro->pivot->papel === 'gestor')
                                    <form method="post" action="{{ route('academia.equipe.destroy', [$academia, $membro->id]) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm" action="remove">Remover</x-ui.button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if($podeGerir)
            <section class="ac-card ac-pad">
                <h2>Adicionar gestor</h2>
                <p>A pessoa precisa ter conta ativa no Uwata.</p>
                <form method="post" action="{{ route('academia.equipe.store', $academia) }}" class="uwata-stack-form">
                    @csrf
                    <label for="email_gestor">E-mail no Uwata
                        <input id="email_gestor" name="email_gestor" type="email" maxlength="255" required value="{{ old('email_gestor') }}" @error('email_gestor') aria-invalid="true" @enderror>
                        @error('email_gestor')<p class="uwata-field-error">{{ $message }}</p>@enderror
                    </label>
                    <x-layout.actions><x-ui.button type="submit" action="create">Adicionar</x-ui.button></x-layout.actions>
                </form>
            </section>
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
