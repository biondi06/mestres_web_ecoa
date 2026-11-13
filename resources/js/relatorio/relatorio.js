/*
 * Relatórios da coordenação: filtros aplicados ao trocar a opção e botão de
 * impressão (a folha de estilo de impressão esconde menu e botões).
 */
import $ from 'jquery';

$(function () {
    $('#filtrosRelatorio select').on('change', function () {
        $(this).closest('form').trigger('submit');
    });

    $('[data-imprimir]').on('click', () => window.print());
});
