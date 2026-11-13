<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Consentimento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Ativação do 2FA pensada para o celular (docs/usabilidade-e-acessibilidade.md):
 * link otpauth:// no celular, QR code no computador, chave em texto sempre,
 * erro claro para código errado e códigos de recuperação logo após ativar.
 */
class AtivacaoDoisFatoresTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private const CELULAR = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36';

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';

    private const COMPUTADOR = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

    /** Responsável legal com a configuração do 2FA iniciada (senha confirmada agora). */
    private function comConfiguracaoIniciada(?User $usuario = null): User
    {
        $usuario ??= $this->responsavel();

        $this->actingAs($usuario)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->from(route('security.index'))
            ->post(route('two-factor.enable'))
            ->assertRedirect(route('security.index'));

        return $usuario->fresh();
    }

    private function segredo(User $usuario): string
    {
        return Fortify::currentEncrypter()->decrypt($usuario->two_factor_secret);
    }

    private function telaDeSeguranca(string $userAgent)
    {
        return $this->withSession(['auth.password_confirmed_at' => time()])
            ->withHeader('User-Agent', $userAgent)
            ->get(route('security.index'));
    }

    public function test_no_celular_mostra_o_botao_que_abre_o_app_autenticador_e_a_chave(): void
    {
        $usuario = $this->comConfiguracaoIniciada();
        $segredo = $this->segredo($usuario);

        $resposta = $this->telaDeSeguranca(self::CELULAR)->assertOk();

        $resposta->assertSee('data-dispositivo="celular"', false)
            ->assertSee('Abrir no app autenticador')
            ->assertSee('href="otpauth://totp/Ecoa:', false)
            ->assertSee('secret='.$segredo, false)
            ->assertSee('issuer=Ecoa', false)
            // Chave em texto (em grupos de 4) e o botão de copiar.
            ->assertSee(trim(chunk_split($segredo, 4, ' ')))
            ->assertSee('data-chave="'.$segredo.'"', false)
            ->assertSee('Copiar chave')
            // O QR code continua disponível, recolhido, para quem usa outro aparelho.
            ->assertSee('O app está em outro aparelho? Mostrar QR code')
            ->assertSee('data:image/svg+xml;base64,', false)
            // Passo a passo com os apps recomendados.
            ->assertSeeInOrder(['Instale um aplicativo autenticador', 'Google Authenticator', 'Microsoft Authenticator', 'Adicione a conta do Ecoa', 'Digite o código']);
    }

    public function test_iphone_tambem_e_tratado_como_celular(): void
    {
        $this->comConfiguracaoIniciada();

        $this->telaDeSeguranca(self::IPHONE)->assertSee('data-dispositivo="celular"', false);
    }

    public function test_no_computador_mostra_o_qr_code_com_a_chave_abaixo(): void
    {
        $usuario = $this->comConfiguracaoIniciada();
        $segredo = $this->segredo($usuario);

        $html = $this->telaDeSeguranca(self::COMPUTADOR)->assertOk()->getContent();

        $this->assertStringContainsString('data-dispositivo="computador"', $html);
        $this->assertStringContainsString('Ler código QR', $html);
        $this->assertStringContainsString('Não consegue escanear?', $html);

        // QR code antes da chave em texto.
        $posicaoQr = strpos($html, 'alt="QR code para adicionar a conta');
        $posicaoChave = strpos($html, trim(chunk_split($segredo, 4, ' ')));
        $this->assertNotFalse($posicaoQr);
        $this->assertNotFalse($posicaoChave);
        $this->assertLessThan($posicaoChave, $posicaoQr);

        // O botão do celular existe no HTML (para o iPad, corrigido no JS), mas oculto.
        $this->assertMatchesRegularExpression('/data-modo="celular"\s+hidden/', $html);
    }

    public function test_o_app_mostra_ecoa_mesmo_que_o_ambiente_tenha_outro_nome(): void
    {
        config(['app.name' => 'Laravel']);
        $usuario = $this->comConfiguracaoIniciada();

        $url = $usuario->twoFactorQrCodeUrl();

        $this->assertStringStartsWith('otpauth://totp/Ecoa:', $url);
        $this->assertStringContainsString('issuer=Ecoa', $url);
        $this->assertStringNotContainsString('Laravel', $url);
    }

    public function test_a_chave_so_aparece_com_a_senha_confirmada_recentemente(): void
    {
        $usuario = $this->comConfiguracaoIniciada();

        // Sessão sem confirmação recente de senha (mesma regra das rotas do Fortify).
        $this->flushSession();
        $this->actingAs($usuario)
            ->withSession(['auth.password_confirmed_at' => time() - config('auth.password_timeout') - 1])
            ->get(route('security.index'))
            ->assertRedirect(route('password.confirm'));
    }

    public function test_a_pagina_com_a_chave_nao_fica_em_cache(): void
    {
        $this->comConfiguracaoIniciada();

        $cache = $this->telaDeSeguranca(self::CELULAR)->headers->get('Cache-Control');

        $this->assertStringContainsString('no-store', $cache);
    }

    public function test_codigo_errado_mostra_erro_claro_e_nao_ativa(): void
    {
        $usuario = $this->comConfiguracaoIniciada();

        $this->withSession(['auth.password_confirmed_at' => time()])
            ->from(route('security.index'))
            ->post(route('two-factor.confirm'), ['code' => '000000'])
            ->assertRedirect(route('security.index'))
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', ['code' => __('The provided two factor authentication code was invalid.')]);

        $this->assertNull($usuario->fresh()->two_factor_confirmed_at);

        // A exibição do erro na tela: a view recebe o erro como o
        // ShareErrorsFromSession entrega no navegador.
        $this->withViewErrors(['code' => __('The provided two factor authentication code was invalid.')], 'confirmTwoFactorAuthentication')
            ->view('security', [
                'user' => $usuario->fresh(),
                'estado' => 'pendente',
                'celular' => true,
                'configuracao' => ['chave' => 'ABCDEFGHIJKLMNOP', 'chave_formatada' => 'ABCD EFGH IJKL MNOP', 'url' => 'otpauth://totp/Ecoa:x?secret=ABCDEFGHIJKLMNOP&issuer=Ecoa', 'qr' => 'data:image/svg+xml;base64,', 'conta' => 'x', 'emissor' => 'Ecoa'],
                'codigosNovos' => null,
                'acabouDeAtivar' => false,
                'obrigatorio' => false,
            ])
            ->assertSee('Código incorreto ou expirado')
            ->assertSee('role="alert"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('Falta concluir');
    }

    public function test_codigo_certo_ativa_e_mostra_os_codigos_de_recuperacao_para_guardar(): void
    {
        $usuario = $this->comConfiguracaoIniciada();
        $codigo = app(Google2FA::class)->getCurrentOtp($this->segredo($usuario));

        $this->withSession(['auth.password_confirmed_at' => time()])
            ->from(route('security.index'))
            ->post(route('two-factor.confirm'), ['code' => $codigo])
            ->assertRedirect(route('security.index'))
            ->assertSessionHasNoErrors();

        $usuario->refresh();
        $this->assertNotNull($usuario->two_factor_confirmed_at);

        $resposta = $this->get(route('security.index'))->assertOk();
        $resposta->assertSee('Pronto! Agora guarde seus códigos de recuperação')
            ->assertSee('Guarde estes códigos agora, num lugar seguro.')
            ->assertSee('Copiar códigos')
            ->assertSee('Baixar arquivo .txt')
            ->assertSee('Já guardei meus códigos de recuperação')
            ->assertSee('Continuar para o painel');
        foreach ($usuario->recoveryCodes() as $recuperacao) {
            $resposta->assertSee($recuperacao);
        }
        $this->assertStringContainsString('no-store', $resposta->headers->get('Cache-Control'));

        // Numa visita depois, os códigos não aparecem sozinhos.
        $depois = $this->get(route('security.index'))->assertOk();
        $depois->assertDontSee('Pronto! Agora guarde');
        $depois->assertDontSee($usuario->recoveryCodes()[0]);
        $depois->assertSee('Ver códigos de recuperação');
    }

    public function test_gerar_novos_codigos_tambem_os_mostra_na_hora(): void
    {
        $usuario = $this->profissional(Perfil::Fonoaudiologo);
        $usuario->forceFill([
            'two_factor_secret' => encrypt(app(Google2FA::class)->generateSecretKey()),
            'two_factor_recovery_codes' => encrypt(json_encode(['ANTIGO-1', 'ANTIGO-2'])),
        ])->save();

        $this->actingAs($usuario)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->from(route('security.index'))
            ->post(route('two-factor.regenerate-recovery-codes'))
            ->assertRedirect(route('security.index'));

        $resposta = $this->get(route('security.index'))->assertOk();
        $resposta->assertSee('Seus novos códigos de recuperação')
            ->assertSee($usuario->fresh()->recoveryCodes()[0])
            ->assertDontSee('ANTIGO-1')
            // Não é a primeira ativação: sem o "Continuar para o painel".
            ->assertDontSee('Continuar para o painel');
    }

    public function test_profissional_no_primeiro_acesso_e_levado_a_ativar_e_depois_segue_para_o_painel(): void
    {
        $fono = User::factory()->create();
        $fono->forceFill(['perfil' => Perfil::Fonoaudiologo->value])->save();
        Consentimento::create(['user_id' => $fono->id, 'finalidade' => 'Uso da plataforma Ecoa', 'versao_termo' => 'v1.0', 'aceito_em' => now()]);

        $this->actingAs($fono)->get(route('home'))->assertRedirect(route('security.index'));

        $fono = $this->comConfiguracaoIniciada($fono);
        $codigo = app(Google2FA::class)->getCurrentOtp($this->segredo($fono));
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->from(route('security.index'))
            ->post(route('two-factor.confirm'), ['code' => $codigo]);

        $this->get(route('security.index'))->assertSee('Continuar para o painel');
        $this->get(route('home'))->assertOk();
    }

    public function test_tela_inicial_explica_os_passos_antes_de_comecar(): void
    {
        $this->actingAs($this->responsavel());

        $this->telaDeSeguranca(self::CELULAR)
            ->assertOk()
            ->assertSee('Começar a configuração')
            ->assertSeeInOrder(['Instale um app autenticador', 'Adicione a conta do Ecoa', 'Com um toque, sem precisar escanear nada', 'Digite o código']);

        $this->telaDeSeguranca(self::COMPUTADOR)->assertSee('Escaneando um QR code');
    }

    public function test_codigo_errado_no_login_mostra_mensagem_em_portugues(): void
    {
        $usuario = User::factory()->create(['password' => 'senha-segura-123']);
        $usuario->forceFill([
            'perfil' => Perfil::ResponsavelLegal->value,
            'two_factor_secret' => encrypt(app(Google2FA::class)->generateSecretKey()),
            'two_factor_recovery_codes' => encrypt(json_encode(['RECUPERA-1'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'senha-segura-123'])
            ->assertRedirect(route('two-factor.login'));

        $this->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('autocomplete="one-time-code"', false)
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('Perdeu o celular? Usar código de recuperação');

        $this->from(route('two-factor.login'))
            ->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertSessionHasErrors(['code' => __('The provided two factor authentication code was invalid.')]);

        $this->assertStringStartsWith('Código incorreto ou expirado', __('The provided two factor authentication code was invalid.'));
        $this->assertGuest();
    }
}
