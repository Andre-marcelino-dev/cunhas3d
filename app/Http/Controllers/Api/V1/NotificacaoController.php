<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use App\Services\PushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Inscrição do celular/navegador para receber notificações do app (Web Push).
 * Funciona com ou sem login: sem login recebe só novidades; logado recebe também os avisos dos pedidos.
 */
class NotificacaoController extends Controller
{
    /** Chave pública que o navegador precisa para se inscrever */
    public function chave()
    {
        $chave = config('services.webpush.public_key');

        // "formato" mostra qual versão do código o servidor está rodando (útil para conferir uma atualização)
        return response()->json(['success' => (bool) $chave, 'data' => ['chave' => $chave, 'formato' => PushService::ENCODING]], $chave ? 200 : 503);
    }

    /**
     * Recibo enviado pelo próprio celular (sw.js) quando uma notificação chega:
     * "recebida" (o Chrome entregou ao app), "mostrada" (apareceu na tela) ou "erro".
     * Aparece no painel admin, ao lado do aparelho, para saber onde uma notificação some.
     */
    public function recibo(Request $request)
    {
        $dados = $request->validate([
            'endpoint' => 'required|string|max:1000',
            'etapa' => 'required|in:recebida,mostrada,erro',
            'detalhe' => 'nullable|string|max:300',
        ]);

        $inscricao = PushSubscription::where('endpoint_hash', PushSubscription::hashOf($dados['endpoint']))->first();
        if ($inscricao) {
            PushService::saveReceipt($inscricao, $dados['etapa'], $dados['detalhe'] ?? null);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Caixa de notificações do app: novidades e produtos novos (para todos)
     * e, com login, os avisos dos pedidos do cliente. As 30 mais recentes.
     */
    public function lista(Request $request)
    {
        $user = Auth::guard('sanctum')->user();

        $itens = PushMessage::visibleTo($user?->id)
            ->latest('id')
            ->take(30)
            ->get(['id', 'title', 'body', 'url', 'kind', 'created_at'])
            ->map(fn (PushMessage $m) => [
                'id' => $m->id,
                'titulo' => $m->title,
                'mensagem' => $m->body,
                'link' => $m->url ?: '/home',
                'tipo' => $m->kind,
                'criada_em' => $m->created_at->toIso8601String(),
            ]);

        return response()->json(['success' => true, 'data' => $itens]);
    }

    public function inscrever(Request $request)
    {
        // App Android instalado (APK): manda o token do Firebase em vez do endpoint do navegador
        if ($request->input('tipo') === 'fcm') {
            $dados = $request->validate(['token' => 'required|string|max:1000']);

            PushSubscription::updateOrCreate(
                ['endpoint_hash' => PushSubscription::hashOf($dados['token'])],
                [
                    'tipo' => 'fcm',
                    'endpoint' => $dados['token'],
                    'public_key' => null,
                    'auth_token' => null,
                    ...$this->dono(),
                    'user_agent' => 'App Android',
                ],
            );

            return response()->json(['success' => true, 'message' => 'Notificações ativadas!'], 201);
        }

        $dados = $request->validate([
            'endpoint' => ['required', 'string', 'max:1000', 'url:https'],
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashOf($dados['endpoint'])],
            [
                'endpoint' => $dados['endpoint'],
                'public_key' => $dados['keys']['p256dh'],
                'auth_token' => $dados['keys']['auth'],
                ...$this->dono(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ],
        );

        return response()->json(['success' => true, 'message' => 'Notificações ativadas!'], 201);
    }

    /**
     * Manda uma notificação de teste só para este aparelho (botão "Testar pelo servidor" no app).
     * Diz se o serviço de push aceitou, para saber se o problema é no servidor ou no celular.
     */
    public function testar(Request $request, PushService $push)
    {
        $dados = $request->validate(['endpoint' => 'required|string|max:1000']);

        $inscricao = PushSubscription::where('endpoint_hash', PushSubscription::hashOf($dados['endpoint']))->first();
        if (! $inscricao) {
            return response()->json([
                'success' => false,
                'message' => 'Este aparelho não está inscrito no servidor. Desative e ative as notificações de novo.',
            ], 404);
        }

        [$enviadas] = $push->toSubscription($inscricao, [
            'title' => 'Teste do servidor ✅',
            'body' => 'Se você viu e ouviu isto, as notificações da Cunhas 3D estão funcionando.',
            'url' => '/configuracoes',
            'tag' => 'teste',
        ]);

        return $enviadas
            ? response()->json(['success' => true, 'message' => 'O servidor enviou. Deve aparecer em alguns segundos.'])
            : response()->json(['success' => false, 'message' => 'O serviço de notificações recusou este aparelho. Desative e ative de novo.'], 422);
    }

    /**
     * Login é opcional: se o app mandar o token, liga o aparelho à conta do cliente
     * e ao login usado (ao sair da conta, o aparelho para de receber os avisos dos pedidos).
     */
    private function dono(): array
    {
        $user = Auth::guard('sanctum')->user();
        $token = $user?->currentAccessToken();

        return [
            'user_id' => $user?->id,
            'access_token_id' => $token instanceof PersonalAccessToken ? $token->getKey() : null,
        ];
    }

    public function cancelar(Request $request)
    {
        $dados = $request->validate(['endpoint' => 'required|string|max:1000']);

        PushSubscription::where('endpoint_hash', PushSubscription::hashOf($dados['endpoint']))->delete();

        return response()->json(['success' => true, 'message' => 'Notificações desativadas.']);
    }
}
