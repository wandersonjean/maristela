<?php

require_once('../../../config.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->dirroot . '/blocks/maristtela/lib.php');

if (get_config('block_maristtela', 'restrictusage') !== "0") {
    require_login();
}

$thread_id = required_param('thread_id', PARAM_NOTAGS);
$apikey = get_config('block_maristtela', 'apikey');

$curl = new \curl();
$curl->setopt(array(
    'CURLOPT_HTTPHEADER' => array(
        'Authorization: Bearer ' . $apikey,
        'Content-Type: application/json',
        'OpenAI-Beta: assistants=v2'
    ),
));

$response = $curl->get("https://api.openai.com/v1/threads/$thread_id/messages");
$response = json_decode($response);

if (property_exists($response, 'error')) {
    throw new \Exception($response->error->message);
}

$api_response = [];
$message_list = array_reverse($response->data);

foreach ($message_list as $message) {
    array_push($api_response, [
        "id" => $message->id,
        "role" => $message->role,
        "message" => $message->content[0]->text->value
    ]);
}

$api_response = json_encode($api_response);
echo $api_response;
