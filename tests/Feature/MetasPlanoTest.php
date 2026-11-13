<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\Crianca;
use App\Models\Fonoaudiologo;
use App\Models\MetaPlano;
use App\Models\PlanoTerapeutico;
use App\Models\ResponsavelLegal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Metas com acompanhamento: cada linha do campo "Metas terapêuticas" vira
 * uma meta que o fonoaudiólogo responsável marca como atingida ou em
 * andamento, e que aparece na ficha da criança e no painel da família.
 */
class MetasPlanoTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private User $marina;     // fonoaudióloga responsável
    private User $paulo;      // fonoaudiólogo colaborador
    private User $coordenadora;
    private User $mae;
    private Crianca $lucas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->marina = $this->profissional(Perfil::Fonoaudiologo);
        $fonoMarina = Fonoaudiologo::create(['usuario_id' => $this->marina->id, 'registro_profissional' => 'CRFa 1']);
        $this->paulo = $this->profissional(Perfil::Fonoaudiologo);
        $fonoPaulo = Fonoaudiologo::create(['usuario_id' => $this->paulo->id, 'registro_profissional' => 'CRFa 2']);
        $this->coordenadora = $this->profissional(Perfil::CoordenadorClinico);
        $this->mae = $this->responsavel();

        $familia = ResponsavelLegal::create(['usuario_id' => $this->mae->id, 'nome' => 'Mãe', 'contato' => '1', 'email' => $this->mae->email]);
        $this->lucas = Crianca::create(['nome' => 'Lucas', 'data_nascimento' => '2021-01-01', 'responsavel_legal_id' => $familia->id]);
        $this->lucas->fonoaudiologos()->attach($fonoMarina->id, ['papel' => 'responsavel']);
        $this->lucas->fonoaudiologos()->attach($fonoPaulo->id, ['papel' => 'colaborador']);
    }

    private function criarPlano(string $metas): PlanoTerapeutico
    {
        $this->actingAs($this->marina)->post(route('planos.store', $this->lucas), [
            'tipo_dificuldade' => 'Troca fonológica', 'fonemas_alvo' => '/r/', 'metas' => $metas, 'status' => 'ativo',
        ])->assertSessionHasNoErrors();

        return PlanoTerapeutico::latest('id')->firstOrFail();
    }

    public function test_separa_uma_meta_por_linha_sem_marcadores_nem_linhas_vazias(): void
    {
        $texto = "- Produzir /r/ em palavras\n\n• Produzir /r/ em frases\r\n2) Usar /r/ na conversa\n   ";

        $this->assertSame(
            ['Produzir /r/ em palavras', 'Produzir /r/ em frases', 'Usar /r/ na conversa'],
            MetaPlano::separar($texto)
        );
        $this->assertCount(MetaPlano::MAXIMO, MetaPlano::separar(str_repeat("meta\n", 50)));
    }

    public function test_criar_o_plano_cria_as_metas_em_andamento_e_criptografadas(): void
    {
        $plano = $this->criarPlano("Produzir /r/ em palavras\nProduzir /r/ em frases");

        $metas = $plano->metasAcompanhadas;
        $this->assertSame(['Produzir /r/ em palavras', 'Produzir /r/ em frases'], $metas->pluck('descricao')->all());
        $this->assertTrue($metas->every(fn ($m) => ! $m->atingida()));

        $noBanco = DB::table('metas_plano')->pluck('descricao');
        $this->assertFalse($noBanco->contains('Produzir /r/ em palavras'), 'descrição criptografada no banco');
    }

    public function test_responsavel_pelo_caso_marca_e_desfaz_meta_com_auditoria(): void
    {
        $plano = $this->criarPlano("Produzir /r/ em palavras\nProduzir /r/ em frases");
        $meta = $plano->metasAcompanhadas->first();

        $this->actingAs($this->marina)
            ->from(route('criancas.show', $this->lucas))
            ->put(route('planos.metas.update', [$plano, $meta]), ['atingida' => 1, '_aba' => 'plano'])
            ->assertRedirect(route('criancas.show', $this->lucas).'#aba-plano');

        $this->assertSame(today()->toDateString(), $meta->fresh()->atingida_em->toDateString());
        $log = AuditoriaLog::where('evento', 'meta_atualizada')->sole();
        $this->assertSame(['plano_id' => $plano->id], $log->detalhes);
        $this->assertNull(AuditoriaLog::verificarIntegridade()['adulterado']);

        $this->actingAs($this->marina)->get(route('criancas.show', $this->lucas))->assertOk()
            ->assertSee('1 de 2')
            ->assertSee('Atingida em '.today()->format('d/m/Y'))
            ->assertSee('Marcar como atingida');

        $this->actingAs($this->marina)->put(route('planos.metas.update', [$plano, $meta]), ['atingida' => 0]);
        $this->assertNull($meta->fresh()->atingida_em);
    }

    public function test_editar_o_plano_mantem_o_andamento_das_metas_que_continuam(): void
    {
        $plano = $this->criarPlano("Produzir /r/ em palavras\nProduzir /r/ em frases");
        $palavras = $plano->metasAcompanhadas->first();
        $palavras->update(['atingida_em' => '2026-10-01']);

        $this->actingAs($this->marina)->put(route('planos.update', $plano), [
            'tipo_dificuldade' => 'Troca fonológica', 'fonemas_alvo' => '/r/', 'status' => 'ativo',
            // "frases" saiu, "conversa" entrou, "palavras" continua (agora em 2º lugar)
            'metas' => "Usar /r/ na conversa\nproduzir /r/ em PALAVRAS",
        ])->assertSessionHasNoErrors();

        $metas = $plano->fresh()->metasAcompanhadas;
        $this->assertSame(['Usar /r/ na conversa', 'produzir /r/ em PALAVRAS'], $metas->pluck('descricao')->all());
        $this->assertNull($metas[0]->atingida_em);
        $this->assertSame($palavras->id, $metas[1]->id, 'mesma meta, não recriada');
        $this->assertSame('2026-10-01', $metas[1]->atingida_em->toDateString());
    }

    public function test_so_o_responsavel_pelo_caso_marca_metas(): void
    {
        $plano = $this->criarPlano('Produzir /r/ em palavras');
        $meta = $plano->metasAcompanhadas->first();

        foreach ([$this->paulo, $this->coordenadora, $this->mae] as $usuario) {
            $this->actingAs($usuario)->put(route('planos.metas.update', [$plano, $meta]), ['atingida' => 1])->assertForbidden();
        }
        $this->assertNull($meta->fresh()->atingida_em);

        // Colaborador e família veem o andamento, sem o botão.
        $this->actingAs($this->paulo)->get(route('criancas.show', $this->lucas))->assertOk()
            ->assertSee('0 de 1')->assertDontSee('Marcar como atingida');
    }

    public function test_meta_de_outro_plano_na_url_da_404(): void
    {
        $plano = $this->criarPlano('Produzir /r/ em palavras');
        $outroPlano = PlanoTerapeutico::create([
            'crianca_id' => $this->lucas->id, 'fonoaudiologo_responsavel_id' => $plano->fonoaudiologo_responsavel_id,
            'tipo_dificuldade' => 'x', 'fonemas_alvo' => 'x', 'metas' => 'Outra', 'status' => 'concluido', 'data_criacao' => now()->toDateString(),
        ]);
        $outroPlano->sincronizarMetas();

        $this->actingAs($this->marina)
            ->put(route('planos.metas.update', [$plano, $outroPlano->metasAcompanhadas->first()]), ['atingida' => 1])
            ->assertNotFound();
    }

    public function test_familia_ve_o_progresso_das_metas_no_painel(): void
    {
        $plano = $this->criarPlano("Produzir /r/ em palavras\nProduzir /r/ em frases\nUsar /r/ na conversa");
        $plano->metasAcompanhadas->first()->update(['atingida_em' => today()]);

        $this->actingAs($this->mae)->get('/home')->assertOk()
            ->assertSee('Metas do tratamento:')
            ->assertSee('1 de 3')
            ->assertSee('Produzir /r/ em frases')
            ->assertDontSee('Marcar como atingida');
    }

    public function test_migracao_cria_as_metas_dos_planos_que_ja_existiam_sem_alterar_o_plano(): void
    {
        $antigo = PlanoTerapeutico::create([
            'crianca_id' => $this->lucas->id, 'fonoaudiologo_responsavel_id' => Fonoaudiologo::first()->id,
            'tipo_dificuldade' => 'x', 'fonemas_alvo' => 'x', 'status' => 'ativo', 'data_criacao' => now()->toDateString(),
            'metas' => "1. Primeira meta\n2. Segunda meta",
        ]);
        $textoCifradoAntes = DB::table('plano_terapeuticos')->where('id', $antigo->id)->value('metas');

        // Roda de novo a migration, como no deploy de um banco que já tinha planos.
        $migracao = require database_path('migrations/2026_11_14_000001_create_metas_plano_table.php');
        Schema::drop('metas_plano');
        $migracao->up();

        $this->assertSame(['Primeira meta', 'Segunda meta'], $antigo->metasAcompanhadas()->pluck('descricao')->all());
        $this->assertSame($textoCifradoAntes, DB::table('plano_terapeuticos')->where('id', $antigo->id)->value('metas'), 'plano intacto');
    }
}
