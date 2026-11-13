@props([
    'titulo' => 'Ecoa',
    // JS específicos da tela (espelham o módulo: resources/js/<modulo>/<submodulo>.js)
    'js' => [],
])
{{--
    Layout da área clínica e dos painéis. O menu é montado pelo que o usuário
    PODE fazer (@can), não por uma lista fixa de perfil: se a regra mudar na
    Policy/Gate, o menu acompanha sozinho.
--}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo }} — Ecoa</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,500;6..72,600&family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">

    @vite(array_merge(['resources/css/app.css', 'resources/js/clinico/comum.js'], $js))
</head>
<body class="clinico-body">

    <header class="clinico-topo">
        <div class="clinico-topo-linha">
            <a href="{{ route('home') }}" class="clinico-marca">
                <img src="{{ asset('img/ecoa-icone.png') }}" alt="" onerror="this.remove()">
                Ecoa
            </a>

            <nav class="clinico-nav" aria-label="Navegação principal">
                <a href="{{ route('home') }}" @class(['ativo' => request()->routeIs('home')])>Painel</a>
                @can('viewAny', App\Models\Crianca::class)
                    <a href="{{ route('criancas.index') }}" @class(['ativo' => request()->routeIs('criancas.*', 'planos.*')])>Crianças</a>
                @endcan
                @can('viewAny', App\Models\Exercicio::class)
                    <a href="{{ route('exercicios.index') }}" @class(['ativo' => request()->routeIs('exercicios.*')])>Biblioteca</a>
                @endcan
                @can('gerenciar-acessos')
                    <a href="{{ route('convites.index') }}">Acessos</a>
                @endcan
                @can('ver-auditoria')
                    <a href="{{ route('auditoria.index') }}">Auditoria</a>
                @endcan
                <a href="{{ route('lgpd.meus-dados') }}">Meus dados</a>
            </nav>

            <div class="clinico-conta">
                <span class="nome">{{ auth()->user()->name }} · {{ auth()->user()->perfilEnum()?->rotulo() }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Sair</button>
                </form>
            </div>
        </div>
    </header>

    <main class="clinico-main">
        @if (session('status'))
            <div class="clinico-aviso sucesso" role="status">{{ session('status') }}</div>
        @endif

        {{-- Convite que não pôde ser enviado por e-mail: o link aparece uma única vez. --}}
        @if (session('convite_link'))
            <div class="clinico-aviso atencao" role="status">
                Não foi possível enviar o convite por e-mail neste ambiente. Copie o link abaixo e envie ao
                responsável ({{ session('convite_email') }}) por outro canal. Ele não será mostrado de novo.
                <code id="linkConvite">{{ session('convite_link') }}</code>
                <button type="button" class="clinico-btn secundario pequeno" data-copiar="#linkConvite" style="margin-top:8px;">Copiar link</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="clinico-aviso erro" role="alert">
                Confira os campos abaixo:
                <ul>
                    @foreach ($errors->all() as $erro)
                        <li>{{ $erro }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </main>

</body>
</html>
