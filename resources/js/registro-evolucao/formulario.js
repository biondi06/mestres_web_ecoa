/*
 * Formulário do diário de evolução (tela do plano).
 * "Feito corretamente" só faz sentido se o exercício foi feito: a caixa fica
 * desabilitada até "Praticado" ser marcada. O servidor também ignora "correto"
 * de exercícios não praticados, então isto é só ajuda visual.
 */
import $ from 'jquery';

$(function () {
    function sincronizar($feito) {
        const $item = $feito.closest('.item');
        const marcado = $feito.is(':checked');
        const $correto = $item.find('input[data-correto]');

        $correto.prop('disabled', !marcado);
        if (!marcado) {
            $correto.prop('checked', false);
        }
        $item.find('.correto').toggleClass('desligado', !marcado);
    }

    $('input[data-feito]').each(function () {
        sincronizar($(this));
    }).on('change', function () {
        sincronizar($(this));
    });
});
