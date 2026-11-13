<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Regressões de interface encontradas na revisão em 360px
 * (docs/usabilidade-e-acessibilidade.md). O CSS em si é conferido com
 * capturas de tela; aqui ficam as marcações que o CSS depende.
 */
class InterfaceResponsivaTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    public function test_tabelas_administrativas_rotulam_cada_celula_para_virar_cartao_no_celular(): void
    {
        $admin = $this->profissional(Perfil::AdministradorTi);
        $this->actingAs($admin)->post(route('convites.store'), ['email' => 'nova@exemplo.com', 'perfil' => Perfil::Fonoaudiologo->value]);

        $this->get(route('convites.index'))
            ->assertOk()
            ->assertSee('class="tabela-responsiva"', false)
            ->assertSee('data-rotulo="E-mail"', false)
            ->assertSee('data-rotulo="Validade"', false);

        $this->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('lgpd.meus-dados'))
            ->assertOk()
            ->assertSee('data-rotulo="Concedido em"', false);
    }

    public function test_meus_dados_mostra_o_perfil_com_acento_e_explica_a_exportacao_da_familia(): void
    {
        $this->actingAs($this->responsavel())
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('lgpd.meus-dados'))
            ->assertOk()
            ->assertSee('Responsável Legal')
            ->assertDontSee('Responsavel Legal')
            ->assertSee('para cada criança sob a sua responsabilidade');
    }

    public function test_landing_esconde_o_menu_de_secoes_no_celular_em_vez_de_deixar_links_vazios(): void
    {
        $this->get('/')->assertOk()->assertSee('class="nav-right landing-nav"', false);
    }

    public function test_caixa_manter_conectado_nao_fica_com_tamanho_fixo_do_navegador(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('<input type="checkbox" name="remember" id="remember">', false);
    }
}
