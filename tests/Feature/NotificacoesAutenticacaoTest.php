<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\User;
use App\Support\MensagensDeAcesso;
use App\Support\Notificacoes;
use App\Support\SessaoExpirada;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Notificações do fluxo de autenticação (docs/notificacoes-de-autenticacao.md).
 *
 * As mensagens ficam na fila de Notificacoes (sobrevivem a redirecionamentos)
 * e aparecem como toast na primeira página exibida.
 */
class NotificacoesAutenticacaoTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private const SENHA = 'senha-segura-123';

    /** @return array<int, array<string, mixed>> */
    private function fila(): array
    {
        return (array) session(Notificacoes::FILA, []);
    }

    /**
     * Erros de validação da sessão. Com a sessão serializada em JSON, nos
     * testes eles podem vir como array em vez de ViewErrorBag.
     *
     * @return array<string, array<int, string>>
     */
    private function erros(): array
    {
        $erros = session('errors');
        if ($erros instanceof \Illuminate\Support\ViewErrorBag) {
            return $erros->getBag('default')->toArray();
        }

        return (array) ($erros['default']['messages'] ?? []);
    }

    private function usuario(Perfil $perfil, string $nome = 'Daniel Biondi', bool $com2fa = false): User
    {
        $usuario = User::factory()->create(['name' => $nome, 'password' => self::SENHA]);
        $usuario->forceFill(['perfil' => $perfil->value])->save();
        if ($com2fa) {
            $usuario->forceFill([
                'two_factor_secret' => encrypt(app(Google2FA::class)->generateSecretKey()),
                'two_factor_recovery_codes' => encrypt(json_encode(['RECUPERA-1'])),
                'two_factor_confirmed_at' => now(),
            ])->save();
        }

        return $usuario;
    }

    private function jaEntrouAntes(User $usuario): void
    {
        AuditoriaLog::registrar('login_sucesso', ['user_id' => $usuario->id, 'email' => $usuario->email]);
    }

    private function entrar(User $usuario, string $senha = self::SENHA)
    {
        return $this->post(route('login.store'), ['email' => $usuario->email, 'password' => $senha]);
    }

    /* ============================== Sucesso ============================== */

    public function test_login_da_boas_vindas_com_o_primeiro_nome(): void
    {
        $usuario = $this->usuario(Perfil::ResponsavelLegal);
        $this->jaEntrouAntes($usuario);

        $this->entrar($usuario)->assertRedirect(route('home'));

        $this->assertSame([[
            'tipo' => 'sucesso',
            'mensagem' => 'Que bom ter você por aqui.',
            'titulo' => 'Olá de novo, Daniel!',
        ]], $this->fila());
    }

    public function test_a_mensagem_aparece_na_proxima_pagina_e_uma_vez_so(): void
    {
        $usuario = $this->usuario(Perfil::ResponsavelLegal);
        $this->jaEntrouAntes($usuario);
        $this->entrar($usuario);

        $this->get(route('home'))->assertOk()->assertSee('Olá de novo, Daniel!');
        $this->get(route('home'))->assertOk()->assertDontSee('Olá de novo, Daniel!');
    }

    public function test_primeiro_acesso_da_familia_orienta_o_proximo_passo(): void
    {
        $usuario = $this->usuario(Perfil::ResponsavelLegal, 'Joana Pereira');

        $this->entrar($usuario)->assertRedirect(route('home'));

        $n = $this->fila()[0];
        $this->assertSame('Boas-vindas ao Ecoa, Joana!', $n['titulo']);
        $this->assertStringContainsString('exercícios para praticar em casa', $n['mensagem']);
        $this->assertStringContainsString('verificação em duas etapas', $n['mensagem']);
    }

    public function test_primeiro_acesso_do_profissional_vai_direto_ativar_o_2fa_com_um_aviso_so(): void
    {
        $usuario = $this->usuario(Perfil::Fonoaudiologo, 'Marina Souza');

        $this->entrar($usuario)->assertRedirect(route('security.index'));

        $this->assertCount(1, $this->fila());
        $this->assertSame('Boas-vindas ao Ecoa, Marina!', $this->fila()[0]['titulo']);
        $this->assertStringContainsString('O próximo passo é ativar a verificação em duas etapas', $this->fila()[0]['mensagem']);
        // Não passou pelo middleware do 2FA, então não há um segundo aviso repetido.
        $this->assertNull(session('status'));
    }

    public function test_login_com_2fa_da_boas_vindas_depois_do_codigo(): void
    {
        $usuario = $this->usuario(Perfil::Fonoaudiologo, 'Marina Souza', com2fa: true);
        $this->darConsentimento($usuario);
        $this->jaEntrouAntes($usuario);

        $this->entrar($usuario)->assertRedirect(route('two-factor.login'));
        $this->assertSame([], $this->fila(), 'Antes do código ainda não entrou: nada de boas-vindas.');

        $codigo = app(Google2FA::class)->getCurrentOtp(decrypt($usuario->two_factor_secret));
        $this->post(route('two-factor.login.store'), ['code' => $codigo])->assertRedirect(route('home'));

        $this->assertSame('Olá de novo, Marina!', $this->fila()[0]['titulo']);
    }

    public function test_cadastro_novo_e_tratado_como_primeiro_acesso(): void
    {
        $this->post(route('register'), [
            'name' => 'Carla Dias', 'email' => 'carla@exemplo.com',
            'password' => 'uma-senha-bem-longa-1', 'password_confirmation' => 'uma-senha-bem-longa-1',
            'aceite_lgpd' => '1',
        ])->assertRedirect();

        $this->assertSame('Boas-vindas ao Ecoa, Carla!', $this->fila()[0]['titulo']);
    }

    public function test_2fa_ativado_e_senha_alterada_tem_mensagem_de_sucesso(): void
    {
        session()->flash('status', 'two-factor-authentication-confirmed');
        $n = Notificacoes::daSessao()[0];
        $this->assertSame('sucesso', $n['tipo']);
        $this->assertStringStartsWith('Verificação em duas etapas ativada!', $n['mensagem']);

        $usuario = $this->usuario(Perfil::ResponsavelLegal);
        $this->darConsentimento($usuario);
        $this->actingAs($usuario)
            ->from(route('security.index'))
            ->put(route('user-password.update'), [
                'current_password' => self::SENHA,
                'password' => 'nova-senha-bem-longa-2',
                'password_confirmation' => 'nova-senha-bem-longa-2',
            ])->assertSessionHas('status', 'password-updated');
        $this->assertSame(['tipo' => 'sucesso', 'mensagem' => 'Senha alterada com sucesso. Use a nova senha no próximo acesso.'], Notificacoes::daSessao()[0]);
    }

    public function test_logout_confirma_que_a_sessao_foi_encerrada(): void
    {
        $usuario = $this->usuario(Perfil::ResponsavelLegal);
        $this->darConsentimento($usuario);

        $this->actingAs($usuario)->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertCookieExpired(SessaoExpirada::COOKIE);
        $this->assertGuest();

        $this->get(route('login'))->assertOk()->assertSee(MensagensDeAcesso::LOGOUT);
    }

    /* =========================== Erro e aviso =========================== */

    public function test_login_invalido_responde_igual_com_e_mail_existente_ou_inexistente(): void
    {
        $existente = $this->usuario(Perfil::ResponsavelLegal);

        $comConta = $this->from(route('login'))->post(route('login.store'), ['email' => $existente->email, 'password' => 'senha-errada']);
        $errosComConta = $this->erros();
        $filaComConta = $this->fila();
        $this->flushSession();

        $semConta = $this->from(route('login'))->post(route('login.store'), ['email' => 'ninguem@exemplo.com', 'password' => 'senha-errada']);
        $errosSemConta = $this->erros();

        $this->assertSame(['email' => [MensagensDeAcesso::LOGIN_INVALIDO]], $errosComConta);
        $this->assertSame($errosComConta, $errosSemConta, 'A mensagem tem que ser EXATAMENTE a mesma.');
        $this->assertSame($comConta->getStatusCode(), $semConta->getStatusCode());
        $this->assertSame($comConta->headers->get('Location'), $semConta->headers->get('Location'));
        $this->assertSame($filaComConta, $this->fila());
        $this->assertSame('E-mail ou senha incorretos.', __('auth.failed'));
        $this->assertGuest();
    }

    public function test_recuperacao_de_senha_responde_igual_com_ou_sem_conta(): void
    {
        Notification::fake();
        $existente = $this->usuario(Perfil::ResponsavelLegal);

        $respostas = [];
        foreach ([$existente->email, 'ninguem@exemplo.com', $existente->email] as $email) {
            // O terceiro pedido seguido para a mesma conta cai no "aguarde"
            // do Laravel, que só existe para conta existente: também tem que
            // responder igual.
            $this->flushSession();
            $r = $this->from(route('password.request'))->post(route('password.email'), ['email' => $email]);
            $respostas[] = [$r->getStatusCode(), $r->headers->get('Location'), $this->fila(), $this->erros()];
        }

        $this->assertSame($respostas[0], $respostas[1]);
        $this->assertSame($respostas[0], $respostas[2]);
        $this->assertSame([[
            'tipo' => 'info',
            'mensagem' => 'Se o e-mail estiver cadastrado, você vai receber as instruções para criar uma nova senha em alguns minutos. Confira também a caixa de spam.',
            'titulo' => 'Pedido recebido',
        ]], $respostas[0][2]);
        $this->assertSame([], $respostas[1][3], 'Sem erro de "e-mail não encontrado".');

        // O e-mail só vai para quem tem conta (enviado depois da resposta).
        // Obs.: nos testes a aplicação é a mesma entre requisições, então o
        // envio "depois da resposta" roda de novo a cada término; por isso
        // aqui não se conta quantas vezes, só para quem foi.
        Notification::assertSentTo($existente, ResetPassword::class);
        Notification::assertCount(Notification::sent($existente, ResetPassword::class)->count());
    }

    public function test_textos_do_broker_de_senhas_nao_revelam_se_a_conta_existe(): void
    {
        $this->assertSame(__('passwords.sent'), __('passwords.user'));
        $this->assertSame(__('passwords.sent'), __('passwords.throttled'));
        $this->assertStringNotContainsString('Não encontramos', __('passwords.user'));
    }

    public function test_codigo_2fa_errado_no_login_tem_mensagem_clara(): void
    {
        $usuario = $this->usuario(Perfil::ResponsavelLegal, com2fa: true);
        $this->entrar($usuario);

        $this->post(route('two-factor.login.store'), ['code' => '000000'])
            ->assertSessionHasErrors(['code' => 'Código incorreto ou expirado. O código muda a cada 30 segundos: digite o que aparece agora no aplicativo. Se continuar dando erro, confira se a data e a hora do celular estão no modo automático.']);
        $this->assertGuest();
    }

    public function test_bloqueio_por_tentativas_diz_quanto_falta_e_nao_fecha_sozinho(): void
    {
        foreach (['existe@exemplo.com', 'ninguem@exemplo.com'] as $email) {
            if ($email === 'existe@exemplo.com') {
                User::factory()->create(['email' => $email, 'password' => self::SENHA]);
            }
            $this->flushSession();

            for ($i = 0; $i < 6; $i++) {
                $resposta = $this->from(route('login'))->post(route('login.store'), ['email' => $email, 'password' => 'errada-'.$i]);
            }

            $resposta->assertRedirect(route('login'));
            $bloqueio = collect($this->fila())->firstWhere('titulo', 'Acesso pausado');
            $this->assertNotNull($bloqueio, "Bloqueio sem aviso para {$email}");
            $this->assertSame('erro', $bloqueio['tipo']);
            $this->assertTrue($bloqueio['fixa'], 'O aviso de bloqueio fica até a pessoa fechar.');
            $this->assertMatchesRegularExpression('/^Muitas tentativas de entrar em seguida\. Por segurança, novas tentativas estão pausadas\. Tente de novo em \d+ (segundos?|minutos?)\.$/', $bloqueio['mensagem']);
            $this->assertStringNotContainsString($email, $bloqueio['mensagem']);
            $mensagens[] = preg_replace('/\d+ (segundos?|minutos?)/', 'N', $bloqueio['mensagem']);
        }

        $this->assertSame($mensagens[0], $mensagens[1], 'Bloqueio igual para e-mail com ou sem conta.');
    }

    public function test_bloqueio_do_codigo_2fa_tambem_avisa_quanto_falta(): void
    {
        $usuario = $this->usuario(Perfil::ResponsavelLegal, com2fa: true);
        $this->entrar($usuario);

        for ($i = 0; $i < 6; $i++) {
            $resposta = $this->from(route('two-factor.login'))->post(route('two-factor.login.store'), ['code' => '00000'.$i]);
        }

        $resposta->assertRedirect(route('two-factor.login'));
        $bloqueio = collect($this->fila())->firstWhere('titulo', 'Acesso pausado');
        $this->assertTrue($bloqueio['fixa']);
        $this->assertStringStartsWith('Muitas tentativas com o código. Por segurança, aguarde ', $bloqueio['mensagem']);
    }

    public function test_tempo_para_tentar_de_novo_em_portugues(): void
    {
        $this->assertSame('1 segundo', MensagensDeAcesso::tempoParaTentarDeNovo(1));
        $this->assertSame('45 segundos', MensagensDeAcesso::tempoParaTentarDeNovo(45));
        $this->assertSame('1 minuto', MensagensDeAcesso::tempoParaTentarDeNovo(60));
        $this->assertSame('2 minutos', MensagensDeAcesso::tempoParaTentarDeNovo(61));
    }

    public function test_sessao_expirada_avisa_ao_voltar_para_o_login(): void
    {
        $usuario = $this->usuario(Perfil::ResponsavelLegal);
        $this->jaEntrouAntes($usuario);
        $this->entrar($usuario)->assertCookie(SessaoExpirada::COOKIE);

        // A sessão acabou (inatividade), mas o navegador ainda tem a marcação.
        auth()->forgetGuards();
        $this->flushSession();
        $this->withCookie(SessaoExpirada::COOKIE, '1')
            ->get(route('home'))
            ->assertRedirect(route('login'))
            ->assertCookieExpired(SessaoExpirada::COOKIE);

        $this->assertSame([[
            'tipo' => 'aviso',
            'mensagem' => MensagensDeAcesso::SESSAO_EXPIRADA,
            'titulo' => 'Sessão expirada',
        ]], $this->fila());
    }

    public function test_quem_nunca_entrou_nao_ve_aviso_de_sessao_expirada(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));

        $this->assertSame([], $this->fila());
    }

    public function test_formulario_com_pagina_expirada_volta_com_explicacao(): void
    {
        Route::post('/_teste-pagina-expirada', fn () => throw new TokenMismatchException)->middleware('web');

        $this->from(route('login'))->post('/_teste-pagina-expirada', ['email' => 'a@b.com', 'password' => 'x'])
            ->assertRedirect(route('login'))
            ->assertSessionHasInput('email', 'a@b.com')
            ->assertSessionMissing('_old_input.password');

        $this->assertSame(MensagensDeAcesso::PAGINA_EXPIRADA, $this->fila()[0]['mensagem']);
    }

    public function test_nenhuma_notificacao_expoe_dado_sensivel_ou_detalhe_tecnico(): void
    {
        $textos = [
            MensagensDeAcesso::RECUPERACAO_ENVIADA, MensagensDeAcesso::LOGIN_INVALIDO, MensagensDeAcesso::LOGOUT,
            MensagensDeAcesso::SESSAO_EXPIRADA, MensagensDeAcesso::PAGINA_EXPIRADA,
            MensagensDeAcesso::bloqueio(30), MensagensDeAcesso::bloqueio(30, 'codigo'),
            __('passwords.sent'), __('passwords.token'), __('auth.failed'),
            __('The provided two factor authentication code was invalid.'),
        ];

        foreach ($textos as $texto) {
            $this->assertDoesNotMatchRegularExpression('/@|exception|sql|stack|token|csrf|http|429|419|500|throttl|rate.?limit/i', $texto, $texto);
        }
    }
}
