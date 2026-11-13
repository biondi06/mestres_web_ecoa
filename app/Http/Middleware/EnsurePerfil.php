<?php

namespace App\Http\Middleware;

use App\Enums\Perfil;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Filtro de rota por perfil. Uso: ->middleware('perfil:fonoaudiologo,coordenador_clinico')
 *
 * É a primeira barreira, a mais grossa: decide se o perfil pode sequer abrir
 * aquela área. A regra fina (qual criança, qual plano) fica nas Policies.
 * Barrar aqui evita carregar dado clínico para quem nunca poderia vê-lo.
 */
class EnsurePerfil
{
    public function handle(Request $request, Closure $next, string ...$perfisPermitidos): Response
    {
        $perfil = $request->user()?->perfilEnum();

        $permitido = $perfil !== null && in_array($perfil->value, $perfisPermitidos, true);

        abort_unless($permitido, 403, 'Seu perfil não tem acesso a esta área.');

        return $next($request);
    }

    /** Monta o parâmetro do middleware a partir dos enums, sem digitar textos à mão. */
    public static function para(Perfil ...$perfis): string
    {
        return 'perfil:'.implode(',', array_map(fn (Perfil $p) => $p->value, $perfis));
    }
}
