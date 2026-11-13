<?php

namespace App\Support;

use App\Enums\Perfil;
use App\Models\Crianca;
use App\Models\Exercicio;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Menu lateral montado NO SERVIDOR a partir das permissões do usuário.
 *
 * Cada item só entra na lista se a Policy/Gate correspondente permitir. Um
 * item que o usuário não pode usar nem chega ao HTML: não é escondido por CSS,
 * que qualquer pessoa reverteria pelo DevTools. E como o menu consulta as
 * mesmas regras que protegem as rotas, menu e permissão nunca divergem.
 *
 * Formato devolvido:
 * [ ['titulo' => 'Clínico', 'itens' => [ ['rotulo', 'url', 'icone', 'ativo'], ... ]], ... ]
 */
class MenuLateral
{
    /** @return array<int, array{titulo: ?string, itens: array<int, array{rotulo: string, url: string, icone: string, ativo: bool}>}> */
    public static function para(User $usuario): array
    {
        $perfil = $usuario->perfilEnum();
        $pode = fn (string $habilidade, mixed $alvo = null) => Gate::forUser($usuario)->allows($habilidade, $alvo);

        $secoes = [
            [
                'titulo' => null,
                'itens' => [
                    self::item('Painel', 'home', 'bi-grid-1x2', ['home']),
                ],
            ],
            [
                'titulo' => 'Acompanhamento',
                'itens' => array_filter([
                    $pode('viewAny', Crianca::class)
                        ? self::item(self::rotuloCriancas($perfil), 'criancas.index', 'bi-people', ['criancas.*', 'planos.*'])
                        : null,
                    $pode('viewAny', Exercicio::class)
                        ? self::item('Biblioteca de exercícios', 'exercicios.index', 'bi-collection-play', ['exercicios.*'])
                        : null,
                    $pode('ver-relatorios')
                        ? self::item('Relatórios', 'relatorios.index', 'bi-bar-chart-line', ['relatorios.*'])
                        : null,
                ]),
            ],
            [
                'titulo' => 'Administração',
                'itens' => array_filter([
                    $pode('viewAny', User::class)
                        ? self::item('Contas de usuário', 'usuarios.index', 'bi-people-fill', ['usuarios.*'])
                        : null,
                    $pode('gerenciar-acessos')
                        ? self::item('Acessos profissionais', 'convites.index', 'bi-person-plus', ['convites.*'])
                        : null,
                    $pode('ver-auditoria')
                        ? self::item('Auditoria e logs', 'auditoria.index', 'bi-shield-check', ['auditoria.*'])
                        : null,
                ]),
            ],
            [
                'titulo' => 'Minha conta',
                'itens' => [
                    self::item('Meu perfil', 'perfil.show', 'bi-person-circle', ['perfil.*']),
                    self::item('Meus dados (LGPD)', 'lgpd.meus-dados', 'bi-file-earmark-lock', ['lgpd.*']),
                    self::item('Segurança', 'security.index', 'bi-key', ['security.*']),
                ],
            ],
        ];

        // Seção sem nenhum item permitido não aparece (nem o título).
        return array_values(array_filter(
            array_map(fn ($s) => ['titulo' => $s['titulo'], 'itens' => array_values(array_filter($s['itens']))], $secoes),
            fn ($s) => $s['itens'] !== []
        ));
    }

    /** O mesmo módulo, com o nome que faz sentido para cada perfil. */
    private static function rotuloCriancas(?Perfil $perfil): string
    {
        return match ($perfil) {
            Perfil::Fonoaudiologo => 'Minhas crianças',
            Perfil::CoordenadorClinico => 'Pacientes',
            Perfil::ResponsavelLegal => 'Minhas crianças',
            default => 'Crianças',
        };
    }

    /** @return array{rotulo: string, url: string, icone: string, ativo: bool}|null */
    private static function item(string $rotulo, string $rota, string $icone, array $padroesAtivos): ?array
    {
        if (! Route::has($rota)) {
            return null;
        }

        return [
            'rotulo' => $rotulo,
            'url' => route($rota),
            'icone' => $icone,
            'ativo' => request()->routeIs(...$padroesAtivos),
        ];
    }
}
