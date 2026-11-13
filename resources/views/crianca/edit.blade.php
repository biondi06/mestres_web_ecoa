{{-- Edição dos dados da criança (somente o fonoaudiólogo responsável pelo caso). --}}
<x-layouts.clinico titulo="Editar criança">

    <div class="clinico-trilha">
        <a href="{{ route('criancas.index') }}">Crianças</a> ›
        <a href="{{ route('criancas.show', $crianca) }}">{{ $crianca->nome }}</a> › Editar
    </div>
    <div class="clinico-cabecalho"><div><h1>Editar dados da criança</h1></div></div>

    <section class="clinico-card" style="max-width:720px;">
        <form method="POST" action="{{ route('criancas.update', $crianca) }}" class="clinico-form">
            @csrf
            @method('PUT')

            @include('crianca._campos', ['crianca' => $crianca])

            <div class="clinico-acoes">
                <button type="submit" class="clinico-btn">Salvar</button>
                <a href="{{ route('criancas.show', $crianca) }}" class="clinico-btn secundario">Cancelar</a>
            </div>
        </form>
    </section>

</x-layouts.clinico>
