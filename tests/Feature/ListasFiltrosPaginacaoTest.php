<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Crianca;
use App\Models\Fonoaudiologo;
use App\Models\PlanoTerapeutico;
use App\Models\ResponsavelLegal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Lista de crianças: filtro pela situação do plano, paginação com total e
 * números de página, e a versão simplificada (sem filtros) para a família.
 * Os filtros só reduzem o que Crianca::visiveisPara já permite ver.
 */
class ListasFiltrosPaginacaoTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private User $marina;

    private Fonoaudiologo $fono;

    private ResponsavelLegal $familia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->marina = $this->profissional(Perfil::Fonoaudiologo);
        $this->fono = Fonoaudiologo::create(['usuario_id' => $this->marina->id, 'registro_profissional' => 'CRFa 1']);
        $mae = $this->responsavel();
        $this->familia = ResponsavelLegal::create(['usuario_id' => $mae->id, 'nome' => 'Mãe', 'contato' => '1', 'email' => $mae->email]);
    }

    private function crianca(string $nome, bool $comPlano = false): Crianca
    {
        $crianca = Crianca::create(['nome' => $nome, 'data_nascimento' => '2020-01-01', 'responsavel_legal_id' => $this->familia->id]);
        $crianca->fonoaudiologos()->attach($this->fono->id, ['papel' => 'responsavel']);
        if ($comPlano) {
            PlanoTerapeutico::create([
                'crianca_id' => $crianca->id, 'fonoaudiologo_responsavel_id' => $this->fono->id,
                'tipo_dificuldade' => 'Troca', 'fonemas_alvo' => '/r/', 'metas' => 'Meta', 'status' => 'ativo', 'data_criacao' => '2026-10-01',
            ]);
        }

        return $crianca;
    }

    public function test_filtra_por_situacao_do_plano(): void
    {
        $this->crianca('Ana Com Plano', true);
        $this->crianca('Bruno Sem Plano');

        $this->actingAs($this->marina);

        $this->get(route('criancas.index', ['situacao' => 'com_plano']))
            ->assertOk()->assertSee('Ana Com Plano')->assertDontSee('Bruno Sem Plano');
        $this->get(route('criancas.index', ['situacao' => 'sem_plano']))
            ->assertOk()->assertSee('Bruno Sem Plano')->assertDontSee('Ana Com Plano');
        // Valor desconhecido é ignorado (mostra todas).
        $this->get(route('criancas.index', ['situacao' => 'qualquer']))
            ->assertOk()->assertSee('Ana Com Plano')->assertSee('Bruno Sem Plano');
    }

    public function test_filtro_nao_mostra_crianca_de_outro_fonoaudiologo(): void
    {
        $this->crianca('Minha Paciente', true);
        $outro = Fonoaudiologo::create(['usuario_id' => $this->profissional(Perfil::Fonoaudiologo)->id, 'registro_profissional' => 'CRFa 2']);
        $alheia = Crianca::create(['nome' => 'Paciente Alheia', 'data_nascimento' => '2020-01-01', 'responsavel_legal_id' => $this->familia->id]);
        $alheia->fonoaudiologos()->attach($outro->id, ['papel' => 'responsavel']);
        PlanoTerapeutico::create([
            'crianca_id' => $alheia->id, 'fonoaudiologo_responsavel_id' => $outro->id,
            'tipo_dificuldade' => 'Troca', 'fonemas_alvo' => '/r/', 'metas' => 'Meta', 'status' => 'ativo', 'data_criacao' => '2026-10-01',
        ]);

        $this->actingAs($this->marina)->get(route('criancas.index', ['situacao' => 'com_plano']))
            ->assertSee('Minha Paciente')->assertDontSee('Paciente Alheia');
    }

    public function test_paginacao_mostra_total_e_numero_das_paginas(): void
    {
        foreach (range(1, 17) as $i) {
            $this->crianca(sprintf('Criança %02d', $i));
        }

        $this->actingAs($this->marina);

        $this->get(route('criancas.index'))
            ->assertOk()
            ->assertSeeInOrder(['Mostrando', '1–15', 'de', '17'], false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Página 1 de 2')
            ->assertSee('rel="next"', false);

        $this->get(route('criancas.index', ['page' => 2]))
            ->assertOk()
            ->assertSeeInOrder(['Mostrando', '16–17', 'de', '17'], false)
            ->assertSee('Criança 17')
            ->assertDontSee('Criança 01');
    }

    public function test_familia_ve_a_lista_sem_filtros(): void
    {
        $this->crianca('Filho Da Família', true);

        $this->actingAs($this->familia->usuario)
            ->get(route('criancas.index'))
            ->assertOk()
            ->assertSee('Filho Da Família')
            ->assertDontSee('Filtrar crianças');

        $this->actingAs($this->marina)->get(route('criancas.index'))->assertSee('Filtrar crianças');
    }

    public function test_cadastro_exige_telefone_com_ddd_e_usa_mascara_no_campo(): void
    {
        $this->actingAs($this->marina);

        $this->get(route('criancas.create'))
            ->assertOk()
            ->assertSee('data-mascara="telefone"', false)
            ->assertSee('type="tel"', false)
            ->assertSee('<legend>', false);

        $dados = fn (string $telefone) => [
            'nome' => 'Nova Criança', 'data_nascimento' => now()->subYears(4)->toDateString(),
            'responsavel_nome' => 'Responsável', 'responsavel_email' => 'resp@exemplo.com', 'responsavel_contato' => $telefone,
        ];

        foreach (['1234', '(11) 9000', 'telefone', '(11) 90000-00000-1'] as $invalido) {
            $this->from(route('criancas.create'))->post(route('criancas.store'), $dados($invalido))
                ->assertSessionHasErrors(['responsavel_contato' => 'Informe o telefone com DDD, por exemplo (11) 90000-0000.']);
        }

        $this->post(route('criancas.store'), $dados('11987654321'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('responsavel_legals', ['email' => 'resp@exemplo.com', 'contato' => '11987654321']);
    }
}
