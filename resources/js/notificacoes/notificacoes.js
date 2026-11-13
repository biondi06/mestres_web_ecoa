/*
 * Notificações do Ecoa: toasts, erros por campo, modal de confirmação e
 * botões com estado de carregamento. Um único módulo para o sistema inteiro,
 * carregado pelos layouts junto com o componente <x-notificacoes />.
 *
 * API pública (window.Ecoa), para usar em qualquer tela:
 *   Ecoa.notificar('sucesso' | 'erro' | 'aviso' | 'info', 'mensagem', 'título opcional', { fixa: true })
 *   (fixa: não fecha sozinho; usado no bloqueio por excesso de tentativas)
 *   Ecoa.confirmar({ titulo, mensagem, botao, tipo })  -> Promise<boolean>
 *   Ecoa.carregando($botao, true | false)
 *   Ecoa.mostrarErros($form, { campo: ['mensagem'] })   (ex.: resposta 422)
 *   Ecoa.limparErros($form)
 *
 * Marcações aceitas no HTML:
 *   <form data-confirmar="Texto" [data-confirmar-titulo] [data-confirmar-botao] [data-confirmar-tipo="perigo|aviso"]>
 *   <form data-ajax>   envia por AJAX; a resposta JSON { notificacao, redirecionar } é tratada aqui
 *   <form data-sem-carregamento>   não trava o botão ao enviar
 *   <button data-carregando="Salvando…">   texto durante o envio
 */
import $ from 'jquery';

const DURACAO_MS = 5000;   // tempo de exibição de cada toast
const MAX_TOASTS = 4;      // acima disso, o mais antigo sai

// Cor e ícone de cada tipo (Bootstrap Icons). Cor + ícone + texto: a
// informação nunca depende só da cor (acessibilidade para daltônicos).
const TIPOS = {
    sucesso: { icone: 'bi-check-circle-fill', titulo: 'Tudo certo' },
    erro: { icone: 'bi-x-octagon-fill', titulo: 'Algo deu errado' },
    aviso: { icone: 'bi-exclamation-triangle-fill', titulo: 'Atenção' },
    info: { icone: 'bi-info-circle-fill', titulo: 'Informação' },
};

const reduzirMovimento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ======================== Toasts ======================== */

function notificar(tipo, mensagem, titulo, opcoes = {}) {
    const config = TIPOS[tipo] || TIPOS.info;
    const $pilha = $('#toastPilha');
    if (!$pilha.length || !mensagem) {
        return;
    }

    // Texto montado com .text(): mensagem nunca é interpretada como HTML (evita XSS).
    const $toast = $('<div class="toast-ecoa" />').addClass('toast-' + tipo)
        // Erro interrompe o leitor de tela; os demais esperam a vez.
        .attr('role', tipo === 'erro' || opcoes.fixa ? 'alert' : 'status')
        .toggleClass('toast-fixo', !!opcoes.fixa);
    $('<i aria-hidden="true" />').addClass('bi toast-icone ' + config.icone).appendTo($toast);

    const $corpo = $('<div class="toast-corpo" />').appendTo($toast);
    $('<strong />').text(titulo || config.titulo).appendTo($corpo);
    $('<p />').text(mensagem).appendTo($corpo);

    $('<button type="button" class="toast-fechar" aria-label="Fechar notificação" />')
        .append('<i class="bi bi-x-lg" aria-hidden="true"></i>')
        .on('click', () => fechar($toast))
        .appendTo($toast);
    $pilha.append($toast);
    // Pilha limitada: notificações demais viram ruído.
    $pilha.children('.toast-ecoa:not(.saindo)').slice(0, -MAX_TOASTS).each((_, el) => fechar($(el)));

    requestAnimationFrame(() => $toast.addClass('visivel'));

    // Toast fixo (ex.: bloqueio por tentativas): fica até a pessoa fechar.
    if (opcoes.fixa) {
        return;
    }
    const $barra = $('<span class="toast-progresso" aria-hidden="true" />').appendTo($toast);

    // Fecha sozinho, mas pausa enquanto o mouse ou o foco estão no toast:
    // a pessoa não perde a mensagem que está lendo.
    let restante = DURACAO_MS;
    let inicio = Date.now();
    let timer = setTimeout(() => fechar($toast), restante);
    $barra.css('animation-duration', DURACAO_MS + 'ms');

    $toast.on('mouseenter focusin', () => {
        clearTimeout(timer);
        restante -= Date.now() - inicio;
        $toast.addClass('pausado');
    }).on('mouseleave focusout', () => {
        inicio = Date.now();
        timer = setTimeout(() => fechar($toast), Math.max(restante, 1500));
        $toast.removeClass('pausado');
    });
}

