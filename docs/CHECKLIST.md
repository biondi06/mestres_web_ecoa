# Checklist do Projeto — Ecoa

Este checklist tem como objetivo organizar os requisitos de segurança desenvolvidos no projeto **Ecoa** e facilitar a conferência do que já foi implementado e testado.

## 1. Autenticação e Gestão de Credenciais

| Requisito | Implementação | Status |
|---|---|---|
| 1.1 — Hash seguro de senhas | Utilização do Argon2id para proteger as senhas | Concluído |
| 1.2 — Parâmetros de custo | Configuração de memória, tempo e threads do Argon2id | Concluído |
| 1.3 — Salt único | Salt gerado automaticamente pelo Argon2id | Concluído |
| 1.4 — Armazenamento seguro | Senhas armazenadas como hash, sem texto puro | Concluído |
| 1.5 — Autenticação em dois fatores | 2FA utilizando TOTP através do Laravel Fortify | Concluído |
| 1.6 — Validação do 2FA | Código do aplicativo autenticador validado antes da conclusão do login | Concluído |
| 1.7 — Fluxo de autenticação | Cadastro, login, autenticação com 2FA e logout | Concluído |
| 1.8 — Evidências | Capturas dos testes realizadas e organizadas em `docs/evidencias/` | Concluído |
| 1.9 — Duração da sessão | Tempo de duração configurado através de `SESSION_LIFETIME` | Concluído |
| 1.10 — Invalidação da sessão | Sessão encerrada durante o logout | Concluído |
| 1.11 — Proteção contra força bruta | Limite de 5 tentativas por minuto no login e no 2FA | Concluído |
| 1.12 — Justificativas técnicas | Decisões e escolhas de segurança descritas na documentação | Concluído |

---

## 2. Recuperação de Senha

| Requisito | Implementação | Status |
|---|---|---|
| 2.1 — Funcionalidade implementada | Fluxo completo de recuperação via Laravel Fortify | Concluído |
| 2.2 — Token criptograficamente seguro | Token aleatório gerado pelo Fortify, hash armazenado no banco | Concluído |
| 2.3 — Token com tempo de expiração | `expire => 60` (minutos) configurado em `config/auth.php` | Concluído |
| 2.4 — Token invalidado após uso | Registro removido da tabela `password_reset_tokens` após redefinição | Concluído |
| 2.5 — Falha correta para token expirado | Erro de validação exibido, senha não é alterada | Concluído |
| 2.6 — Registro de solicitação em log | Listener do evento de envio registrado em `AppServiceProvider` | Concluído |
| 2.7 — Registro de sucesso/falha do processo | Evento `PasswordReset` (sucesso) + middleware `LogPasswordResetOutcome` (falha) | Concluído |
| Complemento — Resposta única, exista o e-mail ou não (anti-enumeração) | `PedidoDeRecuperacaoResponse` + envio após a resposta (`User::sendPasswordResetNotification`) | Concluído |

---

## 3. Criptografia e Comunicação Segura

| Requisito | Implementação | Status |
|---|---|---|
| 3.1 — TLS/HTTPS | Certificado gerenciado pela hospedagem (PaaS) + trustProxies | Concluído |
| 3.2 — Bloqueio de conexão insegura | Middleware EnsureHttps | Concluído |
| 3.3 — Evidência de tráfego cifrado | Cadeado HTTPS ativo | Concluído |
| 3.4 — Dados criptografados em repouso | Cast "encrypted" em campos clínicos | Concluído |
| 3.5 — Algoritmo adequado (AES) | AES-256-CBC nativo do Laravel | Concluído |
| 3.6 — Chaves protegidas | APP_KEY só em variável de ambiente | Concluído |
| 3.7 — Estratégia documentada | `docs/requisito-3-criptografia-comunicacao-segura.md` | Concluído |
| 3.8 — Justificativas técnicas | Documentação, seção 5 | Concluído |

## Funcionalidades verificadas (requisitos 1 e 2)

### Cadastro e login

- [x] Cadastro de novos usuários
- [x] Validação das credenciais no login
- [x] Redirecionamento para a área autenticada
- [x] Logout através do Laravel Fortify

