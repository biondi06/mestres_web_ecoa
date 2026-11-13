{{--
    Layout compartilhado para as telas de autenticação (login, registro,
    recuperação de senha, 2FA). O CSS vem do app.css global (classes .auth-*).
    Mensagens e erros de validação usam o componente único <x-notificacoes />:
    toast no canto + erro junto do campo, igual ao resto do sistema.
--}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Ecoa' }}</title>

    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,500;6..72,600&family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap"
        rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/notificacoes/notificacoes.js'])
</head>
<body class="auth-body">

    <div class="auth-card">
        <div class="auth-logo">
            <img src="{{ asset('img/ecoa-icone.png') }}" alt="">
            Ecoa<span>.</span>
        </div>
        <div class="auth-subtitle">{{ $subtitle ?? 'Acesso ao sistema' }}</div>

        {{ $slot }}
    </div>

    <x-notificacoes />

</body>
</html>
