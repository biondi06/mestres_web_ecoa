# Resumo da noite — 13 para 14/11/2026

Trabalho feito de forma autônoma, com commits pequenos e push para o `main` depois de verificação local. Todos os 144 testes passam (eram 119).

---

## 1. O que decidi fazer e por quê

A prioridade seguiu três critérios: o objetivo do sistema (adesão da família à prática em casa e apoio ao fonoaudiólogo), o peso no relatório acadêmico e o risco para os dados de saúde infantil.

| Ordem | O que | Por quê |
|---|---|---|
| 1 | **Documentar a v1** (módulo clínico e perfis, relatórios, arquivos privados e Bearer) | O código estava bem à frente dos docs. O item 6 dos Requisitos (ativos, ameaças, risco × contramedida, testes, referências ABNT) pede exatamente isso, então cada documento novo tem essas seções e a relação com LGPD Art. 11 e 14, OWASP, NIST e ISO |
| 2 | **Alerta de 14 dias** no painel do fono | Já existia uma versão, mas sem teste e com dois problemas: um plano criado ontem já aparecia como alerta e o "14" estava duplicado em dois lugares. Unifiquei a regra para fono e coordenação |
| 3 | **Metas com acompanhamento** | Dá visibilidade de progresso, que motiva a família e organiza o trabalho do fono |
| 4 | **Lembrete semanal por e-mail** | É a funcionalidade mais ligada diretamente à adesão da família |
| 5 | **Exportação LGPD do responsável com os dados da criança** | A família ganhou dados novos (metas, lembretes) e o Art. 18 pede acesso e portabilidade. Hoje a exportação só tinha conta e consentimentos |

### Decisões de regra de negócio que você deve conferir

Tomei estas decisões sozinho. Todas estão documentadas e são fáceis de mudar se você não concordar:

1. **Alerta de 14 dias:** a contagem começa no último registro **ou** na criação do plano ativo, o que for mais recente. Um plano novo só alerta depois de 14 dias sem registro, e plano pausado ou concluído não alerta. "Mais de 14 dias" significa que o alerta aparece no 15º dia.
2. **Metas:** o fono continua escrevendo as metas no mesmo campo, **uma por linha**, e cada linha vira uma meta. Ao editar, a meta que continua igual mantém o andamento, e **alterar o texto de uma meta a trata como meta nova**. Só o **fono responsável** pelo caso marca uma meta como atingida; colaborador, coordenação e família só veem.
3. **Lembrete:** segunda às 9h (Brasília), avaliando a semana anterior inteira (segunda a domingo). O lembrete vem **ligado por padrão**, e a família desliga em "Meu perfil". Não recebe lembrete:
   - quem tem plano criado no meio da semana avaliada;
   - quem tem plano sem exercício atribuído;
   - quem revogou o consentimento;
   - quem teve a conta desativada.

   Sessão com o fono não conta como prática em casa.
4. **E-mail do lembrete:** leva só o **primeiro nome** da criança e nenhum dado clínico.

---

## 2. Commits (todos já no `main`)

| Commit | Descrição |
|---|---|
| `3334b7e` | docs: módulo clínico e perfis de acesso (LGPD art. 11 e 14, OWASP, NIST) |
| `d37365d` | docs: relatórios e analítico (minimização, exportação auditada, injeção de fórmula em CSV, cores para daltonismo) |
| `3fe6353` | docs: arquivos privados (local ou S3) e triagem dos achados do Bearer |
| `af8b360` | docs: CHECKLIST atualizado (blocos C1 a C3, links corrigidos, situação de todos os requisitos) |
| `282172b` | feat(painel): alerta de criança há mais de 14 dias sem registro |
| `2da6ec2` | feat(plano): metas com acompanhamento |
| `2214ca2` | feat(familia): lembrete semanal por e-mail |
| `8b259ef` | feat(lgpd): exportação do responsável inclui os dados da criança |
| `85b43a6` | docs: README e CHECKLIST com as funcionalidades novas |
| `a201a2c` | chore(seed): dados de demonstração com metas acompanhadas |

Mais este arquivo (`docs/RESUMO_NOITE.md`), no último commit.

### Documentos novos ou alterados em `docs/`

- `modulo-clinico-e-perfis.md` (novo)
- `relatorios-e-analitico.md` (novo). Os números da paleta foram calculados: contraste de 4,27:1 e 4,58:1, e ΔE de 45,9 a 76,4 nas simulações de daltonismo.
- `arquivos-privados-e-devsecops.md` (novo). Trata o achado corrigido e o falso positivo como exemplo de triagem DevSecOps.
- `acompanhamento-e-adesao.md` (novo). Tem uma seção para cada funcionalidade nova: alerta, metas e lembrete.
- `requisito-4-conformidade-com-a-lgpd.md`. Corrigido: dizia que a exportação era `.json`, mas é `.txt`. Ganhou a parte da exportação do responsável.
- `CHECKLIST.md`. Os blocos novos se chamam **C1–C4** para não confundir com o "6. Documentação Técnico-Científica" do PDF de requisitos.

### Pequenas melhorias e correções incluídas

