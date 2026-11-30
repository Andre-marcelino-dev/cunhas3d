<?php

namespace App\Services;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/**
 * Verificação em duas etapas do painel admin: depois da senha certa,
 * um código de 6 números vai para o e-mail do administrador.
 *
 * "Confiar neste navegador" guarda um cookie (criptografado pelo Laravel) por 30 dias;
 * trocar a senha do admin invalida esse cookie em todos os navegadores.
 *
 * Desligar numa emergência (e-mail fora do ar): ADMIN_DOIS_FATORES=false no .env.
 */
class AdminDoisFatores
{
    public const VALIDADE_MINUTOS = 10;

    public const MAX_TENTATIVAS = 5;

    public const CONFIAR_DIAS = 30;

    private const COOKIE = 'admin_navegador';

    public static function ligado(): bool
    {
        return (bool) config('services.admin.dois_fatores');
    }

    /** @throws RuntimeException se o e-mail não puder ser enviado */
    public function enviarCodigo(Admin $admin): void
    {
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->chave($admin), ['hash' => Hash::make($codigo), 'tentativas' => 0], now()->addMinutes(self::VALIDADE_MINUTOS));

        try {
            Mail::raw(
                "Olá, {$admin->name}!\n\n"
                ."Seu código para entrar no painel da ".config('app.name')." é: {$codigo}\n\n"
                .'Ele vale por '.self::VALIDADE_MINUTOS." minutos.\n"
                .'Se não foi você que tentou entrar, troque a senha do painel agora: alguém sabe a sua senha.',
                fn ($m) => $m->to($admin->email)->subject('Código de acesso ao painel - '.config('app.name'))
            );
        } catch (Throwable $e) {
            Cache::forget($this->chave($admin));
            Log::error('Admin 2 etapas: falha ao enviar o e-mail', ['error' => $e->getMessage()]);

            throw new RuntimeException('Não conseguimos enviar o código por e-mail agora. Tente de novo em alguns minutos.');
        }
    }

    /** "ok", "errado" ou "bloqueado" (venceu ou errou demais: precisa de um código novo) */
    public function conferir(Admin $admin, string $codigo): string
    {
        $registro = Cache::get($this->chave($admin));
        if (! $registro) {
            return 'bloqueado';
        }

        if (Hash::check($codigo, $registro['hash'])) {
            Cache::forget($this->chave($admin));

            return 'ok';
        }

        $registro['tentativas']++;
        if ($registro['tentativas'] >= self::MAX_TENTATIVAS) {
            Cache::forget($this->chave($admin));

            return 'bloqueado';
        }

        Cache::put($this->chave($admin), $registro, now()->addMinutes(self::VALIDADE_MINUTOS));

        return 'errado';
    }

    public function navegadorConfiavel(Request $request, Admin $admin): bool
    {
        $dados = json_decode((string) $request->cookie(self::COOKIE), true);

        return is_array($dados)
            && ($dados['id'] ?? null) === $admin->id
            && hash_equals($this->assinatura($admin), (string) ($dados['s'] ?? ''));
    }

    public function confiarNavegador(Admin $admin): void
    {
        Cookie::queue(Cookie::make(
            self::COOKIE,
            json_encode(['id' => $admin->id, 's' => $this->assinatura($admin)]),
            self::CONFIAR_DIAS * 24 * 60,
            secure: app()->isProduction(),
            httpOnly: true,
            sameSite: 'lax',
        ));
    }

    /** Muda quando a senha do admin muda, e o cookie antigo deixa de valer */
    private function assinatura(Admin $admin): string
    {
        return hash_hmac('sha256', $admin->id.'|'.$admin->password, config('app.key'));
    }

    private function chave(Admin $admin): string
    {
        return 'admin-2fa:'.$admin->id;
    }
}
