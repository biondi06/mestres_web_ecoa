# Módulo Clínico e Perfis de Acesso

Este documento apresenta o **módulo clínico** do projeto **Ecoa** (crianças, plano terapêutico colaborativo, diário de evolução e biblioteca de exercícios) e o **modelo de controle de acesso por perfil** que protege esses dados. O foco está nas decisões de segurança e privacidade e em como elas se apoiam na LGPD e em normas técnicas. A descrição do código vem como evidência dessas decisões.

> Complementa o documento [Controle de acesso e provisionamento de perfis](Controle%20de%20acesso%20e%20provisionamento%20de%20perfis.md), que trata de **como** uma conta recebe o seu perfil (convites). Aqui o assunto é **o que** cada perfil pode ver e fazer depois de entrar.

---

# Sumário

1. [Contexto: por que o dado do Ecoa é especialmente protegido](#1-contexto-por-que-o-dado-do-ecoa-é-especialmente-protegido)
2. [Visão geral do módulo clínico](#2-visão-geral-do-módulo-clínico)
3. [Os quatro perfis e o que cada um vê](#3-os-quatro-perfis-e-o-que-cada-um-vê)
4. [Arquitetura do controle de acesso (três barreiras)](#4-arquitetura-do-controle-de-acesso-três-barreiras)
5. [Decisões de acesso e sua justificativa](#5-decisões-de-acesso-e-sua-justificativa)
6. [Relação com a LGPD (Art. 11 e Art. 14)](#6-relação-com-a-lgpd-art-11-e-art-14)
7. [Ativos, ameaças e contramedidas](#7-ativos-ameaças-e-contramedidas)
8. [Testes automatizados (evidências)](#8-testes-automatizados-evidências)
9. [Checklist](#9-checklist)
10. [Referências](#10-referências)

---

# 1. Contexto: por que o dado do Ecoa é especialmente protegido

O Ecoa registra o acompanhamento fonoaudiológico de **crianças**: dificuldade de fala, fonemas trabalhados, metas terapêuticas, sessões e prática em casa. Para a LGPD isso soma duas camadas de proteção:

- **Dado pessoal sensível** (Art. 5º, II): dado "referente à saúde". O plano terapêutico e o diário de evolução descrevem a condição de saúde de uma pessoa identificada.
- **Dado de criança** (Art. 14): o tratamento deve ser feito "no seu melhor interesse", com consentimento específico de pelo menos um dos pais ou do responsável legal (§1º).

Por isso o desenho parte do pressuposto de que **cada tela que mostra dado clínico precisa de um motivo de cuidado para existir**. Quem não participa do cuidado da criança não vê o dado, mesmo que seja um usuário legítimo do sistema, como o Administrador de TI.

---

# 2. Visão geral do módulo clínico

| Entidade | O que guarda | Proteção em repouso |
|---|---|---|
| `Crianca` | Nome e data de nascimento (mínimo para identificar e calcular a idade) | — (dado de identificação, não clínico) |
| `crianca_fonoaudiologo` | Vínculo de cada fonoaudiólogo ao caso, com o papel `responsavel` ou `colaborador` | — |
| `PlanoTerapeutico` | Tipo de dificuldade, fonemas-alvo, metas, status (`ativo`, `pausado`, `concluido`) | **AES-256** (cast `encrypted`) nos três campos clínicos |
| `ComentarioPlano` | Discussão interna entre profissionais sobre o plano | — |
| `PlanoExercicio` | Exercício atribuído ao plano, com orientação do profissional | — |
| `RegistroEvolucao` | Diário: data, origem (`sessao` ou `casa`), quem registrou e observações | **AES-256** nas observações |
| `RegistroExercicioRealizado` | Exercícios feitos naquele registro e se foram feitos corretamente | — |
| `Exercicio` / `ArquivoVideo` | Biblioteca reutilizável (não é dado pessoal) e vídeos de demonstração | Arquivos em disco privado (ver [arquivos-privados-e-devsecops.md](arquivos-privados-e-devsecops.md)) |

**Minimização na modelagem** (Art. 6º, III): a criança não tem CPF, endereço nem histórico médico geral. O sistema guarda só o necessário para a finalidade de acompanhar a terapia de fala.

**Histórico preservado:** nenhuma Policy permite apagar uma criança ou um plano pela tela clínica (`CriancaPolicy::delete` e `PlanoTerapeuticoPolicy::delete` devolvem `false`). O plano se **encerra** (status `concluido`) e não se apaga. Isso atende ao dever de manter o registro clínico e deixa a eliminação de dados pessoais para o fluxo próprio da LGPD (Requisito 4, anonimização), que é auditado.

## Arquivos relacionados

```text
app/Enums/Perfil.php
app/Http/Middleware/EnsurePerfil.php
app/Providers/AppServiceProvider.php          (Gate "acessar-dados-clinicos")
app/Models/Crianca.php                        (escopo visiveisPara)
app/Policies/CriancaPolicy.php
app/Policies/PlanoTerapeuticoPolicy.php
app/Policies/ExercicioPolicy.php
app/Policies/UserPolicy.php
app/Http/Controllers/RegistroEvolucaoController.php
app/Support/MenuLateral.php
routes/web.php
```

---

# 3. Os quatro perfis e o que cada um vê

| Ação | Fonoaudiólogo responsável | Fonoaudiólogo colaborador | Coordenador Clínico | Responsável Legal | Administrador de TI |
|---|:-:|:-:|:-:|:-:|:-:|
| Ver a lista de crianças | só as vinculadas | só as vinculadas | todas | só as próprias | **nenhuma** |
| Cadastrar criança | ✔ (vira responsável pelo caso) | ✔ | — | — | — |
| Editar dados da criança | ✔ | — | — | — | — |
| Vincular colega ao caso | ✔ | — | — | — | — |
| Criar / editar plano terapêutico | ✔ | — | — | — | — |
| Atribuir exercícios ao plano | ✔ | — | — | — | — |
| Ver o plano (metas, fonemas) | ✔ | ✔ | ✔ | ✔ (da própria criança) | — |
| Ver comentários internos do plano | ✔ | ✔ | ✔ | **—** | — |
| Comentar no plano | ✔ | ✔ | — | — | — |
| Registrar **sessão** no diário | ✔ (plano ativo) | ✔ (plano ativo) | — | — | — |
| Registrar **prática em casa** | — | — | — | ✔ (plano ativo) | — |
| Navegar pela biblioteca inteira | ✔ | ✔ | ✔ | — (só os exercícios atribuídos) | — |
| Relatórios da clínica | — | — | ✔ (só contagens) | — | — |
| Trilha de auditoria | — | — | ✔ | — | ✔ |
| Contas de usuário e convites | — | — | — | — | ✔ |

Cada perfil tem também um **painel inicial próprio** (`HomeController`), montado só com o que o trabalho dele exige:

- **Fonoaudiólogo:** números dos próprios casos, crianças que precisam de atenção, últimas evoluções e comentários novos dos colegas.
- **Coordenador Clínico:** indicadores da clínica inteira (contagens), carga por fonoaudiólogo e crianças sem acompanhamento recente.
- **Responsável Legal:** pensado para o celular. Mostra os exercícios do plano ativo com vídeo e o registro rápido da prática do dia.
- **Administrador de TI:** só dados de **acesso** (contas por perfil, contas sem 2FA, convites pendentes, falhas de login). Nenhum nome de criança e nenhum número clínico.

O **menu lateral** (`MenuLateral`) é gerado a partir das mesmas regras: um item que o perfil não pode usar nem chega ao HTML. Isso não substitui o controle no servidor, mas evita expor a existência de áreas restritas.

---

# 4. Arquitetura do controle de acesso (três barreiras)

O acesso a um dado clínico passa por três barreiras independentes, da mais grossa para a mais fina:

```text
Requisição
   │
   ├─ 1. Middleware "perfil" (EnsurePerfil) ── a área inteira é do perfil? ── não → 403
   │       ex.: o Administrador de TI nunca entra no grupo de rotas clínicas
   │
   ├─ 2. Gate "acessar-dados-clinicos" ──────── o perfil pode ver dado de saúde? ── não → 403
   │       única definição em AppServiceProvider, consultada por todas as Policies clínicas
   │
   └─ 3. Policy + escopo Crianca::visiveisPara ─ ESTA criança / ESTE plano? ── não → 403
           responsável x colaborador, plano ativo, criança da própria família
```

Além delas, todas as áreas que tratam dados ficam atrás de `auth`, de `two_factor_required` (2FA obrigatório) e de `consent_active` (consentimento LGPD vigente, Requisito 4.6).

**Uma única regra de visibilidade.** O escopo `Crianca::visiveisPara($usuario)` é a única definição de "quais crianças este usuário enxerga". A listagem usa o escopo e a `CriancaPolicy::view` usa o mesmo escopo. Por isso o que aparece na lista e o que pode ser aberto pela URL nunca divergem, o que fecha a porta para o **IDOR** (*Insecure Direct Object Reference*): trocar o id na barra de endereço não revela a criança de outra família.

```php
// app/Models/Crianca.php
return match ($usuario->perfilEnum()) {
    Perfil::CoordenadorClinico => $consulta,                       // todas, só leitura
    Perfil::Fonoaudiologo      => $consulta->whereHas('fonoaudiologos', ...), // vinculadas
    Perfil::ResponsavelLegal   => $consulta->whereHas('responsavel', ...),    // próprias
    default                    => $consulta->whereRaw('1 = 0'),     // nega por padrão
};
```

O `default` é a aplicação direta do princípio **negar por padrão** (*deny by default*). Um perfil novo, ou uma conta sem perfil válido, não vê nada até que alguém decida explicitamente o contrário.

---

# 5. Decisões de acesso e sua justificativa

## 5.1 O Administrador de TI não acessa dado clínico

**Decisão:** o perfil técnico gerencia contas, perfis, 2FA e convites, mas é barrado no middleware das rotas clínicas e no Gate `acessar-dados-clinicos`. O painel dele não mostra nenhum nome de criança e os eventos clínicos da auditoria ficam fora da sua lista de eventos recentes.

**Justificativa:**
- **Necessidade** (LGPD Art. 6º, III) e **privilégio mínimo** (NIST SP 800-53 AC-6): administrar contas não exige ler prontuários.
- **Separação de funções** (NIST SP 800-53 AC-5): quem concede acesso não é quem usa o dado clínico. Um administrador mal-intencionado, ou com a conta comprometida, não consegue ler os dados de saúde só porque controla as contas.
- **Sigilo profissional:** o dado é produzido no contexto da relação terapêutica entre fonoaudiólogo e família. O Art. 11, II, "f" da LGPD admite o tratamento de dado sensível para a tutela da saúde **por profissionais de saúde**, e o técnico de TI não é um deles.

## 5.2 O fonoaudiólogo vê só as crianças vinculadas a ele

**Decisão:** o vínculo `crianca_fonoaudiologo` define o caso. Quem cadastra a criança vira o **responsável** e pode adicionar **colaboradores** (plano colaborativo). Um fonoaudiólogo sem vínculo recebe 403 ao abrir a criança.

**Justificativa:** necessidade e privilégio mínimo aplicados no nível do **registro**, não só do perfil. Ser fonoaudiólogo da clínica não basta: é preciso atender aquela criança (OWASP ASVS V4.2.1, proteção contra IDOR).

## 5.3 Responsável e colaborador têm poderes diferentes

**Decisão:** só o responsável pelo caso edita a criança, cria e edita o plano e atribui exercícios. O colaborador comenta e registra sessões.

**Justificativa:** responsabilização (*accountability*, LGPD Art. 6º, X). Cada plano tem **um** profissional que responde por ele. A colaboração não dilui a autoria das decisões terapêuticas.

## 5.4 A coordenação lê tudo, mas não altera nada

**Decisão:** o Coordenador Clínico vê todas as crianças e planos, mas nenhuma Policy de escrita o autoriza. Nos relatórios ele vê **contagens**, não o texto clínico.

**Justificativa:** a supervisão clínica é uma finalidade legítima (qualidade do atendimento), mas é de **leitura**. Separar leitura e escrita reduz o impacto de uma conta de coordenação comprometida, que pode ver mas não adulterar registros (integridade, NIST SP 800-53 AC-3).

## 5.5 A família não vê a discussão interna dos profissionais

**Decisão:** o responsável legal vê o plano, os exercícios e o diário da própria criança, mas não os comentários entre profissionais (`verComentarios`). Na biblioteca ele vê só os exercícios atribuídos à criança dele.

**Justificativa:** a discussão interna é material de trabalho clínico (hipóteses, ajustes de conduta) e não é necessária para a família praticar em casa. Mostrar só o necessário é minimização. Também evita que hipóteses ainda não confirmadas cheguem à família sem a mediação do profissional, o que vai no **melhor interesse da criança** (Art. 14, *caput*).

## 5.6 A origem do registro vem do perfil, não do formulário

**Decisão:** no diário, o `RegistroEvolucaoController` define a origem pelo perfil de quem registra: fonoaudiólogo registra `sessao` e responsável registra `casa`. O campo nem é lido da requisição. Exercícios enviados que não pertencem ao plano são descartados, e datas no futuro ou anteriores ao plano são recusadas.

**Justificativa:** integridade do dado clínico. Um responsável não consegue fazer uma prática em casa parecer uma sessão clínica forjando o formulário (OWASP Top 10 A04 — *Insecure Design*: a regra de negócio é garantida no servidor, não na tela). Isso também protege a qualidade dos relatórios, que comparam sessão e casa.

## 5.7 O perfil não é preenchível por atribuição em massa

**Decisão:** o campo `perfil` não está na lista de atributos preenchíveis do usuário (`#[Fillable]`; quem define perfil usa `forceFill` explicitamente) e o cadastro aberto ignora qualquer perfil enviado no formulário. Perfis profissionais só existem por convite (ver documento de provisionamento).

**Justificativa:** OWASP ASVS V5.1.2 (proteção contra *mass assignment*) e OWASP Top 10 A01 — escalada de privilégio por parâmetro manipulado.

## 5.8 Registro de prática e sessão só com o plano ativo

**Decisão:** plano `pausado` ou `concluido` não recebe novos registros.

**Justificativa:** consistência do histórico clínico. Um plano encerrado é um documento fechado.

---

# 6. Relação com a LGPD (Art. 11 e Art. 14)

| Dispositivo | O que exige | Como o Ecoa atende |
|---|---|---|
| **Art. 5º, II** | Dado de saúde é dado sensível | Plano e diário tratados como sensíveis: criptografados em repouso (Requisito 3) e com acesso restrito por perfil e por vínculo |
| **Art. 6º, I e II** (finalidade, adequação) | Uso compatível com a finalidade informada | Cada perfil só acessa o que serve à sua função no cuidado (seção 3) |
| **Art. 6º, III** (necessidade) | Limitar ao mínimo necessário | Criança sem CPF/endereço; Administrador de TI sem dado clínico; família sem a discussão interna; coordenação vê contagens |
| **Art. 6º, VII** (segurança) e **Art. 46** | Medidas técnicas contra acesso não autorizado | Três barreiras (middleware, Gate, Policy), 2FA obrigatório, negar por padrão |
| **Art. 6º, X** (responsabilização) e **Art. 37** | Demonstrar as medidas e registrar as operações | Testes automatizados de permissão (seção 8) e eventos `crianca_cadastrada`, `plano_criado`, `plano_atualizado`, `evolucao_registrada` e `vinculo_fonoaudiologo` na trilha de auditoria com cadeia de hash (Requisito 5) |
| **Art. 11, I** | Dado sensível com consentimento específico e destacado, para finalidade específica | Consentimento registrado com finalidade e versão do termo (Requisito 4); sem consentimento ativo, o middleware `consent_active` bloqueia toda a área clínica e o painel não monta nenhum dado clínico |
| **Art. 11, II, "f"** | Tutela da saúde por profissionais de saúde | O acesso ao conteúdo clínico é dos fonoaudiólogos vinculados ao caso e da coordenação clínica; o técnico de TI não acessa |
| **Art. 14, *caput*** | Tratamento no melhor interesse da criança | O sistema existe para aumentar a adesão à terapia; a família recebe orientação clara (exercícios com vídeo) e não recebe hipóteses clínicas não mediadas |
| **Art. 14, §1º** | Consentimento específico de pelo menos um dos pais ou responsável legal | A criança só é ligada a uma conta de responsável legal por convite enviado ao e-mail informado pelo profissional; ao criar a conta, o responsável registra o consentimento |
| **Art. 14, §2º** | Manter pública a informação sobre os tipos de dados coletados e a forma de utilização | Termo de uso e tela "Meus dados" (Requisito 4) listam os dados e as finalidades |
| **Art. 14, §6º** | Informação em linguagem simples, adequada ao entendimento | Painel da família em linguagem direta, sem jargão clínico, pensado para o celular |

---

# 7. Ativos, ameaças e contramedidas

| Ativo | Ameaça | Contramedida | Onde |
|---|---|---|---|
| Plano terapêutico e diário (dado de saúde) | Acesso horizontal: fonoaudiólogo ou família abre a criança de outro trocando o id na URL (IDOR) | Escopo único `visiveisPara` usado na lista e na Policy | `Crianca`, `CriancaPolicy` |
| Plano terapêutico e diário | Acesso por perfil sem relação com o cuidado (Administrador de TI) | Middleware de perfil + Gate `acessar-dados-clinicos` | `routes/web.php`, `AppServiceProvider` |
| Perfil da conta | Escalada de privilégio via campo `perfil` no formulário | Perfil fora de `#[Fillable]` (só `forceFill` explícito); perfis profissionais só por convite | `User`, `CreateNewUser` |
| Integridade do diário | Família registra prática como se fosse sessão clínica | Origem definida pelo perfil no servidor | `RegistroEvolucaoController` |
| Integridade do diário | Registro com exercício de fora do plano, data no futuro ou em plano encerrado | Validação no servidor e filtro pelos exercícios do plano | idem + `PlanoTerapeuticoPolicy` |
| Histórico clínico | Exclusão acidental ou maliciosa | Nenhuma Policy permite apagar criança ou plano; exercício já atribuído não pode ser apagado | Policies |
| Discussão interna | Exposição de hipóteses clínicas à família | `verComentarios` nega o responsável legal | `PlanoTerapeuticoPolicy` |
| Contas | Administrador se desativa ou se rebaixa e o sistema fica sem administrador | `UserPolicy` impede agir sobre a própria conta | `UserPolicy` |

---

# 8. Testes automatizados (evidências)

As regras desta página são verificadas por testes de feature que rodam a cada alteração (`php artisan test`). Os principais:

| Regra | Teste |
|---|---|
| Cada perfil vê só as crianças permitidas | `PermissoesTest::test_cada_perfil_ve_somente_as_criancas_permitidas` |
| IDOR entre fonoaudiólogos | `PermissoesTest::test_fonoaudiologo_nao_abre_crianca_que_nao_atende` |
| IDOR entre famílias | `PermissoesTest::test_responsavel_nao_ve_crianca_de_outra_familia` |
| Administrador de TI nunca acessa dado clínico | `PermissoesTest::test_administrador_de_ti_nunca_acessa_dado_clinico` |
| Só o responsável pelo caso edita o plano | `PermissoesTest::test_somente_fonoaudiologo_responsavel_edita_o_plano` |
| Colaborador comenta e registra, estranho não | `PermissoesTest::test_colaborador_comenta_e_registra_sessao_mas_estranho_nao` |
| Plano encerrado não recebe registros | `PermissoesTest::test_plano_encerrado_nao_recebe_novos_registros` |
| Coordenação só lê | `PermissoesTest::test_coordenador_le_tudo_mas_nao_altera_nada` |
| Família não vê comentários internos | `PermissoesTest::test_responsavel_nao_ve_comentarios_internos_dos_profissionais` |
| Família vê só exercícios atribuídos | `PermissoesTest::test_responsavel_ve_so_exercicios_atribuidos_a_crianca_dele` |
| Origem do registro não pode ser forjada | `FonoaudiologoFluxoTest::test_responsavel_registra_como_casa_mesmo_tentando_forjar_a_origem` |
| Exercício de fora do plano é descartado | `FonoaudiologoFluxoTest::test_registra_sessao_e_descarta_exercicio_de_fora_do_plano` |
| Perfil fora da atribuição em massa | `PermissoesTest::test_perfil_nao_e_preenchivel_por_atribuicao_em_massa` |
| Middleware de perfil | `PermissoesTest::test_middleware_de_perfil_barra_quem_nao_esta_na_lista` |
| Menu sem itens proibidos no HTML | `LayoutBaseTest::test_item_proibido_nao_chega_ao_html` |
| Painel do administrador sem dado clínico | `DemaisPerfisTest::test_painel_do_administrador_nao_mostra_nada_clinico` |
| Sem consentimento, nenhum painel clínico | `DemaisPerfisTest::test_sem_consentimento_ativo_nenhum_painel_clinico_e_montado` |

---

# 9. Checklist

| Item | Implementação | Status |
|---|---|---|
| C.1 — Perfis definidos num único lugar | Enum `Perfil` | Concluído |
| C.2 — Barreira por área | Middleware `EnsurePerfil` | Concluído |
| C.3 — Barreira de dado sensível | Gate `acessar-dados-clinicos` | Concluído |
| C.4 — Barreira por registro (anti-IDOR) | Escopo `visiveisPara` + Policies | Concluído |
| C.5 — Administrador de TI sem dado clínico | Middleware + Gate + painel próprio | Concluído |
| C.6 — Plano colaborativo com papéis | `crianca_fonoaudiologo.papel` | Concluído |
| C.7 — Coordenação somente leitura | Nenhuma Policy de escrita | Concluído |
| C.8 — Integridade da origem do registro | Origem definida no servidor | Concluído |
| C.9 — Histórico clínico não apagável | Policies `delete` negam | Concluído |
| C.10 — Testes de permissão | `PermissoesTest`, `FonoaudiologoFluxoTest`, `DemaisPerfisTest` | Concluído |

---

# 10. Referências

BRASIL. **Lei nº 13.709, de 14 de agosto de 2018**. Lei Geral de Proteção de Dados Pessoais (LGPD). Brasília, DF: Presidência da República, 2018. Disponível em: https://www.planalto.gov.br/ccivil_03/_ato2015-2018/2018/lei/l13709.htm.

BRASIL. **Lei nº 8.069, de 13 de julho de 1990**. Dispõe sobre o Estatuto da Criança e do Adolescente. Brasília, DF: Presidência da República, 1990.

NATIONAL INSTITUTE OF STANDARDS AND TECHNOLOGY (NIST). **SP 800-53 Rev. 5**: Security and Privacy Controls for Information Systems and Organizations. Gaithersburg: NIST, 2020. Controles AC-3 (*Access Enforcement*), AC-5 (*Separation of Duties*) e AC-6 (*Least Privilege*).

NATIONAL INSTITUTE OF STANDARDS AND TECHNOLOGY (NIST). **SP 800-162**: Guide to Attribute Based Access Control (ABAC) Definition and Considerations. Gaithersburg: NIST, 2014.

OWASP FOUNDATION. **OWASP Top 10:2021** — A01 Broken Access Control; A04 Insecure Design. 2021. Disponível em: https://owasp.org/Top10/.

OWASP FOUNDATION. **Application Security Verification Standard (ASVS) 4.0.3** — V4 Access Control. 2021. Disponível em: https://owasp.org/www-project-application-security-verification-standard/.

OWASP FOUNDATION. **Authorization Cheat Sheet**. OWASP Cheat Sheet Series. Disponível em: https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html.

ASSOCIAÇÃO BRASILEIRA DE NORMAS TÉCNICAS. **ABNT NBR ISO/IEC 27001:2022**: Segurança da informação, segurança cibernética e proteção à privacidade — Sistemas de gestão da segurança da informação — Requisitos. Rio de Janeiro: ABNT, 2022. Controles 5.15 (controle de acesso) e 8.3 (restrição de acesso à informação).

ASSOCIAÇÃO BRASILEIRA DE NORMAS TÉCNICAS. **ABNT NBR ISO/IEC 27701:2019**: Técnicas de segurança — Extensão da ABNT NBR ISO/IEC 27001 e ABNT NBR ISO/IEC 27002 para gestão da privacidade da informação. Rio de Janeiro: ABNT, 2019.
