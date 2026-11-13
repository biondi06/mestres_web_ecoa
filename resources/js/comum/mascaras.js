/*
 * Máscaras de entrada, sem biblioteca extra (só jQuery).
 *
 *   <input data-mascara="telefone">   (11) 90000-0000 ou (11) 3000-0000
 *
 * O CRFa fica sem máscara de propósito: o formato varia entre os conselhos
 * regionais e uma máscara cortaria sufixos válidos.
 *
 * A máscara só ajuda a digitar: o servidor continua validando o valor
 * (a máscara roda no navegador e pode ser contornada). Colar um número com
 * ou sem formatação funciona; o cursor vai para o fim do texto.
 */
import $ from 'jquery';

export function formatarTelefone(valor) {
    let d = String(valor).replace(/\D/g, '');
    // "+55 11 9..." colado: tira o código do país.
    if (d.length > 11 && d.startsWith('55')) d = d.slice(2);
    d = d.slice(0, 11);
    if (d.length === 0) return '';
    if (d.length <= 2) return `(${d}`;
    const ddd = d.slice(0, 2);
    const resto = d.slice(2);
    // Celular (9 dígitos) usa 5+4; fixo (8 dígitos) usa 4+4.
    const corte = resto.length > 8 ? 5 : 4;
    if (resto.length <= corte) return `(${ddd}) ${resto}`;
    return `(${ddd}) ${resto.slice(0, corte)}-${resto.slice(corte)}`;
}

const FORMATOS = { telefone: formatarTelefone };

function aplicar(campo) {
    const formatar = FORMATOS[$(campo).data('mascara')];
    if (formatar && campo.value) campo.value = formatar(campo.value);
}

$(function () {
    // Formata enquanto digita ou cola. Apagando, deixa a pessoa apagar
    // livremente (inclusive os separadores) e formata ao sair do campo.
    // Valores já salvos não são reformatados ao abrir a tela.
    $(document).on('input', '[data-mascara]', function (e) {
        const tipo = (e.originalEvent && e.originalEvent.inputType) || '';
        if (!tipo.startsWith('delete')) aplicar(this);
    });
    $(document).on('blur', '[data-mascara]', function () { aplicar(this); });
});
