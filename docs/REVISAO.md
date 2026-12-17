# Revisão do plugin Maristela (block_maristtela)

Revisão do código recebido (versão 1.0.7) com testes em um Moodle 4.5 de teste. Resultado: versão **1.1.0**.

## Corrigido nesta revisão

### Crítico

| # | Problema | Onde | Correção |
|---|---|---|---|
| 1 | **Chave de API da OpenAI escrita no código** | `interacoes.php` | Removida. Passou a ler a chave da configuração do plugin. **A chave antiga deve ser revogada na OpenAI** |
| 2 | Rotas AJAX da área de gestão (`ajax_pergunta` e `analyze_log_id`) rodavam só com `require_login()`, antes da checagem de permissão. Qualquer usuário logado, inclusive estudante, podia pedir análise de todas as conversas e gastar créditos da chave | `report.php` | Login e `require_capability` agora vêm antes de qualquer rota; as rotas exigem `sesskey` |
| 3 | Vazamento entre cursos: a aba de análise e o painel somavam as conversas de **todos** os cursos, mesmo para professor de um curso só | `tabs/analysis.php`, `tabs/general.php`, `classes/report.php`, `report.php` | Novo filtro `block_maristtela_scope_sql()` limita os dados ao curso do relatório (e contextos filhos) |

### Bugs

| # | Problema | Onde | Correção |
|---|---|---|---|
| 4 | Filtro por nível de engajamento quebrava com "Tipos de parâmetros misturados na consulta SQL" | `classes/report.php` | Parâmetros nomeados em `get_in_or_equal` |
| 5 | Página de configurações falhava (função `get_models()` inexistente) e o modelo padrão `text-davinci-003` não existe mais | `settings.php`, `lib.php` | `get_models()` criada; padrão `gpt-3.5-turbo` |
| 6 | Análise de acurácia sempre mostrava ❌: o prompt devolve "Precisa/Imprecisa" e o ícone comparava com "Acurada" | `tabs/analysis_functions.php` | Comparação corrigida (✅ / ❌ / ❓) |
| 7 | Perguntas frequentes enviavam à IA o texto da etiqueta junto da pergunta (ex.: "Engajamento Quais alunos...") | `tabs/general.php` | Envia só a pergunta (`data-question`) |
| 8 | Coluna "Resposta da IA" mostrava tags HTML cruas (`<p>...`) | `classes/report.php` | Renderiza o HTML com `format_text` |
| 9 | Imagem da Maristela apontava para uma URL do ibb.co que **não existe mais** (aparecia "image not found" dentro do bloco) | `block_maristtela.php` | Imagem passou a ser configurável; usa `pix/maristela.png` (incluída) |
| 10 | Mensagem de acesso negado aparecia como `[[maristela:viewreport]]` (faltavam as strings das permissões) | `lang/en/block_maristtela.php` | Strings `maristtela:*` adicionadas |
| 11 | Textos de privacidade com chaves diferentes das usadas pelo provedor | `lang/en/block_maristtela.php` | Chaves `privacy:metadata:maristtela_log*` adicionadas |
| 12 | Código-fonte `amd/src/lib.js` usava ids diferentes do template e do build (`maristtela_*` x `openai_*`). Recompilar com grunt quebraria o chat | `amd/src/lib.js` | Fonte alinhada ao build |
| 13 | `view.php` chamava métodos inexistentes e não checava permissão | `view.php` | Arquivo removido |
| 14 | Variável indefinida `$id` e linha solta em `api/completion.php`; falha se o bloco não existe | `api/completion.php` | Resposta 400 com JSON de erro |

### Segurança e privacidade

- Nomes do assistente e do usuário eram injetados em `<script>` e CSS sem escape (XSS pela configuração): agora usam `json_encode` e escape de CSS.
- O registro das conversas ignorava a opção "Ativar registro" (a opção nem existia nas configurações): agora existe e é respeitada.
- A chave de API passou a ser campo mascarado (`admin_setting_configpasswordunmask`).
- O modelo usado pela área de gestão deixou de ser fixo no código (nova opção "Modelo da área de gestão").

## Pendências (não alteradas)

1. **Revogar a chave de API antiga** na OpenAI e gerar uma nova (a chave estava em texto no código).
2. `api/completion.php` e `api/thread.php` não validam `sesskey` (o JavaScript do chat compilado não o envia). Recomendado: enviar `sesskey` no `amd/src/lib.js`, recompilar o `amd/build` com grunt e validar com `require_sesskey()`.
3. `api/thread.php` deixa qualquer usuário logado ler qualquer thread da OpenAI pelo id (tipo `assistant`). Vincular a thread ao usuário no banco.
4. `lib.js` exibe com `innerHTML` o texto que o próprio usuário digita (auto XSS). Usar `textContent` para mensagens do usuário.
5. `db/install.xml` e `db/upgrade.php` não têm as colunas `threadid` e `history` que `log_message()` tenta gravar (hoje são ignoradas). Criar o passo de upgrade ou remover o código.
6. `classes/completion/assistant.php` repete a consulta ao status do run para sempre se ele falhar ou expirar. Adicionar limite de tempo e tratamento de `failed/cancelled/expired`.
7. A contagem de níveis de engajamento (`badgelevel`) considera todos os cursos. Restringir ao curso.
8. `interacoes.php` é uma versão antiga e duplicada do relatório (sem uso no plugin). Considere removê-la.
9. O plugin só fala com a OpenAI e o Azure OpenAI (chamadas HTTP fixas). Para usar outro provedor, criar uma nova engine em `classes/completion/`.
10. Textos em `lang/en/` estão em português; o ideal é ter `lang/pt_br/` e deixar `lang/en/` em inglês.
11. Definir a licença do repositório.
