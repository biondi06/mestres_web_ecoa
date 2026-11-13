/*
 * Configurações de segurança — verificação em duas etapas.
 *
 * - Ajusta o modo de configuração ao aparelho: o servidor decide pelo
 *   User-Agent, e aqui corrigimos o iPad (iPadOS 13+ se apresenta como
 *   "Macintosh", mas tem tela de toque).
 * - Copiar a chave de configuração e os códigos de recuperação; baixar os
 *   códigos em .txt (gerado no próprio navegador, nada vai ao servidor).
 * - Campo do código: aceita "123 456" colado do app e envia só os dígitos.
 * - "Ver códigos de recuperação": carrega pela rota do Fortify (AJAX).
 * Falhas aparecem como toast (window.Ecoa, em notificacoes.js).
 */
import $ from 'jquery';

const notificar = (tipo, mensagem) => window.Ecoa?.notificar(tipo, mensagem);

/** Copia texto. Usa a API moderna e, se ela não existir (HTTP sem TLS, navegador antigo), o método antigo. */
async function copiar(texto) {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(texto);
            return true;
        }
    } catch (e) {
        // segue para o método antigo
    }
    const $area = $('<textarea readonly>').val(texto)
        .css({ position: 'fixed', top: 0, left: 0, opacity: 0 })
        .appendTo('body');
    $area[0].select();
    let ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    $area.remove();
    return ok;
}

function codigosDe($bloco) {
    return $bloco.find('.seguranca-codigos li').map((_, li) => $(li).text().trim()).get();
}

function textoDoArquivo(codigos) {
    const data = new Date().toLocaleDateString('pt-BR');
    return [
        'Ecoa — códigos de recuperação da verificação em duas etapas',
        `Gerados em ${data}`,
        '',
        'Use um destes códigos para entrar se perder o acesso ao aplicativo autenticador.',
        'Cada código vale uma única vez. Guarde este arquivo em lugar seguro e não o compartilhe.',
        '',
        ...codigos,
        '',
    ].join('\r\n');
}

function baixar(nome, conteudo) {
    const blob = new Blob([conteudo], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const $link = $('<a>').attr({ href: url, download: nome }).appendTo('body');
    $link[0].click();
    $link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

$(function () {
    /* ---------- iPad que se apresenta como computador ---------- */
    const $config = $('.seguranca-configuracao');
    const ipadComoComputador = /Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1;
    if ($config.data('dispositivo') === 'computador' && ipadComoComputador) {
        $config.attr('data-dispositivo', 'celular');
        $config.find('[data-modo="computador"]').prop('hidden', true);
        $config.find('[data-modo="celular"]').prop('hidden', false);
    }

    /* ---------- Copiar a chave (sem os espaços de leitura) ---------- */
    $(document).on('click', '[data-copiar-chave]', async function () {
        const $alvo = $($(this).data('copiar-chave'));
        const texto = $alvo.data('chave') || $alvo.text().replace(/\s/g, '');
        if (await copiar(String(texto))) {
            notificar('sucesso', 'Chave copiada. Cole no aplicativo autenticador.');
        } else {
            notificar('aviso', 'Não foi possível copiar. Selecione o texto e copie manualmente.');
        }
    });

    /* ---------- Códigos de recuperação: copiar e baixar ---------- */
    $(document).on('click', '[data-copiar-codigos]', async function () {
        const codigos = codigosDe($(this).closest('[data-codigos-recuperacao]'));
        if (await copiar(codigos.join('\n'))) {
            notificar('sucesso', 'Códigos copiados. Cole num lugar seguro (por exemplo, um gerenciador de senhas).');
        } else {
            notificar('aviso', 'Não foi possível copiar. Use "Baixar arquivo .txt".');
        }
    });

    $(document).on('click', '[data-baixar-codigos]', function () {
        const codigos = codigosDe($(this).closest('[data-codigos-recuperacao]'));
        baixar('ecoa-codigos-de-recuperacao.txt', textoDoArquivo(codigos));
    });

    /* ---------- "Já guardei" libera o botão de continuar ---------- */
    const $continuar = $('#continuarAposCodigos');
    $continuar.on('click', function (e) {
        if ($(this).attr('aria-disabled') === 'true') {
            e.preventDefault();
            notificar('aviso', 'Marque "Já guardei meus códigos" antes de continuar.');
            $('#guardeiCodigos').trigger('focus');
        }
    });
    $('#guardeiCodigos').on('change', function () {
        $continuar.attr('aria-disabled', this.checked ? 'false' : 'true');
    });

    /* ---------- Campo do código: só dígitos ---------- */
    const $codigo = $('#code.seguranca-codigo-input');
    $codigo.on('input', function () {
        const limpo = this.value.replace(/\D/g, '').slice(0, 6);
        if (limpo !== this.value.replace(/\s/g, '')) this.value = limpo;
    });
    $('#formConfirmar2fa').on('submit', function () {
        $codigo.val($codigo.val().replace(/\D/g, ''));
    });

    /* ---------- Ver códigos de recuperação (conta já ativada) ---------- */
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
