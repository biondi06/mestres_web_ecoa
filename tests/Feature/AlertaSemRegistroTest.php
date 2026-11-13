<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Crianca;
use App\Models\Fonoaudiologo;
use App\Models\PlanoTerapeutico;
use App\Models\RegistroEvolucao;
use App\Models\ResponsavelLegal;
use App\Models\User;
use App\Support\IndicadoresClinicos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Alerta para o fonoaudiólogo: criança com plano ativo há mais de 14 dias
 * sem registro no diário (contando do último registro ou, se for mais novo,
 * do início do plano).
 */
class AlertaSemRegistroTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private User $marina;
    private Fonoaudiologo $fono;
    private ResponsavelLegal $familia;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-13 10:00:00');

        $this->marina = $this->profissional(Perfil::Fonoaudiologo);
        $this->fono = Fonoaudiologo::create(['usuario_id' => $this->marina->id, 'registro_profissional' => 'CRFa 1']);
        $mae = $this->responsavel();
        $this->familia = ResponsavelLegal::create(['usuario_id' => $mae->id, 'nome' => 'Mãe', 'contato' => '1', 'email' => $mae->email]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Criança do fonoaudiólogo $fono, com plano criado há $diasPlano dias e (opcional) último registro há $diasRegistro dias. */
    private function caso(string $nome, int $diasPlano, ?int $diasRegistro, string $status = 'ativo', ?Fonoaudiologo $fono = null): Crianca
    {
        $fono ??= $this->fono;
        $crianca = Crianca::create(['nome' => $nome, 'data_nascimento' => '2021-01-01', 'responsavel_legal_id' => $this->familia->id]);
        $crianca->fonoaudiologos()->attach($fono->id, ['papel' => 'responsavel']);
        $plano = PlanoTerapeutico::create([
            'crianca_id' => $crianca->id, 'fonoaudiologo_responsavel_id' => $fono->id,
            'tipo_dificuldade' => 'x', 'fonemas_alvo' => '/r/', 'metas' => 'x',
            'status' => $status, 'data_criacao' => now()->subDays($diasPlano)->toDateString(),
        ]);
        if ($diasRegistro !== null) {
            RegistroEvolucao::create([
                'crianca_id' => $crianca->id, 'plano_id' => $plano->id, 'relator_id' => $this->marina->id,
                'data_registro' => now()->subDays($diasRegistro)->toDateString(), 'origem' => RegistroEvolucao::ORIGEM_SESSAO,
                'observacoes' => 'x',
            ]);
        }

        return $crianca;
    }

    public function test_conta_os_dias_do_registro_ou_do_inicio_do_plano_o_que_for_mais_recente(): void
    {
        $hoje = today();

        // Último registro mais recente que o plano: conta do registro.
        $this->assertSame(10, IndicadoresClinicos::diasSemRegistro($hoje->copy()->subDays(10), $hoje->copy()->subDays(40)));
        // Sem registro: conta do início do plano.
        $this->assertSame(40, IndicadoresClinicos::diasSemRegistro(null, $hoje->copy()->subDays(40)));
        // Registro antigo (de um plano anterior) e plano novo: conta do plano novo.
        $this->assertSame(3, IndicadoresClinicos::diasSemRegistro($hoje->copy()->subDays(90), $hoje->copy()->subDays(3)));
        // A hora do registro não muda a conta de dias.
        $this->assertSame(1, IndicadoresClinicos::diasSemRegistro(now()->subDay()->setTime(23, 59), $hoje->copy()->subDays(40)));
    }

    public function test_alerta_so_depois_de_mais_de_14_dias(): void
    {
        $this->assertFalse(IndicadoresClinicos::semAcompanhamento(14));
        $this->assertTrue(IndicadoresClinicos::semAcompanhamento(15));
    }

    public function test_painel_do_fonoaudiologo_avisa_as_criancas_atrasadas_da_mais_antiga_para_a_mais_recente(): void
    {
        $this->caso('Ana Atrasada', diasPlano: 60, diasRegistro: 15);
        $this->caso('Bruno Muito Atrasado', diasPlano: 60, diasRegistro: 30);
        $this->caso('Carla Sem Registro', diasPlano: 20, diasRegistro: null);
        $this->caso('Davi Em Dia', diasPlano: 60, diasRegistro: 14);
        $this->caso('Eva Plano Novo', diasPlano: 3, diasRegistro: null);
        $this->caso('Fabio Plano Pausado', diasPlano: 60, diasRegistro: 40, status: 'pausado');

        $resposta = $this->actingAs($this->marina)->get('/home')->assertOk()
            ->assertSee('3 crianças estão há mais de 14 dias sem registro no diário.')
            ->assertSee('30 dias')
            ->assertSee('20 dias')
            ->assertSee('15 dias');

        $semRegistro = $resposta->viewData('semRegistro');
        $this->assertSame(['Bruno Muito Atrasado', 'Carla Sem Registro', 'Ana Atrasada'], $semRegistro->pluck('nome')->all());

        // Plano pausado não alerta (fica em "sem plano ativo", como antes).
        $this->assertTrue($resposta->viewData('semPlano')->pluck('nome')->contains('Fabio Plano Pausado'));
    }

    public function test_sem_criancas_atrasadas_nao_ha_aviso(): void
    {
        $this->caso('Davi Em Dia', diasPlano: 60, diasRegistro: 2);

        $this->actingAs($this->marina)->get('/home')->assertOk()
            ->assertDontSee('sem registro no diário.')
            ->assertDontSee('id="precisam-de-atencao"', false);
    }

    public function test_alerta_mostra_so_as_criancas_do_proprio_fonoaudiologo(): void
    {
        $colega = $this->profissional(Perfil::Fonoaudiologo);
        $fonoColega = Fonoaudiologo::create(['usuario_id' => $colega->id, 'registro_profissional' => 'CRFa 2']);
        $this->caso('Gabi Da Colega', diasPlano: 60, diasRegistro: 30, fono: $fonoColega);

        $this->actingAs($this->marina)->get('/home')->assertOk()->assertDontSee('Gabi Da Colega');
        $this->actingAs($colega)->get('/home')->assertOk()
            ->assertSee('1 criança está há mais de 14 dias sem registro no diário.')
            ->assertSee('Gabi Da Colega');
    }

    public function test_coordenacao_usa_a_mesma_regra(): void
    {
        $coordenadora = $this->profissional(Perfil::CoordenadorClinico);
        $this->caso('Ana Atrasada', diasPlano: 60, diasRegistro: 15);
        $this->caso('Eva Plano Novo', diasPlano: 3, diasRegistro: null);

        $resposta = $this->actingAs($coordenadora)->get('/home')->assertOk()->assertSee('15 dias sem registro');
        $this->assertSame(['Ana Atrasada'], $resposta->viewData('semAcompanhamento')->pluck('crianca.nome')->all());
    }
}
