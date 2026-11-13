{{-- Novo plano terapêutico (fonoaudiólogo responsável pelo caso). --}}
<x-layouts.app titulo="Novo plano" :trilha="[['Crianças', route('criancas.index')], [$crianca->nome, route('criancas.show', $crianca)], ['Novo plano']]">

    <div class="clinico-cabecalho">
        <div><h1>Novo plano terapêutico</h1><p>Para {{ $crianca->nome }}. Depois de criar, atribua exercícios da biblioteca.</p></div>
    </div>

    <section class="clinico-card" style="max-width:760px;">
        <form method="POST" action="{{ route('planos.store', $crianca) }}" class="clinico-form">
            @csrf
            @include('plano-terapeutico._form')
            <div class="clinico-acoes">
                <button type="submit" class="clinico-btn">Criar plano</button>
                <a href="{{ route('criancas.show', $crianca) }}" class="clinico-btn secundario">Cancelar</a>
            </div>
        </form>
    </section>

</x-layouts.app>
