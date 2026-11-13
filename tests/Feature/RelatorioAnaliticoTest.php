<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\Crianca;
use App\Models\Exercicio;
use App\Models\Fonoaudiologo;
use App\Models\PlanoTerapeutico;
use App\Models\RegistroEvolucao;
use App\Models\RegistroExercicioRealizado;
use App\Models\ResponsavelLegal;
use App\Models\User;
use App\Support\RelatorioAnalitico;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Analítico (drill-down) dos relatórios da coordenação: o recorte certo, os
 * números certos, o mesmo endereço servindo painel lateral e página, e a
 * exportação CSV auditada e sem texto clínico.
 */
class RelatorioAnaliticoTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private User $coordenadora;
    private User $marina;
    private User $mae;
    private Fonoaudiologo $fonoMarina;
    private Fonoaudiologo $fonoPaulo;
    private Crianca $lucas;
    private Crianca $sofia;
    private Exercicio $motorzinho;

    protected function setUp(): void
    {
        parent::setUp();

        $this->coordenadora = $this->profissional(Perfil::CoordenadorClinico);
        $this->marina = $this->profissional(Perfil::Fonoaudiologo);
        $this->marina->forceFill(['name' => 'Marina Souza'])->save();
        $this->fonoMarina = Fonoaudiologo::create(['usuario_id' => $this->marina->id, 'registro_profissional' => 'CRFa 1']);
        $paulo = $this->profissional(Perfil::Fonoaudiologo);
        $this->fonoPaulo = Fonoaudiologo::create(['usuario_id' => $paulo->id, 'registro_profissional' => 'CRFa 2']);
        $this->mae = $this->responsavel();

        $resp = ResponsavelLegal::create(['usuario_id' => $this->mae->id, 'nome' => 'Mãe', 'contato' => '1', 'email' => $this->mae->email]);
        $this->lucas = Crianca::create(['nome' => 'Lucas Pereira', 'data_nascimento' => '2021-01-01', 'responsavel_legal_id' => $resp->id]);
        $this->sofia = Crianca::create(['nome' => 'Sofia Alves', 'data_nascimento' => '2020-01-01', 'responsavel_legal_id' => $resp->id]);
        $this->lucas->fonoaudiologos()->attach($this->fonoMarina->id, ['papel' => 'responsavel']);
        $this->sofia->fonoaudiologos()->attach($this->fonoPaulo->id, ['papel' => 'responsavel']);

        $this->motorzinho = Exercicio::create(['nome' => 'Motorzinho', 'fonema' => '/r/', 'dificuldade' => 'iniciante', 'instrucoes' => 'x']);
    }

    private function registro(Crianca $crianca, string $origem, string $data, array $acertos = [], string $obs = 'x'): RegistroEvolucao
    {
        $plano = PlanoTerapeutico::firstOrCreate(['crianca_id' => $crianca->id], [
            'fonoaudiologo_responsavel_id' => $this->fonoMarina->id, 'tipo_dificuldade' => 'x', 'fonemas_alvo' => '/r/',
            'metas' => 'META-SIGILOSA', 'status' => 'ativo', 'data_criacao' => '2026-01-01',
        ]);
        $registro = RegistroEvolucao::create([
            'crianca_id' => $crianca->id, 'plano_id' => $plano->id,
            'relator_id' => $origem === RegistroEvolucao::ORIGEM_CASA ? $this->mae->id : $this->marina->id,
            'data_registro' => $data, 'origem' => $origem, 'observacoes' => $obs,
        ]);
        foreach ($acertos as $correto) {
            RegistroExercicioRealizado::create(['registro_evolucao_id' => $registro->id, 'exercicio_id' => $this->motorzinho->id, 'realizado_corretamente' => $correto]);
        }

        return $registro;
    }

    public function test_recorte_da_semana_pega_so_aquela_semana(): void
    {
        $segunda = now()->startOfWeek();
        $this->registro($this->lucas, RegistroEvolucao::ORIGEM_SESSAO, $segunda->toDateString(), [true, false]);
        $this->registro($this->lucas, RegistroEvolucao::ORIGEM_CASA, $segunda->copy()->addDays(2)->toDateString(), [true]);
        $this->registro($this->sofia, RegistroEvolucao::ORIGEM_SESSAO, $segunda->copy()->subWeek()->toDateString()); // semana anterior

        // Qualquer dia da semana serve de chave: o recorte começa na segunda.
        $a = RelatorioAnalitico::montar('semana', $segunda->copy()->addDays(3)->toDateString(), 30, null);
        $ind = $a->indicadores();

        $this->assertSame(2, $ind['registros']);
        $this->assertSame(1, $ind['sessoes']);
        $this->assertSame(1, $ind['casa']);
        $this->assertSame(1, $ind['criancas']);
        $this->assertSame(3, $ind['feitos']);
        $this->assertSame(67, $ind['acerto']);
        $this->assertCount(7, $a->serie()); // dia a dia
        $this->assertSame(['Lucas Pereira'], $a->porCrianca()->pluck('crianca.nome')->all());
    }

    public function test_filtro_de_fonoaudiologo_restringe_o_recorte_e_o_grafico(): void
    {
        $hoje = now()->toDateString();
        $this->registro($this->lucas, RegistroEvolucao::ORIGEM_SESSAO, $hoje);
        $this->registro($this->sofia, RegistroEvolucao::ORIGEM_SESSAO, $hoje);

        $this->assertSame(2, RelatorioAnalitico::montar('origem', 'sessao', 30, null)->indicadores()['registros']);
        $this->assertSame(1, RelatorioAnalitico::montar('origem', 'sessao', 30, $this->fonoPaulo->id)->indicadores()['registros']);
        $this->assertSame(1, RelatorioAnalitico::montar('fonoaudiologo', (string) $this->fonoMarina->id, 30, null)->indicadores()['registros']);
    }

    public function test_recorte_por_crianca_traz_acerto_por_exercicio_e_dia_da_semana(): void
    {
        $this->registro($this->lucas, RegistroEvolucao::ORIGEM_CASA, now()->toDateString(), [true, true, false, true]);

        $a = RelatorioAnalitico::montar('crianca', (string) $this->lucas->id, 30, null);

        $this->assertSame('Lucas Pereira', $a->titulo);
        $this->assertSame([['nome' => 'Motorzinho', 'fonema' => '/r/', 'feitos' => 4, 'corretos' => 3, 'acerto' => 75]], $a->porExercicio()->all());
        $this->assertSame(1, collect($a->porDiaDaSemana())->sum('casa'));
    }

    public function test_painel_lateral_recebe_so_o_conteudo_e_link_direto_recebe_a_pagina(): void
    {
        $this->registro($this->lucas, RegistroEvolucao::ORIGEM_SESSAO, now()->toDateString(), [], 'OBSERVACAO-SIGILOSA');
        $url = RelatorioAnalitico::url('crianca', $this->lucas->id, 30, null);

        $parcial = $this->actingAs($this->coordenadora)->get($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $parcial->assertSee('data-analitico-conteudo', false)->assertDontSee('class="app-body"', false);

        $this->actingAs($this->coordenadora)->get($url)->assertOk()
            ->assertSee('class="app-body"', false)
            ->assertSee('Lucas Pereira')
            ->assertSee('Exportar CSV')
            // Só números: nem observação nem meta aparecem.
            ->assertDontSee('OBSERVACAO-SIGILOSA')
            ->assertDontSee('META-SIGILOSA');
    }

    public function test_recorte_inexistente_da_404(): void
    {
        foreach (['?tipo=planeta&chave=1', '?tipo=crianca&chave=999', '?tipo=crianca&chave=abc', '?tipo=semana&chave=ontem', '?tipo=origem&chave=escola'] as $q) {
            $this->actingAs($this->coordenadora)->get('/relatorios/analitico'.$q)->assertNotFound();
        }
    }

    public function test_so_a_coordenacao_ve_o_analitico_e_exporta(): void
    {
        $url = RelatorioAnalitico::url('origem', 'sessao', 30, null);
        $csv = RelatorioAnalitico::url('origem', 'sessao', 30, null, 'relatorios.analitico.exportar');

        foreach ([$this->marina, $this->mae, $this->profissional(Perfil::AdministradorTi)] as $outro) {
            $this->actingAs($outro)->get($url)->assertForbidden();
            $this->actingAs($outro)->get($csv)->assertForbidden();
        }
        $this->assertFalse(AuditoriaLog::where('evento', 'relatorio_exportado')->exists());
    }

    public function test_exportacao_csv_e_auditada_sem_texto_clinico_e_protegida_contra_formula(): void
    {
        $this->lucas->forceFill(['nome' => '=HYPERLINK("http://mal")'])->save();
        $this->registro($this->lucas, RegistroEvolucao::ORIGEM_CASA, now()->toDateString(), [true, false], 'OBSERVACAO-SIGILOSA');

        $resposta = $this->actingAs($this->coordenadora)
            ->get(RelatorioAnalitico::url('crianca', $this->lucas->id, 30, null, 'relatorios.analitico.exportar'))
            ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $resposta->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Data;Criança;"Registrado por";Origem;"Exercícios feitos";"Feitos corretamente"', $csv);
        $this->assertStringContainsString(";\"'=HYPERLINK(\"\"http://mal\"\")\";", $csv); // vira texto, não fórmula
        $this->assertStringContainsString(';"Em casa";2;1', $csv);
        $this->assertStringNotContainsString('OBSERVACAO-SIGILOSA', $csv);

        $log = AuditoriaLog::where('evento', 'relatorio_exportado')->sole();
        $this->assertSame($this->coordenadora->id, $log->user_id);
        $this->assertSame(['recorte' => 'crianca:'.$this->lucas->id.':30d'], $log->detalhes);
        $this->assertNull(AuditoriaLog::verificarIntegridade()['adulterado']);
    }

    public function test_relatorio_e_painel_tem_barras_e_linhas_que_abrem_o_analitico(): void
    {
        $this->actingAs($this->coordenadora)->get('/relatorios')->assertOk()
            ->assertSee('id="gavetaAnalitico"', false)
            ->assertSee('clique numa barra para ver o analítico')
            ->assertSee(e(RelatorioAnalitico::url('origem', 'casa', 30, null)), false)
            ->assertSee(e(RelatorioAnalitico::url('crianca', $this->lucas->id, 30, null)), false)
            ->assertSee(e(RelatorioAnalitico::url('fonoaudiologo', $this->fonoMarina->id, 30, null)), false);

        $this->actingAs($this->coordenadora)->get('/home')->assertOk()
            ->assertSee('id="gavetaAnalitico"', false)
            ->assertSee(e(RelatorioAnalitico::url('semana', now()->startOfWeek()->toDateString(), 30, null)), false);
    }
}
