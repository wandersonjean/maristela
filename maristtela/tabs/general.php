<?php
/**
 * Conteúdo da aba "Painel Geral".
 * VERSÃO CORRIGIDA: Usa o método centralizado da classe report para configurar a consulta.
 *
 * @package    block_maristtela
 */

defined('MOODLE_INTERNAL') || die();

global $DB, $CFG, $PAGE, $OUTPUT;

// A classe report já foi incluída por report.php.

// 1. Captura dos parâmetros da URL para os links dos filtros e paginação.
$courseid = required_param('courseid', PARAM_INT);
$user = optional_param('user', '', PARAM_TEXT);
$starttime = optional_param('starttime', '', PARAM_TEXT);
$endtime = optional_param('endtime', '', PARAM_TEXT);
$badgelevel = optional_param('badgelevel', 0, PARAM_INT);

// 2. Inicialização da tabela e configuração da consulta.
$table = new \block_maristtela\report(time());
$table->setup_filtered_sql(); // <-- A mágica acontece aqui!

// 3. Configuração final da tabela (URL para filtros/paginação e botões de download).
$baseurl = new moodle_url('/blocks/maristtela/report.php', ['courseid' => $courseid, 'user' => $user, 'starttime' => $starttime, 'endtime' => $endtime, 'badgelevel' => $badgelevel]);
$table->define_baseurl($baseurl);
$table->show_download_buttons_at([TABLE_P_TOP]);

// 4. Renderização da página HTML.
echo '<div class="mt-4">';
echo '<style>
        .engagement-image { max-width: 350px; height: auto; border-radius: .25rem; }
        #daily_user_date { margin-bottom: 10px; }
        #daily_user_display { font-size: 1.5rem; font-weight: 600; }
        .filter-form { display: flex; gap: 10px; align-items: center; margin-top: 1rem; margin-bottom: 1rem; }
        .filter-form .form-control { min-width: 250px; }
        /* Estilo para badges FAQ */
        #faq-list .badge {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 10px;
            color: #fff;
            margin-right: 6px;
            user-select: none;
        }
        #faq-list button.faq-question {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 0;
            border: none;
            background: none;
            color: #00703C;
            cursor: pointer;
            text-align: left;
        }
        #faq-list button.faq-question:hover {
            text-decoration: underline;
            color: #005a29;
        }
      </style>';

// === INÍCIO ADIÇÃO: LISTA FAQ + FORMULÁRIO "PERGUNTE À MARISTELA" ===
echo html_writer::start_div('container-fluid mb-5');
echo html_writer::tag('h3', '💬 Pergunte à Maristela sobre os dados', ['class' => 'card-title mb-3']);

// FAQ clicável acima do textarea com badges coloridas compactas
echo '<div class="mb-3">';
echo '<p><strong>Perguntas frequentes (clique para enviar automaticamente):</strong></p>';
echo '<ul id="faq-list" style="list-style:none; padding-left:0;">';

// FAQ com texto e badge
$faqquestions = [
    ['text' => 'Quais alunos estão mais engajados nas interações com o chatbot?', 'tag' => 'Engajamento', 'color' => '#00703C'],
    ['text' => 'Qual o nível geral de participação dos alunos no curso?', 'tag' => 'Engajamento', 'color' => '#00703C'],
    ['text' => 'Quais são as principais dúvidas dos alunos com base nas interações?', 'tag' => 'Dificuldades', 'color' => '#dc3545'],
    ['text' => 'Existe algum conteúdo que está causando maior dificuldade?', 'tag' => 'Dificuldades', 'color' => '#dc3545'],
    ['text' => 'Qual o perfil predominante dos alunos nas interações?', 'tag' => 'Perfis', 'color' => '#6610f2'],
    ['text' => 'Quais alunos apresentam evolução no aprendizado pelo histórico?', 'tag' => 'Progresso', 'color' => '#20c997'],
    ['text' => 'Há padrões de horários em que os alunos interagem mais?', 'tag' => 'Comportamento', 'color' => '#fd7e14'],
    ['text' => 'Que tipo de feedback a assistente tem fornecido aos alunos?', 'tag' => 'Feedback', 'color' => '#17a2b8'],
    ['text' => 'Quais sugestões os alunos deram para melhorar a interação com o chatbot?', 'tag' => 'Sugestões', 'color' => '#ffc107'],
    ['text' => 'Existe algum aluno com pouca ou nenhuma interação?', 'tag' => 'Monitoramento', 'color' => '#6c757d'],
];

foreach ($faqquestions as $q) {
    echo html_writer::tag('li',
        html_writer::tag('button',
            html_writer::tag('span', s($q['tag']), ['class' => 'badge', 'style' => 'background-color:' . $q['color']])
            . s(' ' . $q['text']),
            ['class' => 'faq-question', 'type' => 'button', 'data-question' => $q['text']]
        ),
        ['style' => 'margin-bottom: 6px;']
    );
}
echo '</ul>';
echo '</div>';

// Formulário textarea e botão com badges FAQ acima do textarea
echo html_writer::start_div('mb-3');
echo html_writer::tag('label', 'Pergunta:', ['for' => 'pergunta_ia_general', 'class' => 'form-label']);

