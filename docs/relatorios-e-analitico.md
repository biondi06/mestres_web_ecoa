# Relatórios da Coordenação e Analítico (drill-down)

Este documento apresenta os **relatórios clínicos** do projeto **Ecoa**: o painel e a tela de relatórios da coordenação, o analítico por clique (*drill-down*) e a exportação em CSV. O foco está nas decisões de privacidade e segurança: minimização, exportação auditada, proteção contra injeção de fórmula e cores acessíveis a pessoas com daltonismo.

---

# Sumário

1. [Finalidade dos relatórios](#1-finalidade-dos-relatórios)
2. [O que os relatórios mostram](#2-o-que-os-relatórios-mostram)
3. [Minimização: só contagens, nunca texto clínico](#3-minimização-só-contagens-nunca-texto-clínico)
4. [Analítico por clique (drill-down)](#4-analítico-por-clique-drill-down)
5. [Exportação em CSV auditada](#5-exportação-em-csv-auditada)
6. [Injeção de fórmula em CSV](#6-injeção-de-fórmula-em-csv)
7. [Cores e acessibilidade (daltonismo)](#7-cores-e-acessibilidade-daltonismo)
8. [Relação com a LGPD (Art. 11 e Art. 14)](#8-relação-com-a-lgpd-art-11-e-art-14)
9. [Ativos, ameaças e contramedidas](#9-ativos-ameaças-e-contramedidas)
10. [Testes automatizados (evidências)](#10-testes-automatizados-evidências)
11. [Checklist](#11-checklist)
12. [Referências](#12-referências)

---

# 1. Finalidade dos relatórios

O objetivo do Ecoa é **aumentar a adesão das famílias à prática em casa** e apoiar o trabalho do fonoaudiólogo. A coordenação clínica precisa responder a perguntas de **gestão do cuidado**:

- As crianças com plano ativo estão sendo acompanhadas? Quantas estão sem registro recente?
- As famílias estão praticando em casa? Em que dias da semana?
- Como está a carga de casos de cada fonoaudiólogo?
- Quais exercícios as crianças conseguem fazer corretamente com mais frequência?

Nenhuma dessas perguntas exige ler **o conteúdo** clínico de um plano ou de uma observação. Essa constatação é a base de toda a modelagem dos relatórios.

---

# 2. O que os relatórios mostram

| Tela | Rota | Perfil | Conteúdo |
|---|---|---|---|
| Painel da coordenação | `/home` | Coordenador Clínico | Totais de 30 dias, gráfico das últimas 8 semanas, carga por fonoaudiólogo, crianças sem acompanhamento recente |
| Relatórios | `/relatorios` | Coordenador Clínico | Filtros de período (30, 90 ou 180 dias) e de fonoaudiólogo, evolução por criança, gráfico de 12 semanas |
| Analítico | `/relatorios/analitico` | Coordenador Clínico | Detalhe de um recorte (semana, criança, fonoaudiólogo ou origem) |
| Exportação | `/relatorios/analitico/exportar` | Coordenador Clínico | CSV com os registros do recorte |

As quatro rotas ficam atrás do middleware de perfil (só Coordenador Clínico) **e** do Gate `ver-relatorios`, chamado no início de cada ação do `RelatorioController`. Os relatórios são **somente leitura**: não há nenhuma ação de escrita a partir deles.

Indicadores calculados (`App\Support\IndicadoresClinicos`):

- **Cobertura:** das crianças com plano ativo, a porcentagem que teve algum registro no diário nos últimos 14 dias.
- **Sessões × práticas em casa** por período (origem do registro).
- **Exercícios feitos e % feitos corretamente**, por criança e por exercício.
- **Carga por fonoaudiólogo:** crianças vinculadas, casos em que é responsável, planos ativos e sessões registradas.

---

# 3. Minimização: só contagens, nunca texto clínico

**Decisão:** nenhum indicador, analítico ou exportação lê os campos clínicos criptografados (`tipo_dificuldade`, `fonemas_alvo` e `metas` do plano, `observacoes` do diário). As consultas selecionam apenas colunas de **data, origem, ids e contagens**, e o nome da criança e do profissional para identificar a linha.

```php
// RelatorioAnalitico::lista() — colunas escolhidas explicitamente
->get(['id', 'crianca_id', 'relator_id', 'data_registro', 'origem']);
```

**Justificativa:**

- **Necessidade** (LGPD Art. 6º, III): a gestão do cuidado se faz com volumes e datas. O texto clínico fica restrito à ficha da criança, onde a coordenação também pode lê-lo quando precisar, com a mesma Policy de leitura.
- **Redução da superfície de exposição:** um relatório é a tela mais propensa a ser projetada em reunião, impressa ou exportada. Mantê-la sem dado de saúde descritivo reduz o dano de um vazamento por essas vias (*privacy by design*, LGPD Art. 46, §2º).
- **Efeito colateral positivo:** como os relatórios não decifram texto, eles também não dependem da chave de criptografia para cada linha e consultam o banco de forma agregada (`count`, `sum`, `group by`), o que é mais eficiente.

---

# 4. Analítico por clique (drill-down)

Ao clicar numa barra do gráfico, num indicador ou numa linha de tabela, a coordenação vê o **recorte** daquele ponto: quais crianças, quais profissionais, quais exercícios, em que dias da semana e a lista de registros.

| Tipo de recorte | Chave | Exemplo |
|---|---|---|
| `semana` | qualquer dia da semana (`Y-m-d`) | Semana de 03/11 a 09/11 |
| `crianca` | id da criança | Atividade de uma criança no período |
| `fonoaudiologo` | id do fonoaudiólogo | Crianças vinculadas a ele |
| `origem` | `sessao` ou `casa` | Só práticas em casa |

**Validação estrita da entrada** (OWASP ASVS V5.1): o tipo precisa estar na lista `RelatorioAnalitico::TIPOS`, a chave numérica é conferida com `ctype_digit`, a data com formato fixo e a origem com lista fechada. O período só aceita 30, 90 ou 180 dias, e qualquer outro valor vira 30. Recorte inexistente responde **404** em vez de mostrar um analítico vazio, que poderia ser lido erroneamente como "nenhuma atividade".

O mesmo endereço atende ao painel lateral (requisição AJAX, só o conteúdo) e à abertura direta (página inteira). Isso mantém o analítico funcionando sem JavaScript e permite compartilhar o link **dentro** do sistema, onde a autorização é conferida de novo.

---

# 5. Exportação em CSV auditada

**Decisão:** o recorte pode ser exportado em CSV (separador `;`, com BOM UTF-8 para o Excel em português reconhecer acentos). Cada exportação gera o evento `relatorio_exportado` na trilha de auditoria com cadeia de hash (Requisito 5), registrando **quem**, **quando**, **de que IP** e **qual recorte**.

```php
AuditoriaLog::registrar('relatorio_exportado', [
    'user_id' => $request->user()->id,
    'email' => $request->user()->email,
    'detalhes' => ['recorte' => $analitico->identificador()], // ex.: "crianca:12:30d"
]);
```

**Justificativa:**

- A exportação **tira dados pessoais do sistema**: a partir dali, o controle de acesso do Ecoa não protege mais o arquivo. É o tipo de operação que a LGPD manda registrar (Art. 37) e que a ISO/IEC 27001 (controle 8.15, *logging*) e o NIST SP 800-53 (AU-2, *Event Logging*) tratam como evento auditável.
- O registro é o mesmo usado na exportação de dados do titular (Requisito 4.9), o que dá um padrão único de rastreabilidade para toda saída de dados.
- O CSV contém **só** data, nome da criança, quem registrou, origem e contagens de exercícios. As observações não vão para o arquivo (verificado em teste).

**Detalhe de implementação ligado à integridade da auditoria:** `detalhes` leva **uma única chave** (`recorte`). O MySQL reordena as chaves de colunas JSON ao gravar e, com mais de uma chave, o JSON relido teria outra ordem e o hash recalculado não bateria, quebrando a verificação da cadeia. Por isso o recorte vira um texto curto, como `crianca:12:30d:fono3`.

---

# 6. Injeção de fórmula em CSV

**Ameaça:** *CSV Injection* ou *Formula Injection* (OWASP; CWE-1236). Se um campo exportado começa com `=`, `+`, `-` ou `@`, planilhas como Excel e LibreOffice o interpretam como **fórmula** ao abrir o arquivo. Um nome cadastrado como `=HYPERLINK("http://site-malicioso", "clique")` viraria um link na planilha da coordenadora, e fórmulas mais elaboradas podem vazar o conteúdo de outras células ou, em versões antigas, executar comandos (DDE).

No Ecoa, os nomes da criança e do responsável são digitados por pessoas diferentes da coordenadora que vai abrir o arquivo. A ameaça vem de dentro do próprio fluxo de dados.

**Contramedida** (`RelatorioController::celulaSegura`), aplicada a **todas** as células de cada linha:

```php
return preg_match('/^[=+\-@\t\r]/', $texto) ? "'".$texto : $texto;
```

O apóstrofo inicial faz a planilha tratar a célula como texto, conforme a recomendação da OWASP. Tabulação e retorno de carro no início também são neutralizados, porque algumas planilhas os ignoram e passam a ler o caractere seguinte como início de fórmula. A neutralização é feita na **saída** e o nome guardado no banco não é alterado, já que o problema só existe no contexto da planilha (codificação de saída por contexto, OWASP ASVS V5.3).

O teste `test_exportacao_csv_e_auditada_sem_texto_clinico_e_protegida_contra_formula` cadastra uma criança com o nome `=HYPERLINK("http://mal")` e confirma que o CSV traz `'=HYPERLINK(...)` como texto.

---

# 7. Cores e acessibilidade (daltonismo)

Os gráficos comparam duas séries, **sessões** e **práticas em casa**. Se as cores das séries forem confundidas, o gráfico perde o sentido. Cerca de 8% dos homens têm alguma deficiência na visão de cores (protanopia, deuteranopia e variações), condição que afeta profissionais e famílias usuários do sistema.

**Cores escolhidas** (`resources/css/app.css`, variáveis `--serie-sessao` e `--serie-casa`): verde-azulado `#008a7b` e âmbar `#a8661c`, da mesma família da identidade visual, mas mais saturadas.

**Validação** (calculada com as fórmulas da WCAG 2.1 e a simulação de daltonismo de Machado, Oliveira e Fernandes (2009), severidade máxima; diferença de cor ΔE no espaço CIELAB):

| Verificação | Sessão `#008a7b` | Casa `#a8661c` | Critério |
|---|---|---|---|
| Contraste contra o fundo branco | 4,27 : 1 | 4,58 : 1 | ≥ 3 : 1 para elementos gráficos (WCAG 2.1, 1.4.11) |

| Separação entre as duas séries | ΔE (CIE76) |
|---|---|
| Visão típica | 75,4 |
| Protanopia | 45,9 |
| Deuteranopia | 54,0 |
| Tritanopia | 76,4 |

Valores de ΔE acima de cerca de 10 já são facilmente distinguíveis. As duas séries continuam bem separadas nos três tipos de daltonismo, porque a diferença entre elas é sobretudo de **matiz no eixo azul-amarelo** e de luminosidade, e não no eixo vermelho-verde, o mais afetado nas deficiências comuns.

**A cor nunca é o único canal** (WCAG 2.1, critério 1.4.1 — *Use of Color*):

- a legenda nomeia as séries por texto ("sessões" e "práticas em casa");
- a dica que aparece ao passar o mouse ou focar com o teclado mostra os números com o nome de cada série;
- cada barra clicável tem um `aria-label` falado, por exemplo "Semana de 03/11: 2 sessões, 3 práticas em casa. Abrir analítico";
- nos gráficos não clicáveis, o desenho é marcado como decorativo e os números ficam numa tabela lida pelo leitor de tela;
- o foco do teclado tem contorno visível (critério 2.4.7).

---

# 8. Relação com a LGPD (Art. 11 e Art. 14)

| Dispositivo | Como os relatórios atendem |
|---|---|
| **Art. 6º, III** (necessidade) | Só contagens e datas; texto clínico criptografado nunca é lido |
| **Art. 6º, VII** (segurança) e **Art. 46** | Rotas restritas à coordenação (middleware + Gate); validação estrita dos parâmetros; neutralização de fórmulas na exportação |
| **Art. 6º, X** (responsabilização) e **Art. 37** | Toda exportação fica na trilha de auditoria encadeada por hash |
| **Art. 11** (dado sensível de saúde) | O conteúdo de saúde, ou seja, a dificuldade, as metas e as observações, não aparece nos relatórios nem sai do sistema pela exportação. O que sai é a **frequência** de atendimento, de menor sensibilidade |
| **Art. 14, *caput*** (melhor interesse da criança) | Os indicadores existem para identificar crianças **sem acompanhamento** e famílias com baixa adesão. O uso do dado volta-se para o cuidado da própria criança e não para outra finalidade |
| **Art. 46, §2º** (*privacy by design*) | A minimização foi decidida na concepção da consulta (colunas explícitas) e não como filtro posterior na tela |

---

# 9. Ativos, ameaças e contramedidas

| Ativo | Ameaça | Contramedida |
|---|---|---|
| Texto clínico (metas, observações) | Exposição por relatório projetado, impresso ou exportado | Relatórios não leem campos clínicos (seleção explícita de colunas) |
| Arquivo exportado | Saída de dados sem rastro | Evento `relatorio_exportado` na auditoria encadeada |
| Planilha da coordenação | Injeção de fórmula via nome cadastrado (CWE-1236) | `celulaSegura` em todas as células |
| Relatórios | Acesso por outro perfil | Middleware de perfil + Gate `ver-relatorios` |
| Consultas do analítico | Parâmetros manipulados (tipo, chave, período) | Listas fechadas, `ctype_digit`, formato fixo de data, 404 para recorte inexistente |
| Consultas SQL | Injeção de SQL | Valores sempre por *binding*; colunas fixas no código (ver achado do Bearer em [arquivos-privados-e-devsecops.md](arquivos-privados-e-devsecops.md)) |
| Leitura do gráfico | Pessoa com daltonismo confunde as séries | Paleta validada + legenda em texto + `aria-label` |

---

# 10. Testes automatizados (evidências)

| Regra | Teste |
|---|---|
| Relatórios só para a coordenação e sem texto clínico | `DemaisPerfisTest::test_relatorios_so_para_a_coordenacao_e_sem_texto_clinico` |
| Painel da coordenação sem botão de escrita | `DemaisPerfisTest::test_painel_da_coordenacao_mostra_indicadores_e_nenhum_botao_de_escrita` |
| Período inválido cai em 30 dias | `DemaisPerfisTest::test_periodo_invalido_no_relatorio_cai_em_30_dias` |
| Sessão e casa separadas no gráfico | `DemaisPerfisTest::test_atividade_semanal_separa_sessao_e_casa` |
| Recorte da semana pega só aquela semana | `RelatorioAnaliticoTest::test_recorte_da_semana_pega_so_aquela_semana` |
| Filtro de fonoaudiólogo restringe recorte e gráfico | `RelatorioAnaliticoTest::test_filtro_de_fonoaudiologo_restringe_o_recorte_e_o_grafico` |
| Recorte por criança | `RelatorioAnaliticoTest::test_recorte_por_crianca_traz_acerto_por_exercicio_e_dia_da_semana` |
| Recorte inexistente responde 404 | `RelatorioAnaliticoTest::test_recorte_inexistente_da_404` |
| Só a coordenação vê e exporta | `RelatorioAnaliticoTest::test_so_a_coordenacao_ve_o_analitico_e_exporta` |
| CSV auditado, sem texto clínico e contra fórmula | `RelatorioAnaliticoTest::test_exportacao_csv_e_auditada_sem_texto_clinico_e_protegida_contra_formula` |
| Barras e linhas abrem o analítico | `RelatorioAnaliticoTest::test_relatorio_e_painel_tem_barras_e_linhas_que_abrem_o_analitico` |

---

# 11. Checklist

| Item | Implementação | Status |
|---|---|---|
| R.1 — Relatórios só da coordenação | Middleware + Gate `ver-relatorios` | Concluído |
| R.2 — Minimização (sem texto clínico) | `IndicadoresClinicos`, `RelatorioAnalitico` | Concluído |
| R.3 — Drill-down com entrada validada | `RelatorioAnalitico::montar` | Concluído |
| R.4 — Exportação auditada | Evento `relatorio_exportado` | Concluído |
| R.5 — Proteção contra injeção de fórmula | `RelatorioController::celulaSegura` | Concluído |
| R.6 — Cores validadas para daltonismo | `--serie-sessao` / `--serie-casa` | Concluído |
| R.7 — Cor não é o único canal | Legenda, dica, `aria-label` | Concluído |

---

# 12. Referências

BRASIL. **Lei nº 13.709, de 14 de agosto de 2018**. Lei Geral de Proteção de Dados Pessoais (LGPD). Brasília, DF: Presidência da República, 2018.

MACHADO, G. M.; OLIVEIRA, M. M.; FERNANDES, L. A. F. A physiologically-based model for simulation of color vision deficiency. **IEEE Transactions on Visualization and Computer Graphics**, v. 15, n. 6, p. 1291-1298, 2009.

MITRE. **CWE-1236**: Improper Neutralization of Formula Elements in a CSV File. Disponível em: https://cwe.mitre.org/data/definitions/1236.html.

OWASP FOUNDATION. **CSV Injection**. Disponível em: https://owasp.org/www-community/attacks/CSV_Injection.

OWASP FOUNDATION. **Application Security Verification Standard (ASVS) 4.0.3** — V5 Validation, Sanitization and Encoding; V7 Error Handling and Logging. 2021.

NATIONAL INSTITUTE OF STANDARDS AND TECHNOLOGY (NIST). **SP 800-53 Rev. 5**: Security and Privacy Controls for Information Systems and Organizations. Gaithersburg: NIST, 2020. Controles AU-2 (*Event Logging*) e AU-3 (*Content of Audit Records*).

W3C. **Web Content Accessibility Guidelines (WCAG) 2.1**. W3C Recommendation, 2018. Critérios 1.4.1 (*Use of Color*), 1.4.11 (*Non-text Contrast*) e 2.4.7 (*Focus Visible*). Disponível em: https://www.w3.org/TR/WCAG21/.

ASSOCIAÇÃO BRASILEIRA DE NORMAS TÉCNICAS. **ABNT NBR ISO/IEC 27001:2022**. Rio de Janeiro: ABNT, 2022. Controle 8.15 (registro de eventos).
