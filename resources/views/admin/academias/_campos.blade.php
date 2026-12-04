@props(['academia' => null])
<label for="nome">Nome
    <input id="nome" name="nome" type="text" maxlength="120" required value="{{ old('nome', $academia?->nome) }}" @error('nome') aria-invalid="true" @enderror>
    @error('nome')<p class="uwata-field-error">{{ $message }}</p>@enderror
</label>
<label for="slug">Endereço (opcional)
    <input id="slug" name="slug" type="text" maxlength="80" value="{{ old('slug', $academia?->slug) }}" @error('slug') aria-invalid="true" @enderror>
    @error('slug')<p class="uwata-field-error">{{ $message }}</p>@enderror
</label>
<label for="documento">CNPJ (opcional)
    <input id="documento" name="documento" type="text" maxlength="18" value="{{ old('documento', $academia?->documento) }}" @error('documento') aria-invalid="true" @enderror>
    @error('documento')<p class="uwata-field-error">{{ $message }}</p>@enderror
</label>
<label for="cor_primaria">Cor (opcional)
    <input id="cor_primaria" name="cor_primaria" type="text" maxlength="7" placeholder="#RRGGBB" value="{{ old('cor_primaria', $academia?->cor_primaria) }}" @error('cor_primaria') aria-invalid="true" @enderror>
    @error('cor_primaria')<p class="uwata-field-error">{{ $message }}</p>@enderror
</label>
