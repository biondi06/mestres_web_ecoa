<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\AdministradorTi;
use App\Models\ConviteAcesso;
use App\Models\CoordenadorClinico;
use App\Models\Crianca;
use App\Models\Fonoaudiologo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Regressão do erro 500 em produção (25/11/2026): o fonoaudiólogo que criou a
 * conta por CONVITE tinha o perfil, mas não o registro em "fonoaudiologos", e
 * o cadastro de criança quebrava com "Attempt to read property 'id' on null".
 */
class PerfilProfissionalPorConviteTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private function criarContaPorConvite(Perfil $perfil, string $email): User
    {
        $admin = $this->profissional(Perfil::AdministradorTi);
        [, $token] = ConviteAcesso::emitir($email, $perfil, $admin, 72);
        auth()->logout();

        $this->post('/register', [
            'name' => 'Pessoa Convidada', 'email' => $email,
            'password' => 'SenhaForte#2026', 'password_confirmation' => 'SenhaForte#2026',
            'aceite_lgpd' => '1', 'convite' => $token,
        ])->assertRedirect();

        return User::where('email', $email)->firstOrFail();
    }

    public function test_fono_convidado_ganha_o_registro_de_fonoaudiologo_e_consegue_cadastrar_crianca(): void
    {
        Notification::fake();
        $fono = $this->criarContaPorConvite(Perfil::Fonoaudiologo, 'fono@example.com');

        $this->assertNotNull($fono->fonoaudiologo, 'A conta de fono precisa do registro em "fonoaudiologos".');
        $this->assertSame('', $fono->fonoaudiologo->registro_profissional, 'CRFa fica para o "Meu perfil".');

        // Mesmo fluxo que deu erro 500 em produção.
        $fono->forceFill(['two_factor_secret' => encrypt('SEGREDO'), 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($fono->fresh())->post(route('criancas.store'), [
            'nome' => 'Criança Teste', 'data_nascimento' => now()->subYears(6)->toDateString(),
            'responsavel_nome' => 'Responsável Teste', 'responsavel_email' => 'resp@example.com',
            'responsavel_contato' => '(11) 94821-0236',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $crianca = Crianca::where('nome', 'Criança Teste')->firstOrFail();
        $this->assertTrue($crianca->fonoaudiologos()->where('fonoaudiologos.id', $fono->fonoaudiologo->id)->exists());
    }

    public function test_coordenador_e_administrador_convidados_tambem_ganham_o_registro(): void
    {
        $coord = $this->criarContaPorConvite(Perfil::CoordenadorClinico, 'coord@example.com');
        $this->assertTrue(CoordenadorClinico::where('usuario_id', $coord->id)->exists());

        $admin = $this->criarContaPorConvite(Perfil::AdministradorTi, 'admin2@example.com');
        $this->assertTrue(AdministradorTi::where('usuario_id', $admin->id)->exists());
    }

    public function test_migration_completa_as_contas_que_ja_existiam_sem_mexer_nas_outras(): void
    {
        // Conta quebrada (como a de produção) e uma conta certa, com CRFa.
        $quebrada = User::factory()->create();
        $quebrada->forceFill(['perfil' => Perfil::Fonoaudiologo->value])->save();
        $certa = User::factory()->create();
        $certa->forceFill(['perfil' => Perfil::Fonoaudiologo->value])->save();
        Fonoaudiologo::create(['usuario_id' => $certa->id, 'registro_profissional' => 'CRFa 2-12345']);
        $coord = User::factory()->create();
        $coord->forceFill(['perfil' => Perfil::CoordenadorClinico->value])->save();

        $migration = require database_path('migrations/2026_11_25_000001_completar_registros_de_perfis_profissionais.php');
        $migration->up();
        $migration->up(); // rodar de novo não duplica

        $this->assertSame(1, Fonoaudiologo::where('usuario_id', $quebrada->id)->count());
        $this->assertSame('', Fonoaudiologo::where('usuario_id', $quebrada->id)->value('registro_profissional'));
        $this->assertSame('CRFa 2-12345', Fonoaudiologo::where('usuario_id', $certa->id)->value('registro_profissional'));
        $this->assertSame(1, CoordenadorClinico::where('usuario_id', $coord->id)->count());
    }
}
