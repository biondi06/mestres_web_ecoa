<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Exercicio;
use App\Models\Fonoaudiologo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Vídeos e fotos funcionam tanto no disco local (desenvolvimento) quanto num
 * bucket (nuvem), escolhido só pela configuração ECOA_DISCO_ARQUIVOS.
 */
class ArquivosPrivadosTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private function enviarVideo(): array
    {
        $fono = $this->profissional(Perfil::Fonoaudiologo);
        Fonoaudiologo::create(['usuario_id' => $fono->id, 'registro_profissional' => 'CRFa 1']);
        $exercicio = Exercicio::create(['nome' => 'Motorzinho', 'fonema' => '/r/', 'dificuldade' => 'iniciante', 'instrucoes' => 'x']);

        $this->actingAs($fono)->post(route('videos.store', $exercicio), [
            'titulo' => 'Demonstração',
            'arquivo' => UploadedFile::fake()->create('demo.mp4', 100, 'video/mp4'),
        ])->assertSessionHasNoErrors();

        return [$fono, $exercicio->videos()->firstOrFail()];
    }

    public function test_no_disco_local_o_video_e_entregue_direto(): void
    {
        Storage::fake('local');

        [$fono, $video] = $this->enviarVideo();

        Storage::disk('local')->assertExists($video->arquivo_url);
        $this->actingAs($fono)->get(route('videos.show', $video))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_no_bucket_o_video_vai_para_link_assinado_e_temporario(): void
    {
        config(['ecoa.disco_arquivos' => 's3']);
        Storage::fake('s3');
        Storage::disk('s3')->buildTemporaryUrlsUsing(
            fn (string $caminho, $expira) => 'https://bucket.exemplo/'.$caminho.'?expira='.$expira->timestamp
        );

        [$fono, $video] = $this->enviarVideo();

        Storage::disk('s3')->assertExists($video->arquivo_url);
        $destino = $this->actingAs($fono)->get(route('videos.show', $video))->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://bucket.exemplo/videos/exercicios/', $destino);
        // O link vale só alguns minutos.
        $this->assertLessThanOrEqual(now()->addMinutes(5)->timestamp, (int) str($destino)->after('expira=')->toString());
    }

    public function test_no_bucket_a_policy_continua_valendo_antes_do_link(): void
    {
        config(['ecoa.disco_arquivos' => 's3']);
        Storage::fake('s3');
        Storage::disk('s3')->buildTemporaryUrlsUsing(fn (string $caminho) => 'https://bucket.exemplo/'.$caminho);

        [, $video] = $this->enviarVideo();

        // Administrador de TI não vê conteúdo clínico: nem chega a receber o link.
        $this->actingAs($this->profissional(Perfil::AdministradorTi))->get(route('videos.show', $video))->assertForbidden();
    }

    public function test_caminho_adulterado_no_banco_nao_e_entregue_nem_apagado(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('segredo.txt', 'nao pode sair');

        [$fono, $video] = $this->enviarVideo();
        // Simula alguém alterando o caminho direto no banco (path traversal).
        $video->forceFill(['arquivo_url' => 'videos/exercicios/../../segredo.txt'])->save();

        $this->actingAs($fono)->get(route('videos.show', $video))->assertNotFound();
        $this->actingAs($fono)->delete(route('videos.destroy', $video));

        Storage::disk('local')->assertExists('segredo.txt');
        $this->assertNull(\App\Support\ArquivosPrivados::caminhoValido('../.env'));
        $this->assertSame('fotos-perfil/Ab12.png', \App\Support\ArquivosPrivados::caminhoValido('fotos-perfil/Ab12.png'));
    }
}
