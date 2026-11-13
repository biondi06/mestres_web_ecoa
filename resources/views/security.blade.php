{{--
    Configurações de segurança: senha e verificação em duas etapas
    (requisitos 1.5 e 1.6). Rotas do Laravel Fortify; mensagens do Fortify
    são traduzidas em App\Support\Notificacoes e aparecem como toast.
    JS: resources/js/seguranca/dois-fatores.js (QR code e códigos de recuperação).
--}}
<x-layouts.app titulo="Configurações de segurança" :trilha="[['Configurações de segurança']]" :js="['resources/js/seguranca/dois-fatores.js']">

    <div class="clinico-cabecalho">
        <div>
            <h1>Configurações de segurança</h1>
            <p>Senha e verificação em duas etapas da sua conta.</p>
        </div>
    </div>

    <div class="clinico-grid">

        {{-- ============================ SENHA ============================ --}}
        <section class="clinico-card">
            <h2><span><i class="bi bi-key" aria-hidden="true"></i> Senha</span></h2>
            <p class="clinico-texto" style="color:var(--muted); margin-bottom:14px;">
                Use pelo menos 8 caracteres. Uma frase longa é mais segura e mais fácil de lembrar do que uma senha curta e complicada.
            </p>

            <form method="POST" action="{{ route('user-password.update') }}" class="clinico-form">
                @csrf
                @method('PUT')
                <div class="clinico-campo">
                    <label for="current_password">Senha atual</label>
                    <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
                </div>
                <div class="clinico-campo">
                    <label for="password">Nova senha</label>
                    <input type="password" id="password" name="password" required autocomplete="new-password" minlength="8">
                </div>
                <div class="clinico-campo">
                    <label for="password_confirmation">Confirme a nova senha</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" minlength="8">
                </div>
                <div><button type="submit" class="clinico-btn" data-carregando="Alterando…"><i class="bi bi-check2" aria-hidden="true"></i> Alterar senha</button></div>
            </form>
        </section>

        {{-- =================== VERIFICAÇÃO EM DUAS ETAPAS =================== --}}
        <section class="clinico-card">
            <h2>
                <span><i class="bi bi-phone" aria-hidden="true"></i> Verificação em duas etapas</span>
                @if (! $user->two_factor_secret)
                    <span class="internal-badge neutral">Desativada</span>
                @elseif (! $user->two_factor_confirmed_at)
                    <span class="internal-badge warning">Aguardando confirmação</span>
                @else
                    <span class="internal-badge success">Ativada</span>
                @endif
            </h2>
            <p class="clinico-texto" style="color:var(--muted); margin-bottom:14px;">
                Além da senha, o login pede um código gerado por um aplicativo autenticador (ex.: Google Authenticator).
                @if (in_array($user->perfil, ['fonoaudiologo', 'coordenador_clinico', 'administrador_ti'], true))
                    É obrigatória para o seu perfil, porque você acessa dados de saúde.
                @endif
            </p>

            {{-- DESATIVADA --}}
            @if (! $user->two_factor_secret)
                <form method="POST" action="{{ route('two-factor.enable') }}">
                    @csrf
                    <button type="submit" class="clinico-btn"><i class="bi bi-shield-plus" aria-hidden="true"></i> Ativar verificação em duas etapas</button>
                </form>

            {{-- ATIVADA, AGUARDANDO CONFIRMAÇÃO --}}
            @elseif (! $user->two_factor_confirmed_at)
                <ol class="seguranca-passos">
                    <li>Abra o aplicativo autenticador no celular.</li>
                    <li>Escaneie o QR code abaixo.</li>
                    <li>Digite o código de 6 dígitos que aparecer.</li>
                </ol>

                <div class="seguranca-qr" id="qrCode" data-url="{{ route('two-factor.qr-code') }}" aria-live="polite">
                    <span class="spinner-ecoa" aria-hidden="true"></span> Carregando QR code…
                </div>

                <form method="POST" action="{{ route('two-factor.confirm') }}" class="clinico-form" style="margin-top:14px;">
                    @csrf
                    <div class="clinico-campo">
                        <label for="code">Código de 6 dígitos</label>
                        <input type="text" name="code" id="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
                    </div>
                    <div class="clinico-acoes">
                        <button type="submit" class="clinico-btn"><i class="bi bi-check2-circle" aria-hidden="true"></i> Confirmar e ativar</button>
                    </div>
                </form>

                <form method="POST" action="{{ route('two-factor.disable') }}" style="margin-top:10px;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="clinico-btn secundario pequeno"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Cancelar e recomeçar</button>
                </form>

            {{-- ATIVADA E CONFIRMADA --}}
            @else
                <div class="clinico-acoes" style="margin-bottom:12px;">
                    <button type="button" class="clinico-btn secundario" id="verCodigos" data-url="{{ route('two-factor.recovery-codes') }}">
                        <i class="bi bi-eye" aria-hidden="true"></i> Ver códigos de recuperação
                    </button>
                    <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}"
                          data-confirmar="Os códigos atuais deixam de funcionar. Guarde os novos em um lugar seguro." data-confirmar-titulo="Gerar novos códigos?" data-confirmar-botao="Gerar novos" data-confirmar-tipo="aviso">
                        @csrf
                        <button type="submit" class="clinico-btn secundario"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Gerar novos códigos</button>
                    </form>
                </div>
                <div id="codigosRecuperacao" hidden>
                    <p class="dica" style="font-size:12.5px;color:var(--muted);margin:0 0 8px;">Cada código vale uma vez. Use se perder o celular.</p>
                    <ul class="seguranca-codigos"></ul>
                </div>

                <form method="POST" action="{{ route('two-factor.disable') }}" style="margin-top:16px;"
                      data-confirmar="Sua conta ficará protegida só pela senha.{{ in_array($user->perfil, ['fonoaudiologo', 'coordenador_clinico', 'administrador_ti'], true) ? ' Como seu perfil exige 2FA, você terá que ativá-la de novo para continuar usando o sistema.' : '' }}"
                      data-confirmar-titulo="Desativar a verificação em duas etapas?" data-confirmar-botao="Desativar">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="clinico-btn perigo pequeno"><i class="bi bi-shield-x" aria-hidden="true"></i> Desativar</button>
                </form>
            @endif
        </section>
    </div>

</x-layouts.app>
