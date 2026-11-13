<?php

namespace Database\Seeders;

use App\Enums\Perfil;
use App\Models\AdministradorTi;
use App\Models\ComentarioPlano;
use App\Models\Consentimento;
use App\Models\CoordenadorClinico;
use App\Models\Crianca;
use App\Models\Exercicio;
use App\Models\Fonoaudiologo;
use App\Models\PlanoExercicio;
use App\Models\PlanoTerapeutico;
use App\Models\RegistroEvolucao;
use App\Models\RegistroExercicioRealizado;
use App\Models\ResponsavelLegal;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Dados fictícios para testar o sistema pelo navegador.
 *
 * Cenário montado para demonstrar o controle de acesso por paciente:
 * - Marina atende Lucas (responsável) e Sofia; Paulo colabora no caso do Lucas
 *   e é responsável pelo Pedro.
 * - Logo, Marina NÃO vê o Pedro, e Paulo NÃO vê a Sofia.
 * - Joana é mãe do Lucas e da Sofia; Ricardo é pai do Pedro.
 *
 * Todos os nomes são inventados. Não usar dados reais de crianças aqui.
 */
class DadosDemonstracaoSeeder extends Seeder
{
    public function run(): void
    {
        // Contas com senha conhecida nunca podem existir em produção.
        if (app()->environment('production')) {
            $this->command?->error('DadosDemonstracaoSeeder não roda em produção.');

            return;
        }

        $senha = config('ecoa.senha_demo');
        if (blank($senha)) {
            $this->command?->error('Defina ECOA_SENHA_DEMO no .env antes de rodar este seeder.');

            return;
        }

        if (User::where('email', 'admin@ecoa.test')->exists()) {
            $this->command?->warn('Dados de demonstração já existem. Use "php artisan migrate:fresh --seed" para recriar.');

            return;
        }

        // Tudo ou nada: se algo falhar no meio, nenhum dado parcial fica no banco.
        DB::transaction(function () use ($senha) {
            // ---------------- Usuários (um de cada perfil) ----------------
            $admin = $this->usuario('Ana Ribeiro', 'admin@ecoa.test', Perfil::AdministradorTi, $senha);
            AdministradorTi::create(['usuario_id' => $admin->id]);

            $coord = $this->usuario('Carla Mendes', 'coordenacao@ecoa.test', Perfil::CoordenadorClinico, $senha);
            CoordenadorClinico::create(['usuario_id' => $coord->id]);

            $marina = Fonoaudiologo::create([
                'usuario_id' => $this->usuario('Marina Souza', 'fono.marina@ecoa.test', Perfil::Fonoaudiologo, $senha)->id,
                'registro_profissional' => 'CRFa 2-10001',
            ]);
            $paulo = Fonoaudiologo::create([
                'usuario_id' => $this->usuario('Paulo Lima', 'fono.paulo@ecoa.test', Perfil::Fonoaudiologo, $senha)->id,
                'registro_profissional' => 'CRFa 2-10002',
            ]);

            $joanaUser = $this->usuario('Joana Pereira', 'responsavel.joana@ecoa.test', Perfil::ResponsavelLegal, $senha);
            $joana = ResponsavelLegal::create([
                'usuario_id' => $joanaUser->id,
                'nome' => $joanaUser->name,
                'contato' => '(11) 90000-0001',
                'email' => $joanaUser->email,
            ]);

            $ricardoUser = $this->usuario('Ricardo Alves', 'responsavel.ricardo@ecoa.test', Perfil::ResponsavelLegal, $senha);
            $ricardo = ResponsavelLegal::create([
                'usuario_id' => $ricardoUser->id,
                'nome' => $ricardoUser->name,
                'contato' => '(11) 90000-0002',
                'email' => $ricardoUser->email,
            ]);

            // ---------------- Biblioteca de exercícios ----------------
            $exercicios = collect([
                ['Língua de cobrinha', '/s/', 'iniciante', 'Com os dentes juntos, sopre o ar devagar fazendo "sssss" por 5 segundos. Repita 5 vezes.'],
                ['Sopro da vela', '/s/', 'intermediario', 'Segure um papel na frente da boca e sopre fazendo "s" sem deixar a língua sair entre os dentes.'],
                ['Motorzinho', '/r/', 'iniciante', 'Vibre a ponta da língua atrás dos dentes de cima imitando um motor: "trrrr". Faça 3 séries de 5 segundos.'],
                ['Palavras com R fraco', '/r/', 'avancado', 'Repita devagar: barata, careta, pirulito, arara. Depois use cada uma em uma frase.'],
                ['Lambe-lambe', '/l/', 'iniciante', 'Encoste a ponta da língua atrás dos dentes de cima e diga "lá-lé-li-ló-lu" 5 vezes.'],
                ['Trem do CH', '/ʃ/ (ch)', 'intermediario', 'Faça biquinho e imite um trem: "chhhh". Depois diga chave, chuva e chocolate.'],
                ['Palhaço e olho', '/ʎ/ (lh)', 'avancado', 'Repita: palhaço, olho, galho, folha. Observe no espelho o meio da língua subindo.'],
                ['Sequência de sílabas', '/p/ /t/ /k/', 'intermediario', 'Repita "pa-ta-ca" cada vez mais rápido, sem perder a clareza, por 30 segundos.'],
            ])->mapWithKeys(fn ($e) => [$e[0] => Exercicio::create([
                'nome' => $e[0], 'fonema' => $e[1], 'dificuldade' => $e[2], 'instrucoes' => $e[3],
            ])]);

            // ---------------- Crianças e vínculos ----------------
            $lucas = Crianca::create(['nome' => 'Lucas Pereira', 'data_nascimento' => now()->subYears(5)->subMonths(3)->toDateString(), 'responsavel_legal_id' => $joana->id]);
            $sofia = Crianca::create(['nome' => 'Sofia Pereira', 'data_nascimento' => now()->subYears(7)->subMonths(1)->toDateString(), 'responsavel_legal_id' => $joana->id]);
            $pedro = Crianca::create(['nome' => 'Pedro Alves', 'data_nascimento' => now()->subYears(4)->subMonths(8)->toDateString(), 'responsavel_legal_id' => $ricardo->id]);

            $lucas->fonoaudiologos()->attach([$marina->id => ['papel' => 'responsavel'], $paulo->id => ['papel' => 'colaborador']]);
            $sofia->fonoaudiologos()->attach([$marina->id => ['papel' => 'responsavel']]);
            $pedro->fonoaudiologos()->attach([$paulo->id => ['papel' => 'responsavel']]);

            // ---------------- Planos terapêuticos ----------------
            $planoLucas = $this->plano($lucas, $marina, 'Troca fonológica (/r/ por /l/)', '/r/, /l/', "Produzir /r/ fraco em palavras isoladas até o fim do semestre
Generalizar /r/ para frases curtas", 60);
            $planoSofia = $this->plano($sofia, $marina, 'Ceceio anterior', '/s/, /z/', "Manter a língua atrás dos dentes na produção de /s/ em palavras
Manter a língua atrás dos dentes na produção de /s/ em conversa espontânea", 40);
            $planoPedro = $this->plano($pedro, $paulo, 'Atraso de fala', '/ʃ/, /ʎ/, /p/ /t/ /k/', "Ampliar o repertório de sons
Melhorar a inteligibilidade em frases curtas", 25);

            $this->atribuir($planoLucas, $exercicios['Motorzinho'], 'Fazer antes do jantar, 3 vezes por semana.', 55);
            $this->atribuir($planoLucas, $exercicios['Palavras com R fraco'], 'Só depois de dominar o Motorzinho.', 20);
            $this->atribuir($planoLucas, $exercicios['Lambe-lambe'], null, 55);
            $this->atribuir($planoSofia, $exercicios['Língua de cobrinha'], 'Usar o espelho para conferir a língua.', 35);
            $this->atribuir($planoSofia, $exercicios['Sopro da vela'], null, 20);
            $this->atribuir($planoPedro, $exercicios['Trem do CH'], 'Brincar em forma de jogo.', 20);
            $this->atribuir($planoPedro, $exercicios['Sequência de sílabas'], null, 20);

            // ---------------- Plano colaborativo: comentários ----------------
            ComentarioPlano::create(['plano_id' => $planoLucas->id, 'fonoaudiologo_id' => $paulo->id, 'comentario' => 'Na avaliação de motricidade a língua está com boa mobilidade. Sugiro incluir exercício de vibração.', 'data_hora' => now()->subDays(50)]);
            ComentarioPlano::create(['plano_id' => $planoLucas->id, 'fonoaudiologo_id' => $marina->id, 'comentario' => 'Concordo. Incluí o Motorzinho no plano.', 'data_hora' => now()->subDays(49)]);

            // ---------------- Diário de evolução ----------------
            $this->evolucao($lucas, $planoLucas, $marina->usuario, RegistroEvolucao::ORIGEM_SESSAO, 30, 'Produziu /r/ fraco em 4 de 10 palavras.', [[$exercicios['Motorzinho'], true]]);
            $this->evolucao($lucas, $planoLucas, $joanaUser, RegistroEvolucao::ORIGEM_CASA, 27, 'Fez o exercício brincando, cansou rápido.', [[$exercicios['Motorzinho'], true], [$exercicios['Lambe-lambe'], false]]);
            $this->evolucao($lucas, $planoLucas, $marina->usuario, RegistroEvolucao::ORIGEM_SESSAO, 10, 'Produziu /r/ fraco em 7 de 10 palavras. Boa evolução.', [[$exercicios['Palavras com R fraco'], true]]);
            $this->evolucao($sofia, $planoSofia, $marina->usuario, RegistroEvolucao::ORIGEM_SESSAO, 15, 'Mantém a língua atrás dos dentes com apoio visual.', [[$exercicios['Língua de cobrinha'], true]]);
            $this->evolucao($pedro, $planoPedro, $ricardoUser, RegistroEvolucao::ORIGEM_CASA, 5, 'Gostou do trem, repetiu várias vezes.', [[$exercicios['Trem do CH'], true]]);
        });

        $this->command?->info('Dados de demonstração criados. Contas: admin@, coordenacao@, fono.marina@, fono.paulo@, responsavel.joana@, responsavel.ricardo@ (domínio ecoa.test).');
    }

    /**
     * Cria a conta e já registra o consentimento (sem ele o middleware
     * consent_active bloquearia as telas clínicas).
     */
    private function usuario(string $nome, string $email, Perfil $perfil, string $senha): User
    {
        // forceFill: o perfil nunca vem de formulário; aqui é o próprio sistema que define.
        $usuario = (new User)->forceFill([
            'name' => $nome,
            'email' => $email,
            'password' => $senha, // o cast "hashed" do model aplica Argon2id
            'perfil' => $perfil->value,
            'email_verified_at' => now(),
        ]);
        $usuario->save();

        Consentimento::create([
            'user_id' => $usuario->id,
            'finalidade' => 'Uso da plataforma Ecoa e tratamento de dados terapêuticos da criança acompanhada',
            'versao_termo' => config('ecoa.termos_versao'),
            'aceito_em' => now(),
        ]);

        return $usuario;
    }

    private function plano(Crianca $crianca, Fonoaudiologo $fono, string $tipo, string $fonemas, string $metas, int $diasAtras): PlanoTerapeutico
    {
        $plano = PlanoTerapeutico::create([
            'crianca_id' => $crianca->id,
            'fonoaudiologo_responsavel_id' => $fono->id,
            'tipo_dificuldade' => $tipo,
            'fonemas_alvo' => $fonemas,
            'metas' => $metas,
            'status' => 'ativo',
            'data_criacao' => now()->subDays($diasAtras)->toDateString(),
        ]);
        $plano->sincronizarMetas(); // uma meta acompanhada por linha, como no cadastro pela tela

        // A primeira meta do plano mais antigo já atingida, para a demonstração mostrar o progresso.
        if ($diasAtras >= 60) {
            $plano->metasAcompanhadas()->first()?->update(['atingida_em' => now()->subDays(7)->toDateString()]);
        }

        return $plano;
    }

    private function atribuir(PlanoTerapeutico $plano, Exercicio $exercicio, ?string $observacao, int $diasAtras): void
    {
        PlanoExercicio::create([
            'plano_id' => $plano->id,
            'exercicio_id' => $exercicio->id,
            'data_atribuicao' => now()->subDays($diasAtras)->toDateString(),
            'observacao_profissional' => $observacao,
        ]);
    }

    /** @param array<int, array{0: Exercicio, 1: bool}> $feitos */
    private function evolucao(Crianca $crianca, PlanoTerapeutico $plano, User $relator, string $origem, int $diasAtras, string $observacoes, array $feitos): void
    {
        $registro = RegistroEvolucao::create([
            'crianca_id' => $crianca->id,
            'plano_id' => $plano->id,
            'relator_id' => $relator->id,
            'data_registro' => now()->subDays($diasAtras)->toDateString(),
            'origem' => $origem,
            'observacoes' => $observacoes,
        ]);

        foreach ($feitos as [$exercicio, $correto]) {
            RegistroExercicioRealizado::create([
                'registro_evolucao_id' => $registro->id,
                'exercicio_id' => $exercicio->id,
                'realizado_corretamente' => $correto,
            ]);
        }
    }
}
