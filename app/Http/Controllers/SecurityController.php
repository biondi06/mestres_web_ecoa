<?php

namespace App\Http\Controllers;

use App\Models\AuditoriaLog;
use App\Support\Dispositivo;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Laravel\Fortify\Fortify;

/**
 * Painel de segurança da conta (requisitos 1.5 e 1.6 — 2FA).
 *
 * A ATIVAÇÃO do 2FA foi pensada para quem está no próprio celular (caso
 * comum da família): não dá para escanear um QR code exibido na mesma tela.
 * Por isso, além do QR code, a tela oferece o link otpauth:// ("Abrir no app
 * autenticador") e a chave de configuração em texto. As ações em si
 * (ativar, confirmar, desativar, gerar códigos) continuam sendo as rotas do
 * Laravel Fortify. Ver docs/usabilidade-e-acessibilidade.md.
 */
class SecurityController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // O segredo do 2FA é guardado criptografado com a APP_KEY. Se a chave
        // foi trocada depois da ativação, o segredo não pode mais ser lido e
        // o QR code falha com "The MAC is invalid" (erro 500). Nesse caso o
        // segredo é inútil: zeramos as colunas do 2FA para o usuário ativar de
        // novo, já com a chave atual. Não abre brecha: um segredo ilegível não
        // valida nenhum código, e perfis profissionais continuam obrigados a
        // reativar o 2FA pelo middleware EnsureTwoFactorIsEnabled.
        if ($user->two_factor_secret) {
            try {
                decrypt($user->two_factor_secret);
            } catch (DecryptException $e) {
                $user->forceFill([
                    'two_factor_secret' => null,
                    'two_factor_recovery_codes' => null,
                    'two_factor_confirmed_at' => null,
                ])->save();

                AuditoriaLog::registrar('2fa_reiniciado_segredo_invalido', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                ]);

                return redirect()
                    ->route('security.index')
                    ->with('status', 'A configuração anterior da verificação em duas etapas não pôde ser lida e foi reiniciada. Ative novamente.');
            }
        }

        $estado = match (true) {
            ! $user->two_factor_secret => 'desativada',
            ! $user->two_factor_confirmed_at => 'pendente',
            default => 'ativada',
        };

        // Durante a configuração a página mostra o SEGREDO (chave, QR code e
        // link otpauth://). A rota /seguranca fica atrás do middleware
        // "password.confirm" (routes/web.php), a mesma proteção que o Fortify
        // usa nas rotas que entregam esse segredo: uma sessão esquecida aberta
        // não revela a chave sem a senha.
        $configuracao = null;
        if ($estado === 'pendente') {
            $chave = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
            $configuracao = [
                'chave' => $chave,
                // Em grupos de 4 só para leitura; o botão "copiar" copia sem espaços.
                'chave_formatada' => trim(chunk_split($chave, 4, ' ')),
                'url' => $user->twoFactorQrCodeUrl(),
                // SVG gerado pelo Fortify (bacon/bacon-qr-code), embutido como
                // imagem: nada é inserido no HTML sem escape.
                'qr' => 'data:image/svg+xml;base64,'.base64_encode($user->twoFactorQrCodeSvg()),
                'conta' => $user->email,
                'emissor' => config('ecoa.nome_no_autenticador', 'Ecoa'),
            ];
        }

        // Códigos de recuperação aparecem sozinhos logo depois de ativar (ou de
        // gerar novos): é o momento em que a pessoa precisa guardá-los.
        $codigosNovos = $estado === 'ativada'
            && in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true)
            ? $user->recoveryCodes()
            : null;

        return response()
            ->view('security', [
                'user' => $user,
                'estado' => $estado,
                'celular' => Dispositivo::daRequisicao($request),
                'configuracao' => $configuracao,
                'codigosNovos' => $codigosNovos,
                'acabouDeAtivar' => session('status') === 'two-factor-authentication-confirmed',
                'obrigatorio' => in_array($user->perfil, ['fonoaudiologo', 'coordenador_clinico', 'administrador_ti'], true),
            ])
            // A página pode conter o segredo do 2FA ou os códigos de
            // recuperação: o navegador não deve guardá-la em cache (nem o
            // botão "voltar" de um computador compartilhado).
            ->header('Cache-Control', 'no-store, private');
    }
}
