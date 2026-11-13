/*
 * Biblioteca de exercícios: ao trocar o fonema ou a dificuldade, o filtro é
 * aplicado na hora (sem precisar clicar em "Filtrar").
 */
import $ from 'jquery';

$(function () {
    $('#filtrosBiblioteca select').on('change', function () {
        $(this).closest('form').trigger('submit');
    });
});
