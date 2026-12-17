<?php
/**
 * Area de gestao do bloco Maristela: painel de interacoes, analise qualitativa
 * e pergunta a IA sobre as conversas dos estudantes.
 *
 * @package    block_maristtela
 */

require_once('../../config.php');
require_once($CFG->libdir . '/tablelib.php');
require_once($CFG->dirroot . '/blocks/maristtela/lib.php');
require_once($CFG->dirroot . '/blocks/maristtela/classes/report.php');

use \block_maristtela\report;

global $DB, $PAGE, $OUTPUT;

$courseid = required_param('courseid', PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);

$PAGE->set_url(new moodle_url('/blocks/maristtela/report.php', ['courseid' => $courseid]));

// Login e permissao SEMPRE antes de qualquer rota (inclusive as rotas AJAX).
$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
require_login($course);
$context = context_course::instance($course->id);
require_capability('block/maristtela:viewreport', $context);

// Rota AJAX: "Pergunte a Maristela sobre os dados".
$pergunta_ajax = optional_param('ajax_pergunta', '', PARAM_TEXT);
if (!empty($pergunta_ajax)) {
    require_sesskey();
    list($scopesql, $scopeparams) = block_maristtela_scope_sql($courseid, 'ocl');
    $mensagens_log = $DB->get_fieldset_sql(
        "SELECT ocl.usermessage
           FROM {block_maristtela_log} ocl
          WHERE $scopesql
       ORDER BY ocl.timecreated DESC",
        $scopeparams, 0, 100);

    $messages = [['role' => 'system', 'content' => 'Você é um assistente que analisa interações de estudantes no Moodle. Responda a pergunta do professor com base nas mensagens.']];
    foreach (array_reverse($mensagens_log) as $msg) {
        $clean = trim(strip_tags($msg));
        if ($clean !== '') {
            $messages[] = ['role' => 'user', 'content' => 'Mensagem de um aluno: ' . $clean];
        }
    }
    $messages[] = ['role' => 'user', 'content' => 'Com base nisso, responda: ' . $pergunta_ajax];

    header('Content-Type: application/json');
    echo json_encode(['resposta' => block_maristtela_openai_chat($messages, 500)]);
    exit;
}

// Rota AJAX: analise qualitativa de uma interacao.
$logid_to_analyze = optional_param('analyze_log_id', 0, PARAM_INT);
if ($logid_to_analyze > 0) {
    require_sesskey();
    list($scopesql, $scopeparams) = block_maristtela_scope_sql($courseid, 'ocl');
    $log = $DB->get_record_sql(
        "SELECT ocl.* FROM {block_maristtela_log} ocl WHERE ocl.id = :logid AND $scopesql",
        ['logid' => $logid_to_analyze] + $scopeparams);
    if ($log) {
        include_once('tabs/analysis_functions.php');
        $classification = classify_ai_response($log->usermessage, $log->airesponse);

        echo '<div class="analysis-section mt-3">';
        echo '<div class="analysis-item"><span class="analysis-icon">' . get_classification_icon('acuracia', $classification['acuracia']) . '</span><span class="analysis-text"><strong>Acurácia da Resposta:</strong> ' . s($classification['acuracia']) . '</span></div>';
        echo '</div>';
    }
    exit;
}

$url = new moodle_url('/blocks/maristtela/report.php', ['courseid' => $courseid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('pluginname', 'block_maristtela'));
$PAGE->set_heading(get_string('pluginname', 'block_maristtela'));

$PAGE->navbar->add($course->shortname, new moodle_url('/course/view.php', ['id' => $course->id]));
$PAGE->navbar->add(get_string('pluginname', 'block_maristtela'));

echo $OUTPUT->header();

?>
<!-- O seu HTML e JavaScript para as abas continua aqui -->
<div class="container-fluid mb-4">
    <h1 class="display-5">📋 Relatório de Interações com a Maristela</h1>
    <p class="lead">Análise das interações dos estudantes com a assistente virtual Maristela.</p>
</div>

<ul class="nav nav-tabs" id="reportTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="general-tab" data-tab-target="#general" type="button" role="tab">📊 Painel Geral</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="analysis-tab" data-tab-target="#analysis" type="button" role="tab">🤖 Análise Qualitativa da IA</button>
    </li>
</ul>

<div class="tab-content" id="reportTabsContent">
    <div class="tab-pane fade show active" id="general" role="tabpanel">
        <?php include_once('tabs/general.php'); ?>
    </div>
    <div class="tab-pane fade" id="analysis" role="tabpanel">
        <?php include_once('tabs/analysis.php'); ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabs = document.querySelectorAll('[data-tab-target]');
    const tabContents = document.querySelectorAll('.tab-pane');
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            const target = document.querySelector(tab.dataset.tabTarget);
            tabContents.forEach(c => c.classList.remove('active', 'show'));
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            target.classList.add('active', 'show');
        });
    });
});
</script>

<?php
echo $OUTPUT->footer();
