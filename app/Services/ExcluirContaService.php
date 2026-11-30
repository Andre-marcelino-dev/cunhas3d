<?php

namespace App\Services;

use App\Models\Address;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "Excluir minha conta" (LGPD): apaga os dados pessoais do cliente.
 *
 * A linha em "users" não é apagada de verdade porque os pedidos dependem dela
 * (apagar levaria os pedidos junto). Ela vira uma conta anônima, sem login possível.
 * Os pedidos ficam guardados com os dados da compra, por obrigação fiscal.
 */
class ExcluirContaService
{
    public function excluir(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Pedidos que ainda não foram pagos são cancelados (o estoque volta)
            $user->orders()->where('status', Order::STATUS_PENDING)->get()
                ->each(fn (Order $o) => $o->cancel('Cancelado: o cliente excluiu a conta'));

            Address::where('user_id', $user->id)->delete();
            Testimonial::where('user_id', $user->id)->delete();
            PushSubscription::where('user_id', $user->id)->delete();
            PushMessage::where('user_id', $user->id)->delete();

            ContactMessage::where('user_id', $user->id)->update([
                'user_id' => null,
                'name' => 'Conta excluída',
                'email' => 'excluido@conta.invalid',
            ]);

            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->tokens()->delete();
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();

            $user->forceFill([
                'name' => 'Conta excluída',
                'email' => 'excluida-'.$user->id.'-'.Str::lower(Str::random(8)).'@conta.invalid',
                'phone' => null,
                'cpf' => null,
                'cep' => null,
                'address' => null,
                'number' => null,
                'complement' => null,
                'district' => null,
                'city' => null,
                'state' => null,
                'password' => Str::random(64),
                'remember_token' => null,
                'email_verified_at' => null,
                'anonymized_at' => now(),
            ])->save();
        });
    }
}
