<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ExcluirContaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function orders(Request $request)
    {
        return view('account.orders', [
            'orders' => $request->user()->orders()->withCount('items')->paginate(10),
        ]);
    }

    public function order(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        return view('account.order', ['order' => $order->load('items.product', 'histories')]);
    }

    public function profile(Request $request)
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:160', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable|string|max:20',
            'cpf' => 'nullable|string|max:14',
            'cep' => 'nullable|string|max:9',
            'address' => 'nullable|string|max:160',
            'number' => 'nullable|string|max:20',
            'complement' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|size:2',
        ]);

        // Trocar o e-mail exige a senha atual: sem isso, quem pegasse a sessão aberta tomaria a conta
        if (strcasecmp($data['email'], $user->email) !== 0) {
            $request->validate(
                ['email_password' => 'required|current_password'],
                ['email_password.required' => 'Para trocar o e-mail, digite sua senha atual.'],
                ['email_password' => 'senha atual'],
            );
        }

        $user->update($data);

        return back()->with('success', 'Dados atualizados!');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [], ['current_password' => 'senha atual', 'password' => 'nova senha']);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Senha alterada com sucesso!');
    }

    /** "Excluir minha conta" (LGPD): pede a senha e a confirmação, apaga os dados pessoais e sai */
    public function destroy(Request $request, ExcluirContaService $conta)
    {
        $request->validateWithBag('excluir', [
            'delete_password' => 'required|current_password',
            'delete_confirm' => 'accepted',
        ], [
            'delete_confirm.accepted' => 'Marque a caixa confirmando que quer excluir a conta.',
        ], ['delete_password' => 'senha']);

        $conta->excluir($request->user());

        Auth::guard('web')->logout();
        if (! Auth::guard('admin')->check()) {
            $request->session()->invalidate();
        }
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Sua conta foi excluída. Sentiremos sua falta!');
    }
}
