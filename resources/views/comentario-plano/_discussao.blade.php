{{--
    Discussão do caso entre fonoaudiólogos (plano colaborativo).
    Parâmetros: $plano, $comentarios (null = a pessoa não pode ver), $aba (opcional).
--}}
@if ($comentarios !== null)
    @if ($comentarios->isEmpty())
        <x-estado-vazio icone="bi-chat-left-text" titulo="Nenhum comentário ainda"
            texto="Use a discussão para combinar condutas com os colegas que acompanham o caso." />
    @else
        <div class="discussao">
            @foreach ($comentarios as $comentario)
                @php $meu = $comentario->autor->usuario_id === auth()->id(); @endphp
                <div @class(['clinico-comentario', 'meu' => $meu])>
                    <div class="autor">
                        <strong>{{ $meu ? 'Você' : $comentario->autor->usuario->name }}</strong>
                        · <time datetime="{{ $comentario->data_hora->toIso8601String() }}">{{ \App\Support\FusoHorario::formatar($comentario->data_hora) }}</time>
                    </div>
                    <p>{{ $comentario->comentario }}</p>
                </div>
            @endforeach
        </div>
    @endif

    @can('comentar', $plano)
        <form method="POST" action="{{ route('planos.comentarios.store', $plano) }}" class="clinico-form" style="margin-top:14px;">
            @csrf
            @isset($aba) <input type="hidden" name="_aba" value="{{ $aba }}"> @endisset
            <div class="clinico-campo">
                <label for="comentario">Novo comentário</label>
                <textarea id="comentario" name="comentario" maxlength="2000" required style="min-height:80px;" placeholder="Visível só para os fonoaudiólogos do caso e para a coordenação.">{{ old('comentario') }}</textarea>
                @error('comentario') <div class="campo-erro">{{ $message }}</div> @enderror
            </div>
            <div><button type="submit" class="clinico-btn secundario"><i class="bi bi-send" aria-hidden="true"></i> Publicar</button></div>
        </form>
    @endcan
@endif
