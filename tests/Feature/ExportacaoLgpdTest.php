<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\ComentarioPlano;
use App\Models\Crianca;
use App\Models\Exercicio;
use App\Models\Fonoaudiologo;
use App\Models\LembreteEnviado;
use App\Models\PlanoExercicio;
use App\Models\PlanoTerapeutico;
use App\Models\RegistroEvolucao;
use App\Models\RegistroExercicioRealizado;
use App\Models\ResponsavelLegal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaUsuarios;
use Tests\TestCase;

/**
 * Exportação dos dados do titular (requisito 4.9). Para o responsável legal,
 * inclui os dados da criança que ele representa (LGPD art. 14 + art. 18) e
 * as comunicações recebidas, mas não a discussão interna dos profissionais.
 */
class ExportacaoLgpdTest extends TestCase
{
    use CriaUsuarios, RefreshDatabase;

    private function exportar(User $usuario): string
    {
        return $this->actingAs($usuario)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('lgpd.exportar'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->getContent();
    }

    public function test_familia_exporta_os_dados_da_crianca_sem_a_discussao_interna(): void
    {
        $marina = $this->profissional(Perfil::Fonoaudiologo);
        $fono = Fonoaudiologo::create(['usuario_id' => $marina->id, 'registro_profissional' => 'CRFa 1']);
        $mae = $this->responsavel();
        $familia = ResponsavelLegal::create(['usuario_id' => $mae->id, 'nome' => 'Mãe', 'contato' => '1', 'email' => $mae->email]);

        $lucas = Crianca::create(['nome' => 'Lucas Pereira', 'data_nascimento' => '2021-03-05', 'responsavel_legal_id' => $familia->id]);
        $lucas->fonoaudiologos()->attach($fono->id, ['papel' => 'responsavel']);
        $plano = PlanoTerapeutico::create([
            'crianca_id' => $lucas->id, 'fonoaudiologo_responsavel_id' => $fono->id,
            'tipo_dificuldade' => 'Troca fonológica', 'fonemas_alvo' => '/r/',
            'metas' => "Produzir /r/ em palavras\nProduzir /r/ em frases", 'status' => 'ativo', 'data_criacao' => '2026-10-01',
        ]);
        $plano->sincronizarMetas();
        $plano->metasAcompanhadas()->first()->update(['atingida_em' => '2026-11-02']);
        $exercicio = Exercicio::create(['nome' => 'Motorzinho', 'fonema' => '/r/', 'dificuldade' => 'iniciante', 'instrucoes' => 'x']);
        PlanoExercicio::create(['plano_id' => $plano->id, 'exercicio_id' => $exercicio->id, 'data_atribuicao' => '2026-10-01']);
        $registro = RegistroEvolucao::create([
            'crianca_id' => $lucas->id, 'plano_id' => $plano->id, 'relator_id' => $mae->id,
            'data_registro' => '2026-11-03', 'origem' => RegistroEvolucao::ORIGEM_CASA, 'observacoes' => 'Fez brincando.',
        ]);
        RegistroExercicioRealizado::create(['registro_evolucao_id' => $registro->id, 'exercicio_id' => $exercicio->id, 'realizado_corretamente' => true]);
        ComentarioPlano::create(['plano_id' => $plano->id, 'fonoaudiologo_id' => $fono->id, 'comentario' => 'DISCUSSAO-INTERNA', 'data_hora' => now()]);
        LembreteEnviado::create(['responsavel_legal_id' => $familia->id, 'semana' => '2026-11-09', 'criancas' => 1, 'enviado_em' => now()]);

        // Outra família: não pode aparecer.
        $outraMae = $this->responsavel();
        $outra = ResponsavelLegal::create(['usuario_id' => $outraMae->id, 'nome' => 'Outra', 'contato' => '2', 'email' => $outraMae->email]);
        Crianca::create(['nome' => 'CRIANCA-DE-OUTRA-FAMILIA', 'data_nascimento' => '2020-01-01', 'responsavel_legal_id' => $outra->id]);

        $texto = $this->exportar($mae);

        foreach ([
            'CRIANÇAS SOB A SUA RESPONSABILIDADE',
            'Criança: Lucas Pereira',
            'Data de nascimento: 05/03/2021',
            'Dificuldade: Troca fonológica',
            '- Produzir /r/ em palavras [atingida em 02/11/2026]',
            '- Produzir /r/ em frases [em andamento]',
            'Exercícios: Motorzinho',
            '03/11/2026 · em casa · por '.$mae->name,
            'Exercícios: Motorzinho (correto)',
            'Observações: Fez brincando.',
            'Lembrete semanal por e-mail: ligado',
            'Lembretes enviados: semana de 09/11/2026',
        ] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
        $this->assertStringNotContainsString('DISCUSSAO-INTERNA', $texto);
        $this->assertStringNotContainsString('CRIANCA-DE-OUTRA-FAMILIA', $texto);

        $this->assertSame(1, AuditoriaLog::where('evento', 'lgpd_exportacao')->where('user_id', $mae->id)->count());
    }

    public function test_profissional_exporta_so_os_proprios_dados_de_conta(): void
    {
        $marina = $this->profissional(Perfil::Fonoaudiologo);

        $texto = $this->exportar($marina);

        $this->assertStringContainsString('DADOS DA CONTA', $texto);
        $this->assertStringContainsString($marina->email, $texto);
        $this->assertStringNotContainsString('CRIANÇAS SOB A SUA RESPONSABILIDADE', $texto);
        $this->assertStringNotContainsString('COMUNICAÇÕES', $texto);
    }
}
