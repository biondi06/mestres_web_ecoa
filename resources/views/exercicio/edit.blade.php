{{-- Edição de exercício da biblioteca. --}}
<x-layouts.clinico titulo="Editar exercício">

    <div class="clinico-trilha">
        <a href="{{ route('exercicios.index') }}">Biblioteca</a> ›
        <a href="{{ route('exercicios.show', $exercicio) }}">{{ $exercicio->nome }}</a> › Editar
    </div>
    <div class="clinico-cabecalho"><div><h1>Editar exercício</h1></div></div>

    <section class="clinico-card" style="max-width:760px;">
        <form method="POST" action="{{ route('exercicios.update', $exercicio) }}" class="clinico-form">
            @csrf
            @method('PUT')
            @include('exercicio._form')
            <div class="clinico-acoes">
                <button type="submit" class="clinico-btn">Salvar alterações</button>
                <a href="{{ route('exercicios.show', $exercicio) }}" class="clinico-btn secundario">Cancelar</a>
            </div>
        </form>
    </section>

</x-layouts.clinico>
