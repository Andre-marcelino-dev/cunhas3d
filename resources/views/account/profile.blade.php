@extends('account.layout')

@section('title', 'Meus dados')

@section('account')
<div class="space-y-6">
    <form method="POST" action="{{ route('account.profile.update') }}" class="glass p-6 sm:p-8"
          x-data="{ original: @js($user->email), email: @js(old('email', $user->email)) }">
        @csrf @method('PUT')
        <h2 class="text-xl font-semibold">Dados pessoais e endereço</h2>
        <div class="mt-6 grid gap-4 sm:grid-cols-6">
            @foreach([
                ['name', 'Nome completo', 6], ['email', 'E-mail', 3], ['phone', 'Celular', 3], ['cpf', 'CPF', 2],
                ['cep', 'CEP', 2], ['address', 'Rua', 2], ['number', 'Número', 2], ['complement', 'Complemento', 4],
                ['district', 'Bairro', 2], ['city', 'Cidade', 3], ['state', 'UF', 1],
            ] as [$field, $label, $span])
                <div class="sm:col-span-{{ $span }}">
                    <label class="label" for="{{ $field }}">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $user->$field) }}" class="input"
                           @if($field === 'cep') data-cep @endif @if($field === 'phone') data-phone @endif @if($field === 'state') maxlength="2" @endif
                           @if($field === 'email') type="email" x-model="email" @endif>
                    @error($field)<p class="error">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        {{-- Trocar o e-mail exige a senha atual (protege a conta se alguém pegar a sessão aberta) --}}
        <div x-cloak x-show="email.trim().toLowerCase() !== original.toLowerCase()" class="mt-4 max-w-sm">
            <label class="label" for="email_password">Senha atual (para trocar o e-mail)</label>
            <input id="email_password" name="email_password" type="password" autocomplete="current-password" class="input">
            @error('email_password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <button class="btn-primary mt-6">Salvar alterações</button>
    </form>

    <form method="POST" action="{{ route('account.password.update') }}" class="glass p-6 sm:p-8">
        @csrf @method('PUT')
        <h2 class="text-xl font-semibold">Alterar senha</h2>
        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <div>
                <label class="label" for="current_password">Senha atual</label>
                <input id="current_password" name="current_password" type="password" class="input">
                @error('current_password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="password">Nova senha</label>
                <input id="password" name="password" type="password" class="input">
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="password_confirmation">Confirmar</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="input">
            </div>
        </div>
        <button class="btn-ghost mt-6">Alterar senha</button>
    </form>

    {{-- Excluir minha conta (LGPD) --}}
    <form method="POST" action="{{ route('account.destroy') }}" class="glass border border-rose-500/20 p-6 sm:p-8"
          x-data="{ aberto: @js($errors->excluir->any()) }">
        @csrf @method('DELETE')
        <h2 class="text-xl font-semibold">Excluir minha conta</h2>
        <p class="mt-2 text-sm text-zinc-400">
            Apaga seu nome, e-mail, telefone, CPF, endereços e depoimentos, e você sai do site e do app.
            Pedidos ainda não pagos são cancelados. Os pedidos já pagos ficam guardados só para a nota fiscal e a garantia.
            <strong class="text-zinc-200">Não dá para desfazer.</strong>
        </p>

        <button type="button" x-show="!aberto" @click="aberto = true" class="btn-danger mt-6">Quero excluir minha conta</button>

        <div x-cloak x-show="aberto" class="mt-6 space-y-4">
            <div class="max-w-sm">
                <label class="label" for="delete_password">Sua senha</label>
                <input id="delete_password" name="delete_password" type="password" autocomplete="current-password" class="input">
                @error('delete_password', 'excluir')<p class="error">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-start gap-2 text-sm text-zinc-300">
                <input type="checkbox" name="delete_confirm" value="1" class="mt-0.5 accent-rose-400">
                Entendo que minha conta e meus dados serão apagados e que isso não pode ser desfeito.
            </label>
            @error('delete_confirm', 'excluir')<p class="error">{{ $message }}</p>@enderror
            <div class="flex flex-wrap gap-3">
                <button class="btn-danger">Excluir minha conta</button>
                <button type="button" @click="aberto = false" class="btn-ghost">Cancelar</button>
            </div>
        </div>
    </form>
</div>
@endsection
