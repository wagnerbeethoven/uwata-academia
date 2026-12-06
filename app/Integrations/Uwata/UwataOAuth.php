<?php

declare(strict_types=1);

namespace App\Integrations\Uwata;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Cliente OAuth 2 do Uwata (authorization code com PKCE S256, D8). O Uwata autentica; aqui só se troca o
 * código e se lê a identidade. Segredo, code, verifier e tokens nunca entram em mensagem de erro nem em log.
 */
final class UwataOAuth
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly int $timeoutSeconds = 5,
    ) {}

    /** O botão de entrar com o Uwata só aparece com URL, client_id e secret preenchidos (D25). */
    public static function configurado(): bool
    {
        foreach (['services.uwata.url', 'services.uwata.oauth.client_id', 'services.uwata.oauth.client_secret'] as $chave) {
            if (! is_string(config($chave)) || config($chave) === '') {
                return false;
            }
        }

        return true;
    }

    public static function fromConfig(): self
    {
        $url = config('services.uwata.url');
        $id = config('services.uwata.oauth.client_id');
        $secret = config('services.uwata.oauth.client_secret');

        if (! is_string($url) || $url === '' || ! is_string($id) || $id === '' || ! is_string($secret) || $secret === '') {
            throw new UwataUnavailable('Login com o Uwata não configurado (UWATA_API_URL, UWATA_OAUTH_CLIENT_ID e UWATA_OAUTH_CLIENT_SECRET).');
        }

        return new self($url, $id, $secret, (int) config('services.uwata.timeout', 5));
    }

    /** Verifier aleatório de 43 a 128 caracteres (RFC 7636). */
    public static function newVerifier(): string
    {
        return self::base64Url(random_bytes(48));
    }

    public static function challengeFor(string $verifier): string
    {
        return self::base64Url(hash('sha256', $verifier, true));
    }

    public function authorizationUrl(string $redirectUri, string $state, string $verifier): string
    {
        return rtrim($this->baseUrl, '/').'/oauth/authorize?'.http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'identity',
            'state' => $state,
            'code_challenge' => self::challengeFor($verifier),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** Troca o código por um access token e devolve a identidade. `null` se o Uwata recusar o código. */
    public function identity(string $code, string $verifier, string $redirectUri): ?OAuthIdentity
    {
        try {
            $token = Http::asForm()->acceptJson()->timeout($this->timeoutSeconds)
                ->post(rtrim($this->baseUrl, '/').'/api/oauth/token', [
                    'grant_type' => 'authorization_code',
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'redirect_uri' => $redirectUri,
                    'code' => $code,
                    'code_verifier' => $verifier,
                ]);

            if ($token->clientError()) {
                return null;
            }
            if ($token->failed() || ! is_string($token->json('access_token'))) {
                throw new UwataUnavailable("Uwata respondeu {$token->status()} na troca do código.");
            }

            $info = Http::withToken((string) $token->json('access_token'))->acceptJson()->timeout($this->timeoutSeconds)
                ->get(rtrim($this->baseUrl, '/').'/api/oauth/userinfo');
        } catch (ConnectionException) {
            throw new UwataUnavailable('Uwata fora do ar ou lento demais.');
        }

        if ($info->failed()) {
            throw new UwataUnavailable("Uwata respondeu {$info->status()} na leitura da identidade.");
        }

        return OAuthIdentity::fromArray((array) $info->json());
    }

    private static function base64Url(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }
}
