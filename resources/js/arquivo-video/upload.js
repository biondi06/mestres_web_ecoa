/*
 * Envio de vídeo para a biblioteca (tela do exercício).
 * Confere o tamanho ANTES de enviar: um arquivo maior que o limite seria
 * recusado pelo servidor só depois de todo o upload, com um erro técnico.
 * O limite real continua sendo validado no servidor (ArquivoVideoController).
 */
import $ from 'jquery';

$(function () {
    const $form = $('form[data-limite-mb]');
    if (!$form.length) {
        return;
    }

    const limiteMb = Number($form.data('limite-mb'));
    const $arquivo = $form.find('input[type=file]');
    const $aviso = $form.find('[data-aviso-tamanho]');

    function arquivoGrandeDemais() {
        const arquivo = $arquivo[0].files[0];
        return arquivo && arquivo.size > limiteMb * 1024 * 1024;
    }

    $arquivo.on('change', function () {
        const arquivo = this.files[0];
        if (arquivoGrandeDemais()) {
            const tamanho = (arquivo.size / 1024 / 1024).toFixed(1);
            $aviso.text(`Este vídeo tem ${tamanho} MB. O limite é ${limiteMb} MB: comprima o vídeo ou envie um trecho menor.`).show();
        } else {
            $aviso.hide();
        }
    });

    $form.on('submit', function (evento) {
        if (arquivoGrandeDemais()) {
            evento.preventDefault();
            $arquivo.trigger('change').trigger('focus');
            return;
        }
        // Vídeos demoram a subir: evita clique duplo e mostra que está enviando.
        $form.find('button[type=submit]').prop('disabled', true).text('Enviando vídeo…');
    });
});
