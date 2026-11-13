{{--
    Painel lateral (gaveta) onde o analítico abre ao clicar num gráfico,
    indicador ou linha de tabela. Preenchido por resources/js/relatorio/relatorio.js.
    É um diálogo modal: foco preso dentro, Esc fecha e o foco volta para o
    elemento clicado.
--}}
<div class="gaveta-fundo" data-gaveta-fundo hidden></div>
<aside class="gaveta" id="gavetaAnalitico" role="dialog" aria-modal="true" aria-label="Analítico" tabindex="-1" hidden>
    <div class="gaveta-barra">
        <button type="button" class="gaveta-icone" data-gaveta-voltar hidden aria-label="Voltar ao recorte anterior">
            <i class="bi bi-arrow-left" aria-hidden="true"></i></button>
        <span class="gaveta-rotulo"><i class="bi bi-funnel" aria-hidden="true"></i> Analítico</span>
        <div class="gaveta-acoes">
            <a href="#" class="clinico-btn secundario pequeno" data-gaveta-csv data-sem-carregamento>
                <i class="bi bi-download" aria-hidden="true"></i> CSV</a>
            <a href="#" class="clinico-btn secundario pequeno" data-gaveta-pagina target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> <span class="some-no-celular">Abrir em página</span></a>
            <button type="button" class="gaveta-icone" data-gaveta-fechar aria-label="Fechar analítico">
                <i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </div>
    </div>
    <div class="gaveta-corpo" data-gaveta-corpo aria-busy="false"></div>
</aside>
