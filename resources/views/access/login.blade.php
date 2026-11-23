<x-layouts.app title="Acceso">
    <h1 class="page__title">{{ config('app.name') }}</h1>

    <form class="card" method="POST" action="{{ route('login.store') }}">
        @csrf
        @if ($blockedFor > 0)
            <p class="alert alert--error" role="alert">Demasiados intentos fallidos. Vuelve a intentarlo en {{ gmdate('i:s', $blockedFor) }} min.</p>
        @endif

        <label class="field__label" for="password">Contraseña</label>
        <input
            class="field__input"
            id="password"
            name="password"
            type="password"
            autocomplete="current-password"
            maxlength="1024"
            autofocus
            required
            @disabled($blockedFor > 0)
            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
        >
        @error('password')
            <p class="alert alert--error" id="password-error" role="alert">{{ $message }}</p>
        @enderror
        <button class="button button--primary" type="submit" @disabled($blockedFor > 0)>Entrar</button>
    </form>
</x-layouts.app>
