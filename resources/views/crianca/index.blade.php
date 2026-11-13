{{-- Lista de crianças. O conteúdo já vem filtrado por Crianca::visiveisPara. --}}
<x-layouts.app titulo="Crianças" :trilha="[['Crianças']]">

    <div class="clinico-cabecalho">
        <div>
            <h1>Crianças</h1>
            <p>
                @if (auth()->user()->temPerfil(App\Enums\Perfil::Fonoaudiologo))
                    Crianças que você atende, como responsável pelo caso ou colaborador.
                @elseif (auth()->user()->temPerfil(App\Enums\Perfil::CoordenadorClinico))
                    Todos os pacientes da clínica (somente leitura).
                @else
                    Crianças sob sua responsabilidade.
                @endif
            </p>
        </div>
        @can('create', App\Models\Crianca::class)
            <a href="{{ route('criancas.create') }}" class="clinico-btn ambar"><i class="bi bi-person-plus" aria-hidden="true"></i> Cadastrar criança</a>
        @endcan
    </div>

    <section class="clinico-card">
        {{-- A família vê poucas crianças: sem filtros, para a tela ficar mais simples. --}}
        @unless (auth()->user()->temPerfil(App\Enums\Perfil::ResponsavelLegal))
        <form method="GET" class="clinico-filtros" role="search" aria-label="Filtrar crianças">
            <div class="clinico-campo">
                <label for="busca">Buscar pelo nome</label>
                <input type="search" id="busca" name="busca" value="{{ $busca }}" placeholder="Ex.: Lucas" autocomplete="off">
            </div>
            <div class="clinico-campo">
                <label for="situacao">Plano</label>
                <select id="situacao" name="situacao">
                    <option value="">Todos</option>
                    <option value="com_plano" @selected($situacao === 'com_plano')>Com plano ativo</option>
                    <option value="sem_plano" @selected($situacao === 'sem_plano')>Sem plano ativo</option>
                </select>
            </div>
            <div class="clinico-filtros-acoes">
                <button type="submit" class="clinico-btn secundario"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrar</button>
                @if ($busca !== '' || $situacao !== '')
                    <a href="{{ route('criancas.index') }}" class="clinico-btn secundario">Limpar</a>
                @endif
            </div>
        </form>
        @endunless

        @if ($criancas->isEmpty())
            @if ($busca !== '' || $situacao !== '')
                <x-estado-vazio icone="bi-search" :titulo="$busca !== '' ? 'Nenhuma criança com “'.$busca.'”' : 'Nenhuma criança nessa situação'"
                    texto="Confira a grafia, busque só pelo primeiro nome ou mude o filtro do plano.">
                    <a href="{{ route('criancas.index') }}" class="clinico-btn secundario">Limpar busca</a>
                </x-estado-vazio>
            @elseif (auth()->user()->can('create', App\Models\Crianca::class))
                <x-estado-vazio icone="bi-people" titulo="Nenhuma criança cadastrada ainda"
                    texto="Ao cadastrar, você se torna o fonoaudiólogo responsável pelo caso e o responsável legal recebe um convite por e-mail.">
                    <a href="{{ route('criancas.create') }}" class="clinico-btn ambar"><i class="bi bi-person-plus" aria-hidden="true"></i> Cadastrar criança</a>
                </x-estado-vazio>
            @else
                <x-estado-vazio icone="bi-people" titulo="Nenhuma criança para mostrar"
                    texto="As crianças aparecem aqui quando um fonoaudiólogo as cadastra e vincula ao seu acesso." />
            @endif
        @else
            <table class="clinico-tabela">
                <thead><tr><th>Nome</th><th>Idade</th><th>Plano ativo</th><th>Último registro</th></tr></thead>
                <tbody>
                    @foreach ($criancas as $crianca)
                        <tr>
                            <td data-rotulo="Nome" class="celula-titulo"><a href="{{ route('criancas.show', $crianca) }}">{{ $crianca->nome }}</a></td>
                            <td data-rotulo="Idade">{{ $crianca->idade() }} anos</td>
                            <td data-rotulo="Plano ativo">
                                @if ($plano = $crianca->planos->first())
                                    <span class="internal-badge success">{{ $plano->tipo_dificuldade }}</span>
                                @else
                                    <span class="internal-badge neutral">sem plano ativo</span>
                                @endif
                            </td>
                            <td data-rotulo="Último registro">{{ $crianca->evolucoes_max_data_registro ? \Illuminate\Support\Carbon::parse($crianca->evolucoes_max_data_registro)->format('d/m/Y') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="clinico-paginacao">{{ $criancas->links('partials.paginacao') }}</div>
        @endif
    </section>

</x-layouts.app>
