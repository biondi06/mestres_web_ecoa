/*
 * Comportamento do layout base (x-layouts.app):
 * - dropdown da conta (avatar), no padrão de menu acessível: abre com clique,
 *   Enter, Espaço ou seta para baixo; navega com as setas; fecha com Esc ou
 *   clique fora e devolve o foco ao avatar;
 * - menu lateral no celular: abre como gaveta sobre o conteúdo, com fundo
 *   escurecido; fecha com Esc, clique no fundo ou ao escolher um item.
 */
import $ from 'jquery';

$(function () {
    /* ------------------------- Dropdown da conta ------------------------- */
    const $botao = $('#botaoConta');
    const $menu = $('#dropdownConta');
    const itens = () => $menu.find('[role=menuitem]');

    function abrirMenu(focarPrimeiro) {
        $menu.prop('hidden', false);
        $botao.attr('aria-expanded', 'true');
        if (focarPrimeiro) {
            itens().first().trigger('focus');
        }
    }

    function fecharMenu(devolverFoco) {
        if ($menu.prop('hidden')) {
            return;
        }
        $menu.prop('hidden', true);
        $botao.attr('aria-expanded', 'false');
        if (devolverFoco) {
            $botao.trigger('focus');
        }
    }

    $botao.on('click', () => ($menu.prop('hidden') ? abrirMenu(false) : fecharMenu(false)));
    $botao.on('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            abrirMenu(true);
        }
    });

    $menu.on('keydown', (e) => {
        const lista = itens();
        const atual = lista.index(document.activeElement);
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            const passo = e.key === 'ArrowDown' ? 1 : -1;
            lista.eq((atual + passo + lista.length) % lista.length).trigger('focus');
        } else if (e.key === 'Home' || e.key === 'End') {
            e.preventDefault();
            (e.key === 'Home' ? lista.first() : lista.last()).trigger('focus');
        } else if (e.key === 'Escape') {
            fecharMenu(true);
        } else if (e.key === 'Tab') {
            fecharMenu(false);
        }
    });

    $(document).on('click', (e) => {
        if (!$(e.target).closest('#menuConta').length) {
            fecharMenu(false);
        }
    });

    /* -------------------- Menu lateral (celular) -------------------- */
    const $lateral = $('#menuLateral');
    const $fundo = $('#fundoMenu');
    const $botaoMenu = $('#botaoMenu');

    function abrirLateral() {
        $('body').addClass('menu-aberto');
        $fundo.prop('hidden', false);
        $botaoMenu.attr({ 'aria-expanded': 'true', 'aria-label': 'Fechar menu' });
        $lateral.find('a').first().trigger('focus');
    }

    function fecharLateral() {
        if (!$('body').hasClass('menu-aberto')) {
            return;
        }
        $('body').removeClass('menu-aberto');
        $fundo.prop('hidden', true);
        $botaoMenu.attr({ 'aria-expanded': 'false', 'aria-label': 'Abrir menu' }).trigger('focus');
    }

    $botaoMenu.on('click', () => ($('body').hasClass('menu-aberto') ? fecharLateral() : abrirLateral()));
    $fundo.on('click', fecharLateral);
    $lateral.on('click', 'a', () => $('body').removeClass('menu-aberto'));
    $(document).on('keydown', (e) => {
        if (e.key === 'Escape') {
            fecharLateral();
        }
    });
});
