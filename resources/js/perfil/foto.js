/*
 * Meu perfil: mostra a foto escolhida antes de salvar (pré-visualização local,
 * nada é enviado até clicar em "Salvar") e avisa se passar de 2 MB.
 */
import $ from 'jquery';

$(function () {
    const LIMITE_MB = 2;

    $('#foto').on('change', function () {
        const arquivo = this.files[0];
        if (!arquivo) {
            return;
        }
        if (arquivo.size > LIMITE_MB * 1024 * 1024) {
            window.Ecoa.notificar('erro', `A foto tem ${(arquivo.size / 1048576).toFixed(1)} MB. O limite é ${LIMITE_MB} MB.`);
            this.value = '';
            return;
        }
        const url = URL.createObjectURL(arquivo);
        $('#previaFoto').empty().append($('<img alt="">').attr('src', url));
        window.Ecoa.notificar('info', 'Pré-visualização da foto. Clique em "Salvar perfil" para confirmar.');
    });
});
