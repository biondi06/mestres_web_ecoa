{{-- Novo exercício na biblioteca. --}}
<x-layouts.clinico titulo="Novo exercício">

    <div class="clinico-trilha"><a href="{{ route('exercicios.index') }}">Biblioteca</a> › Novo exercício</div>
    <div class="clinico-cabecalho"><div><h1>Novo exercício</h1><p>Depois de salvar, você pode anexar um vídeo de demonstração.</p></div></div>

    <section class="clinico-card" style="max-width:760px;">
        <form method="POST" action="{{ route('exercicios.store') }}" class="clinico-form">
            @csrf
            @include('exercicio._form')
            <div class="clinico-acoes">
                <button type="submit" class="clinico-btn">Salvar exercício</button>
                <a href="{{ route('exercicios.index') }}" class="clinico-btn secundario">Cancelar</a>
            </div>
        </form>
    </section>

</x-layouts.clinico>
