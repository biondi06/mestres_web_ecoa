{{--
    Formulário do diário de evolução (usado na ficha da criança e na página do plano).
    Parâmetros: $plano, $aba (opcional: aba da ficha para onde voltar).
    A origem (sessão ou casa) NÃO vai no formulário: o controller decide pelo perfil.
--}}
@php $ehSessao = auth()->user()->can('registrarSessao', $plano); @endphp
<form method="POST" action="{{ route('planos.evolucoes.store', $plano) }}" class="clinico-form" id="formEvolucao">
    @csrf
    @isset($aba) <input type="hidden" name="_aba" value="{{ $aba }}"> @endisset

    <div class="duas">
        <div class="clinico-campo">
            <label for="data_registro">Data {{ $ehSessao ? 'da sessão' : 'da prática' }}</label>
            <input type="date" id="data_registro" name="data_registro" required
                   max="{{ now()->toDateString() }}" min="{{ $plano->data_criacao->toDateString() }}"
                   value="{{ old('data_registro', now()->toDateString()) }}">
            @error('data_registro') <div class="campo-erro">{{ $message }}</div> @enderror
        </div>
        <div class="clinico-campo">
            <label>Tipo de registro</label>
            <p class="formulario-origem">
                @if ($ehSessao)
                    <span class="internal-badge success"><i class="bi bi-person-video3" aria-hidden="true"></i> Sessão clínica</span>
                @else
                    <span class="internal-badge warning"><i class="bi bi-house-heart" aria-hidden="true"></i> Prática em casa</span>
                @endif
            </p>
        </div>
    </div>

    @if ($plano->atribuicoes->isNotEmpty())
        <div class="clinico-campo">
            <label>Exercícios praticados</label>
            <div class="clinico-checklist">
                @foreach ($plano->atribuicoes as $atribuicao)
                    @php $id = $atribuicao->exercicio_id; @endphp
                    <div class="item">
                        <label>
                            <input type="checkbox" name="exercicios[{{ $id }}][feito]" value="1" data-feito @checked(old("exercicios.$id.feito"))>
                            {{ $atribuicao->exercicio->nome }} <span class="clinico-fonema">{{ $atribuicao->exercicio->fonema }}</span>
                        </label>
                        <label class="correto">
                            <input type="checkbox" name="exercicios[{{ $id }}][correto]" value="1" data-correto @checked(old("exercicios.$id.correto"))>
                            <span>Feito corretamente</span>
                        </label>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="clinico-campo">
        <label for="observacoes">Observações</label>
        <textarea id="observacoes" name="observacoes" maxlength="2000"
                  placeholder="{{ $ehSessao ? 'Ex.: produziu /r/ em 6 de 10 palavras.' : 'Ex.: fez brincando, cansou depois de 5 minutos.' }}">{{ old('observacoes') }}</textarea>
        @error('observacoes') <div class="campo-erro">{{ $message }}</div> @enderror
    </div>

    <div><button type="submit" class="clinico-btn" data-carregando="Salvando…"><i class="bi bi-journal-check" aria-hidden="true"></i> Salvar no diário</button></div>
</form>
