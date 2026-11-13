{{--
    Meu perfil: foto, dados pessoais e (para fonoaudiólogo) dados profissionais.
    E-mail e perfil de acesso aparecem só para leitura: veja PerfilController.
--}}
<x-layouts.app titulo="Meu perfil" :trilha="[['Meu perfil']]" :js="['resources/js/perfil/foto.js']">

    <div class="clinico-cabecalho">
        <div>
            <h1>Meu perfil</h1>
            <p>Como você aparece para a equipe no Ecoa.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('perfil.update') }}" enctype="multipart/form-data" class="perfil-grade">
        @csrf
        @method('PUT')

        {{-- Foto --}}
        <section class="clinico-card perfil-foto">
            <h2><span><i class="bi bi-person-badge" aria-hidden="true"></i> Foto</span></h2>

            <div class="perfil-avatar-grande" id="previaFoto" aria-hidden="true">
                @if ($usuario->fotoUrl())
                    <img src="{{ $usuario->fotoUrl() }}" alt="">
                @else
                    <span>{{ mb_strtoupper(collect(explode(' ', $usuario->name))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('')) }}</span>
                @endif
            </div>

            <div class="clinico-campo">
                <label for="foto" class="clinico-btn secundario pequeno perfil-escolher">
                    <i class="bi bi-camera" aria-hidden="true"></i> {{ $usuario->fotoUrl() ? 'Trocar foto' : 'Escolher foto' }}
                </label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" class="visualmente-oculto">
                <div class="dica">JPG, PNG ou WebP, até 2 MB. Opcional.</div>
                @error('foto') <div class="campo-erro">{{ $message }}</div> @enderror
            </div>
        </section>

        <div class="clinico-coluna">
            {{-- Dados pessoais --}}
            <section class="clinico-card">
                <h2><span><i class="bi bi-person" aria-hidden="true"></i> Dados pessoais</span></h2>
                <div class="clinico-form">
                    <div class="clinico-campo">
                        <label for="name">Nome completo</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $usuario->name) }}" required maxlength="120" autocomplete="name">
                        @error('name') <div class="campo-erro">{{ $message }}</div> @enderror
                    </div>
                    <div class="duas">
                        <div class="clinico-campo">
                            <label for="email">E-mail de acesso</label>
                            <input type="email" id="email" value="{{ $usuario->email }}" readonly aria-describedby="dicaEmail">
                            <div class="dica" id="dicaEmail">É o seu login. Para alterar, fale com o administrador do sistema.</div>
                        </div>
                        <div class="clinico-campo">
                            <label for="perfilAcesso">Perfil de acesso</label>
                            <input type="text" id="perfilAcesso" value="{{ $usuario->perfilEnum()?->rotulo() }}" readonly>
                            <div class="dica">Definido pela administração. Membro desde {{ $usuario->created_at->format('d/m/Y') }}.</div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Dados profissionais (só fonoaudiólogo) --}}
            @if ($fonoaudiologo)
                <section class="clinico-card">
                    <h2><span><i class="bi bi-briefcase" aria-hidden="true"></i> Dados profissionais</span></h2>
                    <div class="clinico-form">
                        <div class="duas">
                            <div class="clinico-campo">
                                <label for="registro_profissional">Registro no CRFa</label>
                                <input type="text" id="registro_profissional" name="registro_profissional" required maxlength="30"
                                       value="{{ old('registro_profissional', $fonoaudiologo->registro_profissional) }}" placeholder="Ex.: CRFa 2-12345">
                                @error('registro_profissional') <div class="campo-erro">{{ $message }}</div> @enderror
                            </div>
                            <div class="clinico-campo">
                                <label for="especialidade">Especialidade</label>
                                <input type="text" id="especialidade" name="especialidade" maxlength="120" list="especialidades"
                                       value="{{ old('especialidade', $fonoaudiologo->especialidade) }}" placeholder="Ex.: Linguagem infantil">
                                {{-- Sugestões (áreas de especialidade reconhecidas pelo Conselho Federal de Fonoaudiologia) --}}
                                <datalist id="especialidades">
                                    @foreach (['Linguagem', 'Motricidade orofacial', 'Fluência', 'Voz', 'Audiologia', 'Disfagia', 'Fonoaudiologia educacional', 'Neurofuncional'] as $area)
                                        <option value="{{ $area }}">
                                    @endforeach
                                </datalist>
                                <div class="dica">Ajuda colegas e a coordenação a saber com quem colaborar.</div>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            {{-- Lembrete semanal (só família ligada a uma criança) --}}
            @if ($responsavelLegal)
                <section class="clinico-card">
                    <h2><span><i class="bi bi-envelope-heart" aria-hidden="true"></i> Lembretes por e-mail</span></h2>
                    <label class="perfil-opcao">
                        <input type="checkbox" name="lembrete_semanal" value="1" @checked(old('lembrete_semanal', $responsavelLegal->lembrete_semanal))>
                        <span>Receber um lembrete por e-mail quando a semana passar sem prática registrada em casa
                            <small>Chega na segunda de manhã, só nas semanas sem registro. Não traz informação de saúde, só o primeiro nome da criança.</small></span>
                    </label>
                </section>
            @endif

            <div class="clinico-acoes">
                <button type="submit" class="clinico-btn" data-carregando="Salvando…"><i class="bi bi-check2" aria-hidden="true"></i> Salvar perfil</button>
                <a href="{{ route('security.index') }}" class="clinico-btn secundario"><i class="bi bi-shield-lock" aria-hidden="true"></i> Senha e verificação em duas etapas</a>
            </div>
        </div>
    </form>

    @if ($usuario->fotoUrl())
        <form method="POST" action="{{ route('perfil.foto.remover') }}" class="perfil-remover-foto"
              data-confirmar="A foto será apagada e o seu avatar volta a mostrar as iniciais." data-confirmar-titulo="Remover foto?" data-confirmar-botao="Remover foto">
            @csrf
            @method('DELETE')
            <button type="submit" class="clinico-btn perigo pequeno"><i class="bi bi-trash3" aria-hidden="true"></i> Remover foto atual</button>
        </form>
    @endif

</x-layouts.app>
