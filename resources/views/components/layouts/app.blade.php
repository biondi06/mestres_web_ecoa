@props([
    'titulo' => 'Ecoa',
    // Breadcrumbs: [['Crianças', url], ['Lucas']]. O último item é a página atual
    // (sem link). "Painel" entra sozinho no começo.
    'trilha' => [],
    // JS específicos da tela (espelham o módulo: resources/js/<modulo>/<submodulo>.js)
    'js' => [],
])
@php
    $usuario = auth()->user();
    $menu = \App\Support\MenuLateral::para($usuario);
    $iniciais = collect(explode(' ', trim($usuario->name)))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
@endphp
{{--
    Layout base de TODAS as telas autenticadas, para todos os perfis: mesmo
    header, mesmo menu lateral, mesmos espaçamentos. O que muda entre perfis é
    só o conteúdo do menu, montado no servidor por App\Support\MenuLateral a
    partir das permissões (Policies/Gates).

    Estrutura:  [header: menu (celular) · marca · avatar ▾]
                [menu lateral] [breadcrumbs · conteúdo da página]
--}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $titulo }} — Ecoa</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,500;6..72,600&family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">

    @vite(array_merge([
        'resources/css/app.css',
        'resources/js/notificacoes/notificacoes.js',
        'resources/js/layout/app.js',
        'resources/js/clinico/comum.js',
    ], $js))
</head>
<body class="app-body">

    {{-- Atalho de teclado: pula o menu e vai direto ao conteúdo (WCAG 2.4.1). --}}
    <a href="#conteudo" class="app-pular">Pular para o conteúdo</a>

    <header class="app-header">
        <button type="button" class="app-header-menu" id="botaoMenu"
                aria-controls="menuLateral" aria-expanded="false" aria-label="Abrir menu">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>

        <a href="{{ route('home') }}" class="app-marca">
            <img src="{{ asset('img/ecoa-icone.png') }}" alt="" onerror="this.remove()">
            <span>Ecoa</span>
        </a>

        <div class="app-conta" id="menuConta">
            <button type="button" class="app-avatar-botao" id="botaoConta"
                    aria-haspopup="menu" aria-expanded="false" aria-controls="dropdownConta">
                <span class="app-avatar" aria-hidden="true">
                    @if ($usuario->fotoUrl())
                        <img src="{{ $usuario->fotoUrl() }}" alt="">
                    @else
                        {{ mb_strtoupper($iniciais) }}
                    @endif
                </span>
                <span class="app-conta-texto">
                    <strong>{{ $usuario->name }}</strong>
                    <small>{{ $usuario->perfilEnum()?->rotulo() ?? 'Sem perfil' }}</small>
                </span>
                <i class="bi bi-chevron-down app-conta-seta" aria-hidden="true"></i>
            </button>

            <div class="app-dropdown" id="dropdownConta" role="menu" aria-labelledby="botaoConta" hidden>
                <div class="app-dropdown-cabeca">
                    <strong>{{ $usuario->name }}</strong>
                    <span>{{ $usuario->perfilEnum()?->rotulo() }}</span>
                    <small>{{ $usuario->email }}</small>
                </div>
                @if (Route::has('perfil.show'))
                    <a href="{{ route('perfil.show') }}" role="menuitem"><i class="bi bi-person-circle" aria-hidden="true"></i> Meu perfil</a>
                @endif
                <a href="{{ route('security.index') }}" role="menuitem"><i class="bi bi-shield-lock" aria-hidden="true"></i> Configurações de segurança</a>
                <a href="{{ route('lgpd.meus-dados') }}" role="menuitem"><i class="bi bi-file-earmark-lock" aria-hidden="true"></i> Meus dados (LGPD)</a>
                <hr>
                <form method="POST" action="{{ route('logout') }}" data-sem-carregamento>
                    @csrf
                    <button type="submit" role="menuitem" class="app-dropdown-sair"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sair</button>
                </form>
            </div>
        </div>
    </header>

    <div class="app-corpo">
        <nav class="app-lateral" id="menuLateral" aria-label="Menu principal">
            @foreach ($menu as $secao)
                <div class="app-lateral-secao">
                    @if ($secao['titulo'])
                        <span class="app-lateral-titulo">{{ $secao['titulo'] }}</span>
                    @endif
                    <ul>
                        @foreach ($secao['itens'] as $item)
                            <li>
                                <a href="{{ $item['url'] }}" @class(['ativo' => $item['ativo']])
                                   @if ($item['ativo']) aria-current="page" @endif>
                                    <i class="bi {{ $item['icone'] }}" aria-hidden="true"></i>
                                    <span>{{ $item['rotulo'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
        <div class="app-lateral-fundo" id="fundoMenu" hidden></div>

        <main class="app-conteudo" id="conteudo" tabindex="-1">
            @if ($trilha !== [])
                <nav class="app-trilha" aria-label="Você está em">
                    <ol>
                        <li><a href="{{ route('home') }}"><i class="bi bi-house" aria-hidden="true"></i><span class="visualmente-oculto">Painel</span></a></li>
                        @foreach ($trilha as $passo)
                            <li>
                                @if (! $loop->last && ! empty($passo[1]))
                                    <a href="{{ $passo[1] }}">{{ $passo[0] }}</a>
                                @else
                                    <span aria-current="page">{{ $passo[0] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </nav>
            @endif

            {{-- Link de convite que não pôde ir por e-mail: é conteúdo para copiar,
                 não notificação, então fica fixo na página. --}}
            @if (session('convite_link'))
                <div class="clinico-aviso atencao" role="status">
                    Não foi possível enviar o convite por e-mail neste ambiente. Copie o link abaixo e envie a
                    {{ session('convite_email') }} por outro canal. Ele não será mostrado de novo.
                    <code id="linkConvite">{{ session('convite_link') }}</code>
                    <button type="button" class="clinico-btn secundario pequeno" data-copiar="#linkConvite" style="margin-top:8px;">
                        <i class="bi bi-clipboard" aria-hidden="true"></i> Copiar link</button>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    <x-notificacoes />

</body>
</html>
