<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\ComentarioPlano;
use App\Models\ConviteAcesso;
use App\Models\Crianca;
use App\Models\Exercicio;
use App\Models\Fonoaudiologo;
use App\Models\PlanoExercicio;
use App\Models\PlanoTerapeutico;
use App\Models\RegistroEvolucao;
use App\Models\ResponsavelLegal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Etapa 3: o perfil Fonoaudiólogo de ponta a ponta, pelas rotas HTTP
 * (o mesmo caminho do navegador). Também renderiza as telas, para pegar
 * erros de Blade.
 */
class FonoaudiologoFluxoTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private User $marina;
    private User $paulo;
    private Fonoaudiologo $fonoMarina;
    private Fonoaudiologo $fonoPaulo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->marina = $this->profissional(Perfil::Fonoaudiologo);
        $this->paulo = $this->profissional(Perfil::Fonoaudiologo);
        $this->fonoMarina = Fonoaudiologo::create(['usuario_id' => $this->marina->id, 'registro_profissional' => 'CRFa 1']);
        $this->fonoPaulo = Fonoaudiologo::create(['usuario_id' => $this->paulo->id, 'registro_profissional' => 'CRFa 2']);
    }

    // ---------------- Cadastro de criança e convite ao responsável ----------------

    public function test_cadastra_crianca_e_convida_responsavel_novo(): void
    {
        $resposta = $this->actingAs($this->marina)->post('/criancas', $this->dadosCrianca('Mae.Nova@Exemplo.com'));

        $crianca = Crianca::firstOrFail();
        $resposta->assertRedirect(route('criancas.show', $crianca));
        $resposta->assertSessionHas('convite_link'); // sem envio real em teste, o link aparece

        $this->assertSame('responsavel', $crianca->papelDoFonoaudiologo($this->marina));
        $this->assertNull($crianca->responsavel->usuario_id, 'responsável fica sem conta até usar o convite');
        $this->assertSame('mae.nova@exemplo.com', $crianca->responsavel->email);
        $this->assertTrue(ConviteAcesso::where('email', 'mae.nova@exemplo.com')
            ->where('perfil', Perfil::ResponsavelLegal->value)->exists());
    }

    public function test_irmao_reaproveita_o_mesmo_responsavel_sem_novo_convite(): void
    {
        $this->actingAs($this->marina)->post('/criancas', $this->dadosCrianca('mae@exemplo.com', 'Lucas'));
        $this->actingAs($this->marina)->post('/criancas', $this->dadosCrianca('mae@exemplo.com', 'Sofia'));

        $this->assertSame(1, ResponsavelLegal::count());
        $this->assertSame(2, Crianca::count());
        $this->assertSame(1, ConviteAcesso::count());
    }

    public function test_email_de_conta_profissional_nao_vira_responsavel(): void
    {
        $this->actingAs($this->marina)
            ->post('/criancas', $this->dadosCrianca($this->paulo->email))
            ->assertSessionHasErrors('responsavel_email');

        $this->assertSame(0, Crianca::count());
    }

    public function test_responsavel_que_usa_o_convite_passa_a_ver_a_crianca(): void
    {
        $this->actingAs($this->marina)->post('/criancas', $this->dadosCrianca('mae@exemplo.com'));
        $link = session('convite_link');
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        auth()->logout();

        $this->post('/register', [
            'name' => 'Mãe', 'email' => 'mae@exemplo.com',
            'password' => 'Senha#Forte2026', 'password_confirmation' => 'Senha#Forte2026',
            'aceite_lgpd' => '1', 'convite' => $query['convite'],
        ])->assertSessionHasNoErrors();

        $mae = User::where('email', 'mae@exemplo.com')->firstOrFail();
        $this->assertSame(Perfil::ResponsavelLegal->value, $mae->perfil);
        $this->assertSame(['Criança Teste'], Crianca::visiveisPara($mae)->pluck('nome')->all());
    }

    public function test_cadastro_aberto_com_o_mesmo_email_nao_liga_a_crianca(): void
    {
        // Sem convite não há prova de posse do e-mail: ligar seria vazar dado de outra família.
        $this->actingAs($this->marina)->post('/criancas', $this->dadosCrianca('mae@exemplo.com'));
        auth()->logout();

        $this->post('/register', [
            'name' => 'Impostor', 'email' => 'mae@exemplo.com',
            'password' => 'Senha#Forte2026', 'password_confirmation' => 'Senha#Forte2026',
            'aceite_lgpd' => '1',
        ]);

        $impostor = User::where('email', 'mae@exemplo.com')->firstOrFail();
        $this->assertNull(ResponsavelLegal::first()->usuario_id);
        $this->assertSame([], Crianca::visiveisPara($impostor)->pluck('nome')->all());
    }

    // ---------------- Isolamento entre casos ----------------

    public function test_fonoaudiologo_recebe_403_na_crianca_que_nao_atende(): void
    {
        [$crianca] = $this->cenario();
        $coordenadora = $this->profissional(Perfil::CoordenadorClinico);
        $admin = $this->profissional(Perfil::AdministradorTi);
        $estranho = $this->profissional(Perfil::Fonoaudiologo);
        Fonoaudiologo::create(['usuario_id' => $estranho->id, 'registro_profissional' => 'CRFa 3']);

        $this->actingAs($estranho)->get(route('criancas.show', $crianca))->assertForbidden();
        $this->actingAs($admin)->get(route('criancas.show', $crianca))->assertForbidden();
        $this->actingAs($coordenadora)->get(route('criancas.show', $crianca))->assertOk();
        $this->actingAs($coordenadora)->post('/criancas', $this->dadosCrianca('x@exemplo.com'))->assertForbidden();
    }

    // ---------------- Plano terapêutico ----------------

    public function test_cria_plano_e_respeita_um_plano_ativo_por_crianca(): void
    {
        [$crianca, $plano] = $this->cenario();

        $this->actingAs($this->marina)->post(route('planos.store', $crianca), $this->dadosPlano('ativo'))
            ->assertSessionHasErrors('status');

        $this->actingAs($this->marina)->post(route('planos.store', $crianca), $this->dadosPlano('pausado'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $crianca->planos()->count());
        $this->assertSame(1, $crianca->planos()->where('status', 'ativo')->count());
    }

    public function test_colaborador_nao_edita_plano_mas_comenta(): void
    {
        [, $plano] = $this->cenario();

        $this->actingAs($this->paulo)->put(route('planos.update', $plano), $this->dadosPlano('ativo'))->assertForbidden();

        $this->actingAs($this->paulo)->post(route('planos.comentarios.store', $plano), ['comentario' => 'Sugiro vibração.'])
            ->assertRedirect();

        $comentario = ComentarioPlano::firstOrFail();
        $this->assertSame('Sugiro vibração.', $comentario->comentario);
        $this->assertNotSame('Sugiro vibração.', \DB::table('comentario_planos')->value('comentario'), 'texto criptografado no banco');
    }

    public function test_atribui_exercicio_uma_vez_so(): void
    {
        [, $plano] = $this->cenario();
        $outro = Exercicio::create(['nome' => 'Cobrinha', 'fonema' => '/s/', 'dificuldade' => 'iniciante', 'instrucoes' => 'x']);

        $this->actingAs($this->marina)->post(route('planos.exercicios.store', $plano), ['exercicio_id' => $outro->id])->assertSessionHasNoErrors();
        $this->actingAs($this->marina)->post(route('planos.exercicios.store', $plano), ['exercicio_id' => $outro->id])->assertSessionHasErrors('exercicio_id');
        $this->actingAs($this->paulo)->post(route('planos.exercicios.store', $plano), ['exercicio_id' => $outro->id])->assertForbidden();
    }

    // ---------------- Diário de evolução ----------------

    public function test_registra_sessao_e_descarta_exercicio_de_fora_do_plano(): void
    {
        [, $plano, $exercicio] = $this->cenario();
        $deFora = Exercicio::create(['nome' => 'Fora', 'fonema' => '/l/', 'dificuldade' => 'iniciante', 'instrucoes' => 'x']);

        $this->actingAs($this->paulo)->post(route('planos.evolucoes.store', $plano), [
            'data_registro' => now()->toDateString(),
            'observacoes' => 'Boa sessão.',
            'exercicios' => [
                $exercicio->id => ['feito' => '1', 'correto' => '1'],
                $deFora->id => ['feito' => '1'],
            ],
        ])->assertSessionHasNoErrors();

        $registro = RegistroEvolucao::firstOrFail();
        $this->assertSame(RegistroEvolucao::ORIGEM_SESSAO, $registro->origem);
        $this->assertSame([$exercicio->id], $registro->exerciciosRealizados->pluck('exercicio_id')->all());
        $this->assertTrue($registro->exerciciosRealizados->first()->realizado_corretamente);
    }

    public function test_registro_vazio_ou_no_futuro_e_recusado(): void
    {
        [, $plano] = $this->cenario();

        $this->actingAs($this->marina)->post(route('planos.evolucoes.store', $plano), ['data_registro' => now()->toDateString()])
            ->assertSessionHasErrors('observacoes');
        $this->actingAs($this->marina)->post(route('planos.evolucoes.store', $plano), ['data_registro' => now()->addDay()->toDateString(), 'observacoes' => 'x'])
            ->assertSessionHasErrors('data_registro');
    }

    public function test_responsavel_registra_como_casa_mesmo_tentando_forjar_a_origem(): void
    {
        [, $plano, $exercicio, $mae] = $this->cenario();

        $this->actingAs($mae)->post(route('planos.evolucoes.store', $plano), [
            'data_registro' => now()->toDateString(),
            'origem' => 'sessao', // ignorado: a origem vem do perfil
            'exercicios' => [$exercicio->id => ['feito' => '1']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(RegistroEvolucao::ORIGEM_CASA, RegistroEvolucao::firstOrFail()->origem);
    }

    // ---------------- Biblioteca e vídeos ----------------

    public function test_biblioteca_filtra_por_fonema_e_dificuldade(): void
    {
        $this->cenario();
        Exercicio::create(['nome' => 'Cobrinha', 'fonema' => '/s/', 'dificuldade' => 'avancado', 'instrucoes' => 'x']);

        $this->actingAs($this->marina)->get('/biblioteca?fonema='.urlencode('/r/'))
            ->assertOk()->assertSee('Motorzinho')->assertDontSee('Cobrinha');
        $this->actingAs($this->marina)->get('/biblioteca?dificuldade=avancado')
            ->assertOk()->assertSee('Cobrinha')->assertDontSee('Motorzinho');
    }

    public function test_video_fica_privado_e_so_quem_pode_ver_o_exercicio_assiste(): void
    {
        Storage::fake('local');
        [, , $exercicio, $mae] = $this->cenario();
        $naoAtribuido = Exercicio::create(['nome' => 'Cobrinha', 'fonema' => '/s/', 'dificuldade' => 'iniciante', 'instrucoes' => 'x']);

        $this->actingAs($this->marina)->post(route('videos.store', $naoAtribuido), [
            'titulo' => 'Demonstração',
            'arquivo' => UploadedFile::fake()->create('demo.mp4', 500, 'video/mp4'),
        ])->assertSessionHasNoErrors();

        $video = $naoAtribuido->videos()->firstOrFail();
        Storage::disk('local')->assertExists($video->arquivo_url);

        $this->actingAs($this->marina)->get(route('videos.show', $video))->assertOk();
        // A mãe não tem esse exercício no plano do filho: não assiste.
        $this->actingAs($mae)->get(route('videos.show', $video))->assertForbidden();
    }

    public function test_arquivo_que_nao_e_video_e_recusado(): void
    {
        Storage::fake('local');
        [, , $exercicio] = $this->cenario();

        $this->actingAs($this->marina)->post(route('videos.store', $exercicio), [
            'titulo' => 'x',
            'arquivo' => UploadedFile::fake()->create('script.php', 10, 'text/x-php'),
        ])->assertSessionHasErrors('arquivo');
    }

    // ---------------- Telas renderizam ----------------

    public function test_telas_do_fonoaudiologo_abrem_sem_erro(): void
    {
        [$crianca, $plano, $exercicio] = $this->cenario();

        foreach ([
            '/home', '/criancas', '/criancas/nova', route('criancas.show', $crianca), route('criancas.edit', $crianca),
            route('planos.create', $crianca), route('planos.show', $plano), route('planos.edit', $plano),
            '/biblioteca', '/biblioteca/novo', route('exercicios.show', $exercicio), route('exercicios.edit', $exercicio),
        ] as $url) {
            $this->actingAs($this->marina)->get($url)->assertOk();
        }

        $this->actingAs($this->marina)->get('/home')->assertSee('Lucas')->assertSee('crianças acompanhadas');
    }

    // ---------------- auxiliares ----------------

    /**
     * Lucas: Marina responsável, Paulo colaborador, plano ativo com o
     * exercício "Motorzinho". Mãe com conta ativa.
     *
     * @return array{0: Crianca, 1: PlanoTerapeutico, 2: Exercicio, 3: User}
     */
    private function cenario(): array
    {
        $mae = $this->responsavel();
        $resp = ResponsavelLegal::create(['usuario_id' => $mae->id, 'nome' => 'Mãe', 'contato' => '1', 'email' => $mae->email]);
        $crianca = Crianca::create(['nome' => 'Lucas', 'data_nascimento' => '2021-01-01', 'responsavel_legal_id' => $resp->id]);
        $crianca->fonoaudiologos()->attach([$this->fonoMarina->id => ['papel' => 'responsavel'], $this->fonoPaulo->id => ['papel' => 'colaborador']]);

        $plano = PlanoTerapeutico::create([
            'crianca_id' => $crianca->id, 'fonoaudiologo_responsavel_id' => $this->fonoMarina->id,
            'tipo_dificuldade' => 'Troca fonológica', 'fonemas_alvo' => '/r/', 'metas' => 'Produzir /r/',
            'status' => 'ativo', 'data_criacao' => now()->subDays(10)->toDateString(),
        ]);

        $exercicio = Exercicio::create(['nome' => 'Motorzinho', 'fonema' => '/r/', 'dificuldade' => 'iniciante', 'instrucoes' => 'Vibre a língua.']);
        PlanoExercicio::create(['plano_id' => $plano->id, 'exercicio_id' => $exercicio->id, 'data_atribuicao' => now()->toDateString()]);

        return [$crianca, $plano, $exercicio, $mae];
    }

    /** @return array<string, string> */
    private function dadosCrianca(string $emailResponsavel, string $nome = 'Criança Teste'): array
    {
        return [
            'nome' => $nome,
            'data_nascimento' => now()->subYears(5)->toDateString(),
            'responsavel_nome' => 'Responsável Teste',
            'responsavel_email' => $emailResponsavel,
            'responsavel_contato' => '(11) 90000-0000',
        ];
    }

    /** @return array<string, string> */
    private function dadosPlano(string $status): array
    {
        return ['tipo_dificuldade' => 'Ceceio', 'fonemas_alvo' => '/s/', 'metas' => 'Meta', 'status' => $status];
    }
}
