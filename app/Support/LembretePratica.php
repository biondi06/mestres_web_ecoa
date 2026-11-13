<?php

namespace App\Support;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\Crianca;
use App\Models\LembreteEnviado;
use App\Models\RegistroEvolucao;
use App\Models\ResponsavelLegal;
use App\Notifications\LembretePraticaNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Lembrete semanal por e-mail para a família que passou a semana sem
 * registrar prática em casa.
 *
 * Quem recebe (todas as condições):
 * - responsável legal com conta ATIVA (não desativada), perfil de
 *   responsável e consentimento LGPD vigente;
 * - que não desligou o lembrete em "Meu perfil";
 * - que ainda não recebeu o lembrete desta mesma semana;
 * - com ao menos uma criança que tem plano ATIVO, criado antes do início da
 *   semana avaliada (a família teve a semana inteira), com exercício
 *   atribuído (há o que praticar) e NENHUM registro "em casa" na semana.
 *
 * Um e-mail por responsável, mesmo com várias crianças.
 */
class LembretePratica
{
    /**
     * A semana avaliada: a semana completa (segunda a domingo) anterior à
     * data de referência, no fuso de exibição (as datas do diário são
     * digitadas pelo usuário no horário local).
     *
     * @return array{0: Carbon, 1: Carbon} início (segunda) e fim (domingo)
     */
    public static function semanaAnterior(?Carbon $referencia = null): array
    {
        $local = ($referencia ?? now())->copy()->timezone(config('ecoa.fuso_exibicao'));
        $inicio = Carbon::parse($local->toDateString())->startOfWeek()->subWeek();

        return [$inicio, $inicio->copy()->addDays(6)];
    }

    /**
     * @return Collection<int, array{responsavel: ResponsavelLegal, criancas: Collection<int, Crianca>}>
     */
    public static function destinatarios(Carbon $inicio, Carbon $fim): Collection
    {
        $inicioData = $inicio->toDateString();
        $depoisDoFim = $fim->copy()->addDay()->toDateString();

        return ResponsavelLegal::query()
            ->where('lembrete_semanal', true)
            // whereHas em User já ignora contas desativadas (SoftDeletes).
            ->whereHas('usuario', fn ($u) => $u
                ->where('perfil', Perfil::ResponsavelLegal->value)
                ->whereHas('consentimentos', fn ($c) => $c->whereNull('revogado_em')))
            ->whereDoesntHave('lembretesEnviados', fn ($l) => $l->whereDate('semana', $inicioData))
            ->with(['usuario', 'criancas' => fn ($c) => $c
                ->whereHas('planos', fn ($p) => $p
                    ->where('status', 'ativo')
                    ->where('data_criacao', '<', $inicioData)
                    ->whereHas('atribuicoes'))
                ->whereDoesntHave('evolucoes', fn ($e) => $e
                    ->where('origem', RegistroEvolucao::ORIGEM_CASA)
                    ->where('data_registro', '>=', $inicioData)
                    ->where('data_registro', '<', $depoisDoFim))
                ->orderBy('nome')])
            ->orderBy('id')
            ->get()
            ->filter(fn (ResponsavelLegal $r) => $r->criancas->isNotEmpty())
            ->map(fn (ResponsavelLegal $r) => ['responsavel' => $r, 'criancas' => $r->criancas])
            ->values();
    }

    /**
     * Envia os lembretes da semana anterior à referência.
     *
     * Uma falha de envio para uma família não interrompe as outras: vai para
     * o log e aquela família não é marcada como avisada (tenta de novo se o
     * comando rodar outra vez na mesma semana).
     *
     * @return array{enviados: int, falhas: int, semana: Carbon}
     */
    public static function enviar(?Carbon $referencia = null, bool $simular = false): array
    {
        [$inicio, $fim] = self::semanaAnterior($referencia);
        $enviados = 0;
        $falhas = 0;

        foreach (self::destinatarios($inicio, $fim) as ['responsavel' => $responsavel, 'criancas' => $criancas]) {
            if ($simular) {
                $enviados++;

                continue;
            }

            try {
                $responsavel->usuario->notify(new LembretePraticaNotification($criancas, $inicio, $fim));
            } catch (Throwable $erro) {
                report($erro);
                $falhas++;

                continue;
            }

            LembreteEnviado::create([
                'responsavel_legal_id' => $responsavel->id,
                'semana' => $inicio->toDateString(),
                'criancas' => $criancas->count(),
                'enviado_em' => now(),
            ]);
            $enviados++;
        }

        if (! $simular) {
            // Um registro por execução, com o total (uma chave só em "detalhes",
            // para não quebrar a cadeia de hash no MySQL).
            AuditoriaLog::registrar('lembretes_pratica_enviados', [
                'detalhes' => ['total' => $enviados],
            ]);
        }

        return ['enviados' => $enviados, 'falhas' => $falhas, 'semana' => $inicio];
    }
}
