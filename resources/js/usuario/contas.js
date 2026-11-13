/*
 * Contas de usuário (administrador): abre o formulário de troca de perfil na
 * própria linha da tabela e mostra o campo CRFa só quando o novo perfil é
 * Fonoaudiólogo. Filtros aplicados ao trocar a opção.
 */
import $ from 'jquery';

$(function () {
    $('#filtrosContas select').on('change', function () {
        $(this).closest('form').trigger('submit');
    });

    $('[data-abrir-perfil]').on('click', function () {
        const $botao = $(this);
        const $linha = $('#perfil-' + $botao.data('abrir-perfil'));
        const abrir = $linha.prop('hidden');

        $linha.prop('hidden', !abrir);
        $botao.attr('aria-expanded', String(abrir));
        if (abrir) {
            $linha.find('select').trigger('focus');
        }
    });

    $('[data-perfil-select]').on('change', function () {
        const $form = $(this).closest('form');
        const ehFono = $(this).val() === 'fonoaudiologo';
        $form.find('[data-campo-crfa]').prop('hidden', !ehFono)
            .find('input').prop('required', ehFono);
    }).trigger('change');
});
