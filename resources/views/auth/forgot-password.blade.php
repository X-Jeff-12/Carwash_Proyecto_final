<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recuperar contraseña · Car Wash Hernández</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/carwash.css') }}?v={{ filemtime(public_path('css/carwash.css')) }}">
    @if(is_file(public_path('img/logo-carwash.png')))
        <link rel="icon" type="image/png" href="{{ asset('img/logo-carwash.png') }}">
    @endif
</head>
<body class="login-page">
    <main class="login-card" aria-labelledby="forgot-title">
        <header class="login-heading">
            @if(is_file(public_path('img/logo-carwash.png')))
                <img class="login-logo" width="100" height="100" src="{{ asset('img/logo-carwash.png') }}" alt="Logo">
            @else
                <span class="brand-symbol">CH</span>
            @endif
            <h1 id="forgot-title">Recuperar contraseña</h1>
            <p>Ingresa tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.</p>
        </header>

        @if(session('ok'))
            <div style="background:#0cae8e22;border:1px solid #0cae8e;color:#3af0c6;padding:.65rem 1rem;border-radius:8px;margin-bottom:.5rem;font-size:.88rem;text-align:center">{{ session('ok') }}</div>
        @endif
        @if($errors->any())
            <div style="background:#d66b7c22;border:1px solid #d66b7c;color:#ffabb7;padding:.65rem 1rem;border-radius:8px;margin-bottom:.5rem;font-size:.88rem;text-align:center">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="login-field">
                <label class="visually-hidden" for="forgot-email">Correo electrónico</label>
                <x-ui-icon name="mail" class="login-field-icon" />
                <input id="forgot-email" type="email" name="email" value="{{ old('email') }}" placeholder="Correo electrónico" required autofocus autocomplete="username">
            </div>

            <button class="login-submit" type="submit"><x-ui-icon name="mail" /> Enviar enlace de recuperación</button>
        </form>

        <p style="text-align:center;margin-top:1rem"><a href="{{ route('login') }}">Volver al inicio de sesión</a></p>
        <p class="login-help">El correo llegará a la bandeja de Mailpit en <a href="http://localhost:8025" target="_blank">localhost:8025</a></p>
    </main>
</body>
</html>
