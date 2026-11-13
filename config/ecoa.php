<?php

/*
|--------------------------------------------------------------------------
| Configurações próprias do Ecoa
|--------------------------------------------------------------------------
|
| Os valores vêm do ambiente (.env local, ou as variáveis do painel da
| hospedagem). Ler variáveis de ambiente só aqui é uma regra do Laravel:
| em produção, depois de `config:cache`, a função env() fora dos arquivos de
| config devolve nulo.
*/

return [

    // Versão do texto dos Termos de Uso exibido no cadastro. É a mesma versão
    // que fica gravada em cada consentimento.
    'termos_versao' => env('ECOA_TERMOS_VERSAO', 'v1.0'),

    // Fuso em que os horários são MOSTRADOS ao usuário. O banco e a cadeia de
    // hash da auditoria continuam em UTC (config/app.php); ver App\Support\FusoHorario.
    'fuso_exibicao' => env('ECOA_FUSO_EXIBICAO', 'America/Sao_Paulo'),

    // Por quantas horas um convite de acesso profissional continua válido.
    'convite_validade_horas' => (int) env('ECOA_CONVITE_VALIDADE_HORAS', 72),

    // Disco dos arquivos enviados (vídeos da biblioteca e fotos de perfil).
    // "local" em desenvolvimento; na nuvem use "s3" (bucket ligado ao projeto,
    // que preenche as variáveis AWS_*), porque o disco do servidor é apagado a
    // cada deploy. Ver App\Support\ArquivosPrivados.
    'disco_arquivos' => env('ECOA_DISCO_ARQUIVOS', 'local'),

    // Lembrete semanal por e-mail às famílias sem prática em casa na semana
    // anterior (comando ecoa:lembrar-pratica, agendado em routes/console.php).
    // Interruptor geral: "false" desliga o envio sem precisar de deploy.
    'lembrete_semanal' => (bool) env('ECOA_LEMBRETE_SEMANAL', true),

    // Nome com que a conta aparece no aplicativo autenticador (Google
    // Authenticator, Microsoft Authenticator) ao ativar o 2FA. Fica separado
    // de APP_NAME para a família ver "Ecoa" no app mesmo que o ambiente use
    // outro nome interno.
    'nome_no_autenticador' => env('ECOA_NOME_NO_AUTENTICADOR', 'Ecoa'),

    // Senha das contas de DEMONSTRAÇÃO criadas por DadosDemonstracaoSeeder
    // (só ambiente local/testes). Fica no .env, nunca no código.
    'senha_demo' => env('ECOA_SENHA_DEMO'),

    // Primeiro administrador do sistema, criado por
    // `php artisan db:seed --class=AdministradorInicialSeeder`.
    // A senha NUNCA deve ser escrita no repositório: só em variável de ambiente.
    'admin_inicial' => [
        'nome' => env('ADMIN_INICIAL_NOME', 'Administrador de TI'),
        'email' => env('ADMIN_INICIAL_EMAIL'),
        'senha' => env('ADMIN_INICIAL_SENHA'),
    ],

];