### Proteção das senhas

- [x] Utilização do Argon2id
- [x] Configuração dos parâmetros de custo
- [x] Utilização de salt automático
- [x] Armazenamento do hash no banco de dados
- [x] Senha não armazenada em texto puro

### Autenticação em dois fatores

- [x] Ativação do 2FA
- [x] Confirmação da senha antes da configuração
- [x] Geração do QR Code
- [x] Utilização de TOTP
- [x] Confirmação do código de autenticação
- [x] Códigos de recuperação disponibilizados pelo Fortify
- [x] Utilização do 2FA durante o processo de login

### Sessões

- [x] Sessão armazenada utilizando o driver configurado
- [x] Tempo de duração da sessão configurável
- [x] Expiração por inatividade
- [x] Invalidação da sessão durante o logout
- [x] Regeneração do token CSRF após o logout

### Proteção contra tentativas excessivas

- [x] Rate Limiting no login
- [x] Limite de 5 tentativas por minuto
- [x] Controle baseado no usuário e endereço IP
- [x] Rate Limiting no processo de autenticação em dois fatores
- [x] Limite de 5 tentativas por minuto no 2FA

### Recuperação de senha

- [x] Solicitação de link de recuperação por e-mail
- [x] Geração de token criptograficamente seguro
- [x] Token com tempo de expiração (60 minutos)
- [x] Token invalidado após o uso
- [x] Tratamento correto de token expirado ou inválido
- [x] Registro em log da solicitação de recuperação
- [x] Registro em log do sucesso da redefinição
- [x] Registro em log da falha na redefinição

---

## 4. Conformidade com a LGPD

| Requisito | Implementação | Status |
|---|---|---|
| 4.1 — Listagem dos dados coletados | Documentado em `docs/requisito-4-conformidade-com-a-lgpd.md` | Concluído |
| 4.2 — Associação dado × finalidade | Documentado em `docs/requisito-4-conformidade-com-a-lgpd.md` | Concluído |
| 4.3 — Evidência de minimização | Documentado em `docs/requisito-4-conformidade-com-a-lgpd.md` | Concluído |
| 4.4 — Registro de consentimento | Checkbox obrigatório + tabela consentimentos | Concluído |
| 4.5 — Consentimento associado à finalidade | Campo finalidade | Concluído |
| 4.6 — Revogação do consentimento | LgpdController@revogarConsentimento | Concluído |
| 4.7 — Data e versão do consentimento | Campos aceito_em/versao_termo | Concluído |
| 4.8 — Consulta aos dados do titular | Tela /meus-dados | Concluído |
| 4.9 — Exportação dos dados | LgpdController@exportar | Concluído |
| 4.10 — Exclusão dos dados pessoais | LgpdController@excluir | Concluído |
| 4.11 — Fluxo documentado | docs/Requisito 4, seção 5.4 | Concluído |

---

## 5. Auditoria e Logs

| Requisito | Implementação | Status |
|---|---|---|
| 5.1 — Logs de autenticação | Evento Login do Laravel | Concluído |
| 5.2 — Logs de falhas e 2FA | Evento Failed + middleware LogTwoFactorOutcome | Concluído |
| 5.3 — Proteção contra alteração dos logs | Cadeia de hash SHA-256 | Concluído |
| 5.4 — Exemplo de análise de logs | Tela /auditoria — falhas por IP | Concluído |

---

> As seções C1 a C6 são **complementares** aos requisitos do enunciado: documentam os módulos do sistema que vão além dos requisitos 1 a 5 e dão sustentação aos itens 6.6 a 6.12 (ativos, ameaças, contramedidas, testes e referências).

## C1. Módulo Clínico e Perfis de Acesso

Documentação: `docs/modulo-clinico-e-perfis.md`

