<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\Crianca;
use App\Models\Exercicio;
use App\Models\Fonoaudiologo;
use App\Models\PlanoExercicio;
use App\Models\PlanoTerapeutico;
use App\Models\RegistroEvolucao;
use App\Models\ResponsavelLegal;
use App\Models\User;
use App\Support\IndicadoresClinicos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Etapa 4: painel e telas próprias da coordenação, da administração e do
 * responsável legal — e o que cada um NÃO pode ver.
 */
class DemaisPerfisTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private User $marina;
    private User $coordenadora;
    private User $admin;
    private User $mae;
    private Crianca $lucas;
    private PlanoTerapeutico $plano;
    private Exercicio $exercicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->marina = $this->profissional(Perfil::Fonoaudiologo);
        $fono = Fonoaudiologo::create(['usuario_id' => $this->marina->id, 'registro_profissional' => 'CRFa 1', 'especialidade' => 'Linguagem']);
        $this->coordenadora = $this->profissional(Perfil::CoordenadorClinico);
        $this->admin = $this->profissional(Perfil::AdministradorTi);
        $this->mae = $this->responsavel();

        $resp = ResponsavelLegal::create(['usuario_id' => $this->mae->id, 'nome' => 'Mãe', 'contato' => '1', 'email' => $this->mae->email]);
        $this->lucas = Crianca::create(['nome' => 'Lucas Pereira', 'data_nascimento' => '2021-01-01', 'responsavel_legal_id' => $resp->id]);
        $this->lucas->fonoaudiologos()->attach($fono->id, ['papel' => 'responsavel']);

        $this->plano = PlanoTerapeutico::create([
            'crianca_id' => $this->lucas->id, 'fonoaudiologo_responsavel_id' => $fono->id,
            'tipo_dificuldade' => 'Troca fonológica', 'fonemas_alvo' => '/r/',
            'metas' => 'META-CLINICA-SIGILOSA', 'status' => 'ativo', 'data_criacao' => now()->subDays(20)->toDateString(),
        ]);
        $this->exercicio = Exercicio::create(['nome' => 'Motorzinho', 'fonema' => '/r/', 'dificuldade' => 'iniciante', 'instrucoes' => 'Vibre a língua.']);
        PlanoExercicio::create(['plano_id' => $this->plano->id, 'exercicio_id' => $this->exercicio->id, 'data_atribuicao' => now()->toDateString()]);
    }

    // ---------------- Coordenação ----------------

    public function test_painel_da_coordenacao_mostra_indicadores_e_nenhum_botao_de_escrita(): void
    {
        $this->registro(RegistroEvolucao::ORIGEM_SESSAO, 3);

        $this->actingAs($this->coordenadora)->get('/home')
            ->assertOk()
            ->assertSee('Visão geral da clínica')
            ->assertSee('cobertura de acompanhamento')
            ->assertSee('100%')                       // o Lucas teve registro recente
            ->assertDontSee('Cadastrar criança')
            ->assertDontSee('META-CLINICA-SIGILOSA');
    }

    public function test_relatorios_so_para_a_coordenacao_e_sem_texto_clinico(): void
    {
        $this->registro(RegistroEvolucao::ORIGEM_CASA, 2);

        $this->actingAs($this->coordenadora)->get('/relatorios?periodo=90')
            ->assertOk()
            ->assertSee('Evolução por criança')
            ->assertSee('Lucas Pereira')
            ->assertSee('Últimos 90 dias')
            ->assertDontSee('META-CLINICA-SIGILOSA');

        foreach ([$this->marina, $this->admin, $this->mae] as $outro) {
            $this->actingAs($outro)->get('/relatorios')->assertForbidden();
        }
    }

    public function test_periodo_invalido_no_relatorio_cai_em_30_dias(): void
    {
        $this->actingAs($this->coordenadora)->get('/relatorios?periodo=9999')->assertSee('Últimos 30 dias');
    }

    public function test_atividade_semanal_separa_sessao_e_casa(): void
    {
        $this->registro(RegistroEvolucao::ORIGEM_SESSAO, 0);
        $this->registro(RegistroEvolucao::ORIGEM_CASA, 0);

        $semanaAtual = collect(IndicadoresClinicos::atividadeSemanal($this->lucas, 8))->last();

        $this->assertSame(1, $semanaAtual['sessoes']);
        $this->assertSame(1, $semanaAtual['casa']);
    }

    // ---------------- Administração ----------------

    public function test_painel_do_administrador_nao_mostra_nada_clinico(): void
    {
        $this->actingAs($this->admin)->get('/home')
            ->assertOk()
            ->assertSee('Você não tem acesso a dados clínicos')
            ->assertSee('Profissionais sem 2FA')
            ->assertDontSee('Lucas Pereira')
            ->assertDontSee('Troca fonológica');
    }

    public function test_administrador_troca_perfil_profissional_exigindo_crfa_para_fonoaudiologo(): void
    {
        $outro = $this->profissional(Perfil::CoordenadorClinico);

        $this->actingAs($this->admin)->put(route('usuarios.perfil', $outro), ['perfil' => 'fonoaudiologo'])
            ->assertSessionHasErrors('registro_profissional');

        $this->actingAs($this->admin)->put(route('usuarios.perfil', $outro), ['perfil' => 'fonoaudiologo', 'registro_profissional' => 'CRFa 9'])
            ->assertSessionHasNoErrors();

        $this->assertSame('fonoaudiologo', $outro->fresh()->perfil);
        $this->assertSame('CRFa 9', $outro->fresh()->fonoaudiologo->registro_profissional);
        $this->assertTrue(AuditoriaLog::where('evento', 'usuario_perfil_alterado')->exists());
        $this->assertNull(AuditoriaLog::verificarIntegridade()['adulterado']);
    }

    public function test_responsavel_nao_vira_profissional_e_admin_nao_age_sobre_si(): void
    {
        $this->actingAs($this->admin)->put(route('usuarios.perfil', $this->mae), ['perfil' => 'administrador_ti'])->assertForbidden();
        $this->actingAs($this->admin)->put(route('usuarios.perfil', $this->admin), ['perfil' => 'coordenador_clinico'])->assertForbidden();
        $this->actingAs($this->admin)->delete(route('usuarios.desativar', $this->admin))->assertForbidden();

        $this->assertSame('responsavel_legal', $this->mae->fresh()->perfil);
    }

    public function test_desativar_encerra_sessoes_e_impede_login_e_reativar_devolve_o_acesso(): void
    {
        DB::table('sessions')->insert(['id' => 'sessao-da-marina', 'user_id' => $this->marina->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($this->admin)->delete(route('usuarios.desativar', $this->marina))->assertRedirect();

        $this->assertSoftDeleted($this->marina);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $this->marina->id)->count());

        auth()->logout();
        $this->post('/login', ['email' => $this->marina->email, 'password' => 'password'])->assertSessionHasErrors();
        $this->assertGuest();

        $this->actingAs($this->admin)->post(route('usuarios.reativar', $this->marina->id))->assertRedirect();
        $this->assertNotSoftDeleted($this->marina);
    }

    public function test_reiniciar_2fa_zera_o_segredo(): void
    {
        $this->actingAs($this->admin)->post(route('usuarios.2fa', $this->marina))->assertRedirect();

        $marina = $this->marina->fresh();
        $this->assertNull($marina->two_factor_secret);
        $this->assertNull($marina->two_factor_confirmed_at);
    }

    public function test_so_o_administrador_abre_contas_de_usuario(): void
    {
        $this->actingAs($this->admin)->get('/administracao/usuarios')->assertOk()->assertSee($this->marina->email);

        foreach ([$this->marina, $this->coordenadora, $this->mae] as $outro) {
            $this->actingAs($outro)->get('/administracao/usuarios')->assertForbidden();
        }
    }

    // ---------------- Responsável legal ----------------

    public function test_painel_da_familia_mostra_exercicios_e_registra_a_pratica_de_hoje(): void
    {
        $this->actingAs($this->mae)->get('/home')
            ->assertOk()
            ->assertSee('Motorzinho')
            ->assertSee('Salvar a prática de hoje')
            ->assertDontSee('Prática de hoje registrada');

        $this->actingAs($this->mae)->from('/home')->post(route('planos.evolucoes.store', $this->plano), [
            'data_registro' => now()->toDateString(),
            'exercicios' => [$this->exercicio->id => ['feito' => '1', 'correto' => '1']],
        ])->assertRedirect('/home');

        $this->assertSame(RegistroEvolucao::ORIGEM_CASA, RegistroEvolucao::firstOrFail()->origem);
        $this->actingAs($this->mae)->get('/home')->assertSee('Prática de hoje registrada')->assertSee('1');
    }

    public function test_familia_sem_crianca_ve_orientacao(): void
    {
        $this->actingAs($this->responsavel())->get('/home')->assertSee('Nenhuma criança ligada à sua conta ainda');
    }

    public function test_sem_consentimento_ativo_nenhum_painel_clinico_e_montado(): void
    {
        $this->marina->consentimentos()->update(['revogado_em' => now()]);

        $this->actingAs($this->marina)->get('/home')
            ->assertOk()
            ->assertDontSee('Lucas Pereira')
            ->assertDontSee('crianças atendidas');
    }

    public function test_ficha_tem_o_grafico_de_atividade(): void
    {
        $this->actingAs($this->mae)->get(route('criancas.show', $this->lucas))
            ->assertOk()->assertSee('Atividade nas últimas 8 semanas')->assertSee('Registros por período');
    }

    // ---------------- auxiliares ----------------

    private function registro(string $origem, int $diasAtras): void
    {
        RegistroEvolucao::create([
            'crianca_id' => $this->lucas->id, 'plano_id' => $this->plano->id,
            'relator_id' => $origem === RegistroEvolucao::ORIGEM_CASA ? $this->mae->id : $this->marina->id,
            'data_registro' => now()->subDays($diasAtras)->toDateString(), 'origem' => $origem, 'observacoes' => 'x',
        ]);
    }
}
