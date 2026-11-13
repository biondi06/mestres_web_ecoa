{{--
    Arquivo maior que o permitido pelo servidor (HTTP 413).
    Aparece quando o navegador não fez a checagem de tamanho (JS desligado).
    Em produção (APP_DEBUG=false) substitui a tela técnica do Laravel.
--}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arquivo muito grande — Ecoa</title>
    @vite(['resources/css/app.css'])
</head>
<body class="clinico-body">
    <main class="clinico-main" style="max-width:560px;">
        <section class="clinico-card">
            <h2>Arquivo muito grande</h2>
            <p class="clinico-texto">O arquivo enviado passa do limite aceito (50 MB para vídeos).
                Comprima o vídeo ou envie um trecho menor e tente de novo.</p>
            <p style="margin-top:16px;"><a href="javascript:history.back()" class="clinico-btn secundario">Voltar</a></p>
        </section>
    </main>
</body>
</html>
