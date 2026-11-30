<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Limite de tentativas de login por e-mail (além do limite por IP das rotas).
 * Impede que alguém trocando de IP fique testando senhas na mesma conta.
 */
class LoginLimiter
{
    public const MAX_TENTATIVAS = 5;

    public const BLOQUEIO_MINUTOS = 15;

    /** @param string $area "cliente" ou "admin" (contas separadas, contadores separados) */
    public function __construct(private string $area = 'cliente') {}

    public static function para(string $area): self
    {
        return new self($area);
    }

    /** Barra o login se o e-mail estiver bloqueado */
    public function verificar(string $email, string $campo = 'email'): void
    {
        $chave = $this->chave($email);

        if (RateLimiter::tooManyAttempts($chave, self::MAX_TENTATIVAS)) {
            $minutos = max(1, (int) ceil(RateLimiter::availableIn($chave) / 60));

            throw ValidationException::withMessages([
                $campo => "Muitas tentativas erradas. Tente de novo em {$minutos} minuto(s) ou use \"Esqueci a senha\".",
            ])->status(429);
        }
    }

    public function falhou(string $email): void
    {
        RateLimiter::hit($this->chave($email), self::BLOQUEIO_MINUTOS * 60);
    }

    public function acertou(string $email): void
    {
        RateLimiter::clear($this->chave($email));
    }

    private function chave(string $email): string
    {
        return 'login:'.$this->area.':'.sha1(Str::lower(trim($email)));
    }
}
