{{--
    Exercício da biblioteca, com os vídeos de demonstração.
    Os vídeos são servidos pela rota videos.show (disco privado + Policy).
--}}
<x-layouts.app :titulo="$exercicio->nome" :js="['resources/js/arquivo-video/upload.js']"
    :trilha="(auth()->user()->can('viewAny', App\Models\Exercicio::class) ? [['Biblioteca', route('exercicios.index')], [$exercicio->nome]] : [[$exercicio->nome]])">

    <div class="clinico-cabecalho">
        <div>
            <h1>{{ $exercicio->nome }}</h1>
            <p><span class="clinico-fonema">{{ $exercicio->fonema }}</span> · {{ $exercicio->dificuldadeRotulo() }}
               @can('viewAny', App\Models\Exercicio::class) · usado em {{ $exercicio->atribuicoes_count }} plano(s) @endcan</p>
        </div>
        <div class="clinico-acoes">
            @can('update', $exercicio)
                <a href="{{ route('exercicios.edit', $exercicio) }}" class="clinico-btn secundario">Editar</a>
            @endcan
            @can('delete', $exercicio)
                <form method="POST" action="{{ route('exercicios.destroy', $exercicio) }}" data-confirmar="O exercício e os vídeos dele serão apagados da biblioteca. Esta ação não pode ser desfeita." data-confirmar-titulo="Remover exercício?" data-confirmar-botao="Remover exercício">
                    @csrf @method('DELETE')
                    <button type="submit" class="clinico-btn perigo">Remover</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="clinico-grid">
        <section class="clinico-card">
            <h2>Como fazer</h2>
            <p class="clinico-texto">{{ $exercicio->instrucoes }}</p>
        </section>

        <section class="clinico-card">
            <h2>Vídeos de demonstração</h2>

            @forelse ($exercicio->videos as $video)
                <div style="margin-bottom:16px;">
                    <video class="clinico-video" controls preload="metadata" src="{{ route('videos.show', $video) }}"></video>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:6px;font-size:13.5px;">
                        <span>{{ $video->titulo }}</span>
                        @can('update', $exercicio)
                            <form method="POST" action="{{ route('videos.destroy', $video) }}" data-confirmar="O arquivo de vídeo será apagado. Esta ação não pode ser desfeita." data-confirmar-titulo="Remover vídeo?" data-confirmar-botao="Remover vídeo">
                                @csrf @method('DELETE')
                                <button type="submit" class="clinico-btn perigo pequeno">Remover</button>
                            </form>
                        @endcan
                    </div>
                </div>
            @empty
                <x-estado-vazio icone="bi-camera-video" titulo="Nenhum vídeo ainda"
                    :texto="auth()->user()->can('update', $exercicio) ? 'Um vídeo curto de demonstração ajuda a família a fazer o exercício do jeito certo em casa.' : null" />
            @endforelse

            @can('update', $exercicio)
                <form method="POST" action="{{ route('videos.store', $exercicio) }}" enctype="multipart/form-data" class="clinico-form" style="margin-top:10px;"
                      data-limite-mb="50">
                    @csrf
                    <div class="clinico-separador">Anexar vídeo</div>
                    <div @class(['clinico-campo', 'com-erro' => $errors->has('titulo')])>
                        <label for="titulo">Título</label>
                        <input type="text" id="titulo" name="titulo" maxlength="120" required value="{{ old('titulo') }}" placeholder="Ex.: demonstração completa">
                    </div>
                    <div @class(['clinico-campo', 'com-erro' => $errors->has('arquivo')])>
                        <label for="arquivo">Arquivo</label>
                        <input type="file" id="arquivo" name="arquivo" accept="video/mp4,video/webm,video/quicktime" required>
                        <div class="dica">MP4, WebM ou MOV, até 50 MB. Não grave o rosto de crianças: o vídeo é de demonstração.</div>
                        <div class="erro" data-aviso-tamanho style="display:none;"></div>
                        @error('arquivo') <div class="erro">{{ $message }}</div> @enderror
                    </div>
                    <div><button type="submit" class="clinico-btn secundario">Enviar vídeo</button></div>
                </form>
            @endcan
        </section>
    </div>

</x-layouts.app>