// BADGES FAQ compactas logo acima do textarea e botão
echo '<div class="mb-3">';
$faqbadges = [
    ['color' => '#00703C', 'text' => '#Engajamento'],
    ['color' => '#dc3545', 'text' => '#Dificuldades'],
    ['color' => '#6610f2', 'text' => '#Perfis'],
    ['color' => '#20c997', 'text' => '#Progresso'],
    ['color' => '#fd7e14', 'text' => '#Comportamento'],
    ['color' => '#17a2b8', 'text' => '#Feedback'],
    ['color' => '#ffc107', 'text' => '#Sugestões'],
    ['color' => '#6c757d', 'text' => '#Monitoramento'],
];
foreach ($faqbadges as $badge) {
    echo html_writer::tag('span', s($badge['text']), [
        'style' => 'display:inline-block; margin-right:6px; padding:4px 10px; border-radius:14px; font-size:0.8rem; font-weight:600; color:#fff; background-color:' . $badge['color']
    ]);
}
echo '</div>';

echo html_writer::tag('textarea', '', ['id' => 'pergunta_ia_general', 'class' => 'form-control', 'rows' => 3, 'placeholder' => 'Digite sua pergunta aqui ou clique em uma das perguntas acima...']);
echo html_writer::tag('button', '📨 Perguntar', ['id' => 'btnPerguntarGeneral', 'class' => 'btn btn-primary mt-2']);
echo html_writer::end_div();

echo html_writer::tag('div', '', ['id' => 'resposta_ia_general', 'class' => 'p-3 border bg-light rounded', 'style' => 'white-space: pre-wrap; min-height:150px;']);

echo html_writer::end_div();
// === FIM ADIÇÃO ===

// Lógica para cálculo dos resumos de dados
list($scopesql, $scopeparams) = block_maristtela_scope_sql($courseid, 'ocl');
$logdata = $DB->get_records_sql("SELECT ocl.* FROM {block_maristtela_log} ocl WHERE $scopesql", $scopeparams);
$wordcount = []; $hourcount = array_fill(0, 24, 0); $dailyusers = []; $user_interactions = [];
foreach ($logdata as $row) {
    $words = preg_split('/\s+/', strtolower(strip_tags($row->usermessage ?? '')));
    foreach ($words as $w) { $w = trim($w, ".,!?()[]{}\""); if (mb_strlen($w) > 3) { $wordcount[$w] = ($wordcount[$w] ?? 0) + 1; } }
    $h = (int) date('G', $row->timecreated); $hourcount[$h]++;
    $dia = date('Y-m-d', $row->timecreated);
    $dailyusers[$dia][$row->userid] = true;
    $user_interactions[$row->userid] = ($user_interactions[$row->userid] ?? 0) + 1;
}
arsort($wordcount); $topwords = array_slice($wordcount, 0, 10);
$horapico = !empty($hourcount) && max($hourcount) > 0 ? array_keys($hourcount, max($hourcount))[0] : 'N/A';
arsort($user_interactions); $topusers = array_slice($user_interactions, 0, 5, true);
$usernames = !empty($topusers) ? $DB->get_records_list('user', 'id', array_keys($topusers), '', 'id, firstname, lastname') : [];
$dailyusers_processed = [];
foreach ($dailyusers as $day => $users) {
    $dailyusers_processed[$day] = count($users);
}

// Renderização dos painéis de interação
echo html_writer::start_div('container-fluid mb-5');
echo html_writer::tag('h3', '📊 Painel de Interações', ['class' => 'mb-4']);
echo html_writer::start_div('row g-4 d-flex align-items-stretch');
echo html_writer::start_div('col-lg-4 col-md-6');
echo html_writer::start_div('card h-100');
echo html_writer::div('🔤 Palavras Frequentes', 'card-header fw-bold text-white', ['style' => 'background-color: #00703C;']);
echo html_writer::start_div('card-body d-flex align-items-center justify-content-center');
echo html_writer::tag('canvas', '', ['id' => 'chart_palavras']);
echo html_writer::end_div(); echo html_writer::end_div(); echo html_writer::end_div();
echo html_writer::start_div('col-lg-4 col-md-6');
echo html_writer::start_div('card mb-3', ['style' => 'background-color:#003366; color:white']);
echo html_writer::start_div('card-body text-center'); echo html_writer::tag('h6', '⏰ Horário de Pico', ['class' => 'fw-bold']); echo html_writer::tag('div', "<span class='display-6'>$horapico</span><span class='h6'>h</span>"); echo html_writer::end_div(); echo html_writer::end_div();
echo html_writer::start_div('card mb-3', ['style' => 'background-color:#00703C; color:white']);
echo html_writer::start_div('card-body'); echo html_writer::tag('h6', '📈 Mais Interações', ['class' => 'fw-bold']);
if (!empty($topusers)) { foreach ($topusers as $uid => $count) { $fullname = isset($usernames[$uid]) ? fullname($usernames[$uid]) : "Usuário #$uid"; echo html_writer::tag('div', "$fullname: $count", ['class' => 'small']); } } else { echo html_writer::tag('div', 'N/A', ['class' => 'small']); }
echo html_writer::end_div(); echo html_writer::end_div();
echo html_writer::start_div('card', ['style' => 'background-color:#F2F2F2; border-left: 5px solid #003366']);
echo html_writer::start_div('card-body');
echo html_writer::tag('h6', '👥 Usuários por Dia', ['class' => 'fw-bold text-dark']);
echo html_writer::tag('input', '', ['type' => 'date', 'id' => 'daily_user_date', 'class' => 'form-control']);
echo html_writer::div('<span id="daily_user_display">--</span> usuário(s)', 'text-center mt-2');
echo html_writer::end_div(); echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::start_div('col-lg-4 col-md-12 d-flex align-items-center justify-content-center mt-4 mt-lg-0');
$imageurl = $OUTPUT->image_url('analitics', 'block_maristtela');
echo html_writer::img($imageurl, 'Imagem de Análise de Engajamento', ['class' => 'engagement-image']);
echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();

