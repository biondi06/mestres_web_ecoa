<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ponto único de acesso aos arquivos enviados pelos usuários (vídeos da
 * biblioteca e fotos de perfil).
 *
 * Por que existe: em desenvolvimento os arquivos ficam no disco local
 * (storage/app/private), mas na hospedagem em nuvem o disco do servidor é
 * descartado a cada deploy — os arquivos sumiriam. Lá eles vão para um
 * bucket compatível com S3. O disco é escolhido no ambiente
 * (ECOA_DISCO_ARQUIVOS, ver config/ecoa.php), sem mudar nenhum controller.
 *
 * Os arquivos são SEMPRE privados: quem decide se a pessoa pode ver é a
 * Policy, chamada pelo controller ANTES de responder().
 */
class ArquivosPrivados
{
    public static function disco(): Filesystem
    {
        return Storage::disk(self::nomeDoDisco());
    }

    public static function nomeDoDisco(): string
    {
        return config('ecoa.disco_arquivos', 'local');
    }

    /** Guarda o upload com nome aleatório (o nome original nunca vai para o disco). */
    public static function guardar(UploadedFile $arquivo, string $pasta): string
    {
        return $arquivo->store($pasta, self::nomeDoDisco());
    }

    public static function apagar(?string $caminho): void
    {
        if ($caminho) {
            self::disco()->delete($caminho);
        }
    }

    /**
     * Entrega o arquivo a quem JÁ foi autorizado.
     *
     * - Disco local: resposta direta com suporte a "Range" (o player de vídeo
     *   consegue avançar e voltar).
     * - Bucket: redireciona para um link assinado que expira em poucos
     *   minutos. O arquivo continua privado (sem o link assinado o bucket
     *   recusa), o "Range" é tratado pelo próprio bucket e o vídeo não passa
     *   pela memória do servidor da aplicação.
     *
     * @param  array<string, string>  $cabecalhos
     */
    public static function responder(string $caminho, array $cabecalhos = []): Response
    {
        $disco = self::disco();
        abort_unless($disco->exists($caminho), 404);

        if (config('filesystems.disks.'.self::nomeDoDisco().'.driver') === 'local') {
            return response()->file($disco->path($caminho), $cabecalhos + ['X-Content-Type-Options' => 'nosniff']);
        }

        return redirect()->away($disco->temporaryUrl($caminho, now()->addMinutes(5)));
    }
}
