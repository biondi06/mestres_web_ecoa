/*
 * Abas da ficha da criança (padrão WAI-ARIA "Tabs").
 *
 * - A aba aberta fica no endereço (#aba-evolucao): recarregar a página,
 *   voltar pelo navegador ou abrir um link leva direto à mesma aba.
 * - Teclado: setas esquerda/direita trocam de aba; Home/End vão às pontas.
 * - Links com data-ir-para-aba (ex.: "Registrar sessão") abrem a aba e podem
 *   levar o foco a um campo (data-focar).
 * - Sem JavaScript, todas as seções aparecem empilhadas (nada fica escondido).
 */
import $ from 'jquery';

$(function () {
    const $abas = $('.abas');
    if (!$abas.length) {
        return;
    }

    const $botoes = $abas.find('[role=tab]');
    const nomes = $botoes.map((_, b) => $(b).data('aba')).get();
    $abas.addClass('abas-ativas'); // só agora o CSS esconde os painéis inativos

    function abrir(nome, { focarAba = false, atualizarEndereco = true } = {}) {
        if (!nomes.includes(nome)) {
            nome = nomes[0];
        }
        $botoes.each(function () {
            const ativo = $(this).data('aba') === nome;
            $(this).attr({ 'aria-selected': ativo, tabindex: ativo ? 0 : -1 });
            $('#' + $(this).attr('aria-controls')).prop('hidden', !ativo);
        });
        if (focarAba) {
            $botoes.filter(`[data-aba="${nome}"]`).trigger('focus');
        }
        if (atualizarEndereco) {
            // replaceState: trocar de aba não enche o histórico do "Voltar".
            history.replaceState(null, '', '#aba-' + nome);
        }
    }

    function abaDoEndereco() {
        const m = location.hash.match(/^#aba-([a-z]+)/);
        return m ? m[1] : null;
    }

    // Aba inicial: o endereço (#aba-...) vence; senão, a que o servidor indicou
    // (ex.: voltou com erro de validação de um formulário daquela aba).
    abrir(abaDoEndereco() || $abas.data('aba-inicial'), { atualizarEndereco: false });

    $botoes.on('click', function () {
        abrir($(this).data('aba'));
    });

    $botoes.on('keydown', function (e) {
        const i = nomes.indexOf($(this).data('aba'));
        const destino = {
            ArrowRight: nomes[(i + 1) % nomes.length],
            ArrowLeft: nomes[(i - 1 + nomes.length) % nomes.length],
            Home: nomes[0],
            End: nomes[nomes.length - 1],
        }[e.key];
        if (destino) {
            e.preventDefault();
            abrir(destino, { focarAba: true });
        }
    });

    $(document).on('click', '[data-ir-para-aba]', function (e) {
        e.preventDefault();
        abrir($(this).data('ir-para-aba'));
        const alvo = $(this).data('focar');
        $abas[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
        if (alvo) {
            setTimeout(() => $(alvo).trigger('focus'), 250);
        }
    });

    $(window).on('hashchange', () => {
        const nome = abaDoEndereco();
        if (nome) {
            abrir(nome, { atualizarEndereco: false });
        }
    });
});
