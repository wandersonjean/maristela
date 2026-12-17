<?php
use \block_maristtela\completion;

require_once('../../../config.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->dirroot . '/blocks/maristtela/lib.php');

global $DB, $PAGE;

if (get_config('block_maristtela', 'restrictusage') !== "0") {
    require_login();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $CFG->wwwroot");
    die();
}

$body = json_decode(file_get_contents('php://input'), true);
$message = clean_param($body['message'], PARAM_NOTAGS);
$history = clean_param_array($body['history'], PARAM_NOTAGS, true);
$block_id = clean_param($body['blockId'], PARAM_INT, true);
$thread_id = clean_param($body['threadId'], PARAM_NOTAGS, true);

// Para não vazarmos informações para o cliente, como a chave da API, o bloco faz uma solicitação à API incluindo seu ID
// Em seguida, podemos consultar esse bloco específico para extrair seus dados de configuração
$instance_record = $DB->get_record('block_instances', ['blockname' => 'maristtela', 'id' => $block_id], '*');
if (!$instance_record) {
    http_response_code(400);
    echo json_encode(['error' => ['message' => 'Bloco invalido.']]);
    die();
}
$instance = block_instance('maristtela', $instance_record);

$context = context::instance_by_id($instance_record->parentcontextid);
try {
    $context = $context->get_course_context();
} catch (Exception $e) {}

$PAGE->set_context($context);

$block_settings = [];
$setting_names = [ 
    'prompt',
    'instructions',
    'username', 
    'assistantname', 
    'apikey', 
    'model', 
    'maxlength', 
    'assistant'
];
foreach ($setting_names as $setting) {
    if ($instance->config && property_exists($instance->config, $setting)) {
        $block_settings[$setting] = $instance->config->$setting ? $instance->config->$setting : "";
    } else {
        $block_settings[$setting] = "";
    }
}

$model = get_config('block_maristtela', 'model');
$api_type = get_config('block_maristtela', 'type') ?: 'chat';
$engine_class = "\block_maristtela\completion\\$api_type";

$completion = new $engine_class(...[$model, $message, $history, $block_settings, $thread_id]);
$response = $completion->create_completion($PAGE->context);

// Formatar o markdown de cada mensagem de conclusão em HTML.
$response["message"] = format_text($response["message"], FORMAT_MARKDOWN, ['context' => $context]);

// Registrar a mensagem
log_message($message, $response['message'], $context, $thread_id, json_encode($history));

$response = json_encode($response);
echo $response;
