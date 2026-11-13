{{--
    Campos da criança, usados no cadastro e na edição.
    Minimização (LGPD art. 6º, III): só nome e data de nascimento.
--}}
<div class="duas">
    <div @class(['clinico-campo', 'com-erro' => $errors->has('nome')])>
        <label for="nome">Nome da criança</label>
        <input type="text" id="nome" name="nome" value="{{ old('nome', $crianca->nome ?? '') }}" required maxlength="120">
        @error('nome') <div class="erro">{{ $message }}</div> @enderror
    </div>
    <div @class(['clinico-campo', 'com-erro' => $errors->has('data_nascimento')])>
        <label for="data_nascimento">Data de nascimento</label>
        <input type="date" id="data_nascimento" name="data_nascimento" required max="{{ now()->toDateString() }}"
               value="{{ old('data_nascimento', optional($crianca->data_nascimento ?? null)->toDateString()) }}">
        @error('data_nascimento') <div class="erro">{{ $message }}</div> @enderror
    </div>
</div>
