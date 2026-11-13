<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Crianca;
use App\Models\Exercicio;
use App\Models\Fonoaudiologo;
use App\Models\PlanoExercicio;
use App\Models\PlanoTerapeutico;
use App\Models\ResponsavelLegal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Matriz de permissões da Etapa 2.
 *
 * Cenário (o mesmo do DadosDemonstracaoSeeder):
 * - Marina: responsável pelo caso do Lucas.  Paulo: colaborador no Lucas e responsável pelo Pedro.
 * - Joana: mãe do Lucas.  Ricardo: pai do Pedro.
 */
class PermissoesTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private User $marina;
    private User $paulo;
    private User $coordenadora;
    private User $admin;
    private User $joana;
    private User $ricardo;
    private Crianca $lucas;
    private Crianca $pedro;
    private PlanoTerapeutico $planoLucas;
    private PlanoTerapeutico $planoPedro;
    private Exercicio $exercicioDoLucas;
    private Exercicio $exercicioNaoAtribuido;

    protected function setUp(): void
    {
        parent::setUp();

        $this->marina = $this->profissional(Perfil::Fonoaudiologo);
        $this->paulo = $this->profissional(Perfil::Fonoaudiologo);
        $this->coordenadora = $this->profissional(Perfil::CoordenadorClinico);
        $this->admin = $this->profissional(Perfil::AdministradorTi);
        $this->joana = $this->responsavel();
        $this->ricardo = $this->responsavel();

        $fonoMarina = Fonoaudiologo::create(['usuario_id' => $this->marina->id, 'registro_profissional' => 'CRFa 1']);
        $fonoPaulo = Fonoaudiologo::create(['usuario_id' => $this->paulo->id, 'registro_profissional' => 'CRFa 2']);

        $respJoana = ResponsavelLegal::create(['usuario_id' => $this->joana->id, 'nome' => 'Joana', 'contato' => '1', 'email' => $this->joana->email]);
        $respRicardo = ResponsavelLegal::create(['usuario_id' => $this->ricardo->id, 'nome' => 'Ricardo', 'contato' => '2', 'email' => $this->ricardo->email]);

        $this->lucas = Crianca::create(['nome' => 'Lucas', 'data_nascimento' => '2021-01-01', 'responsavel_legal_id' => $respJoana->id]);
        $this->pedro = Crianca::create(['nome' => 'Pedro', 'data_nascimento' => '2022-01-01', 'responsavel_legal_id' => $respRicardo->id]);

        $this->lucas->fonoaudiologos()->attach([$fonoMarina->id => ['papel' => 'responsavel'], $fonoPaulo->id => ['papel' => 'colaborador']]);
        $this->pedro->fonoaudiologos()->attach([$fonoPaulo->id => ['papel' => 'responsavel']]);

        $this->planoLucas = $this->plano($this->lucas, $fonoMarina);
        $this->planoPedro = $this->plano($this->pedro, $fonoPaulo);

        $this->exercicioDoLucas = Exercicio::create(['nome' => 'Motorzinho', 'fonema' => '/r/', 'dificuldade' => 'iniciante', 'instrucoes' => 'x']);
        $this->exercicioNaoAtribuido = Exercicio::create(['nome' => 'Cobrinha', 'fonema' => '/s/', 'dificuldade' => 'iniciante', 'instrucoes' => 'x']);
        PlanoExercicio::create(['plano_id' => $this->planoLucas->id, 'exercicio_id' => $this->exercicioDoLucas->id, 'data_atribuicao' => now()->toDateString()]);
    }

    // ---------------- Visibilidade de crianças ----------------

    public function test_cada_perfil_ve_somente_as_criancas_permitidas(): void
    {
        $this->assertEqualsCanonicalizing(['Lucas'], $this->nomesVisiveis($this->marina));
        $this->assertEqualsCanonicalizing(['Lucas', 'Pedro'], $this->nomesVisiveis($this->paulo));
        $this->assertEqualsCanonicalizing(['Lucas', 'Pedro'], $this->nomesVisiveis($this->coordenadora));
        $this->assertEqualsCanonicalizing(['Lucas'], $this->nomesVisiveis($this->joana));
        $this->assertEqualsCanonicalizing(['Pedro'], $this->nomesVisiveis($this->ricardo));
        $this->assertSame([], $this->nomesVisiveis($this->admin));
    }

    public function test_fonoaudiologo_nao_abre_crianca_que_nao_atende(): void
    {
        $this->assertTrue($this->marina->can('view', $this->lucas));
        $this->assertFalse($this->marina->can('view', $this->pedro));
        $this->assertFalse($this->marina->can('view', $this->planoPedro));
    }

    public function test_responsavel_nao_ve_crianca_de_outra_familia(): void
    {
        $this->assertTrue($this->joana->can('view', $this->planoLucas));
        $this->assertFalse($this->joana->can('view', $this->pedro));
        $this->assertFalse($this->joana->can('view', $this->planoPedro));
    }

    // ---------------- LGPD: administrador de TI ----------------

    public function test_administrador_de_ti_nunca_acessa_dado_clinico(): void
    {
        $this->assertFalse($this->admin->can('acessar-dados-clinicos'));
        $this->assertFalse($this->admin->can('viewAny', Crianca::class));
        $this->assertFalse($this->admin->can('view', $this->lucas));
        $this->assertFalse($this->admin->can('view', $this->planoLucas));
        $this->assertFalse($this->admin->can('verComentarios', $this->planoLucas));
        $this->assertFalse($this->admin->can('viewAny', Exercicio::class));
    }

    public function test_somente_administrador_gerencia_contas_e_nao_a_propria(): void
    {
        $this->assertTrue($this->admin->can('viewAny', User::class));
        $this->assertTrue($this->admin->can('alterarPerfil', $this->marina));
        $this->assertFalse($this->admin->can('alterarPerfil', $this->admin));
        $this->assertFalse($this->coordenadora->can('viewAny', User::class));
        $this->assertFalse($this->marina->can('alterarPerfil', $this->paulo));
    }

    // ---------------- Fonoaudiólogo: responsável x colaborador ----------------

    public function test_somente_fonoaudiologo_responsavel_edita_o_plano(): void
    {
        $this->assertTrue($this->marina->can('update', $this->planoLucas));
        $this->assertTrue($this->marina->can('atribuirExercicio', $this->planoLucas));

        // Paulo colabora no caso do Lucas, mas não é o responsável pelo plano.
        $this->assertFalse($this->paulo->can('update', $this->planoLucas));
        $this->assertFalse($this->paulo->can('create', [PlanoTerapeutico::class, $this->lucas]));
        $this->assertTrue($this->paulo->can('create', [PlanoTerapeutico::class, $this->pedro]));
    }

    public function test_colaborador_comenta_e_registra_sessao_mas_estranho_nao(): void
    {
        $this->assertTrue($this->paulo->can('comentar', $this->planoLucas));
        $this->assertTrue($this->paulo->can('registrarSessao', $this->planoLucas));
        $this->assertFalse($this->marina->can('comentar', $this->planoPedro));
        $this->assertFalse($this->marina->can('registrarSessao', $this->planoPedro));
    }

    public function test_plano_encerrado_nao_recebe_novos_registros(): void
    {
        $this->planoLucas->update(['status' => 'concluido']);

        $this->assertFalse($this->marina->can('registrarSessao', $this->planoLucas));
        $this->assertFalse($this->joana->can('registrarPraticaEmCasa', $this->planoLucas));
    }

    // ---------------- Coordenador: somente leitura ----------------

    public function test_coordenador_le_tudo_mas_nao_altera_nada(): void
    {
        $this->assertTrue($this->coordenadora->can('view', $this->pedro));
        $this->assertTrue($this->coordenadora->can('view', $this->planoLucas));
        $this->assertTrue($this->coordenadora->can('verComentarios', $this->planoLucas));
        $this->assertTrue($this->coordenadora->can('viewAny', Exercicio::class));

        $this->assertFalse($this->coordenadora->can('create', Crianca::class));
        $this->assertFalse($this->coordenadora->can('update', $this->lucas));
        $this->assertFalse($this->coordenadora->can('update', $this->planoLucas));
        $this->assertFalse($this->coordenadora->can('comentar', $this->planoLucas));
        $this->assertFalse($this->coordenadora->can('registrarSessao', $this->planoLucas));
        $this->assertFalse($this->coordenadora->can('create', Exercicio::class));
    }

    // ---------------- Responsável legal ----------------

    public function test_responsavel_registra_pratica_so_da_propria_crianca(): void
    {
        $this->assertTrue($this->joana->can('registrarPraticaEmCasa', $this->planoLucas));
        $this->assertFalse($this->ricardo->can('registrarPraticaEmCasa', $this->planoLucas));
        $this->assertFalse($this->joana->can('registrarSessao', $this->planoLucas));
    }

    public function test_responsavel_nao_ve_comentarios_internos_dos_profissionais(): void
    {
        $this->assertFalse($this->joana->can('verComentarios', $this->planoLucas));
    }

    public function test_responsavel_ve_so_exercicios_atribuidos_a_crianca_dele(): void
    {
        $this->assertFalse($this->joana->can('viewAny', Exercicio::class));
        $this->assertTrue($this->joana->can('view', $this->exercicioDoLucas));
        $this->assertFalse($this->joana->can('view', $this->exercicioNaoAtribuido));
        $this->assertFalse($this->ricardo->can('view', $this->exercicioDoLucas));
    }

    public function test_exercicio_ja_atribuido_nao_pode_ser_apagado(): void
    {
        $this->assertFalse($this->marina->can('delete', $this->exercicioDoLucas));
        $this->assertTrue($this->marina->can('delete', $this->exercicioNaoAtribuido));
    }

    // ---------------- Middleware de perfil ----------------

    public function test_middleware_de_perfil_barra_quem_nao_esta_na_lista(): void
    {
        Route::middleware(['web', 'auth', 'perfil:fonoaudiologo,coordenador_clinico'])
            ->get('/_teste-perfil', fn () => 'ok');

        $this->actingAs($this->marina)->get('/_teste-perfil')->assertOk();
        $this->actingAs($this->coordenadora)->get('/_teste-perfil')->assertOk();
        $this->actingAs($this->joana)->get('/_teste-perfil')->assertForbidden();
        $this->actingAs($this->admin)->get('/_teste-perfil')->assertForbidden();
    }

    public function test_perfil_nao_e_preenchivel_por_atribuicao_em_massa(): void
    {
        $usuario = User::factory()->create();
        $usuario->fill(['perfil' => Perfil::AdministradorTi->value])->save();

        $this->assertNull($usuario->fresh()->perfil);
    }

    // ---------------- auxiliares ----------------

    private function plano(Crianca $crianca, Fonoaudiologo $fono): PlanoTerapeutico
    {
        return PlanoTerapeutico::create([
            'crianca_id' => $crianca->id,
            'fonoaudiologo_responsavel_id' => $fono->id,
            'tipo_dificuldade' => 'x', 'fonemas_alvo' => 'x', 'metas' => 'x',
            'status' => 'ativo', 'data_criacao' => now()->toDateString(),
        ]);
    }

    /** @return array<int, string> */
    private function nomesVisiveis(User $usuario): array
    {
        return Crianca::visiveisPara($usuario)->pluck('nome')->all();
    }
}
