# Usabilidade, acessibilidade e o 2FA pelo celular

Este documento registra as decisões de interface do Ecoa:

- como cada perfil usa o sistema;
- quais critérios de acessibilidade foram verificados e como;
- por que a ativação da verificação em duas etapas (2FA) foi adaptada para quem está no próprio celular.

Essa adaptação tem um custo de segurança, analisado na seção 4.

**Sumário**

1. [Quem usa e em que contexto](#1-quem-usa-e-em-que-contexto)
2. [Método de revisão das telas](#2-método-de-revisão-das-telas)
3. [Decisões de interface](#3-decisões-de-interface)
4. [2FA pelo celular: usabilidade × segurança](#4-2fa-pelo-celular-usabilidade--segurança)
5. [Acessibilidade (WCAG 2.2, nível AA)](#5-acessibilidade-wcag-22-nível-aa)
6. [Testes automatizados (evidências)](#6-testes-automatizados-evidências)
7. [Como conferir no celular](#7-como-conferir-no-celular)
8. [Referências](#8-referências)

---

# 1. Quem usa e em que contexto

| Perfil | Onde acessa | Familiaridade técnica | Consequência para a interface |
|---|---|---|---|
| **Responsável legal** | Celular, em casa, muitas vezes com a criança ao lado | Baixa e variada | É a interface **mais simples** do sistema: uma tela com os exercícios e o registro da prática, alvos de toque grandes, linguagem sem termos técnicos e nenhum filtro |
| **Fonoaudiólogo** | Computador do consultório e, às vezes, celular | Média | Listas com busca, filtro e paginação; formulários agrupados por assunto |
| **Coordenador clínico** | Computador | Média | Relatórios e analítico (ver `relatorios-e-analitico.md`) |
| **Administrador de TI** | Computador | Alta | Tabelas densas, que no celular viram cartões |

A ISO 9241-11 define usabilidade como a eficácia, a eficiência e a satisfação com que **usuários específicos** atingem **objetivos específicos** num **contexto de uso específico**. Por isso a referência de desenho é a família no celular, e não o profissional no computador. É também a família que mais influencia o objetivo do sistema, a prática em casa (ver `acompanhamento-e-adesao.md`).

# 2. Método de revisão das telas

Todas as telas autenticadas e públicas foram geradas com dados de demonstração (`DadosDemonstracaoSeeder`), um usuário de cada perfil. Cada tela foi capturada em **360 px**, a largura de referência de celulares Android de entrada, e em **1280 px**.

As capturas foram feitas no Chrome *headless*. A tela de 360 px roda dentro de um `iframe` com essa largura exata, porque o Chrome *headless* impõe uma largura mínima de janela maior que 360 px.

Em cada tela, um script mediu automaticamente:

- se o documento fica mais largo que a tela, o que gera **rolagem horizontal** (WCAG 1.4.10, *Reflow*), e qual elemento causa isso;
- os elementos clicáveis menores que **24 × 24 px** (WCAG 2.5.8, *Target Size Minimum*).

Os contrastes foram calculados pela fórmula de luminância relativa da WCAG.

**O que a revisão encontrou e corrigiu:**

| Problema | Onde | Causa | Correção |
|---|---|---|---|
| Página com 517 px no celular | Meu perfil | O campo de foto "visualmente oculto" herdava `width: 100%` | `.visualmente-oculto` passou a forçar 1 px |
| Página 11 px mais larga | Ficha da criança | Uma tabela ignora `width: 1px`. A tabela do gráfico, feita para leitor de tela, alargava a página | A tabela fica dentro de um `div` oculto que a recorta |
| Links vazios e focáveis | Página inicial (celular) | O texto dos links some em telas pequenas, mas os links continuavam lá | O menu de seções some no celular, e as seções continuam acessíveis rolando |
| Formulário oculto aparecendo | Contas de usuário (celular) | `tr { display: block }` (tabela em cartões) anulava o atributo `hidden` | Regra global `[hidden] { display: none !important }` |
| Gaveta fechada recebendo foco | Relatórios | `display: flex` anulava o `hidden`, e os links ficavam fora da tela, mas focáveis pelo teclado | Mesma regra global e `.gaveta[hidden]` |
| Tabelas cortadas | Convites, auditoria, Meus dados | Tabela larga com rolagem dentro do cartão | Viram cartões, com o rótulo em cada célula |
| Caixas de seleção de 13 px | Login, cadastro, diário | Tamanho padrão do navegador | Mínimo de 20 px (24 px na tela da família) |

**Resultado:** nenhuma das 30 telas tem rolagem horizontal em 360 px.

# 3. Decisões de interface

## 3.1 Base visual

O Ecoa já tinha um sistema visual próprio: variáveis CSS (*tokens*) de cor, sombra e raio, cartões arredondados com sombra sutil e as fontes IBM Plex Sans para texto e Newsreader para títulos. **Ele foi mantido.** Redesenhar tudo de uma vez traria risco sem ganho para quem já usa.

Não entrou nenhum *framework* novo. O Bootstrap 5 continua nas dependências do projeto, mas as telas autenticadas usam dele só os ícones (Bootstrap Icons) e têm classes próprias (`clinico-*`). Os comportamentos usam jQuery. As melhorias desta etapa ficaram numa **camada transversal** no fim do `resources/css/app.css` ("CAMADA DE ACESSIBILIDADE E RESPONSIVIDADE"):

- contraste dos campos;
- foco visível;
- alvos de toque;
- tamanho mínimo das caixas de seleção;
- movimento reduzido.

Essa camada vale para todas as telas, inclusive as mais antigas (auditoria, convites, LGPD), que agora seguem o mesmo padrão das telas clínicas.

## 3.2 Listas e tabelas

| Recurso | Como ficou |
|---|---|
| **Busca e filtros** | Crianças: nome e situação do plano (com ou sem plano ativo), com botão "Limpar". Contas: nome ou e-mail, perfil e situação. Biblioteca: nome, fonema e dificuldade. Auditoria: tipo de evento, e-mail ou IP |
| **Paginação** | "Mostrando 16–30 de 42", números de página com reticências e a página atual marcada com `aria-current="page"`. No celular, os números dão lugar a "Página 2 de 3" entre **Anterior** e **Próxima**, com 44 px de altura |
| **Celular** | A tabela vira uma pilha de cartões. O nome vira o título do cartão e cada outra célula mostra o seu rótulo (`data-rotulo`). Nada fica espremido |
| **Família** | A lista de crianças não mostra filtros, porque a família tem poucas crianças |

Os filtros **só reduzem** o que o perfil já pode ver. A regra de visibilidade continua sendo a única, `Crianca::visiveisPara` (anti-IDOR). Há um teste que garante que o filtro não mostra a criança de outro fonoaudiólogo.

## 3.3 Formulários

- **Agrupamento por contexto:** o cadastro de criança tem dois grupos, *Criança* e *Responsável legal*, feitos com `fieldset` e `legend`. Assim o leitor de tela anuncia o grupo junto com o campo (WCAG 1.3.1).
- **Máscara de telefone:** "(11) 90000-0000" ou "(11) 3000-0000", em jQuery puro. Ela aceita colar o número com "+55", deixa apagar livremente e formata ao sair do campo. Abre o teclado de telefone (`type="tel"`).
- **O servidor valida de verdade:** a máscara roda no navegador e pode ser contornada, então o servidor exige 10 ou 11 dígitos e mostra uma mensagem com exemplo (OWASP ASVS V5, validação no servidor).
- **CRFa sem máscara, de propósito:** o formato varia entre os conselhos regionais, e uma máscara cortaria sufixos válidos. O campo mostra só um exemplo.
- **Erro junto do campo:** a mensagem diz o que fazer e é ligada ao campo por `aria-describedby`, com `role="alert"` no 2FA (WCAG 3.3.1 e 3.3.3).

## 3.4 A tela da família

- Cada exercício de "O que vocês praticaram hoje?" é uma **linha inteira tocável**, de 52 px, que muda de cor ao ser marcada.
- "Conseguiu fazer certinho" **só aparece depois** de marcar o exercício. Antes, a opção ficava desabilitada na tela, o que confundia.
- Sem JavaScript, tudo continua visível e funcionando (melhoria progressiva).
- Mantidos: vídeo do exercício sem sair da página, contagem de práticas na semana, metas em linguagem simples ("1 de 3 atingidas") e um único botão grande para salvar.

# 4. 2FA pelo celular: usabilidade × segurança

## 4.1 O problema

A ativação do 2FA mostrava **só um QR code** para escanear com o aplicativo autenticador. Isso funciona quando a pessoa está no computador e tem o celular na mão. **Quem acessa pelo próprio celular** não consegue apontar a câmera do celular para a tela do mesmo celular, e esse é o caso mais comum entre as famílias. O fluxo travava justamente para o público principal.

Os profissionais são **obrigados** a ativar o 2FA (middleware `EnsureTwoFactorIsEnabled`). Para eles, um fluxo que trava significa não conseguir trabalhar quando estão sem computador.

## 4.2 A solução

| Situação | O que a tela mostra |
|---|---|
| **Celular** (detectado pelo navegador) | Um botão **"Abrir no app autenticador"**, que usa o link `otpauth://`. O Google Authenticator e o Microsoft Authenticator abrem com a conta pronta. O QR code fica recolhido ("O app está em outro aparelho?") |
| **Computador** | O QR code, com instruções ("toque em + e escolha Ler código QR") |
| **Sempre** | A **chave de configuração em texto**, em grupos de 4 caracteres, com botão **Copiar chave**, para adicionar à mão quando o link não abre |

O passo a passo tem três etapas numeradas:

1. instalar o app, com links para as lojas;
2. adicionar a conta;
3. digitar o código.

Depois da ativação:

- **Código errado ou expirado:** a mensagem fica junto do campo e explica que o código muda a cada 30 segundos e que é preciso conferir se a hora do celular está automática. A ativação **só conclui com um código válido**, conferido pelo Laravel Fortify (`ConfirmTwoFactorAuthentication`).
- **Códigos de recuperação:** aparecem **sozinhos logo após ativar**, com **Copiar**, **Baixar .txt** e um aviso destacado de que devem ser guardados e de que não aparecem de novo. O botão "Continuar para o painel" fica marcado como indisponível até a pessoa confirmar "Já guardei meus códigos".
- **Login:** a tela de código abre o teclado numérico, aceita o preenchimento automático do sistema (`autocomplete="one-time-code"`) e aceita "123 456" colado do app.

## 4.3 Detecção do celular

A detecção usa o *User-Agent* (`App\Support\Dispositivo`) e serve **só para escolher a apresentação**. Ela nunca decide permissão, porque o *User-Agent* pode ser falsificado. Por isso, nos dois modos, a alternativa continua na tela: o QR code recolhido no celular e a chave em texto em ambos.

O iPad com iPadOS 13 ou mais recente se apresenta como "Macintosh". Esse caso é corrigido no navegador, pela presença de tela de toque.

## 4.4 O que muda na segurança, e por que vale a pena

| Ponto | Risco | Decisão e mitigação |
|---|---|---|
| **Fator no mesmo aparelho** | Com o navegador e o autenticador no mesmo celular, quem tem o celular **desbloqueado** tem os dois fatores. O NIST SP 800-63B trata o autenticador OTP como "algo que você tem", e a separação entre aparelhos ajuda | **Aceito.** O 2FA continua barrando a ameaça mais comum: a senha vazada ou reutilizada sendo usada **de outro lugar** (*credential stuffing*, phishing só da senha). Exigir um segundo aparelho faria muitas famílias desistirem do 2FA, o que é pior do que ter o 2FA no mesmo aparelho. O desbloqueio do celular (PIN ou biometria) continua sendo uma barreira |
| **Segredo exibido na página** (chave, link `otpauth://` e QR code) | O QR code sempre conteve esse mesmo segredo; agora ele também aparece em texto | A tela fica atrás da **confirmação de senha** (`password.confirm`), a mesma proteção do Fortify. A resposta tem `Cache-Control: no-store, private`, para o navegador não guardar a página nem mostrá-la pelo "voltar". O QR code é gerado **no servidor**, como SVG embutido, sem serviço externo que veria o segredo. Tudo passa por HTTPS (`EnsureHttps`, requisito 3). O segredo nunca vai para log ou auditoria |
| **Link `otpauth://`** | Outro app instalado poderia se registrar para esse esquema | O link só é aberto por clique da própria pessoa, na própria sessão. O conteúdo é o mesmo do QR code, e a chave em texto permite conferir. O padrão `otpauth://` é o formato de URI definido pelo Google Authenticator e aceito pelos principais apps |
| **Códigos de recuperação baixados em .txt** | O arquivo pode ficar na pasta de downloads | O arquivo é gerado **no navegador** (*Blob*), sem passar de novo pelo servidor. O texto do arquivo e o aviso da tela orientam a guardar em lugar seguro e não compartilhar. A lista só aparece sozinha logo após ativar ou gerar novos códigos; depois disso, só com "Ver códigos", que é protegido por senha |
| **Nome da conta no app** | Com `APP_NAME=Laravel`, a conta aparecia como "Laravel" no autenticador, e a família não a reconheceria | O emissor passou a ser **"Ecoa"** (`config('ecoa.nome_no_autenticador')`). O algoritmo e o segredo continuam os do Fortify |
| **Mensagens de erro** | Revelar demais | A mensagem só orienta (código expirado, hora do celular) e não revela nada sobre a conta. O login com 2FA continua com limite de tentativas (`throttle` do Fortify) |

Em resumo, a adaptação **troca uma separação de aparelhos que, na prática, a família não teria** por um 2FA que a família **consegue ativar**. A proteção contra o uso remoto da senha, que é o principal risco para dados de saúde infantil (LGPD Art. 11 e Art. 14), se mantém. As demais camadas (sessão, HTTPS, confirmação de senha e auditoria) seguem iguais.

# 5. Acessibilidade (WCAG 2.2, nível AA)

| Critério | Situação | O que foi feito |
|---|---|---|
| **1.3.1** Informações e relações | Atende | `fieldset`/`legend` nos grupos, `label` em todos os campos, rótulo em cada célula das tabelas em cartões e `aria-current` na paginação |
| **1.4.3** Contraste mínimo (4,5:1) | Atende | `--muted-light` foi de **3,17:1** para **4,9:1** sobre branco. Texto secundário (`--muted`): 4,93:1 |
| **1.4.10** *Reflow* (360 px sem rolagem horizontal) | Atende | Medido nas 30 telas (seção 2) |
| **1.4.11** Contraste de componentes (3:1) | Atende | Borda dos campos de **1,45:1** para **3,38:1** (`--borda-campo: #858e88`) |
| **2.3.3** / `prefers-reduced-motion` | Atende | Sem animações para quem pede isso nas configurações do sistema |
| **2.4.1** Pular blocos | Atende | "Pular para o conteúdo" (já existia) |
| **2.4.7** Foco visível | Atende | Contorno de 2 px mais sombra em todos os campos; os botões já tinham contorno de foco |
| **2.5.8** Tamanho do alvo (24 px) | Atende | Botões com 44 px em tela de toque, caixas de seleção com 20 a 24 px e itens da família com 52 px. Os links dentro de texto são exceção prevista pela WCAG |
| **3.3.1 / 3.3.3** Identificação e sugestão de erro | Atende | Erro junto do campo, dizendo o que fazer (2FA, telefone) |
| **4.1.2** Nome, função e valor | Atende | Links vazios removidos da landing e gaveta fechada fora da árvore de foco |

A informação nunca depende só da cor. Selos, avisos e toasts combinam cor, ícone e texto, o que também vale para pessoas daltônicas (ver a análise da paleta em `relatorios-e-analitico.md`).

# 6. Testes automatizados (evidências)

| O que garante | Teste |
|---|---|
| Celular: botão `otpauth://`, chave em texto e QR code recolhido | `AtivacaoDoisFatoresTest::test_no_celular_mostra_o_botao_que_abre_o_app_autenticador_e_a_chave` |
| iPhone também é tratado como celular | `AtivacaoDoisFatoresTest::test_iphone_tambem_e_tratado_como_celular` |
| Computador: QR code antes da chave | `AtivacaoDoisFatoresTest::test_no_computador_mostra_o_qr_code_com_a_chave_abaixo` |
| Conta aparece como "Ecoa" mesmo com outro `APP_NAME` | `AtivacaoDoisFatoresTest::test_o_app_mostra_ecoa_mesmo_que_o_ambiente_tenha_outro_nome` |
| Chave só com a senha confirmada recentemente | `AtivacaoDoisFatoresTest::test_a_chave_so_aparece_com_a_senha_confirmada_recentemente` |
| Página com o segredo não fica em cache | `AtivacaoDoisFatoresTest::test_a_pagina_com_a_chave_nao_fica_em_cache` |
| Código errado: erro claro e 2FA **não** ativado | `AtivacaoDoisFatoresTest::test_codigo_errado_mostra_erro_claro_e_nao_ativa` |
| Código certo ativa e mostra os códigos de recuperação | `AtivacaoDoisFatoresTest::test_codigo_certo_ativa_e_mostra_os_codigos_de_recuperacao_para_guardar` |
| Gerar novos códigos também os mostra | `AtivacaoDoisFatoresTest::test_gerar_novos_codigos_tambem_os_mostra_na_hora` |
| Primeiro acesso do profissional: obrigado a ativar e depois segue | `AtivacaoDoisFatoresTest::test_profissional_no_primeiro_acesso_e_levado_a_ativar_e_depois_segue_para_o_painel` |
| Passo a passo antes de começar | `AtivacaoDoisFatoresTest::test_tela_inicial_explica_os_passos_antes_de_comecar` |
| Login com código errado: mensagem em português | `AtivacaoDoisFatoresTest::test_codigo_errado_no_login_mostra_mensagem_em_portugues` |
| Detecção de celular (Android, iPhone, iPad, computadores) | `DispositivoTest` |
| Filtro do plano, sem vazar criança de outro fono | `ListasFiltrosPaginacaoTest` |
| Paginação com total e números | `ListasFiltrosPaginacaoTest::test_paginacao_mostra_total_e_numero_das_paginas` |
| Família sem filtros | `ListasFiltrosPaginacaoTest::test_familia_ve_a_lista_sem_filtros` |
| Telefone com DDD validado no servidor e máscara no campo | `ListasFiltrosPaginacaoTest::test_cadastro_exige_telefone_com_ddd_e_usa_mascara_no_campo` |
| Tabelas com rótulos para virar cartões; textos de Meus dados | `InterfaceResponsivaTest` |

O CSS em si não é testável no PHPUnit. A verificação dele é a captura e a medição automática da seção 2. Os testes acima garantem as **marcações** de que o CSS depende.

# 7. Como conferir no celular

1. **Ativar o 2FA pelo celular:** entre como responsável e vá em *Segurança* → **Começar a configuração** → **Abrir no app autenticador**. O app deve abrir com a conta "Ecoa". Volte, digite o código, guarde os códigos de recuperação com **Baixar .txt** e marque "Já guardei".
2. **Código errado:** digite 000000 no passo 3. A mensagem deve aparecer junto do campo, e o 2FA não deve ser ativado.
3. **Chave manual:** use **Copiar chave** e cole no app em "Inserir chave de configuração".
4. **Login:** saia e entre de novo. O teclado deve ser numérico, e o código pode vir do preenchimento automático.
5. **Prática de hoje:** no painel da família, toque em qualquer parte da linha do exercício. "Conseguiu fazer certinho" deve aparecer só depois de marcar.
6. **Listas:** como fono, em *Crianças*, filtre por "Sem plano ativo". No celular, a lista deve aparecer em cartões e a paginação como "Página X de Y".
7. **Cadastrar criança:** digite o telefone sem formatação. Ele deve ficar no formato "(11) 90000-0000".

# 8. Referências

ASSOCIAÇÃO BRASILEIRA DE NORMAS TÉCNICAS. **ABNT NBR ISO 9241-11:2021**: Ergonomia da interação humano-sistema — Parte 11: Usabilidade: definições e conceitos. Rio de Janeiro: ABNT, 2021.

BRASIL. **Lei nº 13.709, de 14 de agosto de 2018**. Lei Geral de Proteção de Dados Pessoais (LGPD). Brasília, DF: Presidência da República, 2018.

GOOGLE. **Key Uri Format**. Google Authenticator Wiki. Disponível em: https://github.com/google/google-authenticator/wiki/Key-Uri-Format.

M'RAIHI, D. *et al*. **RFC 6238**: TOTP: Time-Based One-Time Password Algorithm. Internet Engineering Task Force, 2011.

NATIONAL INSTITUTE OF STANDARDS AND TECHNOLOGY. **NIST SP 800-63B**: Digital Identity Guidelines — Authentication and Lifecycle Management. Gaithersburg: NIST, 2017.

NIELSEN, J. **Usability Engineering**. San Francisco: Morgan Kaufmann, 1994.

OWASP FOUNDATION. **Application Security Verification Standard (ASVS) 4.0.3** — V2 Authentication; V5 Validation. 2021.

W3C. **Web Content Accessibility Guidelines (WCAG) 2.2**. W3C Recommendation, 2023.
