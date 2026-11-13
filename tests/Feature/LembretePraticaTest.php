<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\Crianca;
use App\Models\Exercicio;
use App\Models\Fonoaudiologo;
use App\Models\LembreteEnviado;
use App\Models\PlanoExercicio;
use App\Models\PlanoTerapeutico;
use App\Models\RegistroEvolucao;
use App\Models\ResponsavelLegal;
use App\Models\User;
use App\Notifications\LembretePraticaNotification;
use App\Support\LembretePratica;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Lembrete semanal por e-mail para a família que passou a semana anterior
 * sem registrar prática em casa.
 *
 * "Agora" nos testes: segunda, 16/11/2026, 9h em Brasília (12h UTC).
 * Semana avaliada: 09/11 (segunda) a 15/11 (domingo).
 */
class LembretePraticaTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private User $marina;
    private Fonoaudiologo $fono;
    private Exercicio $exercicio;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-16 12:00:00');
        Notification::fake();

        $this->marina = $this->profissional(Perfil::Fonoaudiologo);
        $this->fono = Fonoaudiologo::create(['usuario_id' => $this->marina->id, 'registro_profissional' => 'CRFa 1']);
        $this->exercicio = Exercicio::create(['nome' => 'Motorzinho', 'fonema' => '/r/', 'dificuldade' => 'iniciante', 'instrucoes' => 'x']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Família com uma criança e plano ativo com exercício. */
    private function familia(string $nomeCrianca = 'Lucas Pereira', array $plano = [], bool $exercicio = true): array
    {
        $usuario = $this->responsavel();
        $responsavel = ResponsavelLegal::create(['usuario_id' => $usuario->id, 'nome' => $usuario->name, 'contato' => '1', 'email' => $usuario->email]);
        $crianca = $this->crianca($responsavel, $nomeCrianca, $plano, $exercicio);

        return [$usuario, $responsavel, $crianca];
    }

    private function crianca(ResponsavelLegal $responsavel, string $nome, array $plano = [], bool $exercicio = true): Crianca
    {
        $crianca = Crianca::create(['nome' => $nome, 'data_nascimento' => '2021-01-01', 'responsavel_legal_id' => $responsavel->id]);
        $crianca->fonoaudiologos()->attach($this->fono->id, ['papel' => 'responsavel']);
        $p = PlanoTerapeutico::create($plano + [
            'crianca_id' => $crianca->id, 'fonoaudiologo_responsavel_id' => $this->fono->id,
            'tipo_dificuldade' => 'DIFICULDADE-SIGILOSA', 'fonemas_alvo' => '/r/', 'metas' => 'META-SIGILOSA',
            'status' => 'ativo', 'data_criacao' => '2026-10-01',
        ]);
        if ($exercicio) {
            PlanoExercicio::create(['plano_id' => $p->id, 'exercicio_id' => $this->exercicio->id, 'data_atribuicao' => '2026-10-01']);
        }

        return $crianca;
    }

    private function registro(Crianca $crianca, string $data, string $origem = RegistroEvolucao::ORIGEM_CASA): void
    {
        RegistroEvolucao::create([
            'crianca_id' => $crianca->id, 'plano_id' => $crianca->planos()->first()->id, 'relator_id' => $this->marina->id,
            'data_registro' => $data, 'origem' => $origem, 'observacoes' => 'x',
        ]);
    }

    // ------------------------------------------------------------------

    public function test_a_semana_avaliada_e_a_anterior_inteira_no_horario_de_brasilia(): void
    {
        [$inicio, $fim] = LembretePratica::semanaAnterior();
        $this->assertSame(['2026-11-09', '2026-11-15'], [$inicio->toDateString(), $fim->toDateString()]);

        // Segunda 01h UTC ainda é domingo 22h em Brasília: a semana avaliada é a de 02/11.
        [$inicio] = LembretePratica::semanaAnterior(Carbon::parse('2026-11-16 01:00:00', 'UTC'));
        $this->assertSame('2026-11-02', $inicio->toDateString());
    }

    public function test_familia_sem_pratica_na_semana_recebe_e_fica_registrado(): void
    {
        [$usuario, $responsavel] = $this->familia();

        $this->artisan('ecoa:lembrar-pratica')
            ->expectsOutput('Semana de 09/11/2026: 1 lembrete(s) enviado(s), 0 falha(s).')
            ->assertSuccessful();

        Notification::assertSentTo($usuario, LembretePraticaNotification::class);
        $this->assertSame('2026-11-09', LembreteEnviado::sole()->semana->toDateString());
        $this->assertSame($responsavel->id, LembreteEnviado::sole()->responsavel_legal_id);

        $log = AuditoriaLog::where('evento', 'lembretes_pratica_enviados')->sole();
        $this->assertSame(['total' => 1], $log->detalhes);
        $this->assertNull(AuditoriaLog::verificarIntegridade()['adulterado']);
    }

    public function test_quem_nao_deve_receber_nao_recebe(): void
    {
        [$praticou, , $c1] = $this->familia('Ana');
        $this->registro($c1, '2026-11-15');                                   // domingo da semana: conta

        [$soSessao, , $c2] = $this->familia('Bia');
        $this->registro($c2, '2026-11-12', RegistroEvolucao::ORIGEM_SESSAO);  // sessão não é prática em casa

        [$praticouFora, , $c3] = $this->familia('Caio');
        $this->registro($c3, '2026-11-16');                                   // hoje: fora da semana avaliada

        [$planoNovo] = $this->familia('Davi', ['data_criacao' => '2026-11-10']); // plano começou no meio da semana
        [$semExercicio] = $this->familia('Eva', [], exercicio: false);         // nada para praticar
        [$pausado] = $this->familia('Fabio', ['status' => 'pausado']);

        [$desligou, $respDesligou] = $this->familia('Gabi');
        $respDesligou->update(['lembrete_semanal' => false]);

        [$revogou] = $this->familia('Hugo');
        $revogou->consentimentos()->update(['revogado_em' => now()]);

        [$desativada] = $this->familia('Iris');
        $desativada->delete();

        $this->artisan('ecoa:lembrar-pratica')->assertSuccessful();

        Notification::assertSentTo([$soSessao, $praticouFora], LembretePraticaNotification::class);
        foreach ([$praticou, $planoNovo, $semExercicio, $pausado, $desligou, $revogou, $desativada] as $naoRecebe) {
            Notification::assertNotSentTo($naoRecebe, LembretePraticaNotification::class);
        }
        Notification::assertCount(2);
    }

    public function test_um_email_por_familia_so_com_primeiro_nome_e_nada_clinico(): void
    {
        [$usuario, $responsavel] = $this->familia('Lucas Pereira');
        $this->crianca($responsavel, 'Ana Pereira');

        $this->artisan('ecoa:lembrar-pratica')->assertSuccessful();

        Notification::assertSentToTimes($usuario, LembretePraticaNotification::class, 1);
        Notification::assertSentTo($usuario, function (LembretePraticaNotification $n) use ($usuario) {
            $mail = $n->toMail($usuario);
            $texto = implode("\n", array_merge([$mail->subject, $mail->greeting], $mail->introLines, $mail->outroLines));

            $this->assertStringContainsString('Na semana de 09/11 a 15/11, não encontramos registro de prática em casa para Ana e Lucas.', $texto);
            $this->assertSame(route('home'), $mail->actionUrl);
            foreach (['Pereira', 'DIFICULDADE-SIGILOSA', 'META-SIGILOSA', '/r/', 'Motorzinho'] as $proibido) {
                $this->assertStringNotContainsString($proibido, $texto);
            }

            return true;
        });
        $this->assertSame(2, LembreteEnviado::sole()->criancas);
    }

    public function test_nao_envia_duas_vezes_na_mesma_semana(): void
    {
        [$usuario] = $this->familia();

        $this->artisan('ecoa:lembrar-pratica')->assertSuccessful();
        $this->artisan('ecoa:lembrar-pratica')->expectsOutput('Semana de 09/11/2026: 0 lembrete(s) enviado(s), 0 falha(s).');

        Notification::assertSentToTimes($usuario, LembretePraticaNotification::class, 1);

        // Na semana seguinte, se continuar sem prática, recebe de novo.
        Carbon::setTestNow('2026-11-23 12:00:00');
        $this->artisan('ecoa:lembrar-pratica')->assertSuccessful();
        Notification::assertSentToTimes($usuario, LembretePraticaNotification::class, 2);
    }

    public function test_simular_so_conta_sem_enviar_nem_registrar(): void
    {
        $this->familia();

        $this->artisan('ecoa:lembrar-pratica --simular')
            ->expectsOutput('Semana de 09/11/2026: 1 família(s) receberiam o lembrete.')
            ->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertSame(0, LembreteEnviado::count());
        $this->assertSame(0, AuditoriaLog::where('evento', 'lembretes_pratica_enviados')->count());
    }

    public function test_interruptor_geral_desliga_o_envio(): void
    {
        $this->familia();
        config(['ecoa.lembrete_semanal' => false]);

        $this->artisan('ecoa:lembrar-pratica')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_esta_agendado_para_segunda_as_9h_de_brasilia(): void
    {
        $evento = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command, 'ecoa:lembrar-pratica'));

        $this->assertNotNull($evento, 'comando agendado');
        $this->assertSame('0 9 * * 1', $evento->expression);
        $this->assertSame('America/Sao_Paulo', $evento->timezone);
    }

    public function test_familia_liga_e_desliga_o_lembrete_em_meu_perfil(): void
    {
        [$usuario, $responsavel] = $this->familia();

        $this->actingAs($usuario)->get('/perfil')->assertOk()->assertSee('Lembretes por e-mail');

        // Caixa desmarcada (o campo não vai no formulário) = desligado.
        $this->actingAs($usuario)->put('/perfil', ['name' => $usuario->name])->assertSessionHasNoErrors();
        $this->assertFalse($responsavel->fresh()->lembrete_semanal);

        $this->actingAs($usuario)->put('/perfil', ['name' => $usuario->name, 'lembrete_semanal' => '1']);
        $this->assertTrue($responsavel->fresh()->lembrete_semanal);

        // Profissional não tem a opção.
        $this->actingAs($this->marina)->get('/perfil')->assertOk()->assertDontSee('Lembretes por e-mail');
    }
}
