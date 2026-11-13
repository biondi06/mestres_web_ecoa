<?php

namespace App\Support;

use App\Models\Crianca;
use App\Models\Fonoaudiologo;
use App\Models\PlanoTerapeutico;
use App\Models\RegistroEvolucao;
use App\Models\RegistroExercicioRealizado;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Indicadores da clínica, usados pelo painel e pelos relatórios da
 * coordenação e pelo gráfico de atividade da ficha da criança.
 *
 * Só CONTAGENS e datas: nenhum indicador lê o texto clínico criptografado
 * (metas, observações). Assim os relatórios mostram o andamento do cuidado
 * sem espalhar dado sensível de saúde por mais telas (minimização, LGPD).
 */
class IndicadoresClinicos
{
    /** Uma criança está "acompanhada" se teve registro no diário nesse prazo. */
    public const DIAS_ACOMPANHAMENTO = 14;

    /**
     * Há quantos dias o caso está sem notícia no diário de evolução.
     *
     * A referência é o último registro OU a criação do plano ativo, o que for
     * mais recente. Assim um plano criado ontem não aparece como "sem
     * acompanhamento" só porque ainda não teve tempo de ter registro, e um
     * plano novo de uma criança antiga não herda o atraso do plano anterior.
     */
    public static function diasSemRegistro(?Carbon $ultimoRegistro, Carbon $inicioDoPlanoAtivo): int
    {
        $referencia = $ultimoRegistro !== null && $ultimoRegistro->gt($inicioDoPlanoAtivo)
            ? $ultimoRegistro
            : $inicioDoPlanoAtivo;

        // Dias de calendário (a hora do registro não importa) e nunca negativo.
        return max(0, (int) $referencia->copy()->startOfDay()->diffInDays(today(), false));
    }

    /** "Mais de 14 dias": no 14º dia ainda está em dia; no 15º, alerta. */
    public static function semAcompanhamento(int $diasSemRegistro): bool
    {
        return $diasSemRegistro > self::DIAS_ACOMPANHAMENTO;
    }

    /**
     * Crianças com plano ativo e sem registro há mais de 14 dias, da que está
     * há mais tempo para a mais recente. Cada criança ganha o atributo
     * "dias_sem_registro". Espera as crianças com os planos ATIVOS carregados
     * e o withMax('evolucoes', 'data_registro').
     *
     * @param  Collection<int, Crianca>  $criancas
     * @return Collection<int, Crianca>
     */
    public static function criancasSemAcompanhamento(Collection $criancas): Collection
    {
        return $criancas
            ->filter(fn (Crianca $c) => $c->planos->isNotEmpty())
            ->each(function (Crianca $c) {
                $c->dias_sem_registro = self::diasSemRegistro(
                    $c->evolucoes_max_data_registro ? Carbon::parse($c->evolucoes_max_data_registro) : null,
                    $c->planos->sortByDesc('data_criacao')->first()->data_criacao,
                );
            })
            ->filter(fn (Crianca $c) => self::semAcompanhamento($c->dias_sem_registro))
            ->sortByDesc('dias_sem_registro')
            ->values();
    }

    /** @return array<string, int|float|null> */
    public static function totais(int $dias = 30): array
    {
        $desde = now()->subDays($dias)->toDateString();
        $comPlanoAtivo = Crianca::whereHas('planos', fn ($q) => $q->where('status', 'ativo'))->pluck('id');
        $acompanhadas = RegistroEvolucao::whereIn('crianca_id', $comPlanoAtivo)
            ->where('data_registro', '>=', now()->subDays(self::DIAS_ACOMPANHAMENTO)->toDateString())
            ->distinct()->count('crianca_id');

        return [
            'pacientes' => Crianca::count(),
            'planosAtivos' => PlanoTerapeutico::where('status', 'ativo')->count(),
            'sessoes' => RegistroEvolucao::where('origem', RegistroEvolucao::ORIGEM_SESSAO)->where('data_registro', '>=', $desde)->count(),
            'praticasCasa' => RegistroEvolucao::where('origem', RegistroEvolucao::ORIGEM_CASA)->where('data_registro', '>=', $desde)->count(),
            // Cobertura: das crianças com plano ativo, quantas % tiveram registro recente.
            'cobertura' => $comPlanoAtivo->isEmpty() ? null : (int) round(100 * $acompanhadas / $comPlanoAtivo->count()),
        ];
    }

