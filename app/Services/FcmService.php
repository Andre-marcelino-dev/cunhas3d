<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Notificações do app Android instalado (APK), pelo Firebase Cloud Messaging (API HTTP v1).
 *
 * Usa a "conta de serviço" do Firebase (arquivo .json secreto, fora do Git, em
 * storage/app/firebase-credenciais.json) para pegar um acesso de 1 hora no Google
 * e manda para o token de cada celular. O Android mostra no canal "avisos", com o som padrão,
 * mesmo com o app fechado.
 */
class FcmService
{
    /** Mesmo canal criado pelo app (src/lib/pushNativo.native.ts) */
    public const CANAL = 'avisos';

    public function configured(): bool
    {
        return $this->credentials() !== null;
    }

    /**
     * Envia para vários tokens de uma vez.
     * Devolve [token => 'ok' | 'invalido' (app desinstalado: apagar) | 'erro'].
     */
    public function sendMany(array $tokens, array $payload): array
    {
        $credentials = $this->credentials();
        if (! $credentials || ! $tokens) {
            return [];
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send";
        $access = $this->accessToken($credentials);
        $tokens = array_values($tokens);

        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn (string $token) => $pool->withToken($access)->timeout(15)->post($url, ['message' => $this->message($token, $payload)]),
            $tokens,
        ));

        $result = [];
        foreach ($tokens as $i => $token) {
            $result[$token] = $this->status($responses[$i] ?? null);
        }

        return $result;
    }

    private function message(string $token, array $payload): array
    {
        $notification = array_filter([
            'title' => (string) ($payload['title'] ?? 'Cunhas 3D'),
            'body' => (string) ($payload['body'] ?? ''),
            'image' => $this->absoluteUrl($payload['image'] ?? null),
        ]);

        return [
            'token' => $token,
            'notification' => $notification,
            // O app lê "url" ao tocar no aviso para abrir a tela certa (os valores precisam ser texto)
            'data' => array_map('strval', array_filter([
                'url' => $payload['url'] ?? '/home',
                'id' => $payload['id'] ?? null,
            ], fn ($v) => $v !== null)),
            'android' => [
                'priority' => 'high', // entrega na hora, mesmo com o celular em economia de bateria
                'ttl' => (60 * 60 * 24 * 3).'s',
                'notification' => array_filter([
                    'channel_id' => self::CANAL,
                    'sound' => 'default',
                    'default_vibrate_timings' => true,
                    'notification_priority' => 'PRIORITY_MAX',
                    'visibility' => 'PUBLIC',
                    'tag' => $payload['tag'] ?? null, // aviso novo do mesmo pedido substitui o anterior
                ], fn ($v) => $v !== null),
            ],
        ];
    }

    private function status(mixed $response): string
    {
        if (! $response instanceof Response) {
            return 'erro'; // sem conexão com o Google
        }
        if ($response->successful()) {
            return 'ok';
        }

        // Token que não existe mais (app desinstalado ou dados apagados)
        $code = $response->json('error.details.0.errorCode') ?? $response->json('error.status');
        if ($response->status() === 404 || in_array($code, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
            return 'invalido';
        }

        return 'erro';
    }

    /** Acesso ao Firebase (vale 1 hora; guardamos 55 minutos) */
    private function accessToken(array $credentials): string
    {
        return Cache::remember('fcm-access-token', now()->addMinutes(55), function () use ($credentials) {
            $now = time();
            $jwt = $this->jwt([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $credentials['token_uri'],
                'iat' => $now,
                'exp' => $now + 3600,
            ], $credentials['private_key']);

            $response = Http::asForm()->timeout(15)->post($credentials['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            $token = $response->json('access_token');
            if (! $token) {
                throw new RuntimeException('Firebase recusou a chave da conta de serviço: '.$response->body());
            }

            return $token;
        });
    }

    private function jwt(array $claims, string $privateKey): string
    {
        $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $input = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64(json_encode($claims));

        if (! openssl_sign($input, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Não foi possível assinar o acesso ao Firebase.');
        }

        return $input.'.'.$b64($signature);
    }

    private function credentials(): ?array
    {
        static $cache = [];
        $path = (string) config('services.fcm.credentials');
        if (array_key_exists($path, $cache)) {
            return $cache[$path];
        }

        $json = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return $cache[$path] = (is_array($json) && isset($json['project_id'], $json['client_email'], $json['private_key'], $json['token_uri']))
            ? $json
            : null;
    }

    private function absoluteUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return str_starts_with($url, 'http') ? $url : rtrim((string) config('app.url'), '/').'/'.ltrim($url, '/');
    }
}
