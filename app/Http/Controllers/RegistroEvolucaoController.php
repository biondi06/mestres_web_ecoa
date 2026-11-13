<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\PlanoTerapeutico;
use App\Models\RegistroEvolucao;
use App\Models\RegistroExercicioRealizado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Diário de evolução da fala.
 *
 * A ORIGEM não vem do formulário: é definida pelo perfil de quem registra.
 * Fonoaudiólogo registra "sessão"; responsável legal registra "casa". Assim
 * ninguém consegue marcar uma prática em casa como se fosse sessão clínica.
 */
class RegistroEvolucaoController extends Controller
{
    public function store(Request $request, PlanoTerapeutico $plano): RedirectResponse
    {
        $usuario = $request->user();

        if ($usuario->temPerfil(Perfil::Fonoaudiologo)) {
            Gate::authorize('registrarSessao', $plano);
            $origem = RegistroEvolucao::ORIGEM_SESSAO;
        } else {
            Gate::authorize('registrarPraticaEmCasa', $plano);
            $origem = RegistroEvolucao::ORIGEM_CASA;
        }

        $dados = $request->validate([
            'data_registro' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$plano->data_criacao->toDateString()],
            'observacoes' => ['nullable', 'string', 'max:2000'],
            'exercicios' => ['nullable', 'array'],
            'exercicios.*.feito' => ['nullable', 'boolean'],
            'exercicios.*.correto' => ['nullable', 'boolean'],
        ], [
            'data_registro.required' => 'Informe a data.',
            'data_registro.before_or_equal' => 'A data não pode estar no futuro.',
            'data_registro.after_or_equal' => 'A data não pode ser anterior à criação do plano.',
        ]);

        // Só contam exercícios que de fato pertencem a este plano (a chave do
        // array é o id do exercício; ids de fora do plano são descartados).
        $doPlano = $plano->atribuicoes()->pluck('exercicio_id')->all();
        $feitos = collect($dados['exercicios'] ?? [])
            ->filter(fn ($item, $exercicioId) => ! empty($item['feito']) && in_array((int) $exercicioId, $doPlano, true));

        if ($feitos->isEmpty() && blank($dados['observacoes'] ?? null)) {
            throw ValidationException::withMessages([
                'observacoes' => 'Marque ao menos um exercício feito ou escreva uma observação.',
            ]);
        }

        DB::transaction(function () use ($plano, $usuario, $origem, $dados, $feitos) {
            $registro = RegistroEvolucao::create([
                'crianca_id' => $plano->crianca_id,
                'plano_id' => $plano->id,
                'relator_id' => $usuario->id,
                'data_registro' => $dados['data_registro'],
                'origem' => $origem,
                'observacoes' => $dados['observacoes'] ?? null,
            ]);

            foreach ($feitos as $exercicioId => $item) {
                RegistroExercicioRealizado::create([
                    'registro_evolucao_id' => $registro->id,
                    'exercicio_id' => (int) $exercicioId,
                    'realizado_corretamente' => ! empty($item['correto']),
                ]);
            }

            AuditoriaLog::registrar('evolucao_registrada', [
                'user_id' => $usuario->id,
                'detalhes' => ['origem' => $origem],
            ]);
        });

        return $this->voltarParaAba($request, $origem === RegistroEvolucao::ORIGEM_SESSAO
            ? 'Sessão registrada no diário de evolução.'
            : 'Prática em casa registrada. Obrigado!');
    }
}
