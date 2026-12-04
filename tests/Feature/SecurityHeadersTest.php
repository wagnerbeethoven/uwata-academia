<?php

use App\Http\Middleware\SecurityHeaders;
use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Livewire\Mechanisms\FrontendAssets\FrontendAssets;
use Symfony\Component\HttpFoundation\Response;

it('uses a distinct livewire CSP asset URL so existing browsers discard the eval build', function (bool $debug, string $file) {
    config(['app.debug' => $debug]);
    // Registra de novo após mudar o debug, como acontece no boot da aplicação.
    app()->getProvider(AppServiceProvider::class)->boot();
    $html = FrontendAssets::scripts();

    expect($html)->toContain('/'.$file.'?id=')->not->toContain('/livewire.js?')->not->toContain('/livewire.min.js?');
})->with([[true, 'livewire.csp.js'], [false, 'livewire.csp.min.js']]);

it('adds browser security headers to web responses', function () {
    $response = $this->get(route('home'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->toContain("script-src-attr 'none'")
        ->not->toContain('unsafe-eval');
});

it('uses a fresh nonce on every response', function () {
    $first = $this->get(route('home'))->headers->get('Content-Security-Policy');
    $second = $this->get(route('home'))->headers->get('Content-Security-Policy');

    expect($first)->not->toBe($second);
});

it('adds hsts only to secure production responses', function () {
    app()->detectEnvironment(fn () => 'production');
    $middleware = app(SecurityHeaders::class);

    $secure = $middleware->handle(Request::create('https://academia.test/', 'GET'), fn () => new Response('ok'));
    $plain = $middleware->handle(Request::create('http://academia.test/', 'GET'), fn () => new Response('ok'));

    expect($secure->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000; includeSubDomains')
        ->and($plain->headers->has('Strict-Transport-Security'))->toBeFalse();
});
