<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use App\Services\PushService;
use Illuminate\Http\Request;

/** Painel: escrever e mandar novidades/promoções para todos que têm o app */
class PushController extends Controller
{
    public function index(PushService $push)
    {
        return view('admin.push', [
            'configured' => $push->configured(),
            'devices' => PushSubscription::count(),
            'customers' => PushSubscription::whereNotNull('user_id')->distinct()->count('user_id'),
            'products' => Product::active()->orderBy('name')->get(['id', 'name', 'slug']),
            'history' => PushMessage::whereNull('user_id')->latest()->take(20)->get(), // avisos de pedido ficam fora
            'subscriptions' => PushSubscription::with('user:id,name')->latest('updated_at')->take(15)->get(),
        ]);
    }

    /** Apaga uma novidade: some da caixa de notificações do app de todos os clientes */
    public function destroy(int $message)
    {
        // Só novidades/produtos (avisos de pedido não aparecem aqui). Se já foi apagada
        // (ex.: clique duplo), volta para a lista em vez de mostrar erro.
        PushMessage::whereNull('user_id')->whereKey($message)->delete();

        return redirect()->route('admin.push.index')->with('success', 'Notificação apagada. Ela não aparece mais no app.');
    }

    public function store(Request $request, PushService $push)
    {
        $data = $request->validate([
            'title' => 'required|string|max:60',
            'body' => 'required|string|max:200',
            'product_id' => 'nullable|integer|exists:products,id',
        ], [], ['title' => 'título', 'body' => 'mensagem', 'product_id' => 'produto']);

        if (! $push->configured()) {
            return back()->withInput()->with('error', 'As notificações ainda não estão configuradas no .env (VAPID_...).');
        }

        $product = isset($data['product_id']) ? Product::find($data['product_id']) : null;
        $url = $product ? '/produto/'.$product->slug : '/home';

        // Guarda primeiro: a novidade aparece na caixa de notificações do app mesmo se o aviso do celular falhar
        $message = PushMessage::create([
            'title' => $data['title'], 'body' => $data['body'], 'url' => $url, 'kind' => 'novidade',
        ]);

        [$sent, $failed] = $push->toAll([
            'id' => $message->id,
            'title' => $data['title'],
            'body' => $data['body'],
            'url' => $url,
            'image' => $product?->image_url,
            'tag' => 'novidade-'.$message->id,
        ]);
        $message->update(['sent' => $sent, 'failed' => $failed]);

        return redirect()->route('admin.push.index')->with('success', $sent
            ? "Notificação enviada para {$sent} ".($sent === 1 ? 'aparelho' : 'aparelhos').'!'
            : 'Ninguém recebeu: ainda não há aparelhos com notificações ativadas.');
    }
}
