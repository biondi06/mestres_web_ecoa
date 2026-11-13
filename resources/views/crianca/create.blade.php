{{-- Cadastro de criança pelo fonoaudiólogo, com convite ao responsável legal. --}}
<x-layouts.app titulo="Cadastrar criança" :trilha="[['Crianças', route('criancas.index')], ['Cadastrar criança']]">

    <div class="clinico-cabecalho">
        <div>
            <h1>Cadastrar criança</h1>
            <p>Você será o fonoaudiólogo responsável pelo caso. O responsável legal recebe um convite por
               e-mail para criar a própria conta e acompanhar os exercícios.</p>
        </div>
    </div>

    <section class="clinico-card" style="max-width:720px;">
        <form method="POST" action="{{ route('criancas.store') }}" class="clinico-form">
            @csrf

            <fieldset class="clinico-grupo">
                <legend><i class="bi bi-person-heart" aria-hidden="true"></i> Criança</legend>
                @include('crianca._campos', ['crianca' => null])
            </fieldset>

            <fieldset class="clinico-grupo">
                <legend><i class="bi bi-people" aria-hidden="true"></i> Responsável legal</legend>
                <p class="clinico-grupo-dica">Quem vai acompanhar os exercícios em casa. Essa pessoa recebe o convite por e-mail.</p>

                <div @class(['clinico-campo', 'com-erro' => $errors->has('responsavel_nome')])>
                    <label for="responsavel_nome">Nome completo</label>
                    <input type="text" id="responsavel_nome" name="responsavel_nome" value="{{ old('responsavel_nome') }}" required maxlength="120">
                    @error('responsavel_nome') <div class="erro">{{ $message }}</div> @enderror
                </div>

                <div class="duas">
                    <div @class(['clinico-campo', 'com-erro' => $errors->has('responsavel_email')])>
                        <label for="responsavel_email">E-mail</label>
                        <input type="email" id="responsavel_email" name="responsavel_email" value="{{ old('responsavel_email') }}" required maxlength="255">
                        <div class="dica">Se o responsável já tiver outra criança no Ecoa, use o mesmo e-mail.</div>
                        @error('responsavel_email') <div class="erro">{{ $message }}</div> @enderror
                    </div>
                    <div @class(['clinico-campo', 'com-erro' => $errors->has('responsavel_contato')])>
                        <label for="responsavel_contato">Telefone</label>
                        <input type="tel" id="responsavel_contato" name="responsavel_contato" value="{{ old('responsavel_contato') }}" required maxlength="30"
                               inputmode="tel" autocomplete="off" placeholder="(11) 90000-0000" data-mascara="telefone">
                        <div class="dica">Com DDD. Celular ou fixo.</div>
                        @error('responsavel_contato') <div class="erro">{{ $message }}</div> @enderror
                    </div>
                </div>
            </fieldset>

            <div class="clinico-acoes">
                <button type="submit" class="clinico-btn">Cadastrar e enviar convite</button>
                <a href="{{ route('criancas.index') }}" class="clinico-btn secundario">Cancelar</a>
            </div>
        </form>
    </section>

</x-layouts.app>