function fechar($toast) {
    if ($toast.hasClass('saindo')) {
        return;
    }
    $toast.addClass('saindo').removeClass('visivel');
    setTimeout(() => $toast.remove(), reduzirMovimento ? 0 : 250);
}

/* ================= Erros junto aos campos ================= */

// "exercicios.3.feito" (Laravel) -> "exercicios[3][feito]" (atributo name do HTML)
function nomeDoCampo(chave) {
    const partes = chave.split('.');
    return partes.length === 1 ? partes[0] : partes[0] + partes.slice(1).map((p) => `[${p}]`).join('');
}

function limparErros($form) {
    const $alvo = $form && $form.length ? $form : $(document);
    $alvo.find('.campo-erro[data-js]').remove();
    $alvo.find('[aria-invalid="true"]').removeAttr('aria-invalid');
    $alvo.find('.com-erro').removeClass('com-erro');
}

/**
 * Coloca cada mensagem junto do seu campo. Devolve as mensagens que não
 * acharam campo na tela (essas vão para o toast, para nada se perder).
 */
function mostrarErros($form, erros) {
    const $alvo = $form && $form.length ? $form : $(document);
    const semCampo = [];
    let primeiro = null;

    $.each(erros || {}, (chave, mensagens) => {
        const nome = nomeDoCampo(chave);
        const $campo = $alvo.find(`[name="${nome}"], [name="${nome}[]"]`).not('[type=hidden]').first();
        const mensagem = [].concat(mensagens)[0];

        if (!$campo.length) {
            semCampo.push(mensagem);
            return;
        }

        const $grupo = $campo.closest('.clinico-campo, .auth-form-group, .campo');
        const id = 'erro-' + nome.replace(/[^\w-]/g, '-');
        $grupo.addClass('com-erro');
        $campo.attr({ 'aria-invalid': 'true', 'aria-describedby': id });

        // Se a página já mostrou o erro no servidor (@error), não duplica.
        if (!$grupo.find('.erro, .campo-erro').length) {
            $('<div class="campo-erro" data-js />').attr('id', id)
                .append('<i class="bi bi-exclamation-circle" aria-hidden="true"></i> ')
                .append(document.createTextNode(mensagem))
                .insertAfter($campo.parent().is('label') ? $campo.parent() : $campo);
        }
        primeiro = primeiro || $campo;
    });

    // Leva o foco ao primeiro campo com problema (teclado e leitor de tela).
    if (primeiro) {
        primeiro.trigger('focus');
    }

    return semCampo;
}

function avisarErrosDeValidacao($form, erros) {
    const semCampo = mostrarErros($form, erros);
    const total = Object.keys(erros || {}).length;
    if (!total) {
        return;
    }
    // Um erro só: o toast repete a própria mensagem (ex.: "E-mail ou senha
    // incorretos"). Vários: o toast resume e cada campo mostra o seu.
    const unica = [].concat(Object.values(erros)[0])[0];
    notificar('erro', semCampo.length
        ? semCampo.join(' ')
        : (total === 1 ? unica : `Revise os ${total} campos destacados.`));
}