| Item | Implementação | Status |
|---|---|---|
| C1.1 — Perfis definidos num único lugar | Enum `Perfil` | Concluído |
| C1.2 — Barreira por área | Middleware `EnsurePerfil` | Concluído |
| C1.3 — Barreira de dado sensível | Gate `acessar-dados-clinicos` | Concluído |
| C1.4 — Barreira por registro (anti-IDOR) | Escopo `Crianca::visiveisPara` + Policies | Concluído |
| C1.5 — Administrador de TI sem dado clínico | Middleware + Gate + painel só de acesso | Concluído |
| C1.6 — Plano colaborativo com papéis | `crianca_fonoaudiologo.papel` (responsável/colaborador) | Concluído |
| C1.7 — Coordenação somente leitura | Nenhuma Policy de escrita | Concluído |
| C1.8 — Família sem a discussão interna | `PlanoTerapeuticoPolicy::verComentarios` | Concluído |
| C1.9 — Origem do registro definida no servidor | `RegistroEvolucaoController` | Concluído |
| C1.10 — Histórico clínico não apagável | Policies `delete` negam | Concluído |
| C1.11 — Relação com LGPD Art. 11 e 14 | Documento, seção 6 | Concluído |

---

## C2. Relatórios da Coordenação e Analítico

Documentação: `docs/relatorios-e-analitico.md`

| Item | Implementação | Status |
|---|---|---|
| C2.1 — Relatórios só da coordenação | Middleware + Gate `ver-relatorios` | Concluído |
| C2.2 — Minimização (sem texto clínico) | `IndicadoresClinicos`, `RelatorioAnalitico` | Concluído |
| C2.3 — Analítico com entrada validada | `RelatorioAnalitico::montar` (listas fechadas, 404) | Concluído |
| C2.4 — Exportação CSV auditada | Evento `relatorio_exportado` | Concluído |
| C2.5 — Proteção contra injeção de fórmula (CWE-1236) | `RelatorioController::celulaSegura` | Concluído |
| C2.6 — Cores validadas para daltonismo | Contraste ≥ 3:1 e ΔE ≥ 45 nas simulações | Concluído |
| C2.7 — Cor não é o único canal | Legenda em texto, dica e `aria-label` | Concluído |

---

## C3. Arquivos Privados e DevSecOps

Documentação: `docs/arquivos-privados-e-devsecops.md`

| Item | Implementação | Status |
|---|---|---|
| C3.1 — Arquivos fora da raiz pública | `storage/app/private` ou bucket privado | Concluído |
| C3.2 — Autorização antes da entrega | Policies + `ArquivosPrivados::responder` | Concluído |
| C3.3 — Link assinado de curta duração (bucket) | 5 minutos | Concluído |
| C3.4 — Validação de upload | MIME, extensão, tamanho e dimensões | Concluído |
| C3.5 — Proteção contra path traversal (CWE-22) | `ArquivosPrivados::caminhoValido` | Concluído |
| C3.6 — Achado CWE-89 do Bearer corrigido | Coluna fixa no código (commit `2338cde`) | Concluído |
| C3.7 — Falso positivo do Bearer documentado | `bearer.ignore` com justificativa, autor e data | Concluído |
| C3.8 — Pipelines de segurança | TruffleHog, Trivy, Semgrep, ZAP, Bearer, SBOM | Concluído |

---

## C4. Acompanhamento do Caso e Adesão à Prática em Casa

Documentação: `docs/acompanhamento-e-adesao.md`

| Item | Implementação | Status |
|---|---|---|
| C4.1 — Alerta de criança há mais de 14 dias sem registro | `IndicadoresClinicos::criancasSemAcompanhamento` (painel do fonoaudiólogo e da coordenação) | Concluído |
| C4.2 — Alerta conta do início do plano quando ele é mais novo | `IndicadoresClinicos::diasSemRegistro` | Concluído |
| C4.3 — Metas com acompanhamento (atingida / em andamento) | Tabela `metas_plano`, `PlanoTerapeutico::sincronizarMetas` | Concluído |
| C4.4 — Só o responsável pelo caso marca metas; anti-IDOR | `PlanoTerapeuticoPolicy::acompanharMetas` + conferência meta × plano | Concluído |
| C4.5 — Metas criptografadas e auditadas | Cast `encrypted`, evento `meta_atualizada` | Concluído |
| C4.6 — Lembrete semanal por e-mail à família sem prática | Comando `ecoa:lembrar-pratica`, agendado para segunda 9h | Concluído (falta ligar o agendador e o e-mail na hospedagem) |
| C4.7 — E-mail sem dado clínico (só o primeiro nome) | `LembretePraticaNotification` | Concluído |
| C4.8 — Família pode desligar o lembrete | `responsavel_legals.lembrete_semanal` em "Meu perfil" | Concluído |
| C4.9 — Sem envio duplicado na mesma semana | Tabela `lembretes_enviados` (chave única) | Concluído |
| C4.10 — Exportação do responsável inclui os dados da criança | `LgpdController::exportar` | Concluído |

