/*
 * Comportamentos comuns da área clínica (carregado pelo layout x-layouts.clinico).
 */
import $ from 'jquery';

$(function () {
    // Confirmação antes de ações que removem algo: <form data-confirmar="Mensagem">
    $(document).on('submit', 'form[data-confirmar]', function (evento) {
        if (!window.confirm($(this).data('confirmar'))) {
            evento.preventDefault();
        }
    });

    // Botão "Copiar": <button data-copiar="#idDoElemento">
    $(document).on('click', '[data-copiar]', function () {
        const $botao = $(this);
        const texto = $($botao.data('copiar')).text().trim();

        navigator.clipboard.writeText(texto).then(function () {
            $botao.text('Copiado!');
            setTimeout(() => $botao.text('Copiar link'), 2000);
        });
    });
});
