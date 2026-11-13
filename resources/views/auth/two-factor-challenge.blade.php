{{--
    Desafio 2FA exibido após login primário, quando o usuário tem a
    verificação em duas etapas ativada (requisito 1.5/1.6).
    Pensado para o celular: teclado numérico, preenchimento automático do
    código (autocomplete="one-time-code") e aceita "123 456" colado do app.
--}}
<x-layouts.guest :title="'Verificação em duas etapas — Ecoa'" :subtitle="'Confirme que é você'">

    <form method="POST" action="{{ route('two-factor.login.store') }}" id="two-factor-form">
        @csrf

        <div id="code-field">
            <p class="auth-instrucao">
                <i class="bi bi-phone" aria-hidden="true"></i>
                Abra o aplicativo autenticador (Google ou Microsoft Authenticator) e digite o código de 6 dígitos da conta <strong>Ecoa</strong>.
            </p>
            <div class="auth-form-group">
                <label for="code">Código do aplicativo</label>
                <input id="code" type="text" name="code" class="auth-codigo" inputmode="numeric" autocomplete="one-time-code"
                       maxlength="7" placeholder="000000" autofocus aria-describedby="dicaCodigoLogin">
                <small id="dicaCodigoLogin" class="auth-dica">O código muda a cada 30 segundos.</small>
            </div>
        </div>

        <div id="recovery-field" hidden>
            <p class="auth-instrucao">
                <i class="bi bi-life-preserver" aria-hidden="true"></i>
                Digite um dos códigos de recuperação que você guardou ao ativar a verificação. Cada código vale uma vez.
            </p>
            <div class="auth-form-group">
                <label for="recovery_code">Código de recuperação</label>
                <input id="recovery_code" type="text" name="recovery_code" autocomplete="off" autocapitalize="none" spellcheck="false">
            </div>
        </div>

        <button type="submit" class="btn-ecoa">Entrar</button>

        <div class="auth-rodape-link">
            <button type="button" id="toggle-recovery" class="auth-link" aria-controls="code-field recovery-field" aria-expanded="false">Perdeu o celular? Usar código de recuperação</button>
        </div>
    </form>

    <script>
        (function () {
            const codigo = document.getElementById('code');
            const recuperacao = document.getElementById('recovery_code');
            const campoCodigo = document.getElementById('code-field');
            const campoRecuperacao = document.getElementById('recovery-field');
            const alternar = document.getElementById('toggle-recovery');

            alternar.addEventListener('click', function () {
                const usarRecuperacao = campoRecuperacao.hidden;
                campoRecuperacao.hidden = !usarRecuperacao;
                campoCodigo.hidden = usarRecuperacao;
                // Só um dos campos vai preenchido: o Fortify decide pelo que vier.
                (usarRecuperacao ? codigo : recuperacao).value = '';
                this.setAttribute('aria-expanded', String(usarRecuperacao));
                this.textContent = usarRecuperacao
                    ? 'Usar o código do aplicativo'
                    : 'Perdeu o celular? Usar código de recuperação';
                (usarRecuperacao ? recuperacao : codigo).focus();
            });

            // Envia só os dígitos ("123 456" colado do app vira "123456").
            document.getElementById('two-factor-form').addEventListener('submit', function () {
                codigo.value = codigo.value.replace(/\D/g, '');
            });
        })();
    </script>

</x-layouts.guest>
