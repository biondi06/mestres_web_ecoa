/*
 * Configurações de segurança: carrega o QR code do 2FA e mostra os códigos
 * de recuperação, ambos por AJAX nas rotas do Laravel Fortify.
 * Falhas aparecem como toast (tratamento global em notificacoes.js).
 */
import $ from 'jquery';

$(function () {
    const $qr = $('#qrCode');
    if ($qr.length) {
        $.get($qr.data('url'))
            .done((dados) => $qr.html(dados.svg)) // SVG gerado pelo próprio Fortify
            .fail(() => $qr.text('Não foi possível carregar o QR code. Use "Cancelar e recomeçar" e ative de novo.'));
    }

    $('#verCodigos').on('click', function () {
        const $botao = $(this);
        window.Ecoa.carregando($botao, true);

        $.get($botao.data('url'))
            .done((codigos) => {
                // .text(): os códigos nunca são interpretados como HTML.
                const $lista = $('#codigosRecuperacao ul').empty();
                codigos.forEach((c) => $('<li>').text(c).appendTo($lista));
                $('#codigosRecuperacao').prop('hidden', false);
                $botao.prop('hidden', true);
            })
            .always(() => window.Ecoa.carregando($botao, false));
    });
});
