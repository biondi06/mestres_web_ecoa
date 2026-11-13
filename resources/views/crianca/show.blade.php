{{--
    Ficha da criança: planos, diário de evolução (histórico), equipe e responsável.
    Botões de escrita só aparecem se a Policy permitir (@can); o controller confere de novo.
--}}
<x-layouts.clinico :titulo="$crianca->nome">

    <div class="clinico-trilha"><a href="{{ route('criancas.index') }}">Crianças</a> › {{ $crianca->nome }}</div>
    <div class="clinico-cabecalho">
        <div>
            <h1>{{ $crianca->nome }}</h1>
            <p>{{ $crianca->idade() }} anos · nascida(o) em {{ $crianca->data_nascimento->format('d/m/Y') }}
                @if ($papel) · você é <strong>{{ $papel === 'responsavel' ? 'responsável pelo caso' : 'colaborador(a)' }}</strong>@endif
            </p>
        </div>
        <div class="clinico-acoes">
            @can('update', $crianca)
                <a href="{{ route('criancas.edit', $crianca) }}" class="clinico-btn secundario">Editar dados</a>
            @endcan
            @can('create', [App\Models\PlanoTerapeutico::class, $crianca])
                <a href="{{ route('planos.create', $crianca) }}" class="clinico-btn ambar">+ Novo plano</a>
            @endcan
        </div>
    </div>

    <div class="clinico-grid lateral">
        <div class="clinico-coluna">

            <section class="clinico-card">
                <h2>Planos terapêuticos</h2>
                @if ($crianca->planos->isEmpty())
                    <p class="clinico-vazio">Nenhum plano criado ainda.</p>
                @else
                    <ul class="clinico-lista">
                        @foreach ($crianca->planos as $plano)
                            <li>
                                <div>
                                    <a href="{{ route('planos.show', $plano) }}">{{ $plano->tipo_dificuldade }}</a>
                                    <div class="meta">Fonemas: {{ $plano->fonemas_alvo }} · desde {{ $plano->data_criacao->format('d/m/Y') }}
                                        · {{ $plano->fonoaudiologoResponsavel->usuario->name }}</div>
                                </div>
                                @include('plano-terapeutico._status', ['status' => $plano->status])
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="clinico-card">
                <h2>Diário de evolução <small>sessões e práticas em casa</small></h2>
                @include('registro-evolucao._diario', ['evolucoes' => $evolucoes, 'mostrarPlano' => true])
                <div class="clinico-paginacao">{{ $evolucoes->links('partials.paginacao') }}</div>
            </section>
        </div>

        <div class="clinico-coluna">
            <section class="clinico-card">
                <h2>Responsável legal</h2>
                <dl class="clinico-dados">
                    <dt>Nome</dt><dd>{{ $crianca->responsavel->nome }}</dd>
                    <dt>E-mail</dt><dd style="word-break:break-all;">{{ $crianca->responsavel->email }}</dd>
                    <dt>Telefone</dt><dd>{{ $crianca->responsavel->contato }}</dd>
                    <dt>Conta</dt>
                    <dd>
                        @if ($crianca->responsavel->usuario_id)
                            <span class="internal-badge success">ativa</span>
                        @else
                            <span class="internal-badge warning">convite pendente</span>
                        @endif
                    </dd>
                </dl>
            </section>

            <section class="clinico-card">
                <h2>Equipe do caso</h2>
                <ul class="clinico-lista">
                    @foreach ($crianca->fonoaudiologos as $fono)
                        <li>
                            <div>
                                {{ $fono->usuario->name }}
                                <div class="meta">{{ $fono->registro_profissional }} ·
                                    {{ $fono->pivot->papel === 'responsavel' ? 'responsável' : 'colaborador(a)' }}</div>
                            </div>
                            @can('vincularColega', $crianca)
                                @if ($fono->pivot->papel === 'colaborador')
                                    <form method="POST" action="{{ route('criancas.desvincular', [$crianca, $fono->id]) }}"
                                          data-confirmar="{{ $fono->usuario->name }} deixará de ver este caso e de comentar no plano." data-confirmar-titulo="Remover da equipe?" data-confirmar-botao="Remover da equipe">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="clinico-btn perigo pequeno">Remover</button>
                                    </form>
                                @endif
                            @endcan
                        </li>
                    @endforeach
                </ul>

                @can('vincularColega', $crianca)
                    <form method="POST" action="{{ route('criancas.vincular', $crianca) }}" class="clinico-form" style="margin-top:14px;">
                        @csrf
                        <div @class(['clinico-campo', 'com-erro' => $errors->has('email')])>
                            <label for="email">Convidar colega fonoaudiólogo</label>
                            <input type="email" id="email" name="email" placeholder="e-mail da conta do colega" required>
                            <div class="dica">O colega vê o plano, comenta e registra sessões, mas não altera o plano.</div>
                            @error('email') <div class="erro">{{ $message }}</div> @enderror
                        </div>
                        <button type="submit" class="clinico-btn secundario">Adicionar à equipe</button>
                    </form>
                @endcan
            </section>
        </div>
    </div>

</x-layouts.clinico>