/* ================= Modal de confirmação ================= */

function confirmar({ titulo = 'Confirmar ação', mensagem = 'Tem certeza?', botao = 'Confirmar', tipo = 'perigo' } = {}) {
    const dialogo = document.getElementById('modalConfirmacao');
    if (!dialogo || typeof dialogo.showModal !== 'function') {
        // Navegador sem <dialog>: cai no confirm nativo, mas a ação continua protegida.
        return Promise.resolve(window.confirm(mensagem));
    }

    const $d = $(dialogo);
    $d.attr('data-tipo', tipo);
    $d.find('#modalConfirmacaoTitulo').text(titulo);
    $d.find('#modalConfirmacaoTexto').text(mensagem);
    $d.find('.modal-confirmacao-icone i').attr('class', 'bi ' + (tipo === 'perigo' ? 'bi-trash3' : 'bi-exclamation-triangle'));
    $d.find('[data-modal-confirmar]').text(botao).toggleClass('perigo-cheio', tipo === 'perigo');

    const origem = document.activeElement;

    return new Promise((resolver) => {
        const encerrar = (valor) => {
            $d.off('.confirmacao');
            dialogo.close();
            if (origem && origem.focus) {
                origem.focus(); // devolve o foco a quem abriu o modal
            }
            resolver(valor);
        };

        $d.on('click.confirmacao', '[data-modal-confirmar]', () => encerrar(true));
        $d.on('click.confirmacao', '[data-modal-cancelar]', () => encerrar(false));
        $d.on('cancel.confirmacao', (e) => { e.preventDefault(); encerrar(false); }); // tecla Esc
        // Clique no fundo escurecido fecha (o alvo é o próprio <dialog>).
        $d.on('click.confirmacao', (e) => { if (e.target === dialogo) encerrar(false); });

        dialogo.showModal();
        // Foco no "Cancelar": numa ação destrutiva, o Enter acidental não confirma.
        $d.find('[data-modal-cancelar]').trigger('focus');
    });
}

/* ================= Botões com carregamento ================= */

function carregando($botao, ligado) {
    $botao.each(function () {
        const $b = $(this);
        if (ligado) {
            if ($b.data('textoOriginal') === undefined) {
                $b.data('textoOriginal', $b.html());
            }
            const texto = $b.data('carregando') || 'Enviando…';
            $b.prop('disabled', true).attr('aria-busy', 'true').addClass('esta-carregando')
                .html('<span class="spinner-ecoa" aria-hidden="true"></span> ')
                .append(document.createTextNode(texto));
        } else if ($b.data('textoOriginal') !== undefined) {
            $b.prop('disabled', false).removeAttr('aria-busy').removeClass('esta-carregando')
                .html($b.data('textoOriginal'));
            $b.removeData('textoOriginal');
        }
    });
}

function botoesDoForm($form, submissor) {
    return submissor ? $(submissor) : $form.find('button[type=submit], button:not([type])').first();
}

/* ================= AJAX ================= */

function configurarAjax() {
    const token = $('meta[name="csrf-token"]').attr('content');
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
    });

    // Qualquer resposta JSON com "notificacao" vira toast, em qualquer tela.
    $(document).ajaxSuccess((_e, xhr) => {
        const n = xhr.responseJSON && xhr.responseJSON.notificacao;
        if (n) {
            notificar(n.tipo, n.mensagem);
        }
    });

    // Erros gerais de AJAX com mensagens compreensíveis (não o código HTTP).
    $(document).ajaxError((_e, xhr, opcoes) => {
        if (opcoes.ecoaTrataErros && xhr.status === 422) {
            return; // o formulário AJAX coloca os erros nos campos
        }
        const n = xhr.responseJSON && xhr.responseJSON.notificacao;
        const mensagens = {
            0: 'Sem conexão com o servidor. Verifique a internet e tente de novo.',
            403: 'Você não tem permissão para esta ação.',
            404: 'O registro não foi encontrado. Ele pode ter sido removido.',
            413: 'O arquivo é maior que o limite permitido.',
            419: 'Sua sessão expirou. Recarregue a página e tente de novo.',
            429: 'Muitas tentativas seguidas. Aguarde um minuto.',
        };
        notificar(n ? n.tipo : 'erro', n ? n.mensagem : (mensagens[xhr.status] || 'Não foi possível concluir a ação. Tente de novo.'));
    });
}

