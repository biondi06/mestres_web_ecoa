{{--
    Campos do plano terapêutico (criação e edição).
    Os três campos clínicos são gravados criptografados (AES-256).
--}}
<div @class(['clinico-campo', 'com-erro' => $errors->has('tipo_dificuldade')])>
    <label for="tipo_dificuldade">Tipo de dificuldade</label>
    <input type="text" id="tipo_dificuldade" name="tipo_dificuldade" maxlength="255" required
           value="{{ old('tipo_dificuldade', $plano->tipo_dificuldade) }}" placeholder="Ex.: troca fonológica, ceceio, atraso de fala">
    @error('tipo_dificuldade') <div class="erro">{{ $message }}</div> @enderror
</div>

<div class="duas">
    <div @class(['clinico-campo', 'com-erro' => $errors->has('fonemas_alvo')])>
        <label for="fonemas_alvo">Fonemas-alvo</label>
        <input type="text" id="fonemas_alvo" name="fonemas_alvo" maxlength="255" required
               value="{{ old('fonemas_alvo', $plano->fonemas_alvo) }}" placeholder="Ex.: /r/, /l/">
        @error('fonemas_alvo') <div class="erro">{{ $message }}</div> @enderror
    </div>
    <div @class(['clinico-campo', 'com-erro' => $errors->has('status')])>
        <label for="status">Situação</label>
        <select id="status" name="status" required>
            @foreach (['ativo' => 'Ativo', 'pausado' => 'Pausado', 'concluido' => 'Concluído'] as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('status', $plano->status) === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>
        <div class="dica">Cada criança pode ter só um plano ativo por vez.</div>
        @error('status') <div class="erro">{{ $message }}</div> @enderror
    </div>
</div>

<div @class(['clinico-campo', 'com-erro' => $errors->has('metas')])>
    <label for="metas">Metas terapêuticas</label>
    <textarea id="metas" name="metas" maxlength="2000" required aria-describedby="metas-dica"
              placeholder="Ex.:&#10;Produzir /r/ em palavras isoladas&#10;Produzir /r/ em frases curtas">{{ old('metas', $plano->metas) }}</textarea>
    <div class="dica" id="metas-dica">Uma meta por linha. Cada linha vira uma meta que você marca como atingida na ficha da criança; ao editar, as metas que continuam iguais mantêm o andamento.</div>
    @error('metas') <div class="erro">{{ $message }}</div> @enderror
</div>
