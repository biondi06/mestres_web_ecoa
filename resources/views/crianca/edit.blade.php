{{-- Edição dos dados da criança (somente o fonoaudiólogo responsável pelo caso). --}}
<x-layouts.app titulo="Editar criança" :trilha="[['Crianças', route('criancas.index')], [$crianca->nome, route('criancas.show', $crianca)], ['Editar']]">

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

</x-layouts.app>
