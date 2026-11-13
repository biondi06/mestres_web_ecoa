<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Abas da ficha da criança (resources/views/crianca/show.blade.php). */
    protected const ABAS_DA_FICHA = ['visao', 'plano', 'exercicios', 'evolucao'];

    /**
     * Volta para a página de onde a ação partiu, na mesma aba.
     *
     * O formulário envia "_aba" (campo oculto). Só valores conhecidos são
     * aceitos, e o destino é sempre a página anterior DESTE sistema
     * (url()->previous() vem da sessão), então não há redirecionamento aberto
     * para sites externos. Sem aba, volta para a página anterior como antes
     * (ex.: a página do plano continua funcionando sozinha).
     */
    protected function voltarParaAba(Request $request, string $mensagem): RedirectResponse
    {
        $aba = $request->input('_aba');
        $destino = strtok(url()->previous(), '#');

        if (in_array($aba, self::ABAS_DA_FICHA, true)) {
            $destino .= '#aba-'.$aba;
        }

        return redirect()->to($destino)->with('status', $mensagem);
    }
}
