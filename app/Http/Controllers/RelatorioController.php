<?php

namespace App\Http\Controllers;

use App\Models\AuditoriaLog;
use App\Models\Fonoaudiologo;
use App\Models\RegistroEvolucao;
use App\Support\IndicadoresClinicos;
use App\Support\RelatorioAnalitico;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Relatórios da coordenação clínica: somente leitura e só contagens (nenhum
 * texto clínico), com filtro de período e de fonoaudiólogo, analítico por
 * clique (drill-down) e exportação em CSV auditada.
 */
class RelatorioController extends Controller
{
    /** Períodos oferecidos, em dias. Valores fora da lista são ignorados. */
    private const PERIODOS = [30, 90, 180];

    public function index(Request $request): View
    {
        Gate::authorize('ver-relatorios');

        [$dias, $fonoId] = $this->filtros($request);

        return view('relatorio.index', [
            'dias' => $dias,
            'periodos' => self::PERIODOS,
            'fonoId' => $fonoId,
            'fonoaudiologos' => Fonoaudiologo::whereHas('usuario')->with('usuario')->get()->sortBy('usuario.name'),
            'totais' => IndicadoresClinicos::totais($dias),
            'porCrianca' => IndicadoresClinicos::evolucaoPorCrianca($dias, $fonoId),
            'carga' => IndicadoresClinicos::cargaPorFonoaudiologo($dias),
            // O gráfico respeita o filtro de fonoaudiólogo, para a barra bater com o analítico.
            'semanas' => IndicadoresClinicos::atividadeSemanal(null, 12, $fonoId ? RelatorioAnalitico::criancasDoFonoaudiologo($fonoId) : null),
        ]);
    }

    /**
     * Analítico de um recorte. Pedido via AJAX (painel lateral) devolve só o
     * conteúdo; aberto direto (link, nova aba, sem JavaScript) devolve a
     * página inteira — o mesmo endereço serve para os dois casos.
     */
    public function analitico(Request $request): View
    {
        Gate::authorize('ver-relatorios');

        $analitico = $this->recorte($request);

        return view($request->ajax() ? 'relatorio._analitico' : 'relatorio.analitico', ['a' => $analitico]);
    }

    /**
     * Exporta os registros do recorte em CSV (abre no Excel em português).
     *
     * A exportação tira dados pessoais do sistema, então fica na trilha de
     * auditoria (quem, quando e qual recorte), como a exportação da LGPD.
     */
    public function exportar(Request $request): StreamedResponse
    {
        Gate::authorize('ver-relatorios');

        $analitico = $this->recorte($request);

        AuditoriaLog::registrar('relatorio_exportado', [
            'user_id' => $request->user()->id,
            'email' => $request->user()->email,
            // Uma chave só: o MySQL reordena chaves de JSON e quebraria o hash.
            'detalhes' => ['recorte' => $analitico->identificador()],
        ]);

        $nome = 'ecoa-analitico-'.$analitico->tipo.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($analitico) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF"); // BOM: o Excel reconhece os acentos (UTF-8)
            fputcsv($saida, ['Data', 'Criança', 'Registrado por', 'Origem', 'Exercícios feitos', 'Feitos corretamente'], ';');

            foreach ($analitico->lista(null) as $registro) {
                fputcsv($saida, array_map([self::class, 'celulaSegura'], [
                    $registro->data_registro->format('d/m/Y'),
                    $registro->crianca?->nome ?? '—',
                    $registro->relator?->name ?? 'Conta removida',
                    $registro->origem === RegistroEvolucao::ORIGEM_CASA ? 'Em casa' : 'Sessão',
                    $registro->feitos,
                    $registro->corretos,
                ]), ';');
            }
            fclose($saida);
        }, $nome, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ------------------------------------------------------------------

    /** @return array{0: int, 1: int|null} período em dias e fonoaudiólogo filtrado */
    private function filtros(Request $request): array
    {
        $dias = in_array((int) $request->query('periodo'), self::PERIODOS, true) ? (int) $request->query('periodo') : 30;

        return [$dias, $request->integer('fonoaudiologo') ?: null];
    }

    private function recorte(Request $request): RelatorioAnalitico
    {
        [$dias, $fonoId] = $this->filtros($request);
        $tipo = (string) $request->query('tipo');

        abort_unless(in_array($tipo, RelatorioAnalitico::TIPOS, true), 404);

        return RelatorioAnalitico::montar($tipo, (string) $request->query('chave'), $dias, $fonoId) ?? abort(404);
    }

    /**
     * Proteção contra "injeção de fórmula" em CSV: um nome começando com
     * =, +, - ou @ viraria fórmula ao abrir no Excel. O apóstrofo na frente
     * faz o Excel tratar a célula como texto.
     */
    private static function celulaSegura(mixed $valor): string
    {
        $texto = (string) $valor;

        return preg_match('/^[=+\-@\t\r]/', $texto) ? "'".$texto : $texto;
    }
}
