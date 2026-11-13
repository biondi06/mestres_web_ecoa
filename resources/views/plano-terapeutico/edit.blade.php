{{-- Edição do plano (somente o fonoaudiólogo responsável pelo plano). --}}
<x-layouts.app titulo="Editar plano" :trilha="[['Crianças', route('criancas.index')], [$crianca->nome, route('criancas.show', $crianca)], ['Plano terapêutico', route('planos.show', $plano)], ['Editar']]">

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

</x-layouts.app>
