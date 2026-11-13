# Acompanhamento do Caso e Adesão à Prática em Casa

Este documento reúne as funcionalidades do **Ecoa** voltadas ao objetivo central do sistema: **aumentar a adesão das famílias à prática em casa e apoiar o fonoaudiólogo** a perceber, a tempo, quando um caso está parado.

Cada funcionalidade é apresentada com a motivação, a regra implementada, as decisões de privacidade e segurança e os testes que a comprovam.

---

# Sumário

1. [Fundamentação: por que adesão e acompanhamento](#1-fundamentação-por-que-adesão-e-acompanhamento)
2. [Alerta de 14 dias sem registro](#2-alerta-de-14-dias-sem-registro)
3. [Metas com acompanhamento](#3-metas-com-acompanhamento)
4. [Lembrete semanal por e-mail para a família](#4-lembrete-semanal-por-e-mail-para-a-família)
5. [Relação com a LGPD (Art. 11 e Art. 14)](#5-relação-com-a-lgpd-art-11-e-art-14)
6. [Testes automatizados (evidências)](#6-testes-automatizados-evidências)
7. [Referências](#7-referências)

---

# 1. Fundamentação: por que adesão e acompanhamento

Na terapia dos transtornos dos sons da fala, a prática **entre as sessões**, feita em casa com a família, é parte do tratamento e não um complemento opcional. Revisões da literatura apontam que o envolvimento dos pais na intervenção está associado a melhores resultados e, ao mesmo tempo, que a prática em casa é difícil de sustentar no dia a dia da família (SUGDEN *et al.*, 2016). A Organização Mundial da Saúde trata a baixa adesão a tratamentos de longa duração como um problema de saúde pública e recomenda intervenções que combinem lembretes, acompanhamento e retorno ao paciente (WORLD HEALTH ORGANIZATION, 2003).

O Ecoa responde a isso com três mecanismos complementares:

| Mecanismo | Para quem | O que resolve |
|---|---|---|
| Alerta de 14 dias sem registro | Fonoaudiólogo e coordenação | O profissional percebe que o caso parou antes que o atraso se acumule |
| Metas com acompanhamento | Fonoaudiólogo e família | Dar visibilidade ao progresso, que é um fator de motivação para continuar |
| Lembrete semanal por e-mail | Família | Retomar a prática quando a semana passou sem registro em casa |

---

# 2. Alerta de 14 dias sem registro

## 2.1 O que o fonoaudiólogo vê

No **painel inicial** do fonoaudiólogo:

- logo abaixo da saudação, um aviso do tipo **"3 crianças estão há mais de 14 dias sem registro no diário. Ver quais"**;
- na seção **Precisam de atenção**, cada criança aparece com o número de dias (por exemplo, `30 dias`) e a data do último registro, **da mais atrasada para a mais recente**, com um atalho para registrar a sessão.

O painel da **coordenação** usa exatamente a mesma regra na seção *Sem acompanhamento recente*, com o fonoaudiólogo responsável de cada criança.

## 2.2 A regra

```text
referência  = o MAIS RECENTE entre (último registro no diário, criação do plano ativo)
dias        = dias de calendário entre a referência e hoje
alerta      = plano ativo  E  dias > 14
```

Implementada uma única vez em `App\Support\IndicadoresClinicos`:

- `diasSemRegistro(?Carbon $ultimoRegistro, Carbon $inicioDoPlanoAtivo): int`
- `semAcompanhamento(int $dias): bool`, verdadeiro a partir do 15º dia
- `criancasSemAcompanhamento(Collection $criancas)`, que filtra e ordena

## 2.3 Decisões e justificativas

**Contar a partir do plano quando ele é mais novo que o último registro.** Antes, uma criança com plano criado **ontem** já aparecia como "sem registro", e uma criança que recebeu um plano novo herdava o atraso do plano anterior. Isso gerava alertas falsos, e alerta falso em excesso faz o profissional deixar de prestar atenção em todos (*alert fatigue*). Com a referência no início do plano, o alerta só aparece quando o caso de fato ficou parado por mais de 14 dias.

**Por que 14 dias.** Corresponde a duas semanas, ou seja, pelo menos duas oportunidades de sessão semanal e de prática em casa sem nenhum registro. O valor é o mesmo da **cobertura de acompanhamento** dos relatórios da coordenação (`DIAS_ACOMPANHAMENTO`). Antes ele estava duplicado no `HomeController` e agora existe uma única constante, então mudar o prazo muda os dois painéis e os relatórios juntos.

**Dias de calendário.** A hora do registro não importa: um registro de ontem às 23h59 conta como "1 dia", não como "0".

**Plano pausado ou concluído não gera alerta de registro.** Se o plano não está ativo, não há expectativa de registro. A criança continua aparecendo como "Sem plano terapêutico ativo", como antes.

**Só as crianças do próprio fonoaudiólogo.** O alerta é calculado sobre `Crianca::visiveisPara($usuario)`, a mesma regra única de visibilidade do sistema (ver [modulo-clinico-e-perfis.md](modulo-clinico-e-perfis.md)). O fonoaudiólogo não fica sabendo do atraso no caso de um colega com quem não colabora.

**Sem dado clínico no alerta.** O cálculo usa só datas (último registro e criação do plano). Nenhum campo criptografado é lido.

**Acessibilidade.** O aviso tem `role="status"` (leitores de tela o anunciam), texto escuro sobre âmbar claro com contraste de 9,26:1 (WCAG 2.1 AA exige 4,5:1) e não depende só de cor: a mensagem diz o número de crianças por extenso.

---

# 3. Metas com acompanhamento

## 3.1 O que muda para cada perfil

| Perfil | O que vê / faz |
|---|---|
| Fonoaudiólogo responsável pelo caso | Escreve as metas no plano como antes, **uma por linha**. Na ficha da criança (aba Plano) e na página do plano, marca cada meta como **atingida** (com a data) ou a devolve para **em andamento** |
| Fonoaudiólogo colaborador e coordenação | Veem o andamento ("2 de 3 metas atingidas", com a data de cada uma), sem os botões |
| Responsável legal | No painel do celular, vê **"Metas do tratamento: 1 de 3 atingidas"**, que se abre na lista de metas, e o mesmo andamento na ficha da criança |

## 3.2 Modelagem

Tabela nova `metas_plano`: `plano_id`, `descricao` (**criptografada**, AES-256), `ordem` e `atingida_em` (nula enquanto a meta está em andamento).

O texto das metas continua no plano (`plano_terapeuticos.metas`). As metas acompanhadas são **derivadas** dele por `PlanoTerapeutico::sincronizarMetas()`, chamado ao criar e ao editar o plano:

- linha que já era meta mantém o andamento (só a ordem é ajustada; a comparação ignora maiúsculas e minúsculas);
- linha nova entra como "em andamento";
- meta que saiu do texto deixa de ser acompanhada;
- marcadores de lista (hífen, marcador "•", "1." ou "2)") e linhas vazias são descartados; o limite é de 30 metas por plano.

**Por que derivar do texto em vez de criar uma tela nova de cadastro de metas:** o fonoaudiólogo continua trabalhando do mesmo jeito, sem passo extra, e o histórico do plano (texto) continua sendo a fonte. Uma tela separada criaria duas fontes de verdade para a mesma informação clínica. A consequência, explicada na própria tela, é que **alterar o texto de uma meta a trata como meta nova**.

**Comparação no PHP, não no SQL:** como a descrição é criptografada, o banco não consegue comparar textos. A comparação é feita depois de decifrar, o que é viável porque um plano tem poucas metas.

## 3.3 Migração dos planos existentes

A migration `2026_11_14_000001_create_metas_plano_table` **cria** a tabela e a **preenche** a partir do texto de cada plano já existente, com todas as metas "em andamento". Ela **não altera nem apaga** nenhum dado existente: o texto do plano fica intacto, o que é verificado em teste comparando o valor cifrado antes e depois.

Se o texto de algum plano não puder ser decifrado (por exemplo, por ter sido gravado com outra `APP_KEY`), o plano fica sem metas acompanhadas e a tela mostra o texto original, como antes. A migration não interrompe o deploy por causa de um registro.

A migration é **autocontida**: não usa o model, para continuar funcionando mesmo que o model mude no futuro.

## 3.4 Decisões de segurança e privacidade

**Só o responsável pelo caso marca metas** (`PlanoTerapeuticoPolicy::acompanharMetas`, igual a quem edita o plano). Declarar uma meta atingida é uma decisão clínica, e a responsabilização pelo plano é de um profissional (LGPD Art. 6º, X). Colaborador, coordenação e família veem o andamento, mas não o alteram.

**A meta precisa pertencer ao plano da URL.** O controller confere `meta.plano_id === plano.id` antes de autorizar. Sem isso, um fonoaudiólogo poderia passar na URL o próprio plano (que ele pode editar) e o id de uma meta de **outra** criança, alterando um plano ao qual não tem acesso (IDOR, OWASP Top 10 A01). O teste `test_meta_de_outro_plano_na_url_da_404` cobre esse caso.

**Criptografia em repouso.** A descrição da meta é dado de saúde, com o mesmo tratamento do texto de origem (Requisito 3).

**Trilha de auditoria.** Cada marcação gera o evento `meta_atualizada` com o id do plano (uma chave só em `detalhes`, para não quebrar a cadeia de hash no MySQL).

**A família vê, mas sem jargão.** No painel, o título é "Metas do tratamento". Ver o próprio progresso é um fator conhecido de motivação para manter a prática (SUGDEN *et al.*, 2016; WORLD HEALTH ORGANIZATION, 2003), e a família já tinha acesso ao texto das metas na ficha. Não há exposição nova de dado, só uma apresentação mais clara.

**Acessibilidade.** O progresso usa o elemento nativo `<progress>` com `aria-label` ("Metas atingidas: 1 de 3"). Cada botão diz no nome acessível qual meta altera ("Marcar como atingida: Produzir /r/ em frases"), e a situação é escrita por extenso ("Atingida em 13/11/2026" / "Em andamento"), não indicada só pelo ícone ou pela cor.

---

# 4. Lembrete semanal por e-mail para a família

## 4.1 O que a família recebe

Toda **segunda-feira às 9h** (horário de Brasília), a família que passou a **semana anterior inteira** (segunda a domingo) sem registrar prática em casa recebe um e-mail como este:

> **Assunto:** Lembrete da semana: exercícios de fala em casa
>
> Olá, Carla!
>
> Na semana de 09/11 a 15/11, não encontramos registro de prática em casa para Ana e Lucas.
>
> Alguns minutos por dia, de preferência brincando, fazem diferença no tratamento. Os exercícios, com os vídeos de demonstração, estão no seu painel.
>
> **[Ver os exercícios]**
>
> Se vocês praticaram e só não registraram, dá para registrar a prática com a data do dia em que foi feita.
>
> Não quer receber este lembrete? Desligue em "Meu perfil".

O tom é de **incentivo**, não de cobrança, e o e-mail lembra que é possível registrar uma prática feita mas esquecida, o que também melhora a qualidade do dado do diário.

## 4.2 Quem recebe

Todas as condições abaixo precisam ser verdadeiras (`App\Support\LembretePratica::destinatarios`):

| Condição | Por quê |
|---|---|
| Conta de responsável legal **ativa** (não desativada) | Conta desativada não deve receber comunicação |
| **Consentimento LGPD vigente** | Sem consentimento, o sistema não trata os dados da família para nenhuma finalidade (mesma regra do middleware `consent_active`) |
| Lembrete **ligado** em "Meu perfil" (padrão: ligado) | A família decide se quer o e-mail |
| Ainda não recebeu o lembrete **desta** semana | Rodar o comando duas vezes não manda dois e-mails |
| Criança com plano **ativo**, criado **antes** da semana avaliada | A família teve a semana inteira para praticar |
| Plano com **exercício atribuído** | Sem exercício, não há o que praticar |
| **Nenhum** registro "em casa" na semana | Sessão com o fonoaudiólogo não conta como prática em casa |

Uma família com várias crianças recebe **um único** e-mail, citando as crianças que ficaram sem prática.

## 4.3 Componentes

| Componente | Papel |
|---|---|
| `app/Console/Commands/LembrarPraticaEmCasa.php` | Comando `php artisan ecoa:lembrar-pratica` (`--simular` só conta, sem enviar) |
| `routes/console.php` | Agendamento: `weeklyOn(1, '9:00')` no fuso `America/Sao_Paulo`, `withoutOverlapping()` |
| `app/Support/LembretePratica.php` | Regra de quem recebe, envio e registro |
| `app/Notifications/LembretePraticaNotification.php` | Texto do e-mail (tema visual do Ecoa) |
| Tabela `lembretes_enviados` | Um registro por responsável e semana (só o fato do envio, sem conteúdo) |
| Coluna `responsavel_legals.lembrete_semanal` | Preferência da família (padrão: ligado) |
| `config/ecoa.php` → `ECOA_LEMBRETE_SEMANAL` | Interruptor geral (`false` desliga sem deploy) |

## 4.4 Decisões de segurança e privacidade

**Minimização no conteúdo do e-mail** (LGPD Art. 6º, III e Art. 14). E-mail é um canal fora do controle do sistema: pode ser lido por outra pessoa da casa, encaminhado ou ir para outra caixa. Por isso ele leva **só o primeiro nome** da criança e **nada clínico** (nem dificuldade, nem fonemas, nem metas, nem nome dos exercícios). Tudo isso fica atrás do login, com 2FA e controle de acesso. O teste verifica que sobrenome, dificuldade, metas, fonemas e nome do exercício **não** aparecem no texto.

**Link para o painel, não para o conteúdo.** O botão leva a `/home`, que exige login. O e-mail não traz nenhum *token* de acesso direto, de modo que um e-mail encaminhado não dá acesso a nada (OWASP ASVS V3: sessão só após autenticação).

**Direito de não receber** (LGPD Art. 18 e princípio da transparência, Art. 6º, VI). A família desliga o lembrete em "Meu perfil", e o próprio e-mail explica como fazer isso. O padrão é ligado porque o lembrete faz parte da finalidade já consentida (acompanhar a terapia da criança) e não é comunicação de marketing.

**Respeito à revogação do consentimento.** Quem revogou o consentimento deixa de receber na mesma hora, sem nenhuma ação extra (teste `test_quem_nao_deve_receber_nao_recebe`).

**Idempotência.** O registro em `lembretes_enviados` tem chave única (responsável, semana). Se o agendador rodar de novo, por *retry* ou por um deploy no meio da manhã, a família não recebe o mesmo lembrete duas vezes.

**Falha isolada.** Se o envio para uma família falhar, o erro vai para o log, as outras famílias continuam recebendo e aquela família **não** é marcada como avisada (receberá numa nova execução na mesma semana).

**Rastreabilidade sem dado pessoal no log.** Cada execução gera **um** evento `lembretes_pratica_enviados` na trilha de auditoria com o total enviado. A saída do comando, que fica nos logs do agendador, mostra só números: nenhum nome ou e-mail vai para o log.

**Fuso horário.** A semana avaliada é calculada no horário de Brasília (`ecoa.fuso_exibicao`), porque as datas do diário são digitadas pela família no horário local. A aplicação e o banco continuam em UTC, regra que não pode mudar por causa da cadeia de hash da auditoria. Uma segunda-feira à 1h UTC ainda é domingo à noite em Brasília, e o teste cobre esse caso.

## 4.5 O que precisa ser ligado na hospedagem

O código e o agendamento estão prontos, mas o envio só acontece com **duas configurações no painel da hospedagem** (Laravel Cloud), que dependem de quem administra o ambiente:

1. **Agendador (Scheduler):** ligar o *scheduler* do ambiente, que executa `php artisan schedule:run` a cada minuto. Sem ele, o comando nunca roda sozinho. Localmente: `php artisan schedule:work`.
2. **E-mail de verdade:** `MAIL_MAILER` diferente de `log` (por exemplo, o Resend, cuja biblioteca já está no projeto), com o remetente (`MAIL_FROM_ADDRESS`) de um domínio verificado. Com `MAIL_MAILER=log`, o comando "envia" para o arquivo de log, útil para testar.

Opcional: `ECOA_LEMBRETE_SEMANAL=false` desliga todos os lembretes sem precisar de deploy.

Para conferir antes de ligar: `php artisan ecoa:lembrar-pratica --simular` mostra quantas famílias receberiam, sem enviar nada.

---

# 5. Relação com a LGPD (Art. 11 e Art. 14)

| Dispositivo | Como as funcionalidades atendem |
|---|---|
| **Art. 6º, I** (finalidade) | O alerta usa dados do diário para a finalidade para a qual foram coletados: acompanhar a terapia da criança |
| **Art. 6º, III** (necessidade) | O alerta usa só datas; nenhum texto clínico é lido. As metas não criam dado novo: estruturam o texto que já existia |
| **Art. 6º, VII** (segurança) e **Art. 46** | Metas criptografadas em repouso; conferência de que a meta pertence ao plano (anti-IDOR) |
| **Art. 6º, X** (responsabilização) | Só o fonoaudiólogo responsável marca metas; cada marcação vai para a auditoria encadeada |
| **Art. 11, II, "f"** (tutela da saúde) | O alerta é visto só pelos profissionais de saúde vinculados ao caso e pela coordenação clínica |
| **Art. 14, *caput*** (melhor interesse da criança) | O alerta existe para que a terapia da criança não fique parada sem que ninguém perceba; as metas mostram à família o avanço da criança |
| **Art. 14, §6º** (linguagem acessível) | No painel da família: "Metas do tratamento: 1 de 3 atingidas"; lembrete por e-mail em linguagem simples e tom de incentivo |
| **Art. 6º, VI** (transparência) e **Art. 18** (direitos do titular) | O lembrete explica como desligá-lo; a opção fica em "Meu perfil" |
| **Art. 8º, §5º** (revogação do consentimento) | Quem revoga o consentimento deixa de receber o lembrete imediatamente |
| **Art. 14** + **Art. 6º, III** no canal de e-mail | O e-mail leva só o primeiro nome da criança e nenhum dado de saúde |

---

# 6. Testes automatizados (evidências)

| Regra | Teste |
|---|---|
| Referência é o mais recente entre registro e plano; hora não importa | `AlertaSemRegistroTest::test_conta_os_dias_do_registro_ou_do_inicio_do_plano_o_que_for_mais_recente` |
| Alerta a partir do 15º dia | `AlertaSemRegistroTest::test_alerta_so_depois_de_mais_de_14_dias` |
| Aviso e lista ordenada; plano novo e plano pausado não alertam | `AlertaSemRegistroTest::test_painel_do_fonoaudiologo_avisa_as_criancas_atrasadas_da_mais_antiga_para_a_mais_recente` |
| Sem atraso, sem aviso | `AlertaSemRegistroTest::test_sem_criancas_atrasadas_nao_ha_aviso` |
| Só as crianças do próprio fonoaudiólogo | `AlertaSemRegistroTest::test_alerta_mostra_so_as_criancas_do_proprio_fonoaudiologo` |
| Coordenação usa a mesma regra | `AlertaSemRegistroTest::test_coordenacao_usa_a_mesma_regra` |
| Uma meta por linha, sem marcadores | `MetasPlanoTest::test_separa_uma_meta_por_linha_sem_marcadores_nem_linhas_vazias` |
| Metas criadas com o plano, criptografadas | `MetasPlanoTest::test_criar_o_plano_cria_as_metas_em_andamento_e_criptografadas` |
| Marcar e desfazer, com auditoria | `MetasPlanoTest::test_responsavel_pelo_caso_marca_e_desfaz_meta_com_auditoria` |
| Editar o plano mantém o andamento | `MetasPlanoTest::test_editar_o_plano_mantem_o_andamento_das_metas_que_continuam` |
| Colaborador, coordenação e família não marcam | `MetasPlanoTest::test_so_o_responsavel_pelo_caso_marca_metas` |
| Meta de outro plano na URL (anti-IDOR) | `MetasPlanoTest::test_meta_de_outro_plano_na_url_da_404` |
| Família vê o progresso no painel | `MetasPlanoTest::test_familia_ve_o_progresso_das_metas_no_painel` |
| Migration preenche sem alterar o plano | `MetasPlanoTest::test_migracao_cria_as_metas_dos_planos_que_ja_existiam_sem_alterar_o_plano` |
| Semana avaliada no horário de Brasília | `LembretePraticaTest::test_a_semana_avaliada_e_a_anterior_inteira_no_horario_de_brasilia` |
| Família sem prática recebe; envio registrado e auditado | `LembretePraticaTest::test_familia_sem_pratica_na_semana_recebe_e_fica_registrado` |
| Sete situações em que a família **não** recebe (e dois casos-limite em que recebe: só sessão na semana e prática fora da semana) | `LembretePraticaTest::test_quem_nao_deve_receber_nao_recebe` |
| Um e-mail por família, só primeiro nome, nada clínico | `LembretePraticaTest::test_um_email_por_familia_so_com_primeiro_nome_e_nada_clinico` |
| Não envia duas vezes na mesma semana | `LembretePraticaTest::test_nao_envia_duas_vezes_na_mesma_semana` |
| `--simular` não envia nem registra | `LembretePraticaTest::test_simular_so_conta_sem_enviar_nem_registrar` |
| Interruptor geral | `LembretePraticaTest::test_interruptor_geral_desliga_o_envio` |
| Agendado para segunda às 9h de Brasília | `LembretePraticaTest::test_esta_agendado_para_segunda_as_9h_de_brasilia` |
| Família liga e desliga em "Meu perfil" | `LembretePraticaTest::test_familia_liga_e_desliga_o_lembrete_em_meu_perfil` |

---

# 7. Referências

BRASIL. **Lei nº 13.709, de 14 de agosto de 2018**. Lei Geral de Proteção de Dados Pessoais (LGPD). Brasília, DF: Presidência da República, 2018.

SUGDEN, E.; BAKER, E.; MUNRO, N.; WILLIAMS, A. L. Involvement of parents in intervention for childhood speech sound disorders: a review of the evidence. **International Journal of Language & Communication Disorders**, v. 51, n. 6, p. 597-625, 2016.

W3C. **Web Content Accessibility Guidelines (WCAG) 2.1**. W3C Recommendation, 2018. Critérios 1.4.1 (*Use of Color*), 1.4.3 (*Contrast — Minimum*) e 4.1.3 (*Status Messages*).

OWASP FOUNDATION. **OWASP Top 10:2021** — A01 Broken Access Control. 2021.

OWASP FOUNDATION. **Application Security Verification Standard (ASVS) 4.0.3** — V3 Session Management. 2021.

WORLD HEALTH ORGANIZATION. **Adherence to long-term therapies**: evidence for action. Geneva: WHO, 2003.
