<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $query = ContactMessage::with('product')->withCount('replies')->latest();

        if ($request->query('filtro') === 'nao-lidas') {
            $query->unread();
        }

        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%"));
        }

        return view('admin.messages.index', ['messages' => $query->paginate(20)->withQueryString()]);
    }

    public function show(ContactMessage $message)
    {
        if (! $message->read_at) {
            $message->update(['read_at' => now()]);
        }

        return view('admin.messages.show', ['message' => $message->load('product', 'user', 'replies')]);
    }

    /** Salva a resposta no histórico e abre o WhatsApp da loja com o texto pronto para enviar */
    public function reply(Request $request, ContactMessage $message)
    {
        $dados = $request->validate(['body' => 'required|string|max:3000'], [], ['body' => 'resposta']);

        $numero = $message->whatsappNumber();
        if (! $numero) {
            return back()->with('error', 'Esta mensagem não tem celular/WhatsApp para responder.');
        }

        $message->replies()->create(['body' => $dados['body'], 'channel' => 'whatsapp']);

        $texto = "Olá, {$this->primeiroNome($message->name)}! Aqui é da Cunhas 3D, sobre sua mensagem \"{$message->subject}\":

{$dados['body']}";

        return redirect()->away('https://wa.me/'.$numero.'?text='.rawurlencode($texto));
    }

    private function primeiroNome(string $nome): string
    {
        return explode(' ', trim($nome))[0] ?: $nome;
    }

    public function unread(ContactMessage $message)
    {
        $message->update(['read_at' => null]);

        return redirect()->route('admin.messages.index')->with('success', 'Mensagem marcada como não lida.');
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();

        return redirect()->route('admin.messages.index')->with('success', 'Mensagem excluída.');
    }
}
