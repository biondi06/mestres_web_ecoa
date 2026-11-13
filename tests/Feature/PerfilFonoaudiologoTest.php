<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\ComentarioPlano;
use App\Models\Crianca;
use App\Models\Fonoaudiologo;
use App\Models\PlanoTerapeutico;
use App\Models\ResponsavelLegal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Etapa 3 da interface: Meu perfil, segurança (senha), ficha com abas,
 * painel do dia a dia e estados vazios.
 */
class PerfilFonoaudiologoTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private User $marina;
    private Fonoaudiologo $fono;

    protected function setUp(): void
    {
        parent::setUp();
        $this->marina = $this->profissional(Perfil::Fonoaudiologo);
        $this->fono = Fonoaudiologo::create(['usuario_id' => $this->marina->id, 'registro_profissional' => 'CRFa 1']);
    }

    // ---------------- Meu perfil ----------------

    public function test_fonoaudiologo_edita_nome_crfa_e_especialidade_mas_nao_perfil_nem_email(): void
    {
        $emailOriginal = $this->marina->email;

        $this->actingAs($this->marina)->put('/perfil', [
            'name' => 'Marina S. Souza',
            'registro_profissional' => 'CRFa 2-99999',
            'especialidade' => 'Linguagem',
            'perfil' => 'administrador_ti',      // ignorado
            'email' => 'outro@exemplo.com',     // ignorado
        ])->assertRedirect('/perfil')->assertSessionHasNoErrors();

        $this->marina->refresh();
        $this->assertSame('Marina S. Souza', $this->marina->name);
        $this->assertSame('fonoaudiologo', $this->marina->perfil);
        $this->assertSame($emailOriginal, $this->marina->email);
        $this->assertSame('Linguagem', $this->fono->fresh()->especialidade);
        $this->assertSame('CRFa 2-99999', $this->fono->fresh()->registro_profissional);
    }

    public function test_crfa_e_obrigatorio_para_fonoaudiologo(): void
    {
        $this->actingAs($this->marina)->put('/perfil', ['name' => 'Marina', 'registro_profissional' => ''])
            ->assertSessionHasErrors('registro_profissional');
    }

    public function test_pagina_do_responsavel_nao_tem_dados_profissionais(): void
    {
        $this->actingAs($this->responsavel())->get('/perfil')
            ->assertOk()->assertSee('Dados pessoais')->assertDontSee('Registro no CRFa');
    }

    public function test_foto_fica_privada_e_cada_um_ve_so_a_propria(): void
    {
        Storage::fake('local');

        $this->actingAs($this->marina)->put('/perfil', [
            'name' => 'Marina', 'registro_profissional' => 'CRFa 1',
            'foto' => UploadedFile::fake()->createWithContent('eu.png', $this->pngValido(64, 64)),
        ])->assertSessionHasNoErrors();

        $caminho = $this->marina->fresh()->foto_caminho;
        Storage::disk('local')->assertExists($caminho);

        $this->actingAs($this->marina)->get('/perfil/foto')->assertOk();
        // A rota não recebe id: outra pessoa só consegue pedir a PRÓPRIA foto.
        $this->actingAs($this->responsavel())->get('/perfil/foto')->assertNotFound();

        $this->actingAs($this->marina)->delete('/perfil/foto')->assertRedirect('/perfil');
        Storage::disk('local')->assertMissing($caminho);
        $this->assertNull($this->marina->fresh()->foto_caminho);
    }

    public function test_arquivo_que_nao_e_imagem_e_recusado_como_foto(): void
    {
        $this->actingAs($this->marina)->put('/perfil', [
            'name' => 'Marina', 'registro_profissional' => 'CRFa 1',
            'foto' => UploadedFile::fake()->create('virus.php', 10, 'text/x-php'),
        ])->assertSessionHasErrors('foto');
    }

    public function test_rota_do_fortify_que_trocava_email_sem_senha_foi_desligada(): void
    {
        $this->actingAs($this->marina)
            ->put('/user/profile-information', ['name' => 'X', 'email' => 'invasor@exemplo.com'])
            ->assertNotFound();

        $this->assertNotSame('invasor@exemplo.com', $this->marina->fresh()->email);
    }

    // ---------------- Segurança: senha ----------------

    public function test_troca_de_senha_com_senha_atual_errada_mostra_erro_no_campo(): void
    {
        $this->marina->forceFill(['password' => Hash::make('SenhaAtual#2026')])->save();

        $this->actingAs($this->marina)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->from('/seguranca')
            ->followingRedirects()
            ->put('/user/password', [
                'current_password' => 'errada',
                'password' => 'NovaSenha#2026', 'password_confirmation' => 'NovaSenha#2026',
            ])
            ->assertOk()
            // O erro do bag "updatePassword" do Fortify chega ao componente de notificações.
            ->assertSee('"current_password":', false);

        $this->assertTrue(Hash::check('SenhaAtual#2026', $this->marina->fresh()->password));
    }

    public function test_troca_de_senha_correta(): void
    {
        $this->marina->forceFill(['password' => Hash::make('SenhaAtual#2026')])->save();

        $this->actingAs($this->marina)->from('/seguranca')->put('/user/password', [
            'current_password' => 'SenhaAtual#2026',
            'password' => 'NovaSenha#2026', 'password_confirmation' => 'NovaSenha#2026',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NovaSenha#2026', $this->marina->fresh()->password));
    }

    // ---------------- Ficha com abas ----------------

    public function test_ficha_tem_as_quatro_abas_e_o_conteudo_de_cada_uma(): void
    {
        [$crianca, $plano] = $this->criancaComPlano();

        $this->actingAs($this->marina)->get(route('criancas.show', $crianca))
            ->assertOk()
            ->assertSee('role="tablist"', false)
            ->assertSeeInOrder(['Visão geral', 'Plano', 'Exercícios', 'Evolução'])
            ->assertSee('id="aba-plano"', false)
            ->assertSee('Discussão do caso')
            ->assertSee('Registrar sessão')
            ->assertSee(route('planos.edit', $plano), false);
    }

    public function test_responsavel_ve_a_ficha_sem_discussao_e_registra_pratica_em_casa(): void
    {
        [$crianca] = $this->criancaComPlano();
        $mae = User::find($crianca->responsavel->usuario_id);

        $this->actingAs($mae)->get(route('criancas.show', $crianca))
            ->assertOk()
            ->assertDontSee('Discussão do caso')
            ->assertSee('Registrar prática em casa')
            ->assertDontSee('Editar dados');
    }

    public function test_apos_comentar_volta_para_a_ficha_na_aba_do_plano(): void
    {
        [$crianca, $plano] = $this->criancaComPlano();
        $ficha = route('criancas.show', $crianca);

        $this->actingAs($this->marina)->from($ficha)
            ->post(route('planos.comentarios.store', $plano), ['comentario' => 'Ok', '_aba' => 'plano'])
            ->assertRedirect($ficha.'#aba-plano');
    }

    public function test_aba_desconhecida_e_ignorada(): void
    {
        [$crianca, $plano] = $this->criancaComPlano();
        $ficha = route('criancas.show', $crianca);

        $this->actingAs($this->marina)->from($ficha)
            ->post(route('planos.comentarios.store', $plano), ['comentario' => 'Ok', '_aba' => '"><script>'])
            ->assertRedirect($ficha);
    }

    public function test_crianca_sem_plano_mostra_estado_vazio_com_acao(): void
    {
        $crianca = $this->crianca();

        $this->actingAs($this->marina)->get(route('criancas.show', $crianca))
            ->assertSee('Esta criança ainda não tem plano terapêutico')
            ->assertSee('Criar o primeiro plano');
    }

    // ---------------- Painel ----------------

    public function test_painel_sem_criancas_orienta_o_primeiro_cadastro(): void
    {
        $this->actingAs($this->marina)->get('/home')
            ->assertSee('Nenhuma criança cadastrada ainda')
            ->assertSee('Cadastrar a primeira criança');
    }

    public function test_painel_marca_comentarios_novos_desde_o_ultimo_acesso(): void
    {
        [, $plano] = $this->criancaComPlano();
        $paulo = $this->profissional(Perfil::Fonoaudiologo);
        $fonoPaulo = Fonoaudiologo::create(['usuario_id' => $paulo->id, 'registro_profissional' => 'CRFa 2']);
        $plano->crianca->fonoaudiologos()->attach($fonoPaulo->id, ['papel' => 'colaborador']);

        // Acesso anterior há 3 dias, acesso atual agora.
        $this->login(now()->subDays(3));
        ComentarioPlano::create(['plano_id' => $plano->id, 'fonoaudiologo_id' => $fonoPaulo->id, 'comentario' => 'Antigo', 'data_hora' => now()->subDays(5)]);
        ComentarioPlano::create(['plano_id' => $plano->id, 'fonoaudiologo_id' => $fonoPaulo->id, 'comentario' => 'Novo', 'data_hora' => now()->subDay()]);
        $this->login(now());

        $this->actingAs($this->marina)->get('/home')
            ->assertSee('1 comentário novo')
            ->assertSee('Últimas evoluções registradas');
    }

    // ---------------- auxiliares ----------------

    /**
     * PNG real (cinza) montado byte a byte. Evita depender da extensão GD,
     * que o UploadedFile::fake()->image() exige e nem todo PHP tem.
     */
    private function pngValido(int $largura, int $altura): string
    {
        $bloco = fn (string $tipo, string $dados) => pack('N', strlen($dados)).$tipo.$dados.pack('N', crc32($tipo.$dados));
        $linhas = str_repeat("\x00".str_repeat("\x80", $largura), $altura); // filtro 0 + pixels cinza

        return "\x89PNG\r\n\x1a\n"
            .$bloco('IHDR', pack('NNCCCCC', $largura, $altura, 8, 0, 0, 0, 0))
            .$bloco('IDAT', gzcompress($linhas))
            .$bloco('IEND', '');
    }

    private function login(\DateTimeInterface $quando): void
    {
        $this->travelTo($quando);
        AuditoriaLog::registrar('login_sucesso', ['user_id' => $this->marina->id, 'email' => $this->marina->email]);
        $this->travelBack();
    }

    private function crianca(): Crianca
    {
        $mae = $this->responsavel();
        $resp = ResponsavelLegal::create(['usuario_id' => $mae->id, 'nome' => 'Mãe', 'contato' => '1', 'email' => $mae->email]);
        $crianca = Crianca::create(['nome' => 'Lucas', 'data_nascimento' => '2021-01-01', 'responsavel_legal_id' => $resp->id]);
        $crianca->fonoaudiologos()->attach($this->fono->id, ['papel' => 'responsavel']);

        return $crianca;
    }

    /** @return array{0: Crianca, 1: PlanoTerapeutico} */
    private function criancaComPlano(): array
    {
        $crianca = $this->crianca();
        $plano = PlanoTerapeutico::create([
            'crianca_id' => $crianca->id, 'fonoaudiologo_responsavel_id' => $this->fono->id,
            'tipo_dificuldade' => 'Troca fonológica', 'fonemas_alvo' => '/r/', 'metas' => 'Meta',
            'status' => 'ativo', 'data_criacao' => now()->subDays(10)->toDateString(),
        ]);

        return [$crianca, $plano];
    }
}
