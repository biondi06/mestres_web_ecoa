<?php

namespace App\Http\Controllers;

use App\Models\AuditoriaLog;
use App\Models\MetaPlano;
use App\Models\PlanoTerapeutico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Acompanhamento das metas do plano: o fonoaudiólogo responsável marca cada
 * meta como atingida (com a data de hoje) ou a devolve para "em andamento".
 */
class MetaPlanoController extends Controller
{
    public function update(Request $request, PlanoTerapeutico $plano, MetaPlano $meta): RedirectResponse
    {
        // A meta precisa ser DESTE plano: sem isso, o id de uma meta de outra
        // criança na URL alteraria um plano que a pessoa não pode editar.
        abort_unless($meta->plano_id === $plano->id, 404);
        Gate::authorize('acompanharMetas', $plano);

        $atingida = $request->validate(['atingida' => ['required', 'boolean']])['atingida'];

        $meta->update(['atingida_em' => $atingida ? ($meta->atingida_em ?? today()) : null]);

        AuditoriaLog::registrar('meta_atualizada', [
            'user_id' => $request->user()->id,
            // Uma chave só (o MySQL reordena chaves de JSON e quebraria o hash).
            'detalhes' => ['plano_id' => $plano->id],
        ]);

        return $this->voltarParaAba($request, $atingida ? 'Meta marcada como atingida.' : 'Meta de volta para "em andamento".');
    }
}
