/*
 * Comportamentos comuns da área clínica (carregado pelo layout x-layouts.clinico).
 * Confirmações e carregamento de botões ficam em notificacoes/notificacoes.js.
 */
import $ from 'jquery';
import '../comum/mascaras.js';

$(function () {
    // Botão "Copiar": <button data-copiar="#idDoElemento">
    $(document).on('click', '[data-copiar]', function () {
        const $botao = $(this);
        const $origem = $($botao.data('copiar'));
        const texto = ($origem.is('input') ? $origem.val() : $origem.text()).trim();

        navigator.clipboard.writeText(texto).then(
            () => window.Ecoa.notificar('sucesso', 'Link copiado para a área de transferência.'),
            () => window.Ecoa.notificar('aviso', 'Não foi possível copiar. Selecione o link e copie manualmente.'),
        );
    });
});
