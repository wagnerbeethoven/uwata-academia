<?php

use App\Support\Totp;

// Vetores do RFC 6238 (segredo ASCII "12345678901234567890"), com os 6 últimos dígitos dos códigos de 8.
const SEGREDO_RFC = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

it('matches the RFC 6238 test vectors', function () {
    expect(Totp::codigo(SEGREDO_RFC, 59))->toBe('287082')
        ->and(Totp::codigo(SEGREDO_RFC, 1111111109))->toBe('081804')
        ->and(Totp::codigo(SEGREDO_RFC, 1234567890))->toBe('005924');
});

it('accepts the neighbouring windows and nothing further', function () {
    $agora = 1_700_000_000;

    expect(Totp::verificar(SEGREDO_RFC, Totp::codigo(SEGREDO_RFC, $agora), $agora))->toBe(intdiv($agora, 30))
        ->and(Totp::verificar(SEGREDO_RFC, Totp::codigo(SEGREDO_RFC, $agora - 30), $agora))->not->toBeNull()
        ->and(Totp::verificar(SEGREDO_RFC, Totp::codigo(SEGREDO_RFC, $agora + 30), $agora))->not->toBeNull()
        ->and(Totp::verificar(SEGREDO_RFC, Totp::codigo(SEGREDO_RFC, $agora - 120), $agora))->toBeNull();
});

it('rejects malformed codes', function () {
    foreach (['', 'abcdef', '12345', '1234567', '12 34'] as $codigo) {
        expect(Totp::verificar(SEGREDO_RFC, $codigo, 59))->toBeNull();
    }
});

it('generates a base32 secret that works', function () {
    $segredo = Totp::novoSegredo();

    expect($segredo)->toMatch('/^[A-Z2-7]{32}$/')
        ->and(Totp::verificar($segredo, Totp::codigo($segredo)))->not->toBeNull();
});
