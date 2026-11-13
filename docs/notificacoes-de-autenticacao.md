# Notificações do fluxo de autenticação

Este documento descreve o que o Ecoa responde ao usuário em cada situação de acesso:

- login;
- primeiro acesso;
- 2FA;
- bloqueio;
- logout;
- sessão expirada;
- recuperação de senha.

Também registra a decisão de usar **mensagens genéricas** onde uma resposta mais específica revelaria se um e-mail tem cadastro.

**Sumário**

1. [Mensagens por situação](#1-mensagens-por-situação)
2. [Decisão: mensagens genéricas contra enumeração de usuários](#2-decisão-mensagens-genéricas-contra-enumeração-de-usuários)
3. [Como funciona](#3-como-funciona)
4. [Riscos que continuam e por quê](#4-riscos-que-continuam-e-por-quê)
5. [Testes automatizados (evidências)](#5-testes-automatizados-evidências)
6. [Referências](#6-referências)

---

# 1. Mensagens por situação

Todas usam o componente único de notificações (`<x-notificacoes />` e `resources/js/notificacoes/notificacoes.js`), sem um componente novo. Os toasts de sucesso fecham sozinhos depois de 5 segundos; o tempo pausa enquanto o mouse ou o foco estão sobre eles. Os de **bloqueio** ficam na tela até a pessoa fechar.

| Situação | Tipo | Título | Mensagem | Fecha sozinho? |
|---|---|---|---|---|
| Login (ou login com 2FA) | sucesso | Olá de novo, *Nome*! | Que bom ter você por aqui. | Sim |
| Primeiro acesso: família | sucesso | Boas-vindas ao Ecoa, *Nome*! | Aqui você encontra os exercícios para praticar em casa. Dica: ative a verificação em duas etapas em "Segurança" para proteger a sua conta. | Sim |
| Primeiro acesso: profissional sem 2FA | sucesso | Boas-vindas ao Ecoa, *Nome*! | Este é o seu primeiro acesso. O próximo passo é ativar a verificação em duas etapas: leva 2 minutos e protege os dados das crianças. | Sim |
| Profissional que precisa reativar o 2FA | aviso | Olá de novo, *Nome*! | Antes de continuar, ative a verificação em duas etapas. Ela é obrigatória para o seu perfil. | Sim |
| 2FA ativado | sucesso | Tudo certo | Verificação em duas etapas ativada! A partir de agora, o Ecoa vai pedir o código do aplicativo a cada novo acesso. Guarde os códigos de recuperação abaixo. | Sim |
| Senha alterada | sucesso | Tudo certo | Senha alterada com sucesso. Use a nova senha no próximo acesso. | Sim |
| Senha redefinida (pelo link do e-mail) | sucesso | Tudo certo | Senha redefinida! Agora é só entrar com a nova senha. | Sim |
| Logout | sucesso | Sessão encerrada | Você saiu da sua conta. Até a próxima! | Sim |
| **Login inválido** | erro | — | **E-mail ou senha incorretos.** (junto do campo e no toast) | Sim |
| Código 2FA errado ou expirado | erro | — | Código incorreto ou expirado. O código muda a cada 30 segundos: digite o que aparece agora no aplicativo. Se continuar dando erro, confira se a data e a hora do celular estão no modo automático. | Sim |
| **Bloqueio do login** | erro | Acesso pausado | Muitas tentativas de entrar em seguida. Por segurança, novas tentativas estão pausadas. Tente de novo em *45 segundos* / *1 minuto*. | **Não** |
| Bloqueio do código 2FA | erro | Acesso pausado | Muitas tentativas com o código. Por segurança, aguarde *N segundos* para tentar de novo. | **Não** |
| Sessão expirada por inatividade | aviso | Sessão expirada | Sua sessão foi encerrada por inatividade, para proteger seus dados. Entre de novo para continuar. | Sim |
| Página expirada (formulário aberto tempo demais) | aviso | Página expirada | Esta página ficou aberta por muito tempo e expirou por segurança. Tente de novo. | Sim |
| **Recuperação de senha** | info | Pedido recebido | **Se o e-mail estiver cadastrado, você vai receber as instruções para criar uma nova senha em alguns minutos.** Confira também a caixa de spam. | Sim |

**Tom.** As mensagens são em português cordial e direto, sem jargão: nada de "token", "sessão inválida", "erro 429" ou "throttle". Cada mensagem diz **o que fazer a seguir**.

A saudação é "Olá de novo", e não "Bem-vindo de volta", para não marcar o gênero de quem entra.

**Celular.** No celular, os toasts ocupam a largura da tela, com 12 px de margem. O botão de fechar tem 32 px. Os de erro usam `role="alert"`, e o leitor de tela anuncia na hora.

**Primeiro acesso.** O sistema conta os logins bem-sucedidos na trilha de auditoria (`login_sucesso`), sem coluna nova no banco. Um cadastro novo é sempre primeiro acesso.

O profissional que ainda precisa ativar o 2FA vai **direto** para a tela de segurança. Sem isso, o painel o redirecionaria para lá de qualquer forma (`EnsureTwoFactorIsEnabled`), e ele veria dois avisos dizendo a mesma coisa.

# 2. Decisão: mensagens genéricas contra enumeração de usuários

**Enumeração de usuários** é descobrir quais e-mails têm conta num sistema a partir das respostas dele.

No Ecoa isso é especialmente sensível. Saber que um e-mail tem conta já indica que a pessoa é **responsável por uma criança em terapia fonoaudiológica**, um dado ligado à saúde de criança (LGPD Art. 11 e Art. 14). Com a lista de e-mails, um atacante também foca a força bruta e o phishing só em contas reais.

O OWASP Authentication Cheat Sheet e o Forgot Password Cheat Sheet recomendam:

- uma resposta **genérica e idêntica**, exista a conta ou não;
- um **tempo de resposta** parecido nos dois casos, porque a diferença de tempo também revela.

| Ponto do fluxo | Antes | Agora |
|---|---|---|
| **Login inválido** | Já era "E-mail ou senha incorretos." para qualquer e-mail (`resources/lang/en/auth.php`) | Mantido. Um teste garante que a resposta é **exatamente** a mesma (mensagem, código HTTP, destino) para e-mail existente e inexistente. O tempo fica igualado pelo próprio Laravel (`Timebox` no `SessionGuard::attempt`) |
| **Recuperação de senha** | **"Não encontramos nenhuma conta com esse endereço de e-mail."**: revelava quem tem cadastro | Resposta única: "Se o e-mail estiver cadastrado, você vai receber as instruções…" (`PedidoDeRecuperacaoResponse`, que atende às duas respostas do Fortify) |
| **Pedido de recuperação repetido** | "Aguarde um momento…" só aparecia para conta **existente** (o limite do Laravel só vale para quem tem conta), o que também revelava o cadastro | Mesma resposta única |
| **Tempo da recuperação** | O e-mail era enviado durante a requisição, e só para conta existente. A resposta demorava mais quando a conta existia | O e-mail é enviado **depois** da resposta (`User::sendPasswordResetNotification` com `afterResponse()`). O log do pedido (requisito 2.6) continua igual |
| **Bloqueio por tentativas** | Página "429 Too Many Requests" | Aviso com o tempo restante, **igual** para e-mail com ou sem conta. O limite conta tentativas por e-mail + IP, e não contas |

Os textos do *broker* de senhas (`resources/lang/en/passwords.php`: `sent`, `user`, `throttled`) também passaram a ser idênticos. É uma segunda barreira, caso algum código use o *broker* diretamente.

**Nenhuma mensagem expõe dado sensível ou detalhe técnico:** nem o e-mail digitado, nem nome de exceção, código HTTP, SQL ou rastreamento de pilha. Um teste varre todos os textos procurando esses padrões (OWASP ASVS V7, *Error Handling and Logging*: mensagem genérica para o usuário e detalhe só no log).

# 3. Como funciona

| Peça | Papel |
|---|---|
| `App\Support\MensagensDeAcesso` | Todos os textos num lugar só, mais as regras de primeiro acesso e do tempo de espera ("45 segundos", "2 minutos") |
| `App\Support\Notificacoes::adiar()` | Fila de notificações que **sobrevive a redirecionamentos**. O flash comum do Laravel some no primeiro redirecionamento. A cadeia "login → painel → segurança → confirmar senha" perderia a mensagem; a fila só é esvaziada quando uma página é exibida |
| `app/Http/Responses/*` | Respostas próprias do Fortify: `LoginResponse`, `TwoFactorLoginResponse`, `RegisterResponse`, `LogoutResponse`, `LockoutResponse` e `PedidoDeRecuperacaoResponse`, registradas no `FortifyServiceProvider` |
| `bootstrap/app.php` | 429 (excesso de tentativas no login e no código do 2FA) e 419 (página expirada) viram aviso na tela em vez de página de erro, só para envio de formulário. JSON e GET seguem o padrão |
| `App\Support\SessaoExpirada` | Distingue "sessão expirada" de "nunca entrou" |
| `resources/js/notificacoes/notificacoes.js` | Toast com título opcional e modo `fixa` (sem tempo, até fechar) |

**Sessão expirada.** Ao entrar, o navegador recebe um cookie de marcação **sem nenhum dado**: valor "1", `HttpOnly`, `SameSite=Lax` e criptografado pelo Laravel como os demais. A sessão acaba por inatividade (`SESSION_LIFETIME`), mas o cookie dura mais. Visitante sem sessão e com o cookie significa sessão expirada. O logout apaga o cookie, então quem saiu de propósito não vê o aviso.

# 4. Riscos que continuam e por quê

| Ponto | Situação | Por quê |
|---|---|---|
| **Cadastro aberto** (`/register`) | "E-mail já cadastrado" ainda revela que a conta existe | O cadastro precisa dizer por que não criou a conta. A solução completa (sempre responder "enviamos um e-mail para concluir" e só criar a conta pelo link) muda o fluxo de cadastro e de convites, então fica como recomendação. Mitigações atuais: limite de tentativas, auditoria e os perfis profissionais só por convite |
| **Bloqueio pelo limite da rota** | O 429 da rota de login conta **todas** as tentativas por e-mail + IP; o do Fortify, as que falharam | Os dois limites mostram a mesma mensagem e não dependem de a conta existir |
| **Envio do e-mail depois da resposta** | Depende do servidor liberar a resposta antes de terminar o processamento (PHP-FPM faz isso) | Sem fila de jobs no ambiente, é a forma mais simples de igualar o tempo. Com uma fila (`QUEUE_CONNECTION`), o envio já sairia da requisição |

# 5. Testes automatizados (evidências)

Arquivo: `tests/Feature/NotificacoesAutenticacaoTest.php` (19 testes).

| O que garante | Teste |
|---|---|
| Boas-vindas com o primeiro nome | `test_login_da_boas_vindas_com_o_primeiro_nome` |
| A mensagem aparece uma vez só, na próxima página | `test_a_mensagem_aparece_na_proxima_pagina_e_uma_vez_so` |
| Primeiro acesso da família orienta o próximo passo | `test_primeiro_acesso_da_familia_orienta_o_proximo_passo` |
| Primeiro acesso do profissional: direto ao 2FA, com um aviso só | `test_primeiro_acesso_do_profissional_vai_direto_ativar_o_2fa_com_um_aviso_so` |
| Login com 2FA: boas-vindas só depois do código | `test_login_com_2fa_da_boas_vindas_depois_do_codigo` |
| Cadastro novo é primeiro acesso | `test_cadastro_novo_e_tratado_como_primeiro_acesso` |
| 2FA ativado e senha alterada | `test_2fa_ativado_e_senha_alterada_tem_mensagem_de_sucesso` |
| Logout confirma e apaga a marcação de sessão | `test_logout_confirma_que_a_sessao_foi_encerrada` |
| **Login inválido idêntico para e-mail existente e inexistente** | `test_login_invalido_responde_igual_com_e_mail_existente_ou_inexistente` |
| **Recuperação idêntica com conta, sem conta e pedido repetido** | `test_recuperacao_de_senha_responde_igual_com_ou_sem_conta` |
| Textos do *broker* não revelam a conta | `test_textos_do_broker_de_senhas_nao_revelam_se_a_conta_existe` |
| Código 2FA errado no login | `test_codigo_2fa_errado_no_login_tem_mensagem_clara` |
| **Bloqueio: tempo restante, toast fixo, igual com ou sem conta** | `test_bloqueio_por_tentativas_diz_quanto_falta_e_nao_fecha_sozinho` |
| Bloqueio do código 2FA | `test_bloqueio_do_codigo_2fa_tambem_avisa_quanto_falta` |
| Tempo em português | `test_tempo_para_tentar_de_novo_em_portugues` |
| Sessão expirada avisa | `test_sessao_expirada_avisa_ao_voltar_para_o_login` |
| Quem nunca entrou não vê o aviso | `test_quem_nunca_entrou_nao_ve_aviso_de_sessao_expirada` |
| Página expirada volta com explicação, sem devolver a senha | `test_formulario_com_pagina_expirada_volta_com_explicacao` |
| Nenhuma mensagem com dado sensível ou detalhe técnico | `test_nenhuma_notificacao_expoe_dado_sensivel_ou_detalhe_tecnico` |

# 6. Referências

BRASIL. **Lei nº 13.709, de 14 de agosto de 2018**. Lei Geral de Proteção de Dados Pessoais (LGPD). Brasília, DF: Presidência da República, 2018.

OWASP FOUNDATION. **Authentication Cheat Sheet**: Authentication and Error Messages. OWASP Cheat Sheet Series. Disponível em: https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html.

OWASP FOUNDATION. **Forgot Password Cheat Sheet**. OWASP Cheat Sheet Series. Disponível em: https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html.

OWASP FOUNDATION. **Application Security Verification Standard (ASVS) 4.0.3**: V2 Authentication; V7 Error Handling and Logging. 2021.

OWASP FOUNDATION. **Web Security Testing Guide (WSTG)**: WSTG-IDNT-04, Testing for Account Enumeration and Guessable User Account. 2020.

NATIONAL INSTITUTE OF STANDARDS AND TECHNOLOGY. **NIST SP 800-63B**: Digital Identity Guidelines — Authentication and Lifecycle Management. Gaithersburg: NIST, 2017.
