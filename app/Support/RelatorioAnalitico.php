<?php

namespace App\Support;

use App\Enums\Perfil;
use App\Models\Crianca;
use App\Models\Fonoaudiologo;
use App\Models\RegistroEvolucao;
use App\Models\RegistroExercicioRealizado;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Analítico dos relatórios da coordenação ("drill-down"): ao clicar numa
 * barra do gráfico, num indicador ou numa linha de tabela, a coordenação vê
 * o RECORTE detalhado daquele ponto — quais crianças, quais profissionais,
 * quais exercícios, em que dias da semana e a lista de registros.
 *
 * Recortes disponíveis (tipo => chave):
 *  - semana        => data de qualquer dia da semana (Y-m-d)
 *  - crianca       => id da criança
 *  - fonoaudiologo => id do fonoaudiólogo (as crianças vinculadas a ele)
 *  - origem        => "sessao" ou "casa"
 *
 * Mesma regra dos relatórios: só contagens, datas e nomes. Metas e
 * observações (criptografadas) NUNCA são lidas aqui, nem na exportação.
 */
class RelatorioAnalitico
{
    public const TIPOS = ['semana', 'crianca', 'fonoaudiologo', 'origem'];

    /** Quantos registros a lista mostra na tela (a exportação traz todos). */
    public const LIMITE_LISTA = 50;