function enviarPorAjax($form, $botao) {
    limparErros($form);
    carregando($botao, true);

    $.ajax({
        url: $form.attr('action'),
        method: ($form.find('input[name=_method]').val() || $form.attr('method') || 'POST').toUpperCase(),
        data: new FormData($form[0]),
        processData: false,
        contentType: false,
        ecoaTrataErros: true,
    }).done((resposta) => {
        $form.trigger('ecoa:sucesso', [resposta]);
        if (resposta && resposta.redirecionar) {
            window.location.href = resposta.redirecionar;
            return;
        }
        $form[0].reset();
    }).fail((xhr) => {
        if (xhr.status === 422 && xhr.responseJSON) {
            avisarErrosDeValidacao($form, xhr.responseJSON.errors);
        }
    }).always(() => carregando($botao, false));
}

/* ================= Ligação com o HTML ================= */

$(function () {
    configurarAjax();

    // Flash do servidor e erros de validação que vieram com a página.
    const dados = JSON.parse($('#notificacoesIniciais').text() || '{}');
    (dados.notificacoes || []).forEach((n) => notificar(n.tipo, n.mensagem, n.titulo, { fixa: !!n.fixa }));
    if (dados.erros && Object.keys(dados.erros).length) {
        avisarErrosDeValidacao(null, dados.erros);
    }

    // Um único ponto de envio para todos os formulários: confirmação,
    // AJAX e estado de carregamento, nesta ordem.
    $(document).on('submit', 'form', function (evento) {
        const $form = $(this);
        const submissor = evento.originalEvent && evento.originalEvent.submitter;
        const $botao = botoesDoForm($form, submissor);

        if (evento.isDefaultPrevented() || $form.data('enviando')) {
            evento.preventDefault();
            return; // outro script cancelou, ou já está enviando (duplo clique)
        }

        if ($form.is('[data-confirmar]') && !$form.data('confirmado')) {
            evento.preventDefault();
            confirmar({
                titulo: $form.data('confirmar-titulo') || 'Confirmar ação',
                mensagem: $form.data('confirmar'),
                botao: $form.data('confirmar-botao') || 'Confirmar',
                tipo: $form.data('confirmar-tipo') || 'perigo',
            }).then((ok) => {
                if (ok) {
                    $form.data('confirmado', true);
                    // requestSubmit dispara o submit de novo (agora confirmado),
                    // mantendo validação HTML e o botão de origem.
                    $form[0].requestSubmit(submissor || undefined);
                }
            });
            return;
        }
        $form.removeData('confirmado');

        if ($form.is('[data-ajax]')) {
            evento.preventDefault();
            enviarPorAjax($form, $botao);
            return;
        }

        if (!$form.is('[data-sem-carregamento]')) {
            $form.data('enviando', true);
            // Espera o navegador registrar o envio antes de desabilitar o botão
            // (um botão desabilitado no mesmo instante deixaria de ser enviado).
            setTimeout(() => carregando($botao, true), 0);
        }
    });

    // Voltar pelo navegador (cache de página) não pode deixar botões travados.
    $(window).on('pageshow', (e) => {
        if (e.originalEvent.persisted) {
            $('form').removeData('enviando');
            carregando($('.esta-carregando'), false);
        }
    });
});

window.Ecoa = { notificar, confirmar, carregando, mostrarErros, limparErros };
