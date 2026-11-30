<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nueva contraseña · Car Wash Hernández</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/carwash.css') }}?v={{ filemtime(public_path('css/carwash.css')) }}">
    @if(is_file(public_path('img/logo-carwash.png')))
        <link rel="icon" type="image/png" href="{{ asset('img/logo-carwash.png') }}">
    @endif
</head>
<body class="login-page">
    <main class="login-card" aria-labelledby="reset-title">
        <header class="login-heading">
            @if(is_file(public_path('img/logo-carwash.png')))
                <img class="login-logo" width="100" height="100" src="{{ asset('img/logo-carwash.png') }}" alt="Logo">
            @else
                <span class="brand-symbol">CH</span>
            @endif
            <h1 id="reset-title">Nueva contraseña</h1>
            <p>Ingresa tu nueva contraseña.</p>
        </header>

        @if($errors->any())
            <div style="background:#d66b7c22;border:1px solid #d66b7c;color:#ffabb7;padding:.65rem 1rem;border-radius:8px;margin-bottom:.5rem;font-size:.88rem;text-align:center">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="login-field">
                <label class="visually-hidden" for="reset-email">Correo electrónico</label>
                <x-ui-icon name="mail" class="login-field-icon" />
                <input id="reset-email" type="email" name="email" value="{{ $email }}" placeholder="Correo electrónico" required autocomplete="username">
            </div>

            <div class="login-field">
                <label class="visually-hidden" for="reset-password">Nueva contraseña</label>
                <x-ui-icon name="lock" class="login-field-icon" />
                <input id="reset-password" type="password" name="password" placeholder="Nueva contraseña (mínimo 8 caracteres)" required minlength="8" autocomplete="new-password">
            </div>

            <div class="login-field">
                <label class="visually-hidden" for="reset-confirm">Confirmar contraseña</label>
                <x-ui-icon name="lock" class="login-field-icon" />
                <input id="reset-confirm" type="password" name="password_confirmation" placeholder="Confirmar nueva contraseña" required minlength="8" autocomplete="new-password">
            </div>

            <button class="login-submit" type="submit"><x-ui-icon name="sign-in" /> Restablecer contraseña</button>
        </form>

        <p style="text-align:center;margin-top:1rem"><a href="{{ route('login') }}">Volver al inicio de sesión</a></p>
    </main>
</body>
</html>
