<?php

namespace App\Http\Controllers;

use App\Models\ArquivoVideo;
use App\Models\Exercicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Support\ArquivosPrivados;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vídeos de demonstração dos exercícios.
 *
 * Os arquivos ficam no disco PRIVADO (storage/app/private), fora da pasta
 * pública. O navegador só recebe o vídeo pela rota videos.show, que confere a
 * permissão de ver o exercício antes. Assim um responsável legal não consegue
 * assistir vídeos de exercícios que não foram atribuídos à criança dele.
 */
class ArquivoVideoController extends Controller
{
    public function store(Request $request, Exercicio $exercicio): RedirectResponse
    {
        Gate::authorize('update', $exercicio);

        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:120'],
            // Tipo conferido pelo conteúdo do arquivo (MIME), não só pela extensão.
            'arquivo' => ['required', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:51200'],
        ], [
            'titulo.required' => 'Dê um título ao vídeo.',
            'arquivo.required' => 'Escolha o arquivo de vídeo.',
            'arquivo.mimetypes' => 'Envie um vídeo MP4, WebM ou MOV.',
            'arquivo.max' => 'O vídeo pode ter no máximo 50 MB.',
            'arquivo.uploaded' => 'O envio falhou. O arquivo pode ser maior que o limite do servidor.',
        ]);

        // Nome gerado pelo Laravel (aleatório): o nome original não é usado no disco.
        $caminho = ArquivosPrivados::guardar($request->file('arquivo'), 'videos/exercicios');

        $exercicio->videos()->create([
            'titulo' => $dados['titulo'],
            'arquivo_url' => $caminho,
            'data_upload' => now()->toDateString(),
        ]);

        return redirect()->route('exercicios.show', $exercicio)->with('status', 'Vídeo anexado ao exercício.');
    }

    /** Entrega o vídeo (com "Range": dá para avançar e voltar no player). */
    public function show(ArquivoVideo $video): Response
    {
        abort_if($video->exercicio === null, 404);
        Gate::authorize('view', $video->exercicio);

        return ArquivosPrivados::responder($video->arquivo_url, ['Cache-Control' => 'private, max-age=3600']);
    }

    public function destroy(ArquivoVideo $video): RedirectResponse
    {
        abort_if($video->exercicio === null, 404);
        Gate::authorize('update', $video->exercicio);

        ArquivosPrivados::apagar($video->arquivo_url);
        $exercicio = $video->exercicio;
        $video->delete();

        return redirect()->route('exercicios.show', $exercicio)->with('status', 'Vídeo removido.');
    }
}