// Formulário de Filtro
$badge_options = [ '0' => 'Filtrar por Nível...', '1' => '🥉 Iniciante Curioso', '2' => '🥈 Explorador Dedicado', '3' => '🥇 Conversador Engajado', '4' => '💎 Colaborador Assíduo', '5' => '🏆 Embaixador Maristela' ];
$form_attributes = ['action' => new moodle_url($PAGE->url), 'method' => 'get', 'class' => 'filter-form'];
echo html_writer::start_tag('form', $form_attributes);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'courseid', 'value' => $courseid]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'user', 'value' => s($user)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'starttime', 'value' => s($starttime)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'endtime', 'value' => s($endtime)]);
echo html_writer::select($badge_options, 'badgelevel', $badgelevel, false, ['class' => 'form-control']);
echo html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('filter', 'core'), 'class' => 'btn btn-secondary']);
echo html_writer::end_tag('form');
    
// Renderiza a tabela.
$table->out(10, true);

echo '</div>';

?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Script dos gráficos e cards
    const dailyUsersData = <?php echo json_encode($dailyusers_processed); ?>;
    const datePicker = document.getElementById('daily_user_date');
    const userDisplay = document.getElementById('daily_user_display');

    if (datePicker && userDisplay) {
        const availableDates = Object.keys(dailyUsersData);
        if (availableDates.length > 0) {
            const mostRecentDate = availableDates.sort().pop();
            datePicker.value = mostRecentDate;
            userDisplay.textContent = dailyUsersData[mostRecentDate] || 0;
        }
        datePicker.addEventListener('change', function() {
            userDisplay.textContent = dailyUsersData[this.value] || 0;
        });
    }

    if (document.getElementById("chart_palavras")) {
        const ctx = document.getElementById("chart_palavras").getContext("2d");
        new Chart(ctx, { type: "pie", data: { labels: <?php echo json_encode(array_keys($topwords)); ?>, datasets: [{ data: <?php echo json_encode(array_values($topwords)); ?>, backgroundColor: ["#003366","#00703C","#ffc107","#dc3545","#6f42c1","#17a2b8","#fd7e14","#20c997","#6610f2","#343a40"] }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } } } });
    }

    // Script para "Pergunte à Maristela" com FAQ clicável
    const respostaDiv = document.getElementById('resposta_ia_general');
    const textarea = document.getElementById('pergunta_ia_general');
    const askButton = document.getElementById('btnPerguntarGeneral');

    // Envia a pergunta para o backend e atualiza a resposta
    function enviarPergunta(pergunta) {
        if (!pergunta || pergunta.trim() === '') {
            alert('Por favor, digite uma pergunta ou clique em uma pergunta frequente.');
            return;
        }
        respostaDiv.textContent = 'Aguarde, a Maristela está pensando...';
        askButton.disabled = true;
        textarea.disabled = true;

        const params = new URLSearchParams();
        params.append('ajax_pergunta', pergunta);
        params.append('courseid', <?php echo (int)$courseid; ?>);
        params.append('sesskey', M.cfg.sesskey);

        fetch(new URL(window.location.href).pathname, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: params
        })
        .then(response => {
            if (!response.ok) throw new Error('Resposta da rede não OK');
            return response.json();
        })
        .then(data => {
            respostaDiv.textContent = data.resposta || 'Não foi possível obter uma resposta da IA.';
        })
        .catch(error => {
            respostaDiv.textContent = 'Erro na comunicação: ' + error.message;
        })
        .finally(() => {
            askButton.disabled = false;
            textarea.disabled = false;
        });
    }

    // Clique no botão Perguntar envia o conteúdo do textarea
    if (askButton) {
        askButton.addEventListener('click', () => {
            enviarPergunta(textarea.value.trim());
        });
    }

    // Cria botões FAQ clicáveis que preenchem o textarea e enviam a pergunta automaticamente
    document.querySelectorAll('.faq-question').forEach(button => {
        button.addEventListener('click', () => {
            const pergunta = button.dataset.question;
            textarea.value = pergunta;
            enviarPergunta(pergunta);
        });
    });
});
</script>
