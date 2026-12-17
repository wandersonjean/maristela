# Maristela - bloco de chat com IA para Moodle

Bloco do Moodle (`block_maristtela`) que coloca a **Maristela**, assistente virtual de programação, dentro dos cursos. O estudante conversa com a assistente no próprio Moodle e o professor acompanha tudo em uma **área de gestão** com painel de interações, perguntas à IA sobre os dados e análise qualitativa das respostas.

<p align="center">
  <img src="maristtela/pix/maristela.png" alt="Maristela" width="220">
</p>

> **Atenção: é preciso ter uma chave de API (API key) da OpenAI para usar o plugin.**
> Sem a chave, o bloco mostra apenas o aviso de chave ausente e **nada funciona**: nem o chat do estudante, nem as perguntas à IA e a análise de acurácia da área de gestão. A chave é de uma conta OpenAI com faturamento ativo (a API é paga por uso). Crie a sua em <https://platform.openai.com/api-keys> e informe-a nas configurações do plugin (veja [Instalação](#instalação)). **Nunca coloque a chave no código nem a envie para o GitHub.**

## Sumário

- [Telas](#telas)
- [Requisitos](#requisitos)
- [Instalação](#instalação)
- [Configurações](#configurações)
- [Área de gestão](#área-de-gestão)
- [Privacidade e LGPD](#privacidade-e-lgpd)
- [Segurança](#segurança)
- [Revisão e pendências](#revisão-e-pendências)

## Telas

> As capturas foram feitas em um Moodle 4.5 de teste, com **dados fictícios** (curso, professora e alunos de exemplo). Como o ambiente de captura não tinha chave de API, as **respostas da IA nos prints foram simuladas** (chat e perguntas da área de gestão). Na instalação real elas vêm da OpenAI.

### Chat do estudante

| Bloco no curso | Conversa | Janela expandida |
|---|---|---|
| ![Bloco vazio](docs/screenshots/01-bloco-chat-vazio.png) | ![Conversa](docs/screenshots/02-bloco-chat-conversa.png) | ![Expandido](docs/screenshots/03-bloco-chat-expandido.png) |

### Área de gestão (professores e gestores)

**Painel geral:** perguntas frequentes clicáveis, campo "Pergunte à Maristela sobre os dados" e indicadores.

![Painel geral](docs/screenshots/04-gestao-painel-geral-topo.png)

**Pergunte à Maristela sobre os dados:** a IA responde com base nas mensagens dos estudantes do curso.

![Pergunte à Maristela](docs/screenshots/05-gestao-pergunte-a-maristela.png)

**Painel completo:** palavras frequentes, horário de pico, quem mais interage, usuários por dia e tabela de interações com exportação.

![Painel completo](docs/screenshots/06-gestao-painel-geral-completo.png)

**Filtro por nível de engajamento:**

![Filtro por nível](docs/screenshots/07-gestao-filtro-nivel-engajamento.png)

**Análise qualitativa:** cada interação vira um cartão e o botão "Analisar Resposta" classifica a acurácia da resposta da IA.

![Análise qualitativa](docs/screenshots/08-gestao-analise-qualitativa.png)

**Acesso restrito:** quem não tem a permissão `block/maristtela:viewreport` (por exemplo, um estudante) não abre a área de gestão.

![Acesso restrito](docs/screenshots/10-gestao-acesso-restrito.png)

### Configurações do administrador

A chave de API fica mascarada no campo.

![Configurações](docs/screenshots/09-admin-configuracoes.png)

## Requisitos

| Item | Detalhe |
|---|---|
| Moodle | 4.0 ou superior (`requires = 2022041600`). Testado no 4.5 |
| PHP | O exigido pela sua versão do Moodle |
| Chave de API da OpenAI | **Obrigatória.** Conta com faturamento ativo |
| Internet no servidor | O Moodle precisa alcançar `api.openai.com` (HTTPS) |
| Navegador | Acesso a `cdn.jsdelivr.net` para os gráficos (Chart.js) da área de gestão |

## Instalação

1. Copie a pasta `maristtela` deste repositório para dentro de `blocks/` do seu Moodle, ficando `blocks/maristtela`. O nome da pasta precisa ser exatamente `maristtela`.
2. Entre como administrador e acesse **Administração do site > Notificações** para o Moodle instalar o plugin (cria a tabela `block_maristtela_log`).
3. Vá em **Administração do site > Plugins > Blocos > Maristela Plugin - UnB** e preencha:
   - **API Key:** cole a sua chave da OpenAI (**obrigatório**).
   - **Tipo de API:** `chat` (o mais simples de configurar), `assistant` ou `azure`.
   - Demais opções na seção [Configurações](#configurações).
4. Abra um curso, ative a edição e **adicione o bloco "Maristela Plugin - UnB"**.
5. Para a área de gestão, acesse `https://SEU-MOODLE/blocks/maristtela/report.php?courseid=ID_DO_CURSO` (veja [Área de gestão](#área-de-gestão)).

Pela linha de comando, a atualização do banco também pode ser feita com `php admin/cli/upgrade.php`.

## Configurações

| Opção | Para que serve |
|---|---|
| **API Key** | Chave da OpenAI (ou do Azure OpenAI). Obrigatória. Campo mascarado |
| **Tipo de API** | `chat` (Chat Completions), `assistant` (Assistants API da OpenAI) ou `azure` (Azure OpenAI) |
| **Ativar registro** | Grava as conversas no banco. É isso que alimenta a área de gestão. Padrão: ativado |
| **Modelo da área de gestão** | Modelo usado nas perguntas sobre os dados e na análise de acurácia. Padrão: `gpt-3.5-turbo` |
| **Imagem da Maristela (URL)** | Imagem exibida abaixo do chat. Se vazio, usa `pix/maristela.png` (já incluída) |
| **Restringir uso a usuários logados** | Exige login para usar o chat. Padrão: ativado |
| **Nome do assistente / do usuário** | Nomes exibidos nas mensagens |
| **Prompt de início** | Instrução inicial enviada à IA (tipo `chat`) |
| **Modelo** e **Comprimento máximo** | Modelo e limite de tokens da resposta do chat |

Cada instância do bloco também pode sobrescrever algumas opções quando a configuração por instância estiver habilitada.

## Área de gestão

É a parte do plugin voltada a professores e gestores: ela transforma o histórico de conversas dos estudantes com a Maristela em informação para acompanhar a turma.

### Quem acessa

A área exige a permissão **`block/maristtela:viewreport`**, concedida por padrão aos papéis **Professor**, **Professor editor** e **Gerente**. Estudantes recebem a mensagem de acesso negado.

O relatório é **por curso**: o professor vê apenas as conversas do **seu curso** (incluindo blocos e atividades dentro dele). Gerentes com acesso ao curso do site (`courseid=1`) veem tudo.

### Como abrir

`/blocks/maristtela/report.php?courseid=ID_DO_CURSO`

Para facilitar, você pode colocar esse endereço como link em um bloco HTML do curso ou em um rótulo. O administrador também encontra a página em **Administração do site > Relatórios**.

### Aba "Painel Geral"

- **Pergunte à Maristela sobre os dados:** campo de texto e **10 perguntas frequentes clicáveis**, organizadas por tema (Engajamento, Dificuldades, Perfis, Progresso, Comportamento, Feedback, Sugestões e Monitoramento). Ao clicar, a pergunta é enviada à IA, que responde com base nas **últimas 100 mensagens** dos estudantes do curso.
- **Palavras frequentes:** gráfico de pizza com as 10 palavras mais usadas nas perguntas.
- **Horário de pico:** hora do dia com mais interações.
- **Mais interações:** os 5 estudantes que mais conversam com a assistente.
- **Usuários por dia:** escolha uma data e veja quantos estudantes diferentes interagiram.
- **Tabela de interações:** estudante, nível de engajamento, mensagem, resposta da IA, contexto e horário. Pode ser ordenada, paginada e **baixada** (CSV, Excel, ODS, JSON, HTML etc.).
- **Filtro por nível de engajamento:** mostra só os estudantes de uma faixa.

| Nível | Interações |
|---|---|
| 🥉 Iniciante Curioso | 1 a 5 |
| 🥈 Explorador Dedicado | 6 a 15 |
| 🥇 Conversador Engajado | 16 a 30 |
| 💎 Colaborador Assíduo | 31 a 50 |
| 🏆 Embaixador Maristela | 51 ou mais |

### Aba "Análise Qualitativa da IA"

Lista cada interação como um cartão (pergunta do estudante e resposta da Maristela). O botão **Analisar Resposta** pede à OpenAI que classifique a resposta como **Precisa** (✅) ou **Imprecisa** (❌), ajudando o professor a achar respostas que merecem revisão.

### Custos e limites

- Cada **pergunta à IA** e cada **análise de acurácia** gera uma chamada à API da OpenAI e consome créditos da **sua** conta.
- As perguntas sobre os dados enviam à OpenAI até 100 mensagens de estudantes (veja [Privacidade e LGPD](#privacidade-e-lgpd)).
- Se a chave estiver ausente ou inválida, a área de gestão continua mostrando os indicadores e a tabela, mas as respostas da IA retornam uma mensagem de erro explicando o motivo.

## Privacidade e LGPD

- O plugin **registra** as mensagens dos estudantes e as respostas da IA (usuário, texto, contexto e horário). Informe isso aos estudantes e responsáveis e mantenha a opção **Ativar registro** de acordo com a sua base legal.
- O conteúdo das conversas é **enviado à OpenAI** (chat e área de gestão). Revise os termos da OpenAI e a política de privacidade da sua instituição.
- O plugin implementa o **provedor de privacidade do Moodle** (exportação e exclusão de dados do usuário).
- Desmarcar **Ativar registro** interrompe a gravação de novas conversas (e, portanto, a alimentação da área de gestão).

## Segurança

- A chave de API é guardada **somente** na configuração do plugin (campo mascarado). Não existe chave no código.
- Se uma chave já esteve escrita em código ou arquivo compartilhado, **revogue-a** no painel da OpenAI e gere outra.
- As rotas de IA da área de gestão exigem login, permissão no curso e token de sessão (`sesskey`).

## Revisão e pendências

A lista completa do que foi corrigido na revisão e do que ainda está pendente está em [`docs/REVISAO.md`](docs/REVISAO.md).

## Estrutura

```
maristtela/
  block_maristtela.php   bloco (chat)
  settings.php           configurações do administrador
  report.php             área de gestão (rotas e abas)
  tabs/                  abas Painel Geral e Análise Qualitativa
  classes/               relatório, engines de IA (chat, assistant, azure), privacidade
  api/                   endpoints do chat
  amd/                   JavaScript do chat (src e build)
  db/                    tabelas, upgrade e permissões
  lang/                  textos
  pix/                   ícones e imagem da Maristela
  interacoes.php         versão antiga do relatório (mantida por compatibilidade)
docs/
  screenshots/           capturas usadas neste README
  REVISAO.md             revisão do código
```

## Licença

A definir pelo autor. Plugins do Moodle costumam adotar a GPL v3 ou posterior.
