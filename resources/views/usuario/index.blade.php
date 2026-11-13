{{--
    Contas de usuário (Administrador de TI). Só dados de ACESSO.
    Ações por conta (perfil, desativar, reativar, reiniciar 2FA) aparecem só se
    a UserPolicy permitir; o controller confere de novo. A própria conta do
    administrador não tem ações aqui (não dá para se desativar por engano).
--}}
<x-layouts.app titulo="Contas de usuário" :trilha="[['Administração'], ['Contas de usuário']]" :js="['resources/js/usuario/contas.js']">

    <div class="clinico-cabecalho">
        <div>
            <h1>Contas de usuário</h1>
            <p>Perfis de acesso, situação das contas e verificação em duas etapas. Novos profissionais entram por
               <a href="{{ route('convites.index') }}">convite</a>.</p>
        </div>
    </div>

    <form method="GET" class="clinico-filtros" id="filtrosContas">
        <div class="clinico-campo">
            <label for="busca">Nome ou e-mail</label>
            <input type="search" id="busca" name="busca" value="{{ $filtros['busca'] }}">
        </div>
        <div class="clinico-campo">
            <label for="perfil">Perfil</label>
            <select id="perfil" name="perfil">
                <option value="">Todos</option>
                @foreach (App\Enums\Perfil::cases() as $p)
                    <option value="{{ $p->value }}" @selected($filtros['perfil'] === $p->value)>{{ $p->rotulo() }}</option>
                @endforeach
            </select>
        </div>
        <div class="clinico-campo">
            <label for="situacao">Situação</label>
            <select id="situacao" name="situacao">
                <option value="ativas" @selected($filtros['situacao'] === 'ativas')>Ativas</option>
                <option value="desativadas" @selected($filtros['situacao'] === 'desativadas')>Desativadas</option>
                <option value="todas" @selected($filtros['situacao'] === 'todas')>Todas</option>
            </select>
        </div>
        <button type="submit" class="clinico-btn secundario" data-sem-carregamento>Filtrar</button>
    </form>

    <section class="clinico-card">
        @if ($usuarios->isEmpty())
            <x-estado-vazio icone="bi-search" titulo="Nenhuma conta com esses filtros">
                <a href="{{ route('usuarios.index') }}" class="clinico-btn secundario">Limpar filtros</a>
            </x-estado-vazio>
        @else
            <table class="clinico-tabela tabela-contas">
                <thead><tr><th>Conta</th><th>Perfil</th><th>2FA</th><th>Último acesso</th><th><span class="visualmente-oculto">Ações</span></th></tr></thead>
                <tbody>
                    @foreach ($usuarios as $conta)
                        @php $ehVoce = $conta->is(auth()->user()); @endphp
                        <tr @class(['conta-desativada' => $conta->trashed()])>
                            <td data-rotulo="Conta" class="celula-titulo">
                                <strong>{{ $conta->name }}</strong> @if ($ehVoce) <span class="internal-badge neutral">você</span> @endif
                                @if ($conta->trashed()) <span class="internal-badge danger">desativada</span> @endif
                                <div class="meta-tabela">{{ $conta->email }}</div>
                            </td>
                            <td data-rotulo="Perfil">{{ $conta->perfilEnum()?->rotulo() ?? 'Sem perfil' }}</td>
                            <td data-rotulo="2FA">
                                @if ($conta->two_factor_confirmed_at)
                                    <span class="internal-badge success"><i class="bi bi-shield-check" aria-hidden="true"></i> ativa</span>
                                @elseif ($conta->perfilEnum()?->ehProfissional())
                                    <span class="internal-badge warning"><i class="bi bi-shield-exclamation" aria-hidden="true"></i> pendente</span>
                                @else
                                    <span class="internal-badge neutral">opcional</span>
                                @endif
                            </td>
                            <td data-rotulo="Último acesso">{{ isset($ultimosAcessos[$conta->id]) ? \App\Support\FusoHorario::formatar(\Illuminate\Support\Carbon::parse($ultimosAcessos[$conta->id])) : 'nunca' }}</td>
                            <td data-rotulo="Ações">
                                {{-- O flex fica numa div: aplicado no td, ele deixaria de ser célula de tabela e a borda desalinha. --}}
                                <div class="acoes-conta">
                                @can('alterarPerfil', $conta)
                                    <button type="button" class="clinico-btn secundario pequeno" data-abrir-perfil="{{ $conta->id }}"
                                            aria-controls="perfil-{{ $conta->id }}" aria-expanded="false"><i class="bi bi-person-gear" aria-hidden="true"></i> Perfil</button>
                                @endcan
                                @can('reiniciarDoisFatores', $conta)
                                    <form method="POST" action="{{ route('usuarios.2fa', $conta) }}"
                                          data-confirmar="{{ $conta->name }} terá que configurar o aplicativo autenticador de novo no próximo login. Use quando a pessoa perdeu o celular e os códigos de recuperação."
                                          data-confirmar-titulo="Reiniciar 2FA?" data-confirmar-botao="Reiniciar 2FA" data-confirmar-tipo="aviso">
                                        @csrf
                                        <button type="submit" class="clinico-btn secundario pequeno"><i class="bi bi-phone-flip" aria-hidden="true"></i> Reiniciar 2FA</button>
                                    </form>
                                @endcan
                                @can('desativar', $conta)
                                    <form method="POST" action="{{ route('usuarios.desativar', $conta) }}"
                                          data-confirmar="{{ $conta->name }} não conseguirá mais entrar e as sessões abertas serão encerradas agora. O histórico registrado por essa conta continua guardado. Dá para reativar depois."
                                          data-confirmar-titulo="Desativar conta?" data-confirmar-botao="Desativar conta">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="clinico-btn perigo pequeno"><i class="bi bi-person-slash" aria-hidden="true"></i> Desativar</button>
                                    </form>
                                @endcan
                                @can('reativar', $conta)
                                    <form method="POST" action="{{ route('usuarios.reativar', $conta) }}">
                                        @csrf
                                        <button type="submit" class="clinico-btn secundario pequeno"><i class="bi bi-person-check" aria-hidden="true"></i> Reativar</button>
                                    </form>
                                @endcan
                            </div>
                            </td>
                        </tr>
                        @can('alterarPerfil', $conta)
                            <tr class="linha-perfil" id="perfil-{{ $conta->id }}" hidden>
                                <td colspan="5">
                                    <form method="POST" action="{{ route('usuarios.perfil', $conta) }}" class="clinico-form form-perfil"
                                          data-confirmar="As permissões de {{ $conta->name }} mudam imediatamente. O que essa pessoa pode ver e fazer passa a seguir o novo perfil."
                                          data-confirmar-titulo="Alterar perfil de acesso?" data-confirmar-botao="Alterar perfil" data-confirmar-tipo="aviso">
                                        @csrf @method('PUT')
                                        <div class="clinico-campo">
                                            <label for="perfil-novo-{{ $conta->id }}">Novo perfil de {{ $conta->name }}</label>
                                            <select id="perfil-novo-{{ $conta->id }}" name="perfil" data-perfil-select>
                                                @foreach ($perfisProfissionais as $p)
                                                    <option value="{{ $p->value }}" @selected($conta->perfil === $p->value)>{{ $p->rotulo() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        @unless ($conta->fonoaudiologo)
                                            <div class="clinico-campo" data-campo-crfa hidden>
                                                <label for="crfa-{{ $conta->id }}">Registro no CRFa</label>
                                                <input type="text" id="crfa-{{ $conta->id }}" name="registro_profissional" maxlength="30" placeholder="Ex.: CRFa 2-12345">
                                            </div>
                                        @endunless
                                        <div class="clinico-acoes">
                                            <button type="submit" class="clinico-btn"><i class="bi bi-check2" aria-hidden="true"></i> Salvar perfil</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endcan
                    @endforeach
                </tbody>
            </table>
            <div class="clinico-paginacao">{{ $usuarios->links('partials.paginacao') }}</div>
        @endif
    </section>

</x-layouts.app>