---

## C5. Usabilidade, Acessibilidade e 2FA pelo Celular

Documentação: `docs/usabilidade-e-acessibilidade.md`

| Item | Implementação | Status |
|---|---|---|
| C5.1 — Ativação do 2FA pelo próprio celular (link `otpauth://`) | `SecurityController`, `App\Support\Dispositivo`, `security.blade.php` | Concluído |
| C5.2 — Chave de configuração em texto com botão de copiar; QR code no computador | `security.blade.php`, `resources/js/seguranca/dois-fatores.js` | Concluído |
| C5.3 — Passo a passo com apps recomendados | Tela de segurança (3 passos) | Concluído |
| C5.4 — Código errado ou expirado com mensagem clara; só ativa com código válido | `resources/lang/en.json` + `ConfirmTwoFactorAuthentication` (Fortify) | Concluído |
| C5.5 — Códigos de recuperação logo após ativar, com copiar, baixar e aviso | `SecurityController` (`$codigosNovos`) | Concluído |
| C5.6 — Página com o segredo sem cache e atrás da confirmação de senha | `Cache-Control: no-store` + `password.confirm` | Concluído |
| C5.7 — Todas as telas sem rolagem horizontal em 360 px | Camada de acessibilidade em `app.css` (medição automática) | Concluído |
| C5.8 — Contraste AA (texto 4,5:1 e campos 3:1) | Tokens `--muted-light`, `--borda-campo` | Concluído |
| C5.9 — Tabelas viram cartões no celular; paginação com total e números | `partials/paginacao.blade.php`, `data-rotulo` | Concluído |
| C5.10 — Filtros nas listas sem furar a visibilidade | `CriancaController@index` (situação do plano) | Concluído |
| C5.11 — Máscara de telefone e validação no servidor | `resources/js/comum/mascaras.js`, regra `regex` | Concluído |
| C5.12 — Interface da família simplificada (alvos de 52 px, sem filtros) | `painel/responsavel.blade.php`, `crianca/index.blade.php` | Concluído |

---

## C6. Notificações do Fluxo de Autenticação

Documentação: `docs/notificacoes-de-autenticacao.md`

| Item | Implementação | Status |
|---|---|---|
| C6.1 — Boas-vindas com o primeiro nome (login e login com 2FA) | `App\Http\Responses\LoginResponse`, `TwoFactorLoginResponse` | Concluído |
| C6.2 — Primeiro acesso orienta o próximo passo | `MensagensDeAcesso::aoEntrar` (pela trilha de auditoria) | Concluído |
| C6.3 — 2FA ativado, senha alterada, logout | `Notificacoes`, `LogoutResponse` | Concluído |
| C6.4 — Login inválido idêntico para e-mail existente e inexistente | `auth.failed` + teste de igualdade | Concluído |
| C6.5 — Recuperação de senha sem revelar o cadastro | `PedidoDeRecuperacaoResponse`, `passwords.php` | Concluído |
| C6.6 — Bloqueio com tempo restante, toast fixo | `LockoutResponse` + tratamento do 429 em `bootstrap/app.php` | Concluído |
| C6.7 — Sessão expirada por inatividade avisada no login | `App\Support\SessaoExpirada` | Concluído |
| C6.8 — Nenhuma mensagem com dado sensível ou detalhe técnico | Teste que varre os textos | Concluído |

---

