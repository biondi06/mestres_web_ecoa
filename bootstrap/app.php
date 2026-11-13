<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'two_factor_required' => \App\Http\Middleware\EnsureTwoFactorIsEnabled::class,
            'consent_active' => \App\Http\Middleware\EnsureActiveConsent::class,
            'perfil' => \App\Http\Middleware\EnsurePerfil::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\LogPasswordResetOutcome::class,
            \App\Http\Middleware\EnsureHttps::class,
            \App\Http\Middleware\LogTwoFactorOutcome::class,
        ]);

        // Visitante sem sessão vai para o login; se a sessão dele expirou por
        // inatividade, recebe o aviso (App\Support\SessaoExpirada).
        $middleware->redirectGuestsTo(fn (Request $request) => \App\Support\SessaoExpirada::destinoDoVisitante($request));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Excesso de tentativas (middleware "throttle"): em vez da página 429
        // genérica, volta para a tela com um aviso que NÃO fecha sozinho e diz
        // quanto falta. Só para envio de formulário; requisições JSON e GET
        // seguem o tratamento padrão.
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, Request $request) {
            if ($request->expectsJson() || $request->isMethod('GET')) {
                return null;
            }

            $segundos = (int) ($e->getHeaders()['Retry-After'] ?? 60);
            $contexto = match (true) {
                $request->routeIs('login.store') => 'login',
                $request->routeIs('two-factor.login.store') => 'codigo',
                default => 'geral',
            };
            \App\Support\Notificacoes::adiar('erro', \App\Support\MensagensDeAcesso::bloqueio($segundos, $contexto), 'Acesso pausado', fixa: true);

            return redirect()->back()->withInput($request->only('email'));
        });

        // Formulário enviado depois que a página expirou (token CSRF vencido,
        // por exemplo o login deixado aberto): volta com uma explicação em
        // vez da página "419 Page Expired".
        // (O Laravel converte o TokenMismatchException num HttpException 419
        // antes de chamar este callback.)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            \App\Support\Notificacoes::adiar('aviso', \App\Support\MensagensDeAcesso::PAGINA_EXPIRADA, 'Página expirada');

            return redirect()->back()->withInput($request->only('email'));
        });
    })->create();