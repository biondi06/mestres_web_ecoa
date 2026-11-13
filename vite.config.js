import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // Componente único de notificações (todos os layouts)
                'resources/js/notificacoes/notificacoes.js',
                // Layout base: dropdown da conta e menu lateral
                'resources/js/layout/app.js',
                // JS por módulo, espelhando controllers e views
                'resources/js/clinico/comum.js',
                'resources/js/registro-evolucao/formulario.js',
                'resources/js/exercicio/biblioteca.js',
                'resources/js/arquivo-video/upload.js',
                'resources/js/crianca/ficha.js',
                'resources/js/perfil/foto.js',
                'resources/js/seguranca/dois-fatores.js',
                'resources/js/relatorio/relatorio.js',
                'resources/js/usuario/contas.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