## 6. Evidências

Os testes realizados durante o desenvolvimento foram registrados em imagens e estão organizados na pasta:

```text
docs/evidencias/
```

Entre as principais evidências estão:

- `cadastro.png` — tela de cadastro;
- `login_realizado.png` — login realizado com sucesso;
- `autenticacao.png` — processo de autenticação;
- `ativar_verificacao.png` — ativação do 2FA;
- `fa_qrcode.png` — QR Code para configuração do autenticador;
- `fa_confirmado.png` — confirmação do segundo fator;
- `seguranca_credenciais.png` — segurança das credenciais;
- `seguranca_credenciais_argon2id_2fa.png` — verificação relacionada ao Argon2id e 2FA;
- `rate_limit.png` — teste do limite de tentativas;
- `tela_limit.png` — bloqueio após excesso de tentativas;
- `sessao_validada.png` — validação da sessão;
- `sessao_invalidada.png` — invalidação da sessão;
- `recuperacao_solicitacao.png` — solicitação de recuperação de senha;
- `recuperacao_link_gerado.png` — link de recuperação gerado;
- `recuperacao_sucesso.png` — redefinição de senha concluída;
- `recuperacao_token_invalido.png` — tentativa com token inválido;
- `recuperacao_logs.png` — registros em log da solicitação, do sucesso e da falha;
- `criptografia_https_cadeado.png`, `criptografia_bloqueio_http.png`, `criptografia_dado_cifrado.png` — requisito 3.

Para os blocos C1 a C6, a evidência principal são os **testes automatizados** citados em cada documento (`php artisan test`), executados a cada alteração.

---

## 7. Documentação

| Assunto | Arquivo |
|---|---|
| Requisito 1 — Autenticação e gestão de credenciais | `docs/requisito-1-autenticacao-gestao-credenciais.md` |
| Requisito 2 — Recuperação de senha | `docs/requisito-2-recuperacao-senha.md` |
| Requisito 3 — Criptografia e comunicação segura | `docs/requisito-3-criptografia-comunicacao-segura.md` |
| Requisito 4 — Conformidade com a LGPD | `docs/requisito-4-conformidade-com-a-lgpd.md` |
| Requisito 5 — Auditoria e logs | `docs/requisito-5-auditoria-e-logs.md` |
| Provisionamento de perfis (convites) | `docs/Controle de acesso e provisionamento de perfis.md` |
| Módulo clínico e perfis de acesso | `docs/modulo-clinico-e-perfis.md` |
| Relatórios e analítico | `docs/relatorios-e-analitico.md` |
| Arquivos privados e DevSecOps | `docs/arquivos-privados-e-devsecops.md` |
| Acompanhamento do caso e adesão à prática em casa | `docs/acompanhamento-e-adesao.md` |
| Usabilidade, acessibilidade e 2FA pelo celular | `docs/usabilidade-e-acessibilidade.md` |
| Notificações do fluxo de autenticação | `docs/notificacoes-de-autenticacao.md` |

Cada documento descreve o funcionamento, as decisões técnicas e sua sustentação (LGPD, OWASP, NIST, ISO/IEC), as ameaças e contramedidas e os testes que comprovam as regras.

---

## 8. Situação atual

| Bloco | Situação |
|---|---|
| Requisito 1 — Autenticação e Gestão de Credenciais | Concluído |
| Requisito 2 — Recuperação de Senha | Concluído |
| Requisito 3 — Criptografia e Comunicação Segura | Concluído |
| Requisito 4 — Conformidade com a LGPD | Concluído |
| Requisito 5 — Auditoria e Logs | Concluído |
| Módulo clínico e perfis | Concluído |
| Relatórios e analítico | Concluído |
| Arquivos privados e DevSecOps | Concluído |
| Acompanhamento e adesão (alerta, metas, lembrete) | Concluído (lembrete depende de configuração na hospedagem) |
| Usabilidade, acessibilidade e 2FA pelo celular | Concluído |
| Notificações do fluxo de autenticação | Concluído |

O código-fonte, a documentação e as evidências estão organizados no repositório do projeto.