- O `14` duplicado em `HomeController` e `IndicadoresClinicos` virou uma constante só. O painel da coordenação passou a usar a mesma regra do fono e mostra os dias.
- **Bug encontrado pelos testes antes de ir para produção:** a checagem de "lembrete já enviado nesta semana" comparava a data como texto. Isso falharia no SQLite e poderia mandar o lembrete em dobro. Corrigido com `whereDate`.
- Os dados de demonstração agora criam metas acompanhadas, com uma já atingida.
- O README ganhou as funcionalidades novas e as instruções do agendador.
- Nenhuma lógica de permissão existente foi alterada. Só adicionei uma regra nova, `acompanharMetas`, igual à de quem edita o plano.

---

## 3. O que ficou pendente e por quê

| Pendência | Por quê |
|---|---|
| **Não vi o resultado do pipeline no GitHub** | Aqui não tem `gh`, o repositório é privado e não usei a sua credencial do git para ler a API. Antes de cada push rodei localmente o equivalente: os testes, o **Semgrep com as mesmas regras do pipeline** (`p/security-audit`, `p/php`, `p/owasp-top-ten`, severidade ERROR) e uma busca de segredos no diff. Os três passaram em todos os pushes. TruffleHog, Trivy, ZAP e Bearer não rodam localmente aqui. Não mudei nenhuma dependência (`composer.lock` e `package-lock.json` intactos), então o Trivy não deve mudar |
| **Não rodei as migrations no seu banco local** | A leitura do `.env` está bloqueada para mim, então não consegui confirmar se ele aponta para um banco local ou para produção. Preferi não arriscar. As duas migrations novas foram testadas na suíte (SQLite) |
| **Prints de evidência** | O requisito 5 cita `auditoria_*.png`, que não existem em `docs/evidencias/`, e o requisito 4 cita `lgpd_exportacao.png`, que também não existe. As funcionalidades novas também não têm prints. Prints só podem ser tirados com o sistema rodando |
| **Railway × Laravel Cloud** | O `requisito-3` cita o Railway como hospedagem, mas o README diz Laravel Cloud. Não mexi no requisito 3 porque os prints de HTTPS podem ter sido feitos no Railway. No CHECKLIST deixei "hospedagem (PaaS)". Você decide como descrever |
| **Conferir uma referência** | Em `acompanhamento-e-adesao.md` citei SUGDEN *et al.* (2016), *Int. J. Lang. Commun. Disord.*, v. 51, n. 6, p. 597-625. Vale conferir volume e páginas antes de entregar |
| **Commit antigo com coautoria** | O commit `2338cde`, anterior a esta noite, tem a linha `Co-Authored-By: Claude`. Não reescrevi o histórico, porque isso exigiria push forçado. Os commits desta noite saíram sem essa linha |

---

## 4. O que você precisa configurar ou testar quando acordar

### Verificar

1. **GitHub → Actions:** confira se os dois pipelines passaram nos commits de `3334b7e` a `a201a2c`. Se algum falhar, me mande o log.
2. **Banco local:** rode `php artisan migrate`. São duas migrations novas, ambas só **adicionam** coisas:
   - `metas_plano`: cria a tabela e a preenche a partir do texto das metas dos planos existentes, sem alterar os planos;
   - `lembrete_semanal_da_familia`: adiciona uma coluna com padrão "ligado" e a tabela `lembretes_enviados`.
3. **Produção:** confirme que o deploy roda `php artisan migrate --force`, como o README orienta. Sem isso, as telas de plano quebram, porque elas leem a tabela `metas_plano`.

### Configurar no painel da Laravel Cloud (para o lembrete funcionar)

4. **Ligar o Scheduler** do ambiente. Ele roda `php artisan schedule:run` a cada minuto.
5. **E-mail real:** `MAIL_MAILER` diferente de `log` (o Resend já está no projeto), com `MAIL_FROM_ADDRESS` de um domínio verificado. Isso também faz os convites e a recuperação de senha saírem de verdade.
6. Opcional: `ECOA_LEMBRETE_SEMANAL=false` desliga os lembretes sem deploy.
7. Antes de ligar, rode `php artisan ecoa:lembrar-pratica --simular` para ver quantas famílias receberiam, sem enviar nada.

### Testar na mão (e aproveitar para tirar os prints)

8. **Fono:** no painel, confira o aviso "N crianças estão há mais de 14 dias sem registro" e a lista com os dias. Nos dados de demonstração, isso depende das datas dos registros.
9. **Fono responsável:** na ficha → aba Plano, marque uma meta como atingida e depois desfaça. Edite o plano mudando a ordem das linhas e confirme que o andamento se mantém.
10. **Família:** confira "Metas do tratamento: X de Y atingidas" no painel. Em "Meu perfil", desligue e ligue o lembrete. Em "Meus dados", exporte e confira os dados da criança no `.txt`.
11. **Lembrete:** com `MAIL_MAILER=log` local, rode `php artisan ecoa:lembrar-pratica` e veja o e-mail em `storage/logs/laravel.log`.
12. **Coordenação:** confira a seção "Sem acompanhamento recente" do painel com os dias.
