{{--
    Painel do Administrador de TI: só dados de ACESSO e segurança.
    Nenhum nome de criança, plano ou evolução aparece aqui (LGPD, arts. 11 e 14).
--}}
<x-layouts.app titulo="Painel">

    <div class="clinico-cabecalho">
        <div>
            <h1>Olá, {{ \Illuminate\Support\Str::of($usuario->name)->before(' ') }}.</h1>
            <p>Contas, acessos e segurança do Ecoa. Você não tem acesso a dados clínicos.</p>
        </div>
        <div class="clinico-acoes">
            <a href="{{ route('usuarios.index') }}" class="clinico-btn secundario"><i class="bi bi-people-fill" aria-hidden="true"></i> Contas de usuário</a>
            <a href="{{ route('convites.index') }}" class="clinico-btn ambar"><i class="bi bi-person-plus" aria-hidden="true"></i> Convidar profissional</a>
        </div>
    </div>

    <div class="clinico-numeros">
        @foreach ([
            'fonoaudiologo' => ['bi-person-badge', 'fonoaudiólogo(s)'],
            'coordenador_clinico' => ['bi-clipboard-data', 'coordenador(es) clínico(s)'],
            'administrador_ti' => ['bi-gear', 'administrador(es) de TI'],
            'responsavel_legal' => ['bi-person-heart', 'responsável(is) legal(is)'],
        ] as $perfil => [$icone, $rotulo])
            <a class="clinico-numero" href="{{ route('usuarios.index', ['perfil' => $perfil]) }}">
                <strong>{{ $porPerfil[$perfil] ?? 0 }}</strong>
                <span><i class="bi {{ $icone }}" aria-hidden="true"></i> {{ $rotulo }}</span>
            </a>
        @endforeach
    </div>

    <div class="clinico-grid">
        <section @class(['clinico-card', 'atencao-card' => $semDoisFatores->isNotEmpty()])>
            <h2><span><i class="bi bi-shield-exclamation" aria-hidden="true"></i> Profissionais sem 2FA</span><small>{{ $semDoisFatores->count() }}</small></h2>
            @if ($semDoisFatores->isEmpty())
                <x-estado-vazio icone="bi-shield-check" titulo="Todos com verificação em duas etapas"
                    texto="Todo profissional com acesso a dados de saúde está protegido." />
            @else
                <p class="dica-pequena" style="margin:0 0 8px;">Essas contas só conseguem usar o sistema depois de ativar o 2FA no próximo acesso.</p>
                <ul class="clinico-lista">
                    @foreach ($semDoisFatores as $conta)
                        <li><div>{{ $conta->name }}<div class="meta">{{ $conta->email }} · {{ $conta->perfilEnum()?->rotulo() }}</div></div></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="clinico-card">
            <h2><span><i class="bi bi-speedometer2" aria-hidden="true"></i> Situação</span></h2>
            <ul class="clinico-lista">
                <li><span><i class="bi bi-envelope-paper" aria-hidden="true"></i> Convites pendentes</span>
                    <a href="{{ route('convites.index') }}"><strong>{{ $convitesPendentes }}</strong></a></li>
                <li><span><i class="bi bi-x-octagon" aria-hidden="true"></i> Falhas de login e 2FA (24 h)</span>
                    <a href="{{ route('auditoria.index') }}"><strong @class(['texto-alerta' => $falhas24h >= 5])>{{ $falhas24h }}</strong></a></li>
                <li><span><i class="bi bi-person-slash" aria-hidden="true"></i> Contas desativadas</span>
                    <a href="{{ route('usuarios.index', ['situacao' => 'desativadas']) }}"><strong>{{ $desativadas }}</strong></a></li>
            </ul>
        </section>
    </div>

    <section class="clinico-card">
        <h2><span><i class="bi bi-shield-check" aria-hidden="true"></i> Eventos recentes de segurança e contas</span><small><a href="{{ route('auditoria.index') }}">trilha completa</a></small></h2>
        @if ($eventos->isEmpty())
            <x-estado-vazio icone="bi-shield-check" titulo="Nenhum evento recente" />
        @else
            <table class="clinico-tabela">
                <thead><tr><th>Evento</th><th>Conta</th><th>Quando</th></tr></thead>
                <tbody>
                    @foreach ($eventos as $evento)
                        <tr>
                            <td data-rotulo="Evento"><span class="internal-badge {{ \App\Support\EventoAuditoria::classe($evento->evento) }}">{{ \App\Support\EventoAuditoria::rotulo($evento->evento) }}</span></td>
                            <td data-rotulo="Conta">{{ $evento->email ?? '—' }}</td>
                            <td data-rotulo="Quando">{{ \App\Support\FusoHorario::formatar($evento->created_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

</x-layouts.app>
