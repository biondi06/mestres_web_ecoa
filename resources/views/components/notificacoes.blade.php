{{--
    Componente único de notificações. Incluir uma vez por página, antes de </body>:
        <x-notificacoes />

    Entrega ao JS (resources/js/notificacoes/notificacoes.js):
    - as notificações da sessão (flash) e os erros de validação por campo, em
      JSON; o JS mostra os toasts e coloca cada erro junto do seu campo;
    - a área dos toasts (aria-live, lida por leitores de tela);
    - o modal de confirmação (elemento <dialog> nativo: prende o foco,
      fecha com Esc e devolve o foco ao botão de origem).
--}}
<div class="toast-pilha" id="toastPilha" role="region" aria-label="Notificações" aria-live="polite"></div>

{{-- JSON_HEX_TAG troca < e > por < e >: uma mensagem contendo
     "</script>" não consegue fechar este bloco e injetar código (XSS).
     Não usamos @json porque ele também troca as aspas, o que deixaria o
     conteúdo inválido para o JSON.parse. --}}
<script type="application/json" id="notificacoesIniciais">{!! json_encode([
    'notificacoes' => \App\Support\Notificacoes::daSessao(),
    'erros' => \App\Support\Notificacoes::errosDeValidacao($errors ?? null),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>

<dialog class="modal-confirmacao" id="modalConfirmacao" aria-labelledby="modalConfirmacaoTitulo" aria-describedby="modalConfirmacaoTexto">
    <div class="modal-confirmacao-icone" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></div>
    <h2 id="modalConfirmacaoTitulo">Confirmar ação</h2>
    <p id="modalConfirmacaoTexto"></p>
    <div class="modal-confirmacao-acoes">
        <button type="button" class="clinico-btn secundario" data-modal-cancelar>Cancelar</button>
        <button type="button" class="clinico-btn perigo-cheio" data-modal-confirmar>Confirmar</button>
    </div>
</dialog>
