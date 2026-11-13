{{--
    Plano terapêutico colaborativo: dados do plano, exercícios atribuídos,
    registro no diário de evolução e comentários entre fonoaudiólogos.
    Cada bloco de escrita aparece só se a Policy permitir.
--}}
<x-layouts.clinico titulo="Plano terapêutico" :js="['resources/js/registro-evolucao/formulario.js']">

    <div class="clinico-trilha">
        <a href="{{ route('criancas.index') }}">Crianças</a> ›
        <a href="{{ route('criancas.show', $plano->crianca) }}">{{ $plano->crianca->nome }}</a> › Plano
    </div>
    <div class="clinico-cabecalho">
        <div>
            <h1>{{ $plano->tipo_dificuldade }}</h1>
            <p>{{ $plano->crianca->nome }} · responsável: {{ $plano->fonoaudiologoResponsavel->usuario->name }}
               · criado em {{ $plano->data_criacao->format('d/m/Y') }}
               @if ($plano->data_atualizacao) · atualizado em {{ $plano->data_atualizacao->format('d/m/Y') }} @endif
            </p>
        </div>
        <div class="clinico-acoes">
            @include('plano-terapeutico._status', ['status' => $plano->status])
            @can('update', $plano)
                <a href="{{ route('planos.edit', $plano) }}" class="clinico-btn secundario">Editar plano</a>
            @endcan
        </div>
    </div>

    <div class="clinico-grid lateral">
        <div class="clinico-coluna">

            <section class="clinico-card">
                <h2>Plano</h2>
                <dl class="clinico-dados" style="margin-bottom:14px;">
                    <dt>Fonemas-alvo</dt><dd><span class="clinico-fonema">{{ $plano->fonemas_alvo }}</span></dd>
                </dl>
                <p class="clinico-texto">{{ $plano->metas }}</p>
            </section>

            <section class="clinico-card">
                <h2>Exercícios do plano <small>{{ $plano->atribuicoes->count() }} atribuído(s)</small></h2>

                @if ($plano->atribuicoes->isEmpty())
                    <p class="clinico-vazio">Nenhum exercício atribuído ainda.</p>
                @else
                    <ul class="clinico-lista">
                        @foreach ($plano->atribuicoes as $atribuicao)
                            <li>
                                <div>
                                    <a href="{{ route('exercicios.show', $atribuicao->exercicio) }}">{{ $atribuicao->exercicio->nome }}</a>
                                    <span class="clinico-fonema">{{ $atribuicao->exercicio->fonema }}</span>
                                    <div class="meta">
                                        {{ $atribuicao->exercicio->dificuldadeRotulo() }} · desde {{ $atribuicao->data_atribuicao->format('d/m/Y') }}
                                        @if ($atribuicao->exercicio->videos->isNotEmpty()) · {{ $atribuicao->exercicio->videos->count() }} vídeo(s) @endif
                                    </div>
                                    @if ($atribuicao->observacao_profissional)
                                        <div class="meta" style="color:var(--ink);">Orientação: {{ $atribuicao->observacao_profissional }}</div>
                                    @endif
                                </div>
                                @can('atribuirExercicio', $plano)
                                    <form method="POST" action="{{ route('planos.exercicios.destroy', [$plano, $atribuicao]) }}"
                                          data-confirmar="O exercício sai do plano desta criança. Os registros já feitos no diário continuam guardados." data-confirmar-titulo="Remover exercício do plano?" data-confirmar-botao="Remover do plano">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="clinico-btn perigo pequeno">Remover</button>
                                    </form>
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                @endif

                @can('atribuirExercicio', $plano)
                    @if ($disponiveis->isNotEmpty())
                        <form method="POST" action="{{ route('planos.exercicios.store', $plano) }}" class="clinico-form" style="margin-top:16px;">
                            @csrf
                            <div class="clinico-separador">Atribuir exercício da biblioteca</div>
                            <div class="duas">
                                <div class="clinico-campo">
                                    <label for="exercicio_id">Exercício</label>
                                    <select id="exercicio_id" name="exercicio_id" required>
                                        <option value="">Escolha…</option>
                                        @foreach ($disponiveis->groupBy('fonema') as $fonema => $grupo)
                                            <optgroup label="{{ $fonema }}">
                                                @foreach ($grupo as $exercicio)
                                                    <option value="{{ $exercicio->id }}" @selected(old('exercicio_id') == $exercicio->id)>
                                                        {{ $exercicio->nome }} ({{ $exercicio->dificuldadeRotulo() }})
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="clinico-campo">
                                    <label for="observacao_profissional">Orientação para esta criança (opcional)</label>
                                    <input type="text" id="observacao_profissional" name="observacao_profissional" maxlength="1000"
                                           value="{{ old('observacao_profissional') }}" placeholder="Ex.: 3 vezes por semana">
                                </div>
                            </div>
                            <div><button type="submit" class="clinico-btn secundario">Atribuir ao plano</button>
                                <a href="{{ route('exercicios.index') }}" style="font-size:13px;margin-left:8px;">ver biblioteca</a></div>
                        </form>
                    @endif
                @endcan
            </section>

            @if (auth()->user()->can('registrarSessao', $plano) || auth()->user()->can('registrarPraticaEmCasa', $plano))
                <section class="clinico-card">
                    <h2>Registrar no diário de evolução
                        <small>{{ auth()->user()->can('registrarSessao', $plano) ? 'sessão clínica' : 'prática em casa' }}</small></h2>

                    <form method="POST" action="{{ route('planos.evolucoes.store', $plano) }}" class="clinico-form">
                        @csrf
                        <div class="clinico-campo" style="max-width:220px;">
                            <label for="data_registro">Data</label>
                            <input type="date" id="data_registro" name="data_registro" required
                                   max="{{ now()->toDateString() }}" min="{{ $plano->data_criacao->toDateString() }}"
                                   value="{{ old('data_registro', now()->toDateString()) }}">
                        </div>

                        @if ($plano->atribuicoes->isNotEmpty())
                            <div class="clinico-campo">
                                <label>Exercícios praticados</label>
                                <div class="clinico-checklist">
                                    @foreach ($plano->atribuicoes as $atribuicao)
                                        @php $id = $atribuicao->exercicio_id; @endphp
                                        <div class="item">
                                            <label>
                                                <input type="checkbox" name="exercicios[{{ $id }}][feito]" value="1" data-feito
                                                       @checked(old("exercicios.$id.feito"))>
                                                {{ $atribuicao->exercicio->nome }}
                                            </label>
                                            <label class="correto">
                                                <input type="checkbox" name="exercicios[{{ $id }}][correto]" value="1" data-correto
                                                       @checked(old("exercicios.$id.correto"))>
                                                <span>Feito corretamente</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div @class(['clinico-campo', 'com-erro' => $errors->has('observacoes')])>
                            <label for="observacoes">Observações</label>
                            <textarea id="observacoes" name="observacoes" maxlength="2000"
                                      placeholder="Como foi? Ex.: produziu /r/ em 6 de 10 palavras.">{{ old('observacoes') }}</textarea>
                            @error('observacoes') <div class="erro">{{ $message }}</div> @enderror
                        </div>

                        <div><button type="submit" class="clinico-btn">Salvar registro</button></div>
                    </form>
                </section>
            @endif

            <section class="clinico-card">
                <h2>Histórico deste plano <small>últimos 20 registros</small></h2>
                @include('registro-evolucao._diario', ['evolucoes' => $evolucoes, 'mostrarPlano' => false])
            </section>
        </div>

        <div class="clinico-coluna">
            @if ($comentarios !== null)
                <section class="clinico-card" id="comentarios">
                    <h2>Discussão do caso <small>entre fonoaudiólogos</small></h2>

                    @forelse ($comentarios as $comentario)
                        <div class="clinico-comentario">
                            <div class="autor"><strong>{{ $comentario->autor->usuario->name }}</strong>
                                · {{ \App\Support\FusoHorario::formatar($comentario->data_hora) }}</div>
                            <p>{{ $comentario->comentario }}</p>
                        </div>
                    @empty
                        <p class="clinico-vazio">Nenhum comentário ainda.</p>
                    @endforelse

                    @can('comentar', $plano)
                        <form method="POST" action="{{ route('planos.comentarios.store', $plano) }}" class="clinico-form" style="margin-top:12px;">
                            @csrf
                            <div class="clinico-campo">
                                <label for="comentario">Novo comentário</label>
                                <textarea id="comentario" name="comentario" maxlength="2000" required style="min-height:80px;">{{ old('comentario') }}</textarea>
                            </div>
                            <div><button type="submit" class="clinico-btn secundario">Publicar</button></div>
                        </form>
                    @endcan
                </section>
            @endif
        </div>
    </div>

</x-layouts.clinico>
