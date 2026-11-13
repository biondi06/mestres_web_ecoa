<?php

use App\Enums\Perfil;
use App\Http\Controllers\ArquivoVideoController;
use App\Http\Controllers\ComentarioPlanoController;
use App\Http\Controllers\CriancaController;
use App\Http\Controllers\ExercicioController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MetaPlanoController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PlanoExercicioController;
use App\Http\Controllers\PlanoTerapeuticoController;
use App\Http\Controllers\RegistroEvolucaoController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\UsuarioController;
use App\Http\Middleware\EnsurePerfil;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\ConviteAcessoController;
use App\Http\Controllers\LgpdController;
use App\Http\Controllers\SecurityController;

Route::get('/', function () {
    return view('ecoa');
})->name('landing');

Route::middleware(['auth', 'two_factor_required'])->group(function () {

    // Painel inicial: cada perfil vê o seu (HomeController).
    Route::get('/home', HomeController::class)->name('home');

    // Meu perfil: dados da PRÓPRIA conta (fora do "consent_active", como Meus dados).
    Route::get('/perfil', [PerfilController::class, 'show'])->name('perfil.show');
    Route::put('/perfil', [PerfilController::class, 'update'])->name('perfil.update');
    Route::get('/perfil/foto', [PerfilController::class, 'foto'])->name('perfil.foto');
    Route::delete('/perfil/foto', [PerfilController::class, 'removerFoto'])->name('perfil.foto.remover');

    // Áreas que tratam dados exigem consentimento ativo (requisito 4.6).
    // Sem ele, o middleware "consent_active" leva o usuário a /meus-dados.
    Route::middleware('consent_active')->group(function () {

        /*
        |------------------------------------------------------------------
        | Área clínica
        |------------------------------------------------------------------
        | Duas barreiras: o middleware "perfil" barra a área inteira pelo
        | perfil (o Administrador de TI nunca entra aqui), e cada controller
        | ainda chama a Policy para conferir a criança/plano específicos.
        */
        $clinicos = EnsurePerfil::para(Perfil::Fonoaudiologo, Perfil::CoordenadorClinico, Perfil::ResponsavelLegal);
        $profissionais = EnsurePerfil::para(Perfil::Fonoaudiologo, Perfil::CoordenadorClinico);
        $fonoaudiologo = EnsurePerfil::para(Perfil::Fonoaudiologo);

        // Crianças (escrita só do fonoaudiólogo; a Policy decide qual criança)
        Route::middleware($fonoaudiologo)->group(function () {
            Route::get('/criancas/nova', [CriancaController::class, 'create'])->name('criancas.create');
            Route::post('/criancas', [CriancaController::class, 'store'])->name('criancas.store');
            Route::get('/criancas/{crianca}/editar', [CriancaController::class, 'edit'])->name('criancas.edit');
            Route::put('/criancas/{crianca}', [CriancaController::class, 'update'])->name('criancas.update');
            Route::post('/criancas/{crianca}/fonoaudiologos', [CriancaController::class, 'vincularColega'])->name('criancas.vincular');
            Route::delete('/criancas/{crianca}/fonoaudiologos/{fonoaudiologo}', [CriancaController::class, 'desvincularColega'])->name('criancas.desvincular');

            // Planos terapêuticos
            Route::get('/criancas/{crianca}/planos/novo', [PlanoTerapeuticoController::class, 'create'])->name('planos.create');
            Route::post('/criancas/{crianca}/planos', [PlanoTerapeuticoController::class, 'store'])->name('planos.store');
            Route::get('/planos/{plano}/editar', [PlanoTerapeuticoController::class, 'edit'])->name('planos.edit');
            Route::put('/planos/{plano}', [PlanoTerapeuticoController::class, 'update'])->name('planos.update');
            // Metas com acompanhamento (atingida / em andamento)
            Route::put('/planos/{plano}/metas/{meta}', [MetaPlanoController::class, 'update'])->name('planos.metas.update');

            // Exercícios atribuídos ao plano e comentários colaborativos
            Route::post('/planos/{plano}/exercicios', [PlanoExercicioController::class, 'store'])->name('planos.exercicios.store');
            Route::delete('/planos/{plano}/exercicios/{atribuicao}', [PlanoExercicioController::class, 'destroy'])->name('planos.exercicios.destroy');
            Route::post('/planos/{plano}/comentarios', [ComentarioPlanoController::class, 'store'])->name('planos.comentarios.store');

            // Biblioteca: cadastro e vídeos
            Route::get('/biblioteca/novo', [ExercicioController::class, 'create'])->name('exercicios.create');
            Route::post('/biblioteca', [ExercicioController::class, 'store'])->name('exercicios.store');
            Route::get('/biblioteca/{exercicio}/editar', [ExercicioController::class, 'edit'])->name('exercicios.edit');
            Route::put('/biblioteca/{exercicio}', [ExercicioController::class, 'update'])->name('exercicios.update');
            Route::delete('/biblioteca/{exercicio}', [ExercicioController::class, 'destroy'])->name('exercicios.destroy');
            Route::post('/biblioteca/{exercicio}/videos', [ArquivoVideoController::class, 'store'])->name('videos.store');
            Route::delete('/videos/{video}', [ArquivoVideoController::class, 'destroy'])->name('videos.destroy');
        });

        // Biblioteca completa: fonoaudiólogo e coordenação
        Route::get('/biblioteca', [ExercicioController::class, 'index'])->middleware($profissionais)->name('exercicios.index');

        // Relatórios da clínica: só a coordenação (somente leitura).
        Route::middleware(EnsurePerfil::para(Perfil::CoordenadorClinico))->group(function () {
            Route::get('/relatorios', [RelatorioController::class, 'index'])->name('relatorios.index');
            // Analítico (drill-down) de um ponto do relatório e sua exportação em CSV.
            Route::get('/relatorios/analitico', [RelatorioController::class, 'analitico'])->name('relatorios.analitico');
            Route::get('/relatorios/analitico/exportar', [RelatorioController::class, 'exportar'])->name('relatorios.analitico.exportar');
        });

        // Contas de usuário: só o Administrador de TI (UserPolicy em cada ação).
        Route::middleware(EnsurePerfil::para(Perfil::AdministradorTi))->prefix('/administracao/usuarios')->group(function () {
            Route::get('/', [UsuarioController::class, 'index'])->name('usuarios.index');
            Route::put('/{usuario}/perfil', [UsuarioController::class, 'alterarPerfil'])->name('usuarios.perfil');
            Route::delete('/{usuario}', [UsuarioController::class, 'desativar'])->name('usuarios.desativar');
            // withTrashed: a conta desativada precisa ser encontrada para ser reativada.
            Route::post('/{usuario}/reativar', [UsuarioController::class, 'reativar'])->withTrashed()->name('usuarios.reativar');
            Route::post('/{usuario}/reiniciar-2fa', [UsuarioController::class, 'reiniciarDoisFatores'])->name('usuarios.2fa');
        });

        // Leitura clínica (cada perfil vê só o que a Policy permite)
        Route::middleware($clinicos)->group(function () {
            Route::get('/criancas', [CriancaController::class, 'index'])->name('criancas.index');
            Route::get('/criancas/{crianca}', [CriancaController::class, 'show'])->name('criancas.show');
            Route::get('/planos/{plano}', [PlanoTerapeuticoController::class, 'show'])->name('planos.show');
            Route::get('/biblioteca/{exercicio}', [ExercicioController::class, 'show'])->name('exercicios.show');
            Route::get('/videos/{video}', [ArquivoVideoController::class, 'show'])->name('videos.show');

            // Diário: a origem (sessão ou casa) é definida pelo perfil no controller.
            Route::post('/planos/{plano}/evolucoes', [RegistroEvolucaoController::class, 'store'])->name('planos.evolucoes.store');
        });

        // Trilha de auditoria: coordenador clínico e administrador de TI
        // (Gate "ver-auditoria").
        Route::get('/auditoria', [AuditoriaController::class, 'index'])
            ->name('auditoria.index');
        Route::post('/auditoria/verificar', [AuditoriaController::class, 'verificarIntegridade'])
            ->name('auditoria.verificar');

        // Acessos profissionais: só o administrador de TI (Gate "gerenciar-acessos").
        Route::get('/administracao/convites', [ConviteAcessoController::class, 'index'])
            ->name('convites.index');
        Route::post('/administracao/convites', [ConviteAcessoController::class, 'store'])
            ->name('convites.store');
        Route::post('/administracao/convites/{convite}/reenviar', [ConviteAcessoController::class, 'reenviar'])
            ->name('convites.reenviar');
        Route::delete('/administracao/convites/{convite}', [ConviteAcessoController::class, 'destroy'])
            ->name('convites.destroy');
    });

    // "password.confirm" força reautenticação de senha antes de entrar aqui.
    // As rotas de direitos do titular ficam FORA de "consent_active", para o
    // usuário sem consentimento ainda conseguir consultar, exportar, excluir
    // ou conceder um novo consentimento.
    Route::middleware(['password.confirm'])->group(function () {
        Route::get('/seguranca', [SecurityController::class, 'index'])
            ->name('security.index');
        Route::get('/meus-dados', [LgpdController::class, 'meusDados'])
            ->name('lgpd.meus-dados');
        Route::get('/meus-dados/exportar', [LgpdController::class, 'exportar'])
            ->name('lgpd.exportar');
        Route::post('/meus-dados/consentir', [LgpdController::class, 'consentir'])
            ->name('lgpd.consentir');
        Route::post('/meus-dados/revogar-consentimento', [LgpdController::class, 'revogarConsentimento'])
            ->name('lgpd.revogar');
        Route::delete('/meus-dados', [LgpdController::class, 'excluir'])
            ->name('lgpd.excluir');
    });

});
