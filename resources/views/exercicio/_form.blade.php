{{-- Campos do exercício da biblioteca (criação e edição). --}}
<div @class(['clinico-campo', 'com-erro' => $errors->has('nome')])>
    <label for="nome">Nome do exercício</label>
    <input type="text" id="nome" name="nome" maxlength="120" required value="{{ old('nome', $exercicio->nome) }}">
    @error('nome') <div class="erro">{{ $message }}</div> @enderror
</div>

<div class="duas">
    <div @class(['clinico-campo', 'com-erro' => $errors->has('fonema')])>
        <label for="fonema">Fonema trabalhado</label>
        <input type="text" id="fonema" name="fonema" maxlength="30" required value="{{ old('fonema', $exercicio->fonema) }}" placeholder="Ex.: /r/">
        @error('fonema') <div class="erro">{{ $message }}</div> @enderror
    </div>
    <div @class(['clinico-campo', 'com-erro' => $errors->has('dificuldade')])>
        <label for="dificuldade">Dificuldade</label>
        <select id="dificuldade" name="dificuldade" required>
            @foreach (['iniciante' => 'Iniciante', 'intermediario' => 'Intermediário', 'avancado' => 'Avançado'] as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('dificuldade', $exercicio->dificuldade) === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>
        @error('dificuldade') <div class="erro">{{ $message }}</div> @enderror
    </div>
</div>

<div @class(['clinico-campo', 'com-erro' => $errors->has('instrucoes')])>
    <label for="instrucoes">Instruções</label>
    <textarea id="instrucoes" name="instrucoes" maxlength="3000" required
              placeholder="Escreva como para a família: passo a passo, repetições e duração.">{{ old('instrucoes', $exercicio->instrucoes) }}</textarea>
    <div class="dica">O responsável legal lê este texto para praticar em casa.</div>
    @error('instrucoes') <div class="erro">{{ $message }}</div> @enderror
</div>
