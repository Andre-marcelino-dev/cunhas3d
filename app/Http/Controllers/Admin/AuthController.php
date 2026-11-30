<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\AdminDoisFatores;
use App\Services\LoginLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Login do painel administrativo (tabela "admins", guard "admin").
 * Totalmente separado do login dos clientes.
 *
 * Em duas etapas: 1) e-mail e senha; 2) código de 6 números enviado para o e-mail do admin
 * (pulado nos navegadores marcados como confiáveis). Ver App\Services\AdminDoisFatores.
 */
class AuthController extends Controller
{
    /** Chave da sessão com o admin que acertou a senha e ainda falta o código */
    private const PENDENTE = 'admin_2fa_pendente';

    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request, AdminDoisFatores $doisFatores)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $limite = LoginLimiter::para('admin');
        $limite->verificar($credentials['email']);

        if (! Auth::guard('admin')->validate($credentials)) {
            $limite->falhou($credentials['email']);

            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        $limite->acertou($credentials['email']);
        $admin = Admin::where('email', $credentials['email'])->firstOrFail();

        if (! AdminDoisFatores::ligado() || $doisFatores->navegadorConfiavel($request, $admin)) {
            return $this->entrar($request, $admin, $request->boolean('remember'));
        }

        try {
            $doisFatores->enviarCodigo($admin);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['email' => $e->getMessage()]);
        }

        $request->session()->regenerate();
        $request->session()->put(self::PENDENTE, [
            'id' => $admin->id,
            'remember' => $request->boolean('remember'),
            'ate' => now()->addMinutes(AdminDoisFatores::VALIDADE_MINUTOS)->timestamp,
        ]);

        return redirect()->route('admin.verify');
    }

    public function showVerify(Request $request)
    {
        $admin = $this->pendente($request);
        if (! $admin) {
            return redirect()->route('admin.login');
        }

        return view('admin.verify', ['email' => $this->mascarar($admin->email)]);
    }

    public function verify(Request $request, AdminDoisFatores $doisFatores)
    {
        $admin = $this->pendente($request);
        if (! $admin) {
            return redirect()->route('admin.login')->withErrors(['email' => 'O tempo acabou. Entre de novo com e-mail e senha.']);
        }

        $dados = $request->validate(['code' => 'required|digits:6'], [], ['code' => 'código']);

        $resultado = $doisFatores->conferir($admin, $dados['code']);

        if ($resultado === 'bloqueado') {
            $request->session()->forget(self::PENDENTE);

            return redirect()->route('admin.login')->withErrors(['email' => 'Código vencido ou errado muitas vezes. Entre de novo com e-mail e senha.']);
        }

        if ($resultado === 'errado') {
            throw ValidationException::withMessages(['code' => 'Código errado. Confira o e-mail e tente de novo.']);
        }

        if ($request->boolean('trust')) {
            $doisFatores->confiarNavegador($admin);
        }

        $remember = (bool) $request->session()->pull(self::PENDENTE)['remember'];

        return $this->entrar($request, $admin, $remember);
    }

    public function resend(Request $request, AdminDoisFatores $doisFatores)
    {
        $admin = $this->pendente($request);
        if (! $admin) {
            return redirect()->route('admin.login');
        }

        try {
            $doisFatores->enviarCodigo($admin);
        } catch (RuntimeException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        $request->session()->put(self::PENDENTE.'.ate', now()->addMinutes(AdminDoisFatores::VALIDADE_MINUTOS)->timestamp);

        return back()->with('success', 'Enviamos um código novo para o seu e-mail.');
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function entrar(Request $request, Admin $admin, bool $remember)
    {
        Auth::guard('admin')->login($admin, $remember);
        $request->session()->regenerate();
        $admin->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('admin.dashboard'));
    }

    private function pendente(Request $request): ?Admin
    {
        $p = $request->session()->get(self::PENDENTE);

        if (! $p || $p['ate'] < now()->timestamp) {
            return null;
        }

        return Admin::find($p['id']);
    }

    /** a****@gmail.com */
    private function mascarar(string $email): string
    {
        [$nome, $dominio] = explode('@', $email, 2) + [1 => ''];

        return mb_substr($nome, 0, 1).str_repeat('*', max(3, mb_strlen($nome) - 1)).'@'.$dominio;
    }
}
