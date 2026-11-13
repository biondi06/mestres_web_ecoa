{{--
    Configurações de segurança: senha e verificação em duas etapas
    (requisitos 1.5 e 1.6). Rotas do Laravel Fortify; mensagens do Fortify
    são traduzidas em App\Support\Notificacoes e aparecem como toast.

    Ativação do 2FA pensada para o celular (docs/usabilidade-e-acessibilidade.md):
    - no celular: botão "Abrir no app autenticador" (link otpauth://) e QR
      code recolhido, para quem for usar outro aparelho;
    - no computador: QR code;
    - sempre: a chave de configuração em texto, com botão de copiar.
    Depois de ativar, os códigos de recuperação aparecem com copiar/baixar.

    Variáveis (SecurityController): $estado (desativada|pendente|ativada),
    $celular, $configuracao, $codigosNovos, $acabouDeAtivar, $obrigatorio.
    JS: resources/js/seguranca/dois-fatores.js.
--}}
<x-layouts.app titulo="Configurações de segurança" :trilha="[['Configurações de segurança']]" :js="['resources/js/seguranca/dois-fatores.js']">

    <div class="clinico-cabecalho">
        <div>
            <h1>Configurações de segurança</h1>
            <p>Senha e verificação em duas etapas da sua conta.</p>
        </div>
    </div>

    {{-- ===== Códigos de recuperação recém-gerados (logo após ativar) ===== --}}
    @if ($codigosNovos)
        <section class="clinico-card seguranca-recuperacao" aria-labelledby="tituloCodigosNovos" data-codigos-recuperacao>
            <h2 id="tituloCodigosNovos">
                <span><i class="bi bi-life-preserver" aria-hidden="true"></i>
                    {{ $acabouDeAtivar ? 'Pronto! Agora guarde seus códigos de recuperação' : 'Seus novos códigos de recuperação' }}</span>
            </h2>

            <div class="seguranca-alerta" role="note">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <div>
                    <strong>Guarde estes códigos agora, num lugar seguro.</strong>
                    Se você perder ou trocar de celular, eles são a única forma de entrar na sua conta.
                    Cada código vale uma vez. Esta lista não aparece de novo sozinha.
                </div>
            </div>

            <ul class="seguranca-codigos" aria-label="Códigos de recuperação">
                @foreach ($codigosNovos as $codigo)
                    <li>{{ $codigo }}</li>
                @endforeach
            </ul>

            <div class="clinico-acoes seguranca-acoes-codigos">
                <button type="button" class="clinico-btn secundario" data-copiar-codigos>
                    <i class="bi bi-clipboard" aria-hidden="true"></i> Copiar códigos
                </button>
                <button type="button" class="clinico-btn secundario" data-baixar-codigos>
                    <i class="bi bi-download" aria-hidden="true"></i> Baixar arquivo .txt
                </button>
            </div>

            @if ($acabouDeAtivar)
                <div class="seguranca-continuar">
                    <label class="seguranca-check">
                        <input type="checkbox" id="guardeiCodigos">
                        <span>Já guardei meus códigos de recuperação</span>
                    </label>
                    <a href="{{ route('home') }}" class="clinico-btn" id="continuarAposCodigos" aria-disabled="true">
                        Continuar para o painel <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            @endif
        </section>
    @endif

    <div class="clinico-grid seguranca-grid">

        {{-- =================== VERIFICAÇÃO EM DUAS ETAPAS =================== --}}
        <section class="clinico-card seguranca-2fa" id="verificacao" aria-labelledby="titulo2fa">
            <h2 id="titulo2fa">
                <span><i class="bi bi-shield-lock" aria-hidden="true"></i> Verificação em duas etapas</span>
                @if ($estado === 'desativada')
                    <span class="internal-badge neutral">Desativada</span>
                @elseif ($estado === 'pendente')
                    <span class="internal-badge warning">Falta concluir</span>
                @else
                    <span class="internal-badge success">Ativada</span>
                @endif
            </h2>

            {{-- ---------------- DESATIVADA ---------------- --}}
            @if ($estado === 'desativada')
                <p class="seguranca-texto">
                    Além da senha, o Ecoa vai pedir um código de 6 dígitos que aparece num aplicativo do seu celular.
                    Assim, mesmo que alguém descubra a sua senha, não consegue entrar.
                    @if ($obrigatorio)
                        <strong>É obrigatória para o seu perfil, porque você acessa dados de saúde.</strong>
                    @endif
                </p>

                <ol class="seguranca-etapas" aria-label="Como funciona">
                    <li><span class="seguranca-etapa-num" aria-hidden="true">1</span><div><strong>Instale um app autenticador</strong><small>Google Authenticator ou Microsoft Authenticator (gratuitos)</small></div></li>
                    <li><span class="seguranca-etapa-num" aria-hidden="true">2</span><div><strong>Adicione a conta do Ecoa</strong><small>{{ $celular ? 'Com um toque, sem precisar escanear nada' : 'Escaneando um QR code' }}</small></div></li>
                    <li><span class="seguranca-etapa-num" aria-hidden="true">3</span><div><strong>Digite o código que aparecer</strong><small>Leva menos de 2 minutos</small></div></li>
                </ol>

                <form method="POST" action="{{ route('two-factor.enable') }}">
                    @csrf
                    <button type="submit" class="clinico-btn seguranca-btn-principal" data-carregando="Preparando…">
                        <i class="bi bi-shield-plus" aria-hidden="true"></i> Começar a configuração
                    </button>
                </form>

            {{-- ---------------- PENDENTE: passo a passo ---------------- --}}
            @elseif ($estado === 'pendente')
                <div class="seguranca-configuracao" data-dispositivo="{{ $celular ? 'celular' : 'computador' }}">

                    {{-- Passo 1 --}}
                    <section class="seguranca-passo" aria-labelledby="passo1">
                        <h3 id="passo1"><span class="seguranca-etapa-num" aria-hidden="true">1</span> Instale um aplicativo autenticador</h3>
                        <p>Se ainda não tiver, baixe um destes no celular (são gratuitos):</p>
                        <ul class="seguranca-apps">
                            <li>
                                <strong>Google Authenticator</strong>
                                <span>
                                    <a href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank" rel="noopener noreferrer">Android</a>
                                    · <a href="https://apps.apple.com/app/google-authenticator/id388497605" target="_blank" rel="noopener noreferrer">iPhone</a>
                                </span>
                            </li>
                            <li>
                                <strong>Microsoft Authenticator</strong>
                                <span>
                                    <a href="https://play.google.com/store/apps/details?id=com.azure.authenticator" target="_blank" rel="noopener noreferrer">Android</a>
                                    · <a href="https://apps.apple.com/app/microsoft-authenticator/id983156458" target="_blank" rel="noopener noreferrer">iPhone</a>
                                </span>
                            </li>
                        </ul>
                    </section>

                    {{-- Passo 2 --}}
                    <section class="seguranca-passo" aria-labelledby="passo2">
                        <h3 id="passo2"><span class="seguranca-etapa-num" aria-hidden="true">2</span> Adicione a conta do Ecoa no aplicativo</h3>

                        {{-- No celular: abre o app direto pelo link otpauth:// --}}
                        <div class="seguranca-modo" data-modo="celular" @unless ($celular) hidden @endunless>
                            <a href="{{ $configuracao['url'] }}" class="clinico-btn seguranca-btn-principal" id="abrirAutenticador">
                                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Abrir no app autenticador
                            </a>
                            <p class="seguranca-nota">O aplicativo abre com a conta do Ecoa pronta. Toque em <strong>Adicionar</strong> (ou <strong>Salvar</strong>) e volte para esta tela.</p>
                        </div>

                        {{-- No computador: QR code. No celular fica recolhido (para quem usa outro aparelho). --}}
                        <div class="seguranca-modo" data-modo="computador" @if ($celular) hidden @endif>
                            <p>No aplicativo do celular, toque em <strong>+</strong> e escolha <strong>Ler código QR</strong>. Depois aponte a câmera para o código abaixo:</p>
                            <div class="seguranca-qr">
                                <img src="{{ $configuracao['qr'] }}" width="192" height="192" alt="QR code para adicionar a conta do Ecoa no aplicativo autenticador">
                            </div>
                        </div>
                        <details class="seguranca-alternativa" data-modo="celular" @unless ($celular) hidden @endunless>
                            <summary>O app está em outro aparelho? Mostrar QR code</summary>
                            <div class="seguranca-qr">
                                <img src="{{ $configuracao['qr'] }}" width="192" height="192" alt="QR code para adicionar a conta do Ecoa no aplicativo autenticador" loading="lazy">
                            </div>
                        </details>

                        {{-- Sempre: chave em texto, para configurar à mão --}}
                        <div class="seguranca-chave-bloco">
                            <p class="seguranca-chave-titulo" data-modo="celular" @unless ($celular) hidden @endunless>Não abriu? Adicione à mão:</p>
                            <p class="seguranca-chave-titulo" data-modo="computador" @if ($celular) hidden @endif>Não consegue escanear? Adicione à mão:</p>
                            <p class="seguranca-nota">No app, escolha <strong>Inserir chave de configuração</strong> e preencha:</p>
                            <dl class="seguranca-chave-dados">
                                <div><dt>Conta</dt><dd>{{ $configuracao['emissor'] }} ({{ $configuracao['conta'] }})</dd></div>
                                <div>
                                    <dt>Chave</dt>
                                    <dd>
                                        <code class="seguranca-chave" id="chave2fa" data-chave="{{ $configuracao['chave'] }}">{{ $configuracao['chave_formatada'] }}</code>
                                        <button type="button" class="clinico-btn secundario pequeno" data-copiar="#chave2fa" data-copiar-ok="Chave copiada.">
                                            <i class="bi bi-clipboard" aria-hidden="true"></i> Copiar chave
                                        </button>
                                    </dd>
                                </div>
                                <div><dt>Tipo</dt><dd>Baseado em tempo</dd></div>
                            </dl>
                        </div>
                    </section>

                    {{-- Passo 3 --}}
                    <section class="seguranca-passo" aria-labelledby="passo3">
                        <h3 id="passo3"><span class="seguranca-etapa-num" aria-hidden="true">3</span> Digite o código que aparece no aplicativo</h3>
                        <form method="POST" action="{{ route('two-factor.confirm') }}" class="clinico-form" id="formConfirmar2fa">
                            @csrf
                            @php $erroCodigo = $errors->confirmTwoFactorAuthentication->first('code'); @endphp
                            <div class="clinico-campo {{ $erroCodigo ? 'com-erro' : '' }}">
                                <label for="code">Código de 6 dígitos</label>
                                <input type="text" name="code" id="code" class="seguranca-codigo-input"
                                       inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7"
                                       placeholder="000000" required
                                       aria-describedby="dicaCodigo{{ $erroCodigo ? ' erroCodigo' : '' }}"
                                       @if ($erroCodigo) aria-invalid="true" autofocus @endif>
                                <div class="dica" id="dicaCodigo">O código muda a cada 30 segundos. Digite o que estiver aparecendo agora.</div>
                                @if ($erroCodigo)
                                    <div class="erro" id="erroCodigo" role="alert">{{ $erroCodigo }}</div>
                                @endif
                            </div>
                            <div class="clinico-acoes">
                                <button type="submit" class="clinico-btn seguranca-btn-principal" data-carregando="Conferindo…">
                                    <i class="bi bi-check2-circle" aria-hidden="true"></i> Confirmar e ativar
                                </button>
                            </div>
                        </form>
                    </section>
                </div>

                <form method="POST" action="{{ route('two-factor.disable') }}" class="seguranca-recomecar">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="clinico-btn secundario pequeno"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Cancelar e recomeçar</button>
                </form>

            {{-- ---------------- ATIVADA ---------------- --}}
            @else
                <p class="seguranca-texto">
                    Sua conta pede o código do aplicativo autenticador a cada novo acesso.
                    Se perder o celular, entre com um dos códigos de recuperação.
                </p>
                <div class="clinico-acoes">
                    <button type="button" class="clinico-btn secundario" id="verCodigos" data-url="{{ route('two-factor.recovery-codes') }}">
                        <i class="bi bi-eye" aria-hidden="true"></i> Ver códigos de recuperação
                    </button>
                    <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}"
                          data-confirmar="Os códigos atuais deixam de funcionar. Guarde os novos em um lugar seguro." data-confirmar-titulo="Gerar novos códigos?" data-confirmar-botao="Gerar novos" data-confirmar-tipo="aviso">
                        @csrf
                        <button type="submit" class="clinico-btn secundario"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Gerar novos códigos</button>
                    </form>
                </div>
                <div id="codigosRecuperacao" class="seguranca-codigos-existentes" data-codigos-recuperacao hidden>
                    <p class="seguranca-nota">Cada código vale uma vez. Guarde-os fora do celular.</p>
                    <ul class="seguranca-codigos" aria-label="Códigos de recuperação"></ul>
                    <div class="clinico-acoes seguranca-acoes-codigos">
                        <button type="button" class="clinico-btn secundario pequeno" data-copiar-codigos><i class="bi bi-clipboard" aria-hidden="true"></i> Copiar</button>
                        <button type="button" class="clinico-btn secundario pequeno" data-baixar-codigos><i class="bi bi-download" aria-hidden="true"></i> Baixar .txt</button>
                    </div>
                </div>

                <form method="POST" action="{{ route('two-factor.disable') }}" class="seguranca-desativar"
                      data-confirmar="Sua conta ficará protegida só pela senha.{{ $obrigatorio ? ' Como seu perfil exige 2FA, você terá que ativá-la de novo para continuar usando o sistema.' : '' }}"
                      data-confirmar-titulo="Desativar a verificação em duas etapas?" data-confirmar-botao="Desativar">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="clinico-btn perigo pequeno"><i class="bi bi-shield-x" aria-hidden="true"></i> Desativar</button>
                </form>
            @endif
        </section>

        {{-- ============================ SENHA ============================ --}}
        <section class="clinico-card" aria-labelledby="tituloSenha">
            <h2 id="tituloSenha"><span><i class="bi bi-key" aria-hidden="true"></i> Senha</span></h2>
            <p class="seguranca-texto">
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
    </div>

</x-layouts.app>
