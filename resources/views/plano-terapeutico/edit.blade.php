{{-- Edição do plano (somente o fonoaudiólogo responsável pelo plano). --}}
<x-layouts.clinico titulo="Editar plano">

    <div class="clinico-trilha">
        <a href="{{ route('criancas.index') }}">Crianças</a> ›
        <a href="{{ route('criancas.show', $crianca) }}">{{ $crianca->nome }}</a> ›
        <a href="{{ route('planos.show', $plano) }}">Plano</a> › Editar
    </div>
    <div class="clinico-cabecalho"><div><h1>Editar plano terapêutico</h1></div></div>

    <section class="clinico-card" style="max-width:760px;">
        <form method="POST" action="{{ route('planos.update', $plano) }}" class="clinico-form">
            @csrf
            @method('PUT')
            @include('plano-terapeutico._form')
            <div class="clinico-acoes">
                <button type="submit" class="clinico-btn">Salvar alterações</button>
                <a href="{{ route('planos.show', $plano) }}" class="clinico-btn secundario">Cancelar</a>
            </div>
        </form>
    </section>

</x-layouts.clinico>
