# Arquivos Privados e Achados do Bearer (DevSecOps)

Este documento trata de dois assuntos ligados:

1. **Arquivos privados:** como o Ecoa guarda e entrega os arquivos enviados pelos usuários (vídeos de exercícios e fotos de perfil), localmente ou num bucket S3, sem nunca torná-los públicos.
2. **Achados do Bearer:** o que a análise de privacidade e segurança do pipeline DevSecOps encontrou, o que foi **corrigido** e o **falso positivo** documentado. Esse caso mostra como o ciclo DevSecOps deve tratar o resultado de uma ferramenta automática: verificar, corrigir o risco real e registrar com justificativa o que não é risco.

---

# Sumário

1. [Arquivos enviados pelos usuários](#1-arquivos-enviados-pelos-usuários)
2. [Armazenamento privado: disco local ou bucket](#2-armazenamento-privado-disco-local-ou-bucket)
3. [Entrega com autorização prévia](#3-entrega-com-autorização-prévia)
4. [Validação do upload](#4-validação-do-upload)
5. [Path traversal (CWE-22): defesa em profundidade](#5-path-traversal-cwe-22-defesa-em-profundidade)
6. [O pipeline DevSecOps e o papel do Bearer](#6-o-pipeline-devsecops-e-o-papel-do-bearer)
7. [Achado 1 — padrão de injeção de SQL (corrigido)](#7-achado-1--padrão-de-injeção-de-sql-corrigido)
8. [Achado 2 — falso positivo documentado](#8-achado-2--falso-positivo-documentado)
9. [Relação com a LGPD (Art. 11 e Art. 14)](#9-relação-com-a-lgpd-art-11-e-art-14)
10. [Ativos, ameaças e contramedidas](#10-ativos-ameaças-e-contramedidas)
11. [Testes automatizados (evidências)](#11-testes-automatizados-evidências)
12. [Checklist](#12-checklist)
13. [Referências](#13-referências)

---

# 1. Arquivos enviados pelos usuários

| Arquivo | Quem envia | Quem pode ver | Pasta |
|---|---|---|---|
| Vídeo de demonstração de exercício | Fonoaudiólogo | Profissionais (biblioteca toda); responsável legal só se o exercício foi atribuído à criança dele | `videos/exercicios` |
| Foto de perfil | O próprio usuário | Só o próprio usuário (a rota não recebe id de ninguém) | `fotos-perfil` |

O vídeo de exercício não é dado pessoal da criança, já que é conteúdo didático reutilizável. Mesmo assim, saber **quais** exercícios uma criança faz revela qual é a dificuldade de fala dela, que é dado de saúde. Por isso o acesso ao vídeo segue a mesma regra do exercício (`ExercicioPolicy::view`): a família só assiste ao que foi atribuído à própria criança.

---

# 2. Armazenamento privado: disco local ou bucket

Toda leitura e gravação passa por um único ponto, `App\Support\ArquivosPrivados`. O disco é escolhido pelo ambiente (`ECOA_DISCO_ARQUIVOS` em `config/ecoa.php`), sem mudar nenhum controller:

- **Desenvolvimento:** `local`, ou seja, `storage/app/private`, **fora** da pasta `public/`. Nenhum arquivo tem URL direta.
- **Nuvem:** `s3`, um bucket compatível com S3 e **privado**. O disco do servidor da hospedagem é descartado a cada deploy, então os arquivos sumiriam se ficassem nele.

**Nome aleatório:** o upload é gravado com o nome gerado pelo Laravel (`store()`), e o nome original do arquivo nunca vai para o disco. Isso evita colisão, evita caracteres perigosos no caminho e não vaza informação que o usuário colocou no nome, como "video_joao_silva_dislalia.mp4".

**Sem lixo pessoal:** ao trocar a foto de perfil, a antiga é apagada. Ao remover um vídeo, o arquivo é apagado junto com o registro.

---

# 3. Entrega com autorização prévia

Os arquivos são **sempre** entregues por uma rota da aplicação que chama a Policy **antes** de responder:

```php
// ArquivoVideoController::show
Gate::authorize('view', $video->exercicio);
return ArquivosPrivados::responder($video->arquivo_url, ['Cache-Control' => 'private, max-age=3600']);
```

| Disco | Como a resposta é feita | Por quê |
|---|---|---|
| Local | Resposta direta com suporte a `Range` (o player consegue avançar e voltar) e `X-Content-Type-Options: nosniff` | O navegador não "adivinha" o tipo do arquivo, o que impede que um arquivo forjado seja interpretado como HTML ou script |
| Bucket | Redirecionamento para um **link assinado que expira em 5 minutos** | O arquivo continua privado: sem a assinatura, o bucket recusa. O vídeo não passa pela memória do servidor da aplicação |

O cabeçalho `Cache-Control: private` impede que proxies e CDNs intermediários guardem uma cópia compartilhada.

**Por que o link assinado é curto:** um link assinado funciona para qualquer pessoa que o tenha, como um token ao portador. Cinco minutos bastam para o player começar a reprodução e limitam o tempo em que um link copiado ou vazado continua útil (NIST SP 800-63B trata o mesmo princípio para *bearer tokens*: validade curta reduz a janela de reuso).

---

# 4. Validação do upload

| Arquivo | Regra | Referência |
|---|---|---|
| Vídeo | `mimetypes:video/mp4,video/webm,video/quicktime`, máximo de 50 MB | Tipo conferido pelo **conteúdo** (MIME detectado), não só pela extensão |
| Foto | `image`, `mimes:jpg,jpeg,png,webp`, máximo de 2 MB, mínimo de 64 × 64 px | Lista de tipos permitidos (*allowlist*) |

Essas regras seguem o *File Upload Cheat Sheet* da OWASP: lista de tipos permitidos, limite de tamanho, nome gerado pelo servidor, armazenamento fora da raiz web e entrega por um controlador que aplica a autorização.

---

# 5. Path traversal (CWE-22): defesa em profundidade

O caminho do arquivo é gravado no banco pelo próprio sistema e o usuário nunca o digita. Mesmo assim, se um valor no banco fosse adulterado, por exemplo por injeção de SQL em outro ponto, por um backup restaurado com erro ou por acesso indevido ao banco, um caminho como `../../.env` poderia fazer a aplicação **entregar** ou **apagar** um arquivo fora das pastas de upload.

`ArquivosPrivados::caminhoValido()` aceita **apenas** o formato que o próprio sistema produz:

```text
^(videos/exercicios|fotos-perfil)/[A-Za-z0-9]+\.[A-Za-z0-9]{1,5}$
```

E devolve **o trecho capturado pela expressão regular**, não o texto original. Leitura (`responder`) e exclusão (`apagar`) usam só o valor validado. Um caminho fora do padrão resulta em 404 na leitura e em nenhuma ação na exclusão.

É uma **defesa em profundidade**: a primeira barreira, o caminho gerado pelo servidor, já impede o ataque no fluxo normal. A segunda protege contra falhas em outras camadas (NIST SP 800-53 SC-3/SI-10, validação de entrada mesmo para dados "internos").

---

# 6. O pipeline DevSecOps e o papel do Bearer

O repositório tem dois pipelines no GitHub Actions:

| Pipeline | Ferramenta | Tipo de análise |
|---|---|---|
| `devsecops-pipeline.yml` | TruffleHog | Segredos no histórico do Git |
| | Trivy | Vulnerabilidades conhecidas (CVE) nas dependências (SCA) |
| | Semgrep | Análise estática de segurança (SAST) com regras OWASP Top 10 |
| `devsecops-avancado.yml` | OWASP ZAP | Análise dinâmica (DAST) da aplicação rodando |
| | **Bearer** | SAST com foco em **privacidade**: fluxo de dados pessoais e riscos de vazamento |
| | Trivy (SBOM) | Inventário de dependências em CycloneDX |

O Bearer foi escolhido porque analisa o código do ponto de vista dos **dados pessoais**: identifica quais dados pessoais o sistema trata e aponta padrões de código que podem expô-los, como injeção, log de dado sensível ou envio a terceiros. Isso se alinha diretamente à LGPD, que exige demonstrar medidas técnicas de proteção (Art. 6º, X; Art. 46).

**Cadeia de suprimentos do próprio pipeline:** o Bearer é baixado numa **versão fixa** com o **SHA-256 conferido** contra o arquivo de checksums oficial, e as regras vêm de um **commit fixo** do repositório oficial. As *actions* do GitHub são referenciadas pelo hash do commit, não por *tag*. Assim, uma ferramenta de segurança comprometida na origem não entra silenciosamente no pipeline (NIST SP 800-218, SSDF, prática PS.3 e PW.4; OWASP Top 10 A08 — *Software and Data Integrity Failures*).

O job **bloqueia o build** se houver achado de severidade crítica ou alta.

---

# 7. Achado 1 — padrão de injeção de SQL (corrigido)

**Achado:** regra de injeção de SQL do conjunto oficial do Bearer (CWE-89) em `app/Support/RelatorioAnalitico.php`.

**Código antes da correção:** o nome da coluna de agrupamento chegava por **parâmetro** e era colado dentro do SQL:

```php
private function exerciciosAgrupadosPor(string $coluna): Collection
{
    return RegistroExercicioRealizado::query()
        // ...
        ->groupBy($coluna)
        ->selectRaw("$coluna as chave, count(*) as feitos, ...");
}
```

**Análise:** no uso real, a função só era chamada com uma constante (`'registro_evolucaos.crianca_id'`), então **não havia** caminho para um usuário controlar a coluna e o ataque não era explorável naquele momento. Ainda assim o achado foi tratado como **verdadeiro**: o padrão, uma função que interpola uma string recebida dentro de `selectRaw`, é perigoso por construção. Bastaria um uso futuro com um valor vindo da requisição, como um filtro "agrupar por..." no relatório, para abrir uma injeção de SQL. O *binding* de parâmetros não protege identificadores (nome de coluna), só valores.

**Correção (commit `2338cde`):** a função passou a ter a coluna **fixa no código** (`exerciciosPorCrianca()`), sem nenhuma parte variável no SQL. A regra deixou de disparar porque o risco deixou de existir, não porque foi silenciada.

**Lição para o relatório:** uma ferramenta SAST aponta **padrões**, não explorações. A decisão correta diante de um padrão inseguro não explorável hoje é eliminá-lo, porque o custo é baixo e o risco futuro é real (OWASP *SQL Injection Prevention Cheat Sheet*: identificadores dinâmicos só a partir de uma lista fixa no código).

---

# 8. Achado 2 — falso positivo documentado

**Achado:** regra `php_symfony_sql_injection` (CWE-89) em `app/Support/ArquivosPrivados.php`, na chamada `self::disco()->delete($seguro)`.

**Análise:** a regra casa qualquer método chamado `delete()` que receba um valor vindo do banco de dados e só reconhece como "sanitizadores" funções de banco (`quote`, `setParameter`). Mas `Filesystem::delete()` do Laravel **apaga um arquivo** do disco ou do bucket e **não executa SQL**. Não existe injeção de SQL possível ali.

O risco **real** equivalente para arquivos é outro: *path traversal* (CWE-22), ou seja, apagar um arquivo fora da pasta esperada. Esse risco foi **mitigado** antes de o achado ser marcado como falso positivo (seção 5): `caminhoValido()` só aceita o formato gerado pelo sistema, e o teste `test_caminho_adulterado_no_banco_nao_e_entregue_nem_apagado` comprova o bloqueio.

**Registro (`bearer.ignore`, na raiz do repositório):** o Bearer lê esse arquivo automaticamente. Cada entrada traz a impressão digital do achado, **justificativa técnica, autor e data**:

```json
{
  "48134fa7470180fb74e33a5639fa459d_0": {
    "author": "Daniel Biondi",
    "comment": "Falso positivo (php_symfony_sql_injection, CWE-89) ... a chamada e Filesystem::delete() do Laravel, que apaga um ARQUIVO do disco/bucket, nao executa SQL. ... O risco real equivalente para arquivos (path traversal, CWE-22) esta mitigado ... Revisar se a funcao apagar() mudar.",
    "false_positive": true,
    "ignored_at": "2026-11-13T06:00:00Z"
  }
}
```

**Por que isso é boa prática de DevSecOps, e não "esconder o problema":**

1. **Verificar antes de ignorar.** O achado foi analisado no código, e o risco real vizinho (CWE-22) foi corrigido e testado.
2. **Ignorar de forma estreita.** A impressão digital vale para **aquele** achado, naquela linha. Um novo `delete()` em outro lugar volta a ser analisado. A alternativa, desligar a regra inteira, cegaria o pipeline para injeções reais.
3. **Rastreabilidade.** A justificativa fica versionada no Git, com autor e data, e passa por revisão como qualquer código (NIST SP 800-218, prática RV.2: analisar e priorizar vulnerabilidades encontradas).
4. **Condição de revisão.** O comentário diz quando a decisão perde a validade ("revisar se a função apagar() mudar").
5. **O build continua bloqueante.** Achados críticos e altos não ignorados continuam impedindo o merge.

Falsos positivos são inerentes a ferramentas SAST, que trocam precisão por cobertura. O que diferencia um processo maduro é a **triagem documentada**: cada achado termina como corrigido, mitigado ou falso positivo justificado, nunca como ignorado em silêncio.

---

# 9. Relação com a LGPD (Art. 11 e Art. 14)

| Dispositivo | Como este módulo atende |
|---|---|
| **Art. 6º, III** (necessidade) | Nome original do arquivo descartado; foto antiga apagada; família vê só os vídeos dos exercícios da própria criança |
| **Art. 6º, VII** (segurança) e **Art. 46** | Arquivos fora da raiz web, bucket privado, link assinado de 5 minutos, `nosniff`, validação de caminho |
| **Art. 6º, X** (responsabilização) | Pipeline com análise de privacidade (Bearer) e triagem documentada dos achados |
| **Art. 11** (dado sensível) | A lista de exercícios atribuídos revela a dificuldade de fala; por isso o vídeo segue a autorização do exercício e não é público |
| **Art. 14** (criança) | A família acessa apenas o material de orientação da própria criança; nenhuma URL de arquivo é adivinhável ou permanente |
| **Art. 46, §2º** (*privacy by design*) | Ponto único de acesso a arquivos (`ArquivosPrivados`), que torna impossível um controller esquecer a regra |

---

# 10. Ativos, ameaças e contramedidas

| Ativo | Ameaça | Contramedida |
|---|---|---|
| Vídeos e fotos | Acesso direto por URL pública | Disco privado/bucket privado; entrega só pela rota com Policy |
| Vídeos (bucket) | Link copiado ou vazado reutilizado | Link assinado de 5 minutos |
| Servidor | Upload de arquivo executável ou malicioso | Allowlist de MIME e extensão, limite de tamanho, nome aleatório, fora da raiz web, `nosniff` |
| Arquivos do servidor (`.env` etc.) | *Path traversal* via caminho adulterado (CWE-22) | `caminhoValido()` com regex de formato fixo |
| Banco de dados | Injeção de SQL por identificador dinâmico (CWE-89) | Colunas fixas no código; valores sempre por *binding* |
| Pipeline | Ferramenta de segurança adulterada na origem | Versão fixa, SHA-256 conferido, commits fixos de regras e *actions* |
| Pipeline | Falso positivo tratado como "ignorar tudo" | `bearer.ignore` por impressão digital, com justificativa, autor e data |

---

# 11. Testes automatizados (evidências)

| Regra | Teste |
|---|---|
| Disco local entrega direto | `ArquivosPrivadosTest::test_no_disco_local_o_video_e_entregue_direto` |
| Bucket usa link assinado e temporário | `ArquivosPrivadosTest::test_no_bucket_o_video_vai_para_link_assinado_e_temporario` |
| A Policy vale antes do link assinado | `ArquivosPrivadosTest::test_no_bucket_a_policy_continua_valendo_antes_do_link` |
| Caminho adulterado não é entregue nem apagado | `ArquivosPrivadosTest::test_caminho_adulterado_no_banco_nao_e_entregue_nem_apagado` |
| Vídeo privado; só quem vê o exercício assiste | `FonoaudiologoFluxoTest::test_video_fica_privado_e_so_quem_pode_ver_o_exercicio_assiste` |
| Arquivo que não é vídeo é recusado | `FonoaudiologoFluxoTest::test_arquivo_que_nao_e_video_e_recusado` |
| Foto privada; cada um vê só a própria | `PerfilFonoaudiologoTest::test_foto_fica_privada_e_cada_um_ve_so_a_propria` |
| Arquivo que não é imagem é recusado | `PerfilFonoaudiologoTest::test_arquivo_que_nao_e_imagem_e_recusado_como_foto` |

---

# 12. Checklist

| Item | Implementação | Status |
|---|---|---|
| A.1 — Arquivos fora da raiz pública | `storage/app/private` ou bucket privado | Concluído |
| A.2 — Disco configurável sem mudar código | `ECOA_DISCO_ARQUIVOS` | Concluído |
| A.3 — Autorização antes da entrega | Policies + `ArquivosPrivados::responder` | Concluído |
| A.4 — Link assinado de curta duração | 5 minutos | Concluído |
| A.5 — Validação de upload | MIME, extensão, tamanho, dimensões | Concluído |
| A.6 — Proteção contra path traversal | `caminhoValido()` | Concluído |
| A.7 — Achado CWE-89 corrigido | Commit `2338cde` | Concluído |
| A.8 — Falso positivo documentado | `bearer.ignore` | Concluído |

---

# 13. Referências

BRASIL. **Lei nº 13.709, de 14 de agosto de 2018**. Lei Geral de Proteção de Dados Pessoais (LGPD). Brasília, DF: Presidência da República, 2018.

MITRE. **CWE-22**: Improper Limitation of a Pathname to a Restricted Directory ('Path Traversal'). Disponível em: https://cwe.mitre.org/data/definitions/22.html.

MITRE. **CWE-89**: Improper Neutralization of Special Elements used in an SQL Command ('SQL Injection'). Disponível em: https://cwe.mitre.org/data/definitions/89.html.

NATIONAL INSTITUTE OF STANDARDS AND TECHNOLOGY (NIST). **SP 800-218**: Secure Software Development Framework (SSDF) Version 1.1. Gaithersburg: NIST, 2022.

NATIONAL INSTITUTE OF STANDARDS AND TECHNOLOGY (NIST). **SP 800-53 Rev. 5**: Security and Privacy Controls for Information Systems and Organizations. Gaithersburg: NIST, 2020. Controles SI-10 (*Information Input Validation*) e SA-11 (*Developer Testing and Evaluation*).

NATIONAL INSTITUTE OF STANDARDS AND TECHNOLOGY (NIST). **SP 800-63B**: Digital Identity Guidelines — Authentication and Lifecycle Management. Gaithersburg: NIST, 2017.

OWASP FOUNDATION. **File Upload Cheat Sheet**. Disponível em: https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html.

OWASP FOUNDATION. **SQL Injection Prevention Cheat Sheet**. Disponível em: https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html.

OWASP FOUNDATION. **OWASP Top 10:2021** — A03 Injection; A08 Software and Data Integrity Failures. 2021.

OWASP FOUNDATION. **OWASP DevSecOps Guideline**. Disponível em: https://owasp.org/www-project-devsecops-guideline/.
