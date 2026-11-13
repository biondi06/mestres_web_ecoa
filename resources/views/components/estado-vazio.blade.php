@props([
    'icone' => 'bi-inbox',
    'titulo',
    'texto' => null,
])
{{--
    Estado vazio com orientação. Em vez de uma tabela vazia ou "nenhum
    registro", diz O QUE ainda não existe, POR QUE isso importa e qual é o
    PRÓXIMO PASSO (o botão vem no slot, só se a pessoa puder executá-lo).

    Uso: <x-estado-vazio icone="bi-people" titulo="Nenhuma criança ainda" texto="...">
             <a class="clinico-btn" href="...">Cadastrar</a>
         </x-estado-vazio>
--}}
<div {{ $attributes->merge(['class' => 'estado-vazio']) }}>
    <span class="estado-vazio-icone" aria-hidden="true"><i class="bi {{ $icone }}"></i></span>
    <strong>{{ $titulo }}</strong>
    @if ($texto)
        <p>{{ $texto }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="estado-vazio-acoes">{{ $slot }}</div>
    @endif
</div>
