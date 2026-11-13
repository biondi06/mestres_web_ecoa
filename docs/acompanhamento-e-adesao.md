# Acompanhamento do Caso e Adesão à Prática em Casa

Este documento reúne as funcionalidades do **Ecoa** voltadas ao objetivo central do sistema: **aumentar a adesão das famílias à prática em casa e apoiar o fonoaudiólogo** a perceber, a tempo, quando um caso está parado.

Cada funcionalidade é apresentada com a motivação, a regra implementada, as decisões de privacidade e segurança e os testes que a comprovam.

---

# Sumário

1. [Fundamentação: por que adesão e acompanhamento](#1-fundamentação-por-que-adesão-e-acompanhamento)
2. [Alerta de 14 dias sem registro](#2-alerta-de-14-dias-sem-registro)
3. [Relação com a LGPD (Art. 11 e Art. 14)](#3-relação-com-a-lgpd-art-11-e-art-14)
4. [Testes automatizados (evidências)](#4-testes-automatizados-evidências)
5. [Referências](#5-referências)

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

# 3. Relação com a LGPD (Art. 11 e Art. 14)

| Dispositivo | Como as funcionalidades atendem |
|---|---|
| **Art. 6º, I** (finalidade) | O alerta usa dados do diário para a finalidade para a qual foram coletados: acompanhar a terapia da criança |
| **Art. 6º, III** (necessidade) | O alerta usa só datas; nenhum texto clínico é lido |
| **Art. 11, II, "f"** (tutela da saúde) | O alerta é visto só pelos profissionais de saúde vinculados ao caso e pela coordenação clínica |
| **Art. 14, *caput*** (melhor interesse da criança) | O alerta existe para que a terapia da criança não fique parada sem que ninguém perceba |

---

# 4. Testes automatizados (evidências)

| Regra | Teste |
|---|---|
| Referência é o mais recente entre registro e plano; hora não importa | `AlertaSemRegistroTest::test_conta_os_dias_do_registro_ou_do_inicio_do_plano_o_que_for_mais_recente` |
| Alerta a partir do 15º dia | `AlertaSemRegistroTest::test_alerta_so_depois_de_mais_de_14_dias` |
| Aviso e lista ordenada; plano novo e plano pausado não alertam | `AlertaSemRegistroTest::test_painel_do_fonoaudiologo_avisa_as_criancas_atrasadas_da_mais_antiga_para_a_mais_recente` |
| Sem atraso, sem aviso | `AlertaSemRegistroTest::test_sem_criancas_atrasadas_nao_ha_aviso` |
| Só as crianças do próprio fonoaudiólogo | `AlertaSemRegistroTest::test_alerta_mostra_so_as_criancas_do_proprio_fonoaudiologo` |
| Coordenação usa a mesma regra | `AlertaSemRegistroTest::test_coordenacao_usa_a_mesma_regra` |

---

# 5. Referências

BRASIL. **Lei nº 13.709, de 14 de agosto de 2018**. Lei Geral de Proteção de Dados Pessoais (LGPD). Brasília, DF: Presidência da República, 2018.

SUGDEN, E.; BAKER, E.; MUNRO, N.; WILLIAMS, A. L. Involvement of parents in intervention for childhood speech sound disorders: a review of the evidence. **International Journal of Language & Communication Disorders**, v. 51, n. 6, p. 597-625, 2016.

W3C. **Web Content Accessibility Guidelines (WCAG) 2.1**. W3C Recommendation, 2018. Critérios 1.4.1 (*Use of Color*), 1.4.3 (*Contrast — Minimum*) e 4.1.3 (*Status Messages*).

WORLD HEALTH ORGANIZATION. **Adherence to long-term therapies**: evidence for action. Geneva: WHO, 2003.
