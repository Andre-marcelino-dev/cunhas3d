<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>Código de acesso · Admin {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="grid min-h-screen place-items-center bg-ink px-4 font-sans">
    <div class="glass w-full max-w-md p-8 sm:p-10">
        <div class="flex items-center gap-2">
            <span class="font-display text-lg font-bold text-white">Cunhas <span class="text-gradient">3D</span></span>
            <span class="badge border-neon/30 text-neon">admin</span>
        </div>
        <h1 class="mt-6 text-3xl font-bold">Confirme que é você</h1>
        <p class="mt-2 text-sm text-zinc-400">
            Enviamos um código de 6 números para <span class="text-white">{{ $email }}</span>.
            Ele vale por {{ \App\Services\AdminDoisFatores::VALIDADE_MINUTOS }} minutos.
        </p>

        @if(session('success'))
            <p class="mt-4 rounded-xl border border-neon/30 bg-neon/10 px-4 py-3 text-sm text-neon">{{ session('success') }}</p>
        @endif

        <form method="POST" action="{{ route('admin.verify') }}" class="mt-8 space-y-5">
            @csrf
            <div>
                <label class="label" for="code">Código</label>
                <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus
                       autocomplete="one-time-code" placeholder="000000" class="input text-center font-display text-2xl tracking-[0.5em]">
                @error('code')<p class="error">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-zinc-400">
                <input type="checkbox" name="trust" value="1" class="accent-cyan-400">
                Confiar neste navegador por {{ \App\Services\AdminDoisFatores::CONFIAR_DIAS }} dias
            </label>
            <button class="btn-primary w-full !py-3.5">Entrar no painel</button>
        </form>

        <form method="POST" action="{{ route('admin.verify.resend') }}" class="mt-4 text-center">
            @csrf
            <button class="text-sm text-zinc-400 hover:text-white">Não chegou? Enviar outro código</button>
        </form>

        <p class="mt-8 text-center text-sm text-zinc-500"><a href="{{ route('admin.login') }}" class="hover:text-white">← Voltar</a></p>
    </div>
</body>
</html>
