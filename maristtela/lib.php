<?php

defined('MOODLE_INTERNAL') || die();

/**
 * Retorna o tipo de interface configurado (chat/assistant).
 */
function get_type_to_display() {
    $stored_type = get_config('block_maristtela', 'type');
    return !empty($stored_type) ? $stored_type : 'chat';
}

/**
 * Busca assistentes configurados (id => nome).
 */
function fetch_assistants_array($block_id = null) {
    global $DB;

    $assistants = [];
    if ($DB->get_manager()->table_exists('block_maristtela_assistants')) {
        $records = $DB->get_records('block_maristtela_assistants', [], 'name ASC', 'id, name');
        foreach ($records as $r) {
            $assistants[$r->id] = $r->name;
        }
    }
    return $assistants;
}

/**
 * Registra a interação no banco.
 */
function log_message($usermessage, $airesponse, $context, $threadid = null, $history = null) {
    global $USER, $DB;

    // Respeita a configuracao "Ativar registro" (padrao: ativado).
    $logging = get_config('block_maristtela', 'logging');
    if ($logging !== false && $logging !== null && (string)$logging === '0') {
        return;
    }

    if (!$context || !isset($context->id)) {
        $context = context_system::instance();
    }

    $record = (object)[
        'userid'      => (int)($USER->id ?? 0),
        'usermessage' => mb_substr((string)$usermessage, 0, 65000), // evita estouro
        'airesponse'  => mb_substr((string)$airesponse, 0, 65000),  // idem
        'contextid'   => (int)$context->id,
        'timecreated' => time()
    ];

    // Adiciona colunas opcionais apenas se existirem.
    try {
        $columns = $DB->get_columns('block_maristtela_log');
        if (!empty($threadid) && isset($columns['threadid'])) {
            $record->threadid = (string)$threadid;
        }
        if (!empty($history) && isset($columns['history'])) {
            $record->history = (string)$history;
        }
    } catch (\Throwable $e) {
        // ignora erros ao checar colunas
    }

    try {
        $DB->insert_record('block_maristtela_log', $record, false);
    } catch (\Throwable $e) {
        debugging("Erro ao salvar log_message: " . $e->getMessage(), DEBUG_DEVELOPER);
    }
}


/**
 * Lista de modelos disponiveis para o tipo de interface "chat" (usada em settings.php).
 *
 * @return array ['models' => [id => nome]]
 */
function get_models() {
    return ['models' => [
        'gpt-3.5-turbo' => 'gpt-3.5-turbo',
        'gpt-4o-mini'   => 'gpt-4o-mini',
        'gpt-4o'        => 'gpt-4o',
    ]];
}

/**
 * Condicao SQL que limita os registros de log ao curso informado (incluindo
 * contextos filhos, como blocos e modulos do curso). Para o curso do site
 * (SITEID) nao ha restricao.
 *
 * @param int $courseid ID do curso
 * @param string $alias Alias da tabela block_maristtela_log na consulta
 * @return array [string $sql, array $params]
 */
function block_maristtela_scope_sql(int $courseid, string $alias = 'ocl'): array {
    global $DB;

    if ($courseid <= SITEID) {
        return ['1=1', []];
    }
    $coursecontext = context_course::instance($courseid);
    $like = $DB->sql_like('ctxscope.path', ':scopepath');
    $sql = "{$alias}.contextid IN (SELECT ctxscope.id FROM {context} ctxscope
                                    WHERE ctxscope.id = :scopectx OR $like)";
    return [$sql, [
        'scopectx'  => $coursecontext->id,
        'scopepath' => $DB->sql_like_escape($coursecontext->path) . '/%',
    ]];
}

/**
 * Faz uma chamada de chat completion a OpenAI usando a chave configurada no plugin.
 * Usada pela area de gestao (relatorios). A chave nunca fica no codigo.
 *
 * @param array $messages Mensagens no formato role/content
 * @param int $maxtokens Limite de tokens da resposta
 * @return string Texto da resposta ou mensagem de erro iniciada por "ERRO:"
 */
function block_maristtela_openai_chat(array $messages, int $maxtokens = 500): string {
    $apikey = get_config('block_maristtela', 'apikey');
    if (empty($apikey)) {
        return 'ERRO: a chave da API nao foi configurada. Informe-a em Administracao do site > Plugins > Blocos > Maristela.';
    }
    $model = get_config('block_maristtela', 'reportmodel');
    if (empty($model)) {
        $model = 'gpt-3.5-turbo';
    }

    $curl = new \curl();
    $curl->setopt([
        'CURLOPT_HTTPHEADER' => [
            'Authorization: Bearer ' . $apikey,
            'Content-Type: application/json',
        ],
        'CURLOPT_TIMEOUT' => 60,
    ]);
    $raw = $curl->post('https://api.openai.com/v1/chat/completions', json_encode([
        'model' => $model,
        'messages' => $messages,
        'max_tokens' => $maxtokens,
        'temperature' => 0.7,
    ]));
    $data = json_decode((string)$raw, true);

    if (!empty($data['error']['message'])) {
        return 'ERRO: ' . $data['error']['message'];
    }
    if (isset($data['choices'][0]['message']['content'])) {
        return trim($data['choices'][0]['message']['content']);
    }
    return 'ERRO: resposta invalida da API.';
}
