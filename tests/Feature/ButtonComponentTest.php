<?php

use Illuminate\Support\Facades\Blade;

it('renders a button with its label', function () {
    $html = Blade::render('<x-ui.button type="submit" action="save">Salvar</x-ui.button>');

    expect($html)->toContain('<button')->toContain('type="submit"')->toContain('Salvar')->toContain('data-action-icon="save"');
});

it('renders a link button', function () {
    expect(Blade::render('<x-ui.button href="/x">Ir</x-ui.button>'))->toContain('<a')->toContain('href="/x"')->toContain('Ir');
});

it('falls back to the action label when the slot is empty', function () {
    expect(Blade::render('<x-ui.button action="save" />'))->toContain('Salvar');
});
