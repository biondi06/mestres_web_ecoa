{{--
    Exercícios atribuídos a um plano, com o vídeo de demonstração na própria
    lista (sem abrir outra página), e o formulário para atribuir mais.
    Parâmetros: $plano (com atribuicoes.exercicio.videos), $disponiveis, $aba (opcional).
--}}
@if ($plano->atribuicoes->isEmpty())
    <x-estado-vazio icone="bi-collection-play" titulo="Nenhum exercício neste plano"
        :texto="auth()->user()->can('atribuirExercicio', $plano)
            ? 'Escolha exercícios da biblioteca abaixo. A família vê os mesmos exercícios para praticar em casa.'
            : 'O fonoaudiólogo responsável ainda não atribuiu exercícios.'" />
@else
    <div class="exercicios-do-plano">
        @foreach ($plano->atribuicoes as $atribuicao)
            @php $exercicio = $atribuicao->exercicio; $video = $exercicio->videos->first(); @endphp
            <article class="exercicio-item">
                <header>
                    <div>
                        <span class="clinico-fonema">{{ $exercicio->fonema }}</span>
                        <h3><a href="{{ route('exercicios.show', $exercicio) }}">{{ $exercicio->nome }}</a></h3>
                        <span class="meta">{{ $exercicio->dificuldadeRotulo() }} · desde {{ $atribuicao->data_atribuicao->format('d/m/Y') }}</span>
                    </div>
                    @can('atribuirExercicio', $plano)
                        <form method="POST" action="{{ route('planos.exercicios.destroy', [$plano, $atribuicao]) }}"
                              data-confirmar="O exercício sai do plano desta criança. Os registros já feitos no diário continuam guardados."
                              data-confirmar-titulo="Remover exercício do plano?" data-confirmar-botao="Remover do plano">
                            @csrf @method('DELETE')
                            @isset($aba) <input type="hidden" name="_aba" value="{{ $aba }}"> @endisset
                            <button type="submit" class="clinico-btn perigo pequeno" aria-label="Remover {{ $exercicio->nome }} do plano"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                        </form>
                    @endcan
                </header>

                @if ($atribuicao->observacao_profissional)
                    <p class="exercicio-orientacao"><i class="bi bi-chat-square-quote" aria-hidden="true"></i> {{ $atribuicao->observacao_profissional }}</p>
                @endif
                <p class="exercicio-instrucoes">{{ $exercicio->instrucoes }}</p>

                @if ($video)
                    <details class="exercicio-video">
                        <summary><i class="bi bi-play-circle" aria-hidden="true"></i> Ver vídeo: {{ $video->titulo }}</summary>
                        <video controls preload="none" src="{{ route('videos.show', $video) }}"></video>
                    </details>
                @endif
            </article>
        @endforeach
    </div>
@endif

@can('atribuirExercicio', $plano)
    @if ($disponiveis->isNotEmpty())
        <form method="POST" action="{{ route('planos.exercicios.store', $plano) }}" class="clinico-form atribuir-exercicio">
            @csrf
            @isset($aba) <input type="hidden" name="_aba" value="{{ $aba }}"> @endisset
            <div class="clinico-separador">Atribuir exercício da biblioteca</div>
            <div class="duas">
                <div class="clinico-campo">
                    <label for="exercicio_id">Exercício</label>
                    <select id="exercicio_id" name="exercicio_id" required>
                        <option value="">Escolha…</option>
                        @foreach ($disponiveis->groupBy('fonema') as $fonema => $grupo)
                            <optgroup label="{{ $fonema }}">
                                @foreach ($grupo as $opcao)
                                    <option value="{{ $opcao->id }}" @selected(old('exercicio_id') == $opcao->id)>{{ $opcao->nome }} ({{ $opcao->dificuldadeRotulo() }})</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('exercicio_id') <div class="campo-erro">{{ $message }}</div> @enderror
                </div>
                <div class="clinico-campo">
                    <label for="observacao_profissional">Orientação para esta criança <span class="opcional">(opcional)</span></label>
                    <input type="text" id="observacao_profissional" name="observacao_profissional" maxlength="1000"
                           value="{{ old('observacao_profissional') }}" placeholder="Ex.: 3 vezes por semana">
                </div>
            </div>
            <div class="clinico-acoes">
                <button type="submit" class="clinico-btn secundario"><i class="bi bi-plus-lg" aria-hidden="true"></i> Atribuir ao plano</button>
                <a href="{{ route('exercicios.index') }}" class="clinico-btn secundario"><i class="bi bi-collection-play" aria-hidden="true"></i> Abrir biblioteca</a>
            </div>
        </form>
    @else
        <p class="dica-pequena"><i class="bi bi-info-circle" aria-hidden="true"></i> Todos os exercícios da biblioteca já estão neste plano.
            <a href="{{ route('exercicios.create') }}">Cadastrar novo exercício</a>.</p>
    @endif
@endcan
