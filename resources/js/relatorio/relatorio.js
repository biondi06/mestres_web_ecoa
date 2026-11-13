/*
 * Relatórios da coordenação.
 *
 * - Filtros aplicados ao trocar a opção; botão Imprimir.
 * - Analítico (drill-down): links com [data-analitico] abrem o recorte num
 *   painel lateral, buscando só o conteúdo via AJAX. O mesmo endereço, aberto
 *   direto, devolve a página inteira — então Ctrl/Cmd+clique ou o botão do
 *   meio abrem em nova aba normalmente, e sem JavaScript tudo continua
 *   funcionando.
 * - Dentro do painel dá para descer mais um nível (semana -> criança ->
 *   fonoaudiólogo...) e voltar pelo botão de seta, como num sistema de BI.
 * - O recorte aberto vai para o endereço (#analitico=...): recarregar a
 *   página ou mandar o link reabre o mesmo analítico.
 */
import $ from 'jquery';

const PREFIXO_HASH = '#analitico=';

$(function () {
    $('#filtrosRelatorio select').on('change', function () {
        $(this).closest('form').trigger('submit');
    });

    $(document).on('click', '[data-imprimir]', () => window.print());

    const $gaveta = $('#gavetaAnalitico');
    if (!$gaveta.length) {
        return;
    }

    const $fundo = $('[data-gaveta-fundo]');
    const $corpo = $gaveta.find('[data-gaveta-corpo]');
    const $voltar = $gaveta.find('[data-gaveta-voltar]');
    const pilha = [];          // recortes abertos, para o botão "voltar"
    let origemDoFoco = null;   // elemento clicado; recebe o foco ao fechar
    let pedido = null;         // requisição em andamento (cancelada se outra começar)

    function abrir(url, { empilhar = true } = {}) {
        if (pedido) {
            pedido.abort();
        }
        if (empilhar) {
            pilha.push(url);
        }
        $voltar.prop('hidden', pilha.length < 2);

        if ($gaveta.prop('hidden')) {
            $gaveta.prop('hidden', false);
            $fundo.prop('hidden', false);
            $('body').addClass('com-gaveta');
            requestAnimationFrame(() => $gaveta.addClass('aberta'));
        }

        $corpo.attr('aria-busy', 'true').html(esqueleto());
        $gaveta.trigger('focus');

        pedido = $.ajax({ url, headers: { 'X-Requested-With': 'XMLHttpRequest' }, dataType: 'html' })
            .done((html) => {
                $corpo.html(html).scrollTop(0);
                const $conteudo = $corpo.find('[data-analitico-conteudo]');
                $gaveta.attr('aria-label', 'Analítico: ' + ($conteudo.data('titulo') || ''));
                $gaveta.find('[data-gaveta-csv]').attr('href', $conteudo.data('csv'));
                $gaveta.find('[data-gaveta-pagina]').attr('href', $conteudo.data('pagina'));
                history.replaceState(null, '', location.pathname + location.search + PREFIXO_HASH + encodeURIComponent(url));
                $corpo.find('h2').first().attr('tabindex', '-1').trigger('focus');
            })
            .fail((xhr, status) => {
                if (status === 'abort') {
                    return;
                }
                fechar();
                window.Ecoa?.notificar('erro', xhr.status === 404
                    ? 'Esse recorte não existe mais. Atualize a página.'
                    : 'Não foi possível carregar o analítico. Tente de novo.');
            })
            .always(() => {
                $corpo.attr('aria-busy', 'false');
                pedido = null;
            });
    }

    function fechar() {
        if (pedido) {
            pedido.abort();
        }
        $gaveta.removeClass('aberta');
        $('body').removeClass('com-gaveta');
        // Espera a animação de saída antes de esconder de vez.
        setTimeout(() => {
            $gaveta.prop('hidden', true);
            $fundo.prop('hidden', true);
            $corpo.empty();
        }, 200);
        pilha.length = 0;
        history.replaceState(null, '', location.pathname + location.search);
        if (origemDoFoco && document.body.contains(origemDoFoco)) {
            origemDoFoco.focus();
        }
        origemDoFoco = null;
    }

    // Esqueleto enquanto carrega (o painel abre na hora; os dados chegam depois).
    function esqueleto() {
        return '<div class="analitico-carregando" role="status"><span class="visualmente-oculto">Carregando analítico…</span>'
            + '<span class="esq esq-titulo"></span><span class="esq esq-linha"></span>'
            + '<span class="esq-grade">' + '<span class="esq esq-bloco"></span>'.repeat(6) + '</span>'
            + '<span class="esq esq-grafico"></span></div>';
    }

    // Clique em qualquer link de analítico (na página ou dentro do painel).
    $(document).on('click', 'a[data-analitico]', function (e) {
        // Nova aba / nova janela: deixa o navegador agir (abre a página inteira).
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1) {
            return;
        }
        e.preventDefault();
        if ($gaveta.prop('hidden')) {
            origemDoFoco = this;
        }
        abrir(this.href);
    });

    // Linha de tabela inteira clicável (atalho do mouse); pelo teclado o
    // caminho é o link da última coluna. Links da linha mantêm seu destino.
    $(document).on('click', 'tr[data-linha-analitico]', function (e) {
        if ($(e.target).closest('a, button').length) {
            return;
        }
        $(this).find('a[data-analitico]').first().trigger('click');
    });

    $voltar.on('click', () => {
        pilha.pop();
        abrir(pilha[pilha.length - 1], { empilhar: false });
    });

    $gaveta.find('[data-gaveta-fechar]').on('click', fechar);
    $fundo.on('click', fechar);

    // Esc fecha; Tab fica preso dentro do painel enquanto ele está aberto.
    $(document).on('keydown', (e) => {
        if ($gaveta.prop('hidden')) {
            return;
        }
        if (e.key === 'Escape') {
            fechar();
            return;
        }
        if (e.key === 'Tab') {
            const focaveis = $gaveta.find('a[href], button:not([hidden]), [tabindex="0"]').filter(':visible').get();
            if (!focaveis.length) {
                return;
            }
            const primeiro = focaveis[0];
            const ultimo = focaveis[focaveis.length - 1];
            if (e.shiftKey && (document.activeElement === primeiro || document.activeElement === $gaveta[0])) {
                e.preventDefault();
                ultimo.focus();
            } else if (!e.shiftKey && document.activeElement === ultimo) {
                e.preventDefault();
                primeiro.focus();
            }
        }
    });

    // Link com #analitico=... (recarregar a página ou link compartilhado).
    if (location.hash.startsWith(PREFIXO_HASH)) {
        const alvo = decodeURIComponent(location.hash.slice(PREFIXO_HASH.length));
        // Só abre endereços deste mesmo site (o hash vem da barra de endereço).
        const url = new URL(alvo, location.origin);
        if (url.origin === location.origin && url.pathname.startsWith('/relatorios/analitico')) {
            abrir(url.href);
        }
    }
});
