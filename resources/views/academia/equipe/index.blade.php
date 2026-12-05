<x-layouts.app :title="'Equipe'">
    <x-layout.page width="medium">
        <x-layout.stack>
            @include('academia._nav', ['academia' => $academia, 'atual' => 'equipe'])
            <h1>Equipe</h1>
            <x-ui.form-errors :errors="$errors" />
            @foreach($membros as $membro)
                <x-ui.list-item>
                    <div><strong>{{ $membro->name }}</strong><div>{{ $membro->email }}</div></div>
                    <x-slot:actions>
                        <x-ui.badge :tone="$membro->pivot->papel === 'dono' ? 'success' : 'muted'">{{ $membro->pivot->papel === 'dono' ? 'Dono' : 'Gestor' }}</x-ui.badge>
                        @if($podeGerir && $membro->pivot->papel === 'gestor')
                            <form method="post" action="{{ route('academia.equipe.destroy', [$academia, $membro->id]) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm" action="remove">Remover</x-ui.button></form>
                        @endif
                    </x-slot:actions>
                </x-ui.list-item>
            @endforeach

            @if($podeGerir)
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
            @endif
        </x-layout.stack>
    </x-layout.page>
</x-layouts.app>
