<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Crianca;
use App\Models\Fonoaudiologo;
use App\Models\ResponsavelLegal;
use App\Models\User;
use App\Support\MenuLateral;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Layout base: mesmo cabeçalho para todos, menu montado no servidor pelas
 * permissões (item proibido nem chega ao HTML), breadcrumbs e dropdown.
 */
class LayoutBaseTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    /** @return array<int, string> */
    private function rotulos(User $usuario): array
    {
        $this->actingAs($usuario)->get('/home'); // define a rota atual

        return collect(MenuLateral::para($usuario))->pluck('itens')->flatten(1)->pluck('rotulo')->all();
    }

    public function test_menu_de_cada_perfil_tem_so_o_que_ele_pode_usar(): void
    {
        $this->assertSame(
            ['Painel', 'Minhas crianças', 'Biblioteca de exercícios', 'Meu perfil', 'Meus dados (LGPD)', 'Segurança'],
            $this->rotulos($this->profissional(Perfil::Fonoaudiologo))
        );
        $this->assertSame(
            ['Painel', 'Pacientes', 'Biblioteca de exercícios', 'Relatórios', 'Auditoria e logs', 'Meu perfil', 'Meus dados (LGPD)', 'Segurança'],
            $this->rotulos($this->profissional(Perfil::CoordenadorClinico))
        );
        // Administrador de TI: nenhum item clínico (LGPD).
        $this->assertSame(
            ['Painel', 'Contas de usuário', 'Acessos profissionais', 'Auditoria e logs', 'Meu perfil', 'Meus dados (LGPD)', 'Segurança'],
            $this->rotulos($this->profissional(Perfil::AdministradorTi))
        );
        $this->assertSame(
            ['Painel', 'Minhas crianças', 'Meu perfil', 'Meus dados (LGPD)', 'Segurança'],
            $this->rotulos($this->responsavel())
        );
    }

    public function test_item_proibido_nao_chega_ao_html(): void
    {
        $admin = $this->profissional(Perfil::AdministradorTi);

        $this->actingAs($admin)->get('/home')
            ->assertOk()
            ->assertDontSee('href="'.route('criancas.index').'"', false)
            ->assertDontSee('href="'.route('exercicios.index').'"', false)
            ->assertSee('href="'.route('convites.index').'"', false);
    }

    public function test_secao_sem_itens_permitidos_some_inteira(): void
    {
        $html = $this->actingAs($this->responsavel())->get('/home')->getContent();

        // Responsável não tem nenhum item de administração: a seção some, inclusive o título.
        $this->assertStringNotContainsString('>Administração</span>', $html);
        // Já a seção de acompanhamento tem item permitido ("Minhas crianças") e aparece.
        $this->assertStringContainsString('>Acompanhamento</span>', $html);
    }

    public function test_item_da_pagina_atual_fica_marcado(): void
    {
        $fono = $this->profissional(Perfil::Fonoaudiologo);
        Fonoaudiologo::create(['usuario_id' => $fono->id, 'registro_profissional' => 'CRFa 1']);

        $this->actingAs($fono)->get('/biblioteca')
            ->assertSee('class="ativo"', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_cabecalho_com_avatar_dropdown_e_breadcrumbs(): void
    {
        $fono = $this->profissional(Perfil::Fonoaudiologo);
        $fono->forceFill(['name' => 'Marina Souza'])->save();
        $fonoaudiologo = Fonoaudiologo::create(['usuario_id' => $fono->id, 'registro_profissional' => 'CRFa 1']);
        $mae = $this->responsavel();
        $resp = ResponsavelLegal::create(['usuario_id' => $mae->id, 'nome' => 'Mãe', 'contato' => '1', 'email' => $mae->email]);
        $crianca = Crianca::create(['nome' => 'Lucas', 'data_nascimento' => '2021-01-01', 'responsavel_legal_id' => $resp->id]);
        $crianca->fonoaudiologos()->attach($fonoaudiologo->id, ['papel' => 'responsavel']);

        $resposta = $this->actingAs($fono)->get(route('criancas.edit', $crianca));

        // Iniciais do nome no avatar (sem foto).
        $this->assertMatchesRegularExpression('/class="app-avatar"[^>]*>\s*MS\s*</', $resposta->getContent());

        $resposta
            ->assertOk()
            ->assertSee('Configurações de segurança')
            ->assertSee('aria-haspopup="menu"', false)
            ->assertSeeInOrder(['Você está em', 'Crianças', 'Lucas', 'Editar'])
            ->assertSee('aria-current="page">Editar', false);
    }

    public function test_paginas_que_tinham_cabecalho_proprio_usam_o_layout_base(): void
    {
        $admin = $this->profissional(Perfil::AdministradorTi);

        foreach (['/home', '/administracao/convites', '/auditoria', '/meus-dados', '/seguranca'] as $url) {
            $html = $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('class="app-body"', $html, $url);
            $this->assertStringNotContainsString('internal-topbar', $html, $url);
            $this->assertSame(1, substr_count($html, '<main'), "um único <main> em $url");
        }
    }
}
