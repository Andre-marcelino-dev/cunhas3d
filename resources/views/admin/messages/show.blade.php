@extends('layouts.admin')

@section('title', 'Mensagem')

@section('actions')
    <a href="{{ route('admin.messages.index') }}" class="btn-ghost !px-4 !py-2">← Voltar</a>
@endsection

@section('content')
@php
    $whats = $message->whatsappNumber();
@endphp
<div class="grid gap-6 xl:grid-cols-3">
    <div class="glass !rounded-2xl p-6 xl:col-span-2">
        <p class="text-xs text-zinc-500">{{ $message->created_at->format('d/m/Y \à\s H:i') }}</p>
        <h2 class="mt-1 text-xl font-semibold text-white">{{ $message->subject }}</h2>
        <div class="mt-6 whitespace-pre-line leading-relaxed text-zinc-300">{{ $message->message }}</div>

        @foreach($message->replies as $reply)
            <div class="mt-5 ml-6 rounded-2xl border border-emerald-400/20 bg-emerald-400/5 p-4">
                <p class="text-xs text-emerald-300">Sua resposta · {{ $reply->created_at->format('d/m/Y \à\s H:i') }} · WhatsApp</p>
                <div class="mt-2 whitespace-pre-line text-sm leading-relaxed text-zinc-200">{{ $reply->body }}</div>
            </div>
        @endforeach

        <div class="mt-8 border-t border-white/5 pt-6">
            @if($whats)
                <form method="POST" action="{{ route('admin.messages.reply', $message) }}" target="_blank" id="form-resposta">@csrf
                    <label class="label" for="body">Responder pelo WhatsApp</label>
                    <textarea id="body" name="body" rows="4" required maxlength="3000" class="input" placeholder="Escreva a resposta para {{ $message->name }}...">{{ old('body') }}</textarea>
                    @if($errors->has('body'))<p class="error">{{ $errors->first('body') }}</p>@endif
                    <p class="mt-2 text-xs text-zinc-500">Ao clicar, a resposta fica salva aqui e o WhatsApp abre com o texto pronto para {{ $message->phone ?: $message->user?->phone }} — é só tocar em Enviar.</p>
                    <button class="btn-primary mt-3 !px-5 !py-2.5">Enviar pelo WhatsApp</button>
                </form>
                <script>
                    document.getElementById('form-resposta').addEventListener('submit', () => setTimeout(() => location.reload(), 1500));
                </script>
            @else
                <p class="text-sm text-zinc-500">Esta mensagem veio sem celular/WhatsApp — responda por e-mail.</p>
            @endif
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}" class="btn-ghost !px-5 !py-2.5">Responder por e-mail</a>
            <form method="POST" action="{{ route('admin.messages.unread', $message) }}">@csrf
                <button class="btn-ghost !px-5 !py-2.5">Marcar como não lida</button>
            </form>
            <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" onsubmit="return confirm('Excluir esta mensagem?')">@csrf @method('DELETE')
                <button class="rounded-full px-5 py-2.5 text-sm text-rose-300 hover:bg-rose-500/10">Excluir</button>
            </form>
        </div>
    </div>

    <div class="space-y-6">
        <div class="glass !rounded-2xl p-6 text-sm">
            <h3 class="font-semibold text-white">Remetente</h3>
            <dl class="mt-4 space-y-3">
                <div><dt class="text-zinc-500">Nome</dt><dd class="text-white">{{ $message->name }}</dd></div>
                <div><dt class="text-zinc-500">E-mail</dt><dd class="break-all text-white">{{ $message->email }}</dd></div>
                <div><dt class="text-zinc-500">Telefone</dt><dd class="text-white">{{ $message->phone ?: ($message->user?->phone ?? '—') }}</dd></div>
                <div><dt class="text-zinc-500">Conta</dt><dd class="text-white">{{ $message->user ? 'Cliente cadastrado' : 'Visitante' }}</dd></div>
            </dl>
        </div>
        @if($message->product)
            <div class="glass !rounded-2xl p-6 text-sm">
                <h3 class="font-semibold text-white">Produto</h3>
                <div class="mt-4 flex items-center gap-3">
                    @if($message->product->image_url)<img src="{{ $message->product->image_url }}" alt="" class="h-14 w-14 rounded-xl object-cover">@endif
                    <div>
                        <p class="text-white">{{ $message->product->name }}</p>
                        <p class="text-xs text-zinc-500">{{ $message->product->sku }}</p>
                    </div>
                </div>
                <div class="mt-4 flex gap-4 text-xs">
                    <a href="{{ route('products.show', $message->product) }}" target="_blank" class="text-neon">Ver na loja ↗</a>
                    <a href="{{ route('admin.products.edit', $message->product) }}" class="text-neon">Editar</a>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
