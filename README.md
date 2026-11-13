<div align="center">

# Ecoa

**Sistema de Acompanhamento Fonoaudiológico Infantil**

Projeto avaliativo do curso de Sistemas de Informação — Universidade de Mogi das Cruzes (6º semestre, 2026)

[![DevSecOps Pipeline](https://github.com/biondi06/mestres_web_ecoa/actions/workflows/devsecops-pipeline.yml/badge.svg)](https://github.com/biondi06/mestres_web_ecoa/actions/workflows/devsecops-pipeline.yml)
[![DevSecOps Avançado](https://github.com/biondi06/mestres_web_ecoa/actions/workflows/devsecops-avancado.yml/badge.svg)](https://github.com/biondi06/mestres_web_ecoa/actions/workflows/devsecops-avancado.yml)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-9.0-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue)

</div>

---

## Sobre o projeto

O **Ecoa** é um sistema que atua como elo entre o fonoaudiólogo, os demais profissionais envolvidos no caso, a coordenação clínica e a família, organizando planos terapêuticos fonoaudiológicos, uma biblioteca de exercícios de estimulação da fala (com vídeos) e o acompanhamento estruturado da evolução de crianças em terapia de desenvolvimento da fala.

Como o sistema trata **dado pessoal sensível** (dado de saúde de crianças, conforme Art. 5º, II da LGPD), segurança e conformidade com a LGPD foram tratadas como parte da arquitetura desde a concepção do projeto — não como camada adicionada posteriormente.

### Problema real que o sistema resolve

Crianças em acompanhamento de desenvolvimento da fala (atraso de fala, trocas fonéticas, gagueira, entre outros) costumam ser atendidas por um fonoaudiólogo que trabalha isolado da família, do pediatra e de outros especialistas envolvidos no caso, porque:

- Não há canal estruturado para os profissionais compartilharem e discutirem o plano terapêutico da mesma criança;
- Falta material padronizado de estimulação da fala que os pais possam reproduzir corretamente em casa (hoje isso costuma ser passado em papel avulso ou verbalmente);
- O acompanhamento do progresso é feito de forma informal (anotações soltas), sem histórico estruturado que ajude a ajustar a terapia ao longo do tempo.

---

## Perfis e o que cada um faz

Cada perfil tem o **seu próprio painel** e o menu lateral é montado no servidor a partir das permissões — um item proibido nem chega ao HTML.

| Perfil | Painel inicial | Telas próprias |
|---|---|---|
| **Fonoaudiólogo** | Crianças atendidas, planos ativos, últimos registros e **alerta das crianças há mais de 14 dias sem registro** | Cadastro de crianças (convite por e-mail ao responsável), ficha com abas (visão geral, plano, exercícios, evolução), plano terapêutico colaborativo, diário de sessão, biblioteca de exercícios com vídeos |
| **Coordenador Clínico** | Indicadores da clínica, gráfico das últimas 8 semanas, cobertura de acompanhamento e equipe | **Relatórios** filtráveis por período e profissional, com versão para impressão (somente leitura e somente contagens) |
| **Responsável legal** | Pensado para celular: exercícios de cada criança com vídeo, registro rápido da prática feita em casa e progresso das metas | Ficha da criança com a evolução e o gráfico de atividade; lembrete semanal por e-mail (pode desligar em "Meu perfil") |
| **Administrador de TI** | Situação das contas, 2FA pendente e convites — **nenhum dado clínico** | **Contas de usuário** (trocar perfil, desativar, reativar, reiniciar 2FA), acessos profissionais por convite e auditoria |

Todos têm **Meu perfil** (nome, foto; CRFa e especialidade para o fonoaudiólogo), **Segurança** (2FA e troca de senha) e **Meus dados (LGPD)**.

---

## Funcionalidades

### Núcleo clínico
- Cadastro de crianças vinculadas a um ou mais fonoaudiólogos (responsável e colaboradores)
- Plano terapêutico (tipo de dificuldade, fonemas-alvo, metas, status) com **um único plano ativo por criança** e discussão colaborativa por comentários
- Biblioteca de exercícios por fonema e dificuldade, com **vídeos demonstrativos** privados
- Diário de evolução com **origem registrada pelo servidor**: sessão (profissional) ou prática em casa (família), com acerto por exercício
- Painéis e relatórios por perfil, com gráficos feitos apenas em HTML/CSS
- **Metas com acompanhamento:** cada meta do plano (uma por linha) é marcada como atingida ou em andamento pelo fonoaudiólogo responsável e aparece na ficha e no painel da família

### Adesão à prática em casa
- **Alerta de 14 dias:** o painel do fonoaudiólogo (e o da coordenação) avisa quais crianças com plano ativo estão há mais de 14 dias sem registro no diário
- **Lembrete semanal por e-mail:** toda segunda às 9h, a família que passou a semana anterior sem registrar prática em casa recebe um lembrete, só com o primeiro nome da criança e sem dado clínico (`php artisan ecoa:lembrar-pratica`)

### Interface
- Layout único com menu lateral por permissão, breadcrumbs e menu da conta
- Componente único de notificações: toasts, erros de validação junto ao campo, confirmação em modal e botões com estado de carregamento
- Responsivo (sem rolagem lateral no celular), ícones Bootstrap Icons, CSS próprio sem framework

### Segurança e conformidade
- **Autenticação:** Laravel Fortify, hash de senhas com **Argon2id** (parâmetros explícitos e documentados), proteção contra força bruta (rate limiting)
- **2FA (TOTP):** obrigatório para perfis profissionais. Ativação pensada para o celular: botão "Abrir no app autenticador" (link `otpauth://`), QR code no computador e chave em texto para copiar; códigos de recuperação aparecem logo após ativar, com copiar e baixar. O administrador pode reiniciar o 2FA de quem perdeu o aparelho
- **Controle de acesso em camadas:** middleware de perfil na rota + Policy em cada registro + escopo único de visibilidade das crianças; o Administrador de TI nunca acessa dado clínico
- **Recuperação de senha:** token criptograficamente seguro, expiração em 60 minutos, uso único, com log de solicitação/sucesso/falha
- **Criptografia em repouso:** campos clínicos sensíveis protegidos com **AES-256-CBC**
- **Arquivos privados:** vídeos e fotos nunca ficam em pasta pública; só são entregues depois da autorização (no bucket, por link assinado que expira em 5 minutos)
- **HTTPS obrigatório:** redirecionamento automático e reconhecimento correto de proxy reverso em produção
- **Conformidade com a LGPD:** consentimento explícito e versionado, consulta, exportação (.txt, que para o responsável inclui os dados da criança representada) e exclusão/anonimização dos dados pelo próprio titular (`/meus-dados`); sem consentimento ativo nenhuma área clínica é aberta
- **Auditoria:** trilha com **encadeamento de hash SHA-256** (detecção de adulteração) cobrindo também as ações administrativas sobre contas (`/auditoria`)
- **DevSecOps:** varredura de segredos (TruffleHog), vulnerabilidades em dependências (Trivy), análise estática (Semgrep) e, no pipeline avançado, DAST (OWASP ZAP), Bearer e SBOM

---

## Stack

| Camada | Tecnologia |
|---|---|
| Backend | Laravel 13 (PHP 8.4+), arquitetura MVC com Policies e Gates |
| Autenticação | Laravel Fortify (Argon2id, 2FA TOTP) |
| Frontend | Blade + CSS próprio + jQuery (um módulo por tela) + Bootstrap Icons |
| Banco de dados | MySQL 9.0 |
| Arquivos | Disco local (desenvolvimento) ou bucket compatível com S3 (produção) |
| Build de assets | Vite |
| CI/CD de segurança | GitHub Actions (TruffleHog, Trivy, Semgrep, ZAP, Bearer) |
| Hospedagem | Laravel Cloud |

---

## Estrutura do projeto

- `app/Http/Controllers/` — um controller por recurso (`CriancaController`, `PlanoTerapeuticoController`, `RegistroEvolucaoController`, `RelatorioController`, `UsuarioController`, `LgpdController`, `AuditoriaController`…)
- `app/Policies/` — regras de acesso por registro (criança, plano, exercício, usuário)
- `app/Http/Middleware/` — `EnsurePerfil`, `EnsureHttps`, `EnsureTwoFactorIsEnabled`, consentimento ativo, logs de 2FA e de recuperação de senha
- `app/Support/` — `MenuLateral`, `Notificacoes`, `IndicadoresClinicos`, `ArquivosPrivados`, `FusoHorario`, `EventoAuditoria`
- `app/Models/` — `Crianca`, `PlanoTerapeutico`, `Exercicio`, `RegistroEvolucao`, `Consentimento`, `AuditoriaLog`, entre outros
- `resources/views/` — `components/layouts` (layout base), `painel/` (um painel por perfil), telas por recurso
- `resources/js/` — um módulo jQuery por pasta, espelhando controllers e views
- `tests/Feature/` — permissões, fluxos de cada perfil, notificações, layout, LGPD e auditoria
- `docs/` — documentação técnica de cada requisito, evidências e checklist
- `.github/workflows/` — pipelines DevSecOps

---

## Como rodar o projeto localmente

```bash
composer install
npm install
cp .env.example .env        # ajuste DB_* para o seu MySQL
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Acesse em `http://127.0.0.1:8000`.

**Dados de demonstração (opcional, só ambiente local):** defina `ECOA_SENHA_DEMO` no `.env` (entre aspas se tiver `#`) e rode `php artisan db:seed`. São criadas contas de cada perfil com crianças, planos e registros de exemplo.

**Primeiro administrador em produção:** defina `ADMIN_INICIAL_EMAIL` e `ADMIN_INICIAL_SENHA` nas variáveis do ambiente e rode `php artisan db:seed --class=AdministradorInicialSeeder`.

**Testes:** `php artisan test`

> Para envio real de e-mails (convites e recuperação de senha), configure um provedor nas variáveis `MAIL_*` (ex.: Resend).

### Em produção (Laravel Cloud)

- Rode `php artisan migrate --force` a cada deploy.
- O disco do servidor é apagado a cada deploy: ligue um **bucket** ao ambiente (ele preenche as variáveis `AWS_*`) e defina `ECOA_DISCO_ARQUIVOS=s3`, senão vídeos e fotos se perdem.
- Ajuste o limite de upload do ambiente para comportar os vídeos (até 50 MB).
- **Lembrete semanal:** ligue o *Scheduler* do ambiente (roda `php artisan schedule:run` a cada minuto) e configure um provedor de e-mail real (`MAIL_MAILER` diferente de `log`). `ECOA_LEMBRETE_SEMANAL=false` desliga os lembretes. Para conferir sem enviar: `php artisan ecoa:lembrar-pratica --simular`.
- Nunca troque a `APP_KEY` (invalida 2FA e campos criptografados) nem o fuso da aplicação, que fica em UTC (quebra a cadeia de hash da auditoria).

---

## Documentação técnica

Toda a documentação detalhada de cada módulo de segurança está em [`docs/`](./docs):

- [Requisito 1 — Autenticação e Gestão de Credenciais](./docs/requisito-1-autenticacao-gestao-credenciais.md)
- [Requisito 2 — Recuperação de Senha](./docs/requisito-2-recuperacao-senha.md)
- [Requisito 3 — Criptografia e Comunicação Segura](./docs/requisito-3-criptografia-comunicacao-segura.md)
- [Requisito 4 — Conformidade com a LGPD](./docs/requisito-4-conformidade-com-a-lgpd.md)
- [Requisito 5 — Auditoria e Logs](./docs/requisito-5-auditoria-e-logs.md)
- [Controle de acesso e provisionamento de perfis](<./docs/Controle de acesso e provisionamento de perfis.md>)
- [Módulo clínico e perfis de acesso](./docs/modulo-clinico-e-perfis.md)
- [Relatórios da coordenação e analítico](./docs/relatorios-e-analitico.md)
- [Arquivos privados e achados do Bearer (DevSecOps)](./docs/arquivos-privados-e-devsecops.md)
- [Acompanhamento do caso e adesão à prática em casa](./docs/acompanhamento-e-adesao.md)
- [Usabilidade, acessibilidade e 2FA pelo celular](./docs/usabilidade-e-acessibilidade.md)
- [Notificações do fluxo de autenticação (mensagens genéricas, OWASP)](./docs/notificacoes-de-autenticacao.md)
- [Checklist do projeto](./docs/CHECKLIST.md)

---

## Equipe

- Daniel Pereira Biondi
- Lorena Cunha de Souza
- Rodrigo Diniz da Silva Ribeiro

---

## Licença

Este projeto é distribuído sob a licença MIT.
