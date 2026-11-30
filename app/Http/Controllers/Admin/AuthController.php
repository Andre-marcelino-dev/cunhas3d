<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LoginLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Login do painel administrativo (tabela "admins", guard "admin").
 * Totalmente separado do login dos clientes.
 */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $limite = LoginLimiter::para('admin');
        $limite->verificar($credentials['email']);

        if (! Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $limite->falhou($credentials['email']);

            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        $limite->acertou($credentials['email']);

        $request->session()->regenerate();
        Auth::guard('admin')->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