    /**
     * Uma linha por criança: quem conduz, plano ativo e números do período.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function evolucaoPorCrianca(int $dias = 30, ?int $fonoaudiologoId = null): Collection
    {
        $desde = now()->subDays($dias)->toDateString();

        $criancas = Crianca::query()
            ->with(['fonoaudiologos.usuario', 'planos' => fn ($q) => $q->where('status', 'ativo')])
            ->withMax('evolucoes', 'data_registro')
            ->withCount([
                'evolucoes as sessoes' => fn ($q) => $q->where('origem', RegistroEvolucao::ORIGEM_SESSAO)->where('data_registro', '>=', $desde),
                'evolucoes as praticas_casa' => fn ($q) => $q->where('origem', RegistroEvolucao::ORIGEM_CASA)->where('data_registro', '>=', $desde),
            ])
            ->when($fonoaudiologoId, fn ($q) => $q->whereHas('fonoaudiologos', fn ($f) => $f->where('fonoaudiologos.id', $fonoaudiologoId)))
            ->orderBy('nome')
            ->get();

        // Exercícios feitos e % feitos corretamente no período, por criança (uma consulta só).
        $exercicios = RegistroExercicioRealizado::query()
            ->join('registro_evolucaos', 'registro_evolucaos.id', '=', 'registro_exercicio_realizados.registro_evolucao_id')
            ->where('registro_evolucaos.data_registro', '>=', $desde)
            ->groupBy('registro_evolucaos.crianca_id')
            ->selectRaw('registro_evolucaos.crianca_id, count(*) as feitos, sum(case when realizado_corretamente then 1 else 0 end) as corretos')
            ->get()->keyBy('crianca_id');

        return $criancas->map(function (Crianca $c) use ($exercicios) {
            $ex = $exercicios->get($c->id);
            $responsavel = $c->fonoaudiologos->firstWhere('pivot.papel', 'responsavel');

            return [
                'crianca' => $c,
                'fonoaudiologo' => $responsavel?->usuario?->name,
                'plano' => $c->planos->first(),
                'sessoes' => $c->sessoes,
                'praticasCasa' => $c->praticas_casa,
                'exerciciosFeitos' => (int) ($ex->feitos ?? 0),
                'acerto' => $ex && $ex->feitos > 0 ? (int) round(100 * $ex->corretos / $ex->feitos) : null,
                'ultimoRegistro' => $c->evolucoes_max_data_registro ? Carbon::parse($c->evolucoes_max_data_registro) : null,
            ];
        });
    }

    /**
     * Carga e atividade de cada fonoaudiólogo.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function cargaPorFonoaudiologo(int $dias = 30): Collection
    {
        $desde = now()->subDays($dias)->toDateString();

        return Fonoaudiologo::query()
            ->whereHas('usuario') // contas desativadas saem do relatório
            ->with('usuario')
            ->withCount([
                'criancas',
                'criancas as casos_responsavel' => fn ($q) => $q->where('crianca_fonoaudiologo.papel', 'responsavel'),
                'planosResponsavel as planos_ativos' => fn ($q) => $q->where('status', 'ativo'),
            ])
            ->get()
            ->map(fn (Fonoaudiologo $f) => [
                'fonoaudiologo' => $f,
                'criancas' => $f->criancas_count,
                'casosResponsavel' => $f->casos_responsavel,
                'planosAtivos' => $f->planos_ativos,
                'sessoes' => RegistroEvolucao::where('relator_id', $f->usuario_id)
                    ->where('origem', RegistroEvolucao::ORIGEM_SESSAO)
                    ->where('data_registro', '>=', $desde)->count(),
            ])
            ->sortByDesc('criancas')->values();
    }

    /**
     * Registros por semana (sessão x casa) nas últimas N semanas, para o
     * gráfico de barras. Sem criança, soma a clínica toda (ou só as crianças
     * de $criancaIds, quando o relatório está filtrado por fonoaudiólogo).
     *
     * @param  \Illuminate\Support\Collection<int, int>|null  $criancaIds
     * @return array<int, array{inicio: Carbon, sessoes: int, casa: int}>
     */
    public static function atividadeSemanal(?Crianca $crianca = null, int $semanas = 8, ?Collection $criancaIds = null): array
    {
        $inicio = now()->startOfWeek()->subWeeks($semanas - 1);

        $registros = RegistroEvolucao::query()
            ->when($crianca, fn ($q) => $q->where('crianca_id', $crianca->id))
            ->when($criancaIds !== null, fn ($q) => $q->whereIn('crianca_id', $criancaIds))
            ->where('data_registro', '>=', $inicio->toDateString())
            ->get(['data_registro', 'origem']);

        $linhas = [];
        for ($i = 0; $i < $semanas; $i++) {
            $semana = $inicio->copy()->addWeeks($i);
            $daSemana = $registros->filter(fn ($r) => $r->data_registro->between($semana, $semana->copy()->endOfWeek()));
            $linhas[] = [
                'inicio' => $semana,
                'sessoes' => $daSemana->where('origem', RegistroEvolucao::ORIGEM_SESSAO)->count(),
                'casa' => $daSemana->where('origem', RegistroEvolucao::ORIGEM_CASA)->count(),
            ];
        }

        return $linhas;
    }
}
