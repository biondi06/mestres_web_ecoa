<?php

namespace App\Http\Controllers;

use App\Models\Fonoaudiologo;
use App\Support\IndicadoresClinicos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Relatórios da coordenação clínica: somente leitura e só contagens (nenhum
 * texto clínico), com filtro de período e de fonoaudiólogo.
 */
class RelatorioController extends Controller
{
    /** Períodos oferecidos, em dias. Valores fora da lista são ignorados. */
    private const PERIODOS = [30, 90, 180];

    public function index(Request $request): View
    {
        Gate::authorize('ver-relatorios');

        $dias = in_array((int) $request->query('periodo'), self::PERIODOS, true) ? (int) $request->query('periodo') : 30;
        $fonoId = $request->integer('fonoaudiologo') ?: null;

        return view('relatorio.index', [
            'dias' => $dias,
            'periodos' => self::PERIODOS,
            'fonoId' => $fonoId,
            'fonoaudiologos' => Fonoaudiologo::whereHas('usuario')->with('usuario')->get()->sortBy('usuario.name'),
            'totais' => IndicadoresClinicos::totais($dias),
            'porCrianca' => IndicadoresClinicos::evolucaoPorCrianca($dias, $fonoId),
            'carga' => IndicadoresClinicos::cargaPorFonoaudiologo($dias),
            'semanas' => IndicadoresClinicos::atividadeSemanal(null, 12),
        ]);
    }
}
