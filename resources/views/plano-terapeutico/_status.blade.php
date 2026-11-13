{{-- Selo da situação do plano. --}}
@php
    [$classe, $rotulo] = match ($status) {
        'ativo' => ['success', 'Ativo'],
        'pausado' => ['warning', 'Pausado'],
        'concluido' => ['neutral', 'Concluído'],
        default => ['neutral', ucfirst((string) $status)],
    };
@endphp
<span class="internal-badge {{ $classe }}">{{ $rotulo }}</span>