    // Nomes em português fixos aqui: o idioma da aplicação (APP_LOCALE) não
    // é alterado só por causa dos relatórios.
    private const DIAS = [1 => 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
    private const MESES = [1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

    /**
     * @param  Collection<int, int>|null  $criancaIds  null = clínica toda
     */
    private function __construct(
        public readonly string $tipo,
        public readonly string $chave,
        public readonly int $dias,
        public readonly ?int $fonoFiltro,
        public readonly Carbon $inicio,
        public readonly Carbon $fim,
        public readonly string $titulo,
        public readonly string $descricao,
        public readonly string $icone,
        private readonly ?Collection $criancaIds,
        private readonly ?string $origem = null,
    ) {}

    /**
     * Monta o recorte pedido. Devolve null se o tipo ou a chave não existem
     * (o controller responde 404 em vez de mostrar um analítico vazio enganoso).
     */
    public static function montar(string $tipo, string $chave, int $dias, ?int $fonoFiltro): ?self
    {
        $inicioPeriodo = now()->subDays($dias)->startOfDay();
        $agora = now()->endOfDay();
        $doFiltro = $fonoFiltro ? self::criancasDoFonoaudiologo($fonoFiltro) : null;
        $sufixoFiltro = $fonoFiltro ? ' · '.Fonoaudiologo::with('usuario')->find($fonoFiltro)?->usuario?->name : '';

        switch ($tipo) {
            case 'semana':
                try {
                    $dia = Carbon::createFromFormat('!Y-m-d', $chave);
                } catch (\Throwable) {
                    return null;
                }
                $inicio = $dia->copy()->startOfWeek();
                $fim = $dia->copy()->endOfWeek();

                return new self($tipo, $inicio->toDateString(), $dias, $fonoFiltro, $inicio, $fim,
                    'Semana de '.$inicio->format('d/m').' a '.$fim->format('d/m/Y'),
                    'Atividade da clínica nessa semana'.$sufixoFiltro, 'bi-calendar-week', $doFiltro);

            case 'crianca':
                $crianca = ctype_digit($chave) ? Crianca::with('fonoaudiologos.usuario')->find((int) $chave) : null;
                if (! $crianca) {
                    return null;
                }
                $responsavel = $crianca->fonoaudiologos->firstWhere('pivot.papel', 'responsavel')?->usuario?->name;

                return new self($tipo, $chave, $dias, $fonoFiltro, $inicioPeriodo, $agora,
                    $crianca->nome,
                    $crianca->idade().' anos · '.($responsavel ? 'acompanhada por '.$responsavel : 'sem fonoaudiólogo responsável').' · últimos '.$dias.' dias',
                    'bi-person', collect([$crianca->id]));

            case 'fonoaudiologo':
                $fono = ctype_digit($chave) ? Fonoaudiologo::with('usuario')->find((int) $chave) : null;
                if (! $fono || ! $fono->usuario) {
                    return null;
                }

                return new self($tipo, $chave, $dias, $fonoFiltro, $inicioPeriodo, $agora,
                    $fono->usuario->name,
                    'Fonoaudiólogo'.($fono->especialidade ? ' · '.$fono->especialidade : '').' · crianças vinculadas · últimos '.$dias.' dias',
                    'bi-person-badge', self::criancasDoFonoaudiologo($fono->id));

            case 'origem':
                if (! in_array($chave, [RegistroEvolucao::ORIGEM_SESSAO, RegistroEvolucao::ORIGEM_CASA], true)) {
                    return null;
                }
                $sessao = $chave === RegistroEvolucao::ORIGEM_SESSAO;

                return new self($tipo, $chave, $dias, $fonoFiltro, $inicioPeriodo, $agora,
                    $sessao ? 'Sessões com o fonoaudiólogo' : 'Práticas em casa',
                    'Últimos '.$dias.' dias'.$sufixoFiltro,
                    $sessao ? 'bi-person-video3' : 'bi-house-heart', $doFiltro, $chave);
        }

        return null;
    }

    /** Endereço de um recorte, mantendo os filtros da tela de relatórios. */
    public static function url(string $tipo, string|int $chave, int $dias, ?int $fonoFiltro, string $rota = 'relatorios.analitico'): string
    {
        return route($rota, array_filter([
            'tipo' => $tipo, 'chave' => (string) $chave, 'periodo' => $dias, 'fonoaudiologo' => $fonoFiltro,
        ]));
    }

    public function urlDe(string $tipo, string|int $chave): string
    {
        return self::url($tipo, $chave, $this->dias, $this->fonoFiltro);
    }

    public function urlExportacao(): string
    {
        return self::url($this->tipo, $this->chave, $this->dias, $this->fonoFiltro, 'relatorios.analitico.exportar');
    }

    /** Texto curto do recorte para a trilha de auditoria (uma chave só, ver AuditoriaLog). */
    public function identificador(): string
    {
        return $this->tipo.':'.$this->chave.':'.$this->dias.'d'.($this->fonoFiltro ? ':fono'.$this->fonoFiltro : '');
    }

    // ------------------------------------------------------------------
    // Dados
    // ------------------------------------------------------------------

    /** Consulta base: os registros do diário que pertencem ao recorte. */
    public function registros(): Builder
    {
        return RegistroEvolucao::query()
            // "< dia seguinte" em vez de BETWEEN: inclui o último dia mesmo quando o
            // banco guarda a data com hora (00:00:00), como o SQLite dos testes.
            ->where('data_registro', '>=', $this->inicio->toDateString())
            ->where('data_registro', '<', $this->fim->copy()->addDay()->toDateString())
            ->when($this->criancaIds !== null, fn ($q) => $q->whereIn('crianca_id', $this->criancaIds))
            ->when($this->origem, fn ($q) => $q->where('origem', $this->origem));
    }

    /** @return array{registros: int, sessoes: int, casa: int, criancas: int, feitos: int, acerto: int|null} */
    public function indicadores(): array
    {
        $porOrigem = $this->registros()->selectRaw('origem, count(*) as total')->groupBy('origem')->pluck('total', 'origem');
        $exercicios = RegistroExercicioRealizado::whereIn('registro_evolucao_id', $this->registros()->select('id'))
            ->selectRaw('count(*) as feitos, sum(case when realizado_corretamente then 1 else 0 end) as corretos')
            ->first();
        $feitos = (int) ($exercicios->feitos ?? 0);

        return [
            'registros' => (int) $porOrigem->sum(),
            'sessoes' => (int) ($porOrigem[RegistroEvolucao::ORIGEM_SESSAO] ?? 0),
            'casa' => (int) ($porOrigem[RegistroEvolucao::ORIGEM_CASA] ?? 0),
            'criancas' => $this->registros()->distinct()->count('crianca_id'),
            'feitos' => $feitos,
            'acerto' => $feitos > 0 ? (int) round(100 * $exercicios->corretos / $feitos) : null,
        ];
    }

    /**
     * Série para o gráfico do analítico: por DIA no recorte de semana, por
     * SEMANA até 90 dias e por MÊS em 180 dias (barras demais ficariam
     * ilegíveis). Cada barra semanal leva ao analítico daquela semana.
     *
     * @return array<int, array{rotulo: string, titulo: string, sessoes: int, casa: int, link: string|null}>
     */
    public function serie(): array
    {
        $registros = $this->registros()->get(['data_registro', 'origem']);
        [$passo, $formato] = match (true) {
            $this->tipo === 'semana' => ['day', 'D'],
            $this->dias <= 90 => ['week', 'W'],
            default => ['month', 'M'],
        };

        $cursor = match ($passo) {
            'day' => $this->inicio->copy()->startOfDay(),
            'week' => $this->inicio->copy()->startOfWeek(),
            'month' => $this->inicio->copy()->startOfMonth(),
        };

        $linhas = [];
        while ($cursor->lte($this->fim)) {
            $fimBalde = match ($passo) {
                'day' => $cursor->copy()->endOfDay(),
                'week' => $cursor->copy()->endOfWeek(),
                'month' => $cursor->copy()->endOfMonth(),
            };
            $doBalde = $registros->filter(fn ($r) => $r->data_registro->between($cursor, $fimBalde));
            $linhas[] = [
                'rotulo' => match ($formato) {
                    'D' => self::DIAS[$cursor->dayOfWeekIso].' '.$cursor->format('d'),
                    'W' => $cursor->format('d/m'),
                    'M' => mb_substr(self::MESES[$cursor->month], 0, 3).'/'.$cursor->format('y'),
                },
                'titulo' => match ($formato) {
                    'D' => self::DIAS[$cursor->dayOfWeekIso].', '.$cursor->format('d/m'),
                    'W' => 'Semana de '.$cursor->format('d/m'),
                    'M' => self::MESES[$cursor->month].' de '.$cursor->year,
                },
                'sessoes' => $doBalde->where('origem', RegistroEvolucao::ORIGEM_SESSAO)->count(),
                'casa' => $doBalde->where('origem', RegistroEvolucao::ORIGEM_CASA)->count(),
                'link' => $passo === 'week' ? $this->urlDe('semana', $cursor->toDateString()) : null,
            ];
            $cursor = $fimBalde->copy()->addSecond()->startOfDay();
        }

        return $linhas;
    }

    /**
     * Uma linha por criança do recorte, da mais ativa para a menos ativa.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function porCrianca(): Collection
    {
        $linhas = $this->registros()
            ->selectRaw('crianca_id, count(*) as registros, max(data_registro) as ultimo')
            ->selectRaw("sum(case when origem = ? then 1 else 0 end) as sessoes", [RegistroEvolucao::ORIGEM_SESSAO])
            ->selectRaw("sum(case when origem = ? then 1 else 0 end) as casa", [RegistroEvolucao::ORIGEM_CASA])
            ->groupBy('crianca_id')->get()->keyBy('crianca_id');

        $exercicios = $this->exerciciosPorCrianca();
        $criancas = Crianca::whereIn('id', $linhas->keys())->get(['id', 'nome'])->keyBy('id');

        return $linhas->map(fn ($l) => [
            'crianca' => $criancas[$l->crianca_id] ?? null,
            'registros' => (int) $l->registros,
            'sessoes' => (int) $l->sessoes,
            'casa' => (int) $l->casa,
            'feitos' => (int) ($exercicios[$l->crianca_id]->feitos ?? 0),
            'acerto' => $this->percentual($exercicios[$l->crianca_id] ?? null),
            'ultimo' => Carbon::parse($l->ultimo),
        ])->filter(fn ($l) => $l['crianca'])->sortByDesc('registros')->values();
    }

    /**
     * Quem registrou: fonoaudiólogos (sessões) e famílias (práticas em casa).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function porRelator(): Collection
    {
        $linhas = $this->registros()
            ->selectRaw('relator_id, count(*) as registros')
            ->selectRaw("sum(case when origem = ? then 1 else 0 end) as sessoes", [RegistroEvolucao::ORIGEM_SESSAO])
            ->groupBy('relator_id')->get();
        $usuarios = User::withTrashed()->whereIn('id', $linhas->pluck('relator_id'))->get(['id', 'name', 'perfil'])->keyBy('id');
        $fonos = Fonoaudiologo::whereIn('usuario_id', $linhas->pluck('relator_id'))->pluck('id', 'usuario_id');

        return $linhas->map(function ($l) use ($usuarios, $fonos) {
            $usuario = $usuarios[$l->relator_id] ?? null;

            return [
                'nome' => $usuario?->name ?? 'Conta removida',
                'perfil' => $usuario?->perfilEnum()?->rotulo() ?? '—',
                'registros' => (int) $l->registros,
                'sessoes' => (int) $l->sessoes,
                'casa' => (int) $l->registros - (int) $l->sessoes,
                // Fonoaudiólogo tem analítico próprio; família não.
                'fonoaudiologoId' => $usuario?->perfil === Perfil::Fonoaudiologo->value ? ($fonos[$l->relator_id] ?? null) : null,
            ];
        })->sortByDesc('registros')->values();
    }

    /**
     * Exercícios praticados no recorte e quantos % foram feitos corretamente.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function porExercicio(): Collection
    {
        return RegistroExercicioRealizado::query()
            ->join('exercicios', 'exercicios.id', '=', 'registro_exercicio_realizados.exercicio_id')
            ->whereIn('registro_evolucao_id', $this->registros()->select('id'))
            ->groupBy('exercicios.id', 'exercicios.nome', 'exercicios.fonema')
            ->selectRaw('exercicios.nome, exercicios.fonema, count(*) as feitos, sum(case when realizado_corretamente then 1 else 0 end) as corretos')
            ->orderByDesc('feitos')->orderBy('exercicios.nome')
            ->get()
            ->map(fn ($l) => [
                'nome' => $l->nome,
                'fonema' => $l->fonema,
                'feitos' => (int) $l->feitos,
                'corretos' => (int) $l->corretos,
                'acerto' => $this->percentual($l),
            ]);
    }

    /**
     * Registros por dia da semana (segunda a domingo): mostra em que dias a
     * prática acontece — útil para orientar as famílias.
     *
     * @return array<int, array{dia: string, sessoes: int, casa: int}>
     */
    public function porDiaDaSemana(): array
    {
        $registros = $this->registros()->get(['data_registro', 'origem']);
        return collect(range(1, 7))->map(function (int $iso) use ($registros) {
            $doDia = $registros->filter(fn ($r) => $r->data_registro->dayOfWeekIso === $iso);

            return [
                'dia' => self::DIAS[$iso],
                'sessoes' => $doDia->where('origem', RegistroEvolucao::ORIGEM_SESSAO)->count(),
                'casa' => $doDia->where('origem', RegistroEvolucao::ORIGEM_CASA)->count(),
            ];
        })->all();
    }

    /** Registros mais recentes do recorte (sem observações: só números). */
    public function lista(?int $limite = self::LIMITE_LISTA): Collection
    {
        return $this->registros()
            ->with(['crianca:id,nome', 'relator:id,name'])
            ->withCount([
                'exerciciosRealizados as feitos',
                'exerciciosRealizados as corretos' => fn ($q) => $q->where('realizado_corretamente', true),
            ])
            ->orderByDesc('data_registro')->orderByDesc('id')
            ->when($limite, fn ($q) => $q->limit($limite))
            ->get(['id', 'crianca_id', 'relator_id', 'data_registro', 'origem']);
    }

    // ------------------------------------------------------------------

    /** @return Collection<int, int> */
    public static function criancasDoFonoaudiologo(int $fonoaudiologoId): Collection
    {
        return DB::table('crianca_fonoaudiologo')->where('fonoaudiologo_id', $fonoaudiologoId)->pluck('crianca_id');
    }

    /**
     * Exercícios feitos e corretos por criança, numa consulta só.
     * A coluna fica fixa no código: nada variável é colado dentro do SQL
     * (antes ela vinha por parâmetro, o que a análise do Bearer, com razão,
     * aponta como padrão de risco de injeção de SQL).
     */
    private function exerciciosPorCrianca(): Collection
    {
        return RegistroExercicioRealizado::query()
            ->join('registro_evolucaos', 'registro_evolucaos.id', '=', 'registro_exercicio_realizados.registro_evolucao_id')
            ->whereIn('registro_evolucao_id', $this->registros()->select('id'))
            ->groupBy('registro_evolucaos.crianca_id')
            ->selectRaw('registro_evolucaos.crianca_id as chave, count(*) as feitos, sum(case when realizado_corretamente then 1 else 0 end) as corretos')
            ->get()->keyBy('chave');
    }

    private function percentual(?object $linha): ?int
    {
        return $linha && $linha->feitos > 0 ? (int) round(100 * $linha->corretos / $linha->feitos) : null;
    }
}
