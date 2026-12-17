<?php
// Análise Qualitativa das Respostas da IA
// Este ficheiro exibe uma lista de interações do log e permite uma análise qualitativa.

global $DB;

// O ID do curso ainda é necessário para o contexto da página, mas não para filtrar os logs.
$courseid = required_param('courseid', PARAM_INT);

// --- Consulta SQL Corrigida ---
// Os registros sao limitados ao curso (e seus contextos filhos) do relatorio aberto.
// No curso do site (id 1) aparecem todos, inclusive os de Painel e Pagina Inicial.
list($scopesql, $scopeparams) = block_maristtela_scope_sql($courseid, 'ocl');
$logs = $DB->get_records_sql("SELECT ocl.* FROM {block_maristtela_log} ocl WHERE $scopesql ORDER BY ocl.timecreated DESC", $scopeparams);

// Conta o número de registos encontrados.
$log_count = count($logs);
?>

<!-- Estilos CSS para a nova aparência do relatório -->
<style>
    .analysis-container {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    }

    .log-card {
        background-color: #fff;
        border: 1px solid #e9ecef;
        border-radius: 0.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        transition: all 0.2s ease-in-out;
        overflow: hidden; /* Garante que os cantos arredondados sejam respeitados */
    }

    .log-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .log-card-header {
        background-color: #f8f9fa;
        padding: 0.75rem 1.25rem;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .log-card-header h5 {
        margin: 0;
        font-size: 1rem;
        font-weight: 600;
        color: #495057;
    }

    .log-card-header small {
        font-size: 0.8rem;
        color: #6c757d;
        font-weight: 500;
    }

    .log-card-body {
        padding: 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .message-bubble {
        padding: 0.75rem 1rem;
        border-radius: 0.75rem;
        max-width: 85%;
        line-height: 1.5;
    }

    .message-bubble strong {
        display: block;
        margin-bottom: 0.25rem;
        font-size: 0.85rem;
        color: #343a40;
    }

    .message-bubble.user {
        background-color: #e9f5ff; /* Azul claro para o utilizador */
        align-self: flex-start;
        border-top-left-radius: 0;
    }

    .message-bubble.bot {
        background-color: #f0f0f0; /* Cinza claro para a Maristela */
        align-self: flex-start;
        border-top-left-radius: 0;
    }

    .log-card-footer {
        padding: 0.75rem 1.25rem;
        background-color: #f8f9fa;
        border-top: 1px solid #e9ecef;
    }

    .analyze-btn {
        background: linear-gradient(45deg, #007bff, #0056b3);
        border: none;
        color: white;
        transition: all 0.3s ease;
    }

    .analyze-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }

    .analysis-result {
        border-left: 4px solid #17a2b8;
        margin-top: 1rem;
        padding: 1rem;
        background-color: #fff;
        border-radius: 0.25rem;
    }
</style>

<div class="container-fluid mt-4 analysis-container">
    <div class="card shadow-sm">
        <div class="card-header bg-light">
            <h4>Análise Qualitativa das Respostas da IA</h4>
        </div>
        <div class="card-body">
            <p>Listagem completa dos registos encontrados na base de dados, apresentados como cartões de interação.</p>
            <p><strong>Total de Registos:</strong> <span class="badge bg-primary rounded-pill"><?php echo $log_count; ?></span></p>

            <?php if ($log_count > 0) : ?>
                <div class="logs-list mt-4">
                    <?php foreach ($logs as $log) : ?>
                        <div class="log-card" data-log-id="<?php echo $log->id; ?>">
                            <div class="log-card-header">
                                <h5>Interação #<?php echo $log->id; ?></h5>
                                <small><?php echo userdate($log->timecreated, '%d %b %Y, %H:%M'); ?></small>
                            </div>
                            <div class="log-card-body">
                                <div class="message-bubble user">
                                    <strong>Estudante:</strong>
                                    <?php echo format_text($log->usermessage, FORMAT_HTML); ?>
                                </div>
                                <div class="message-bubble bot">
                                    <strong>Maristela:</strong>
                                    <?php echo format_text($log->airesponse, FORMAT_HTML); ?>
                                </div>
                            </div>
                            <div class="log-card-footer text-end">
                                <button class="btn btn-primary btn-sm analyze-btn">Analisar Resposta</button>
                                <div class="analysis-result mt-2 text-start" style="display: none;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <div class="alert alert-info mt-4" role="alert">
                    <h4 class="alert-heading">Nenhuma Interação Encontrada!</h4>
                    <p>Ainda não existem registos de conversas na base de dados. Assim que os utilizadores começarem a interagir com a Maristela, os registos aparecerão aqui.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const analyzeButtons = document.querySelectorAll('.analyze-btn');
    analyzeButtons.forEach(button => {
        button.addEventListener('click', function () {
            const card = this.closest('.log-card');
            const logId = card.dataset.logId;
            const resultDiv = card.querySelector('.analysis-result');

            // Alterna a visibilidade e o texto do botão
            const isVisible = resultDiv.style.display === 'block';
            if (isVisible) {
                resultDiv.style.display = 'none';
                this.textContent = 'Analisar Resposta';
                return;
            }

            this.textContent = 'Aguarde...';
            this.disabled = true;
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<div class="d-flex justify-content-center"><div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">A analisar...</span></div></div>';

            const url = new URL(window.location.href);
            url.searchParams.set('analyze_log_id', logId);
            url.searchParams.set('sesskey', M.cfg.sesskey);

            fetch(url)
                .then(response => response.text())
                .then(html => {
                    resultDiv.innerHTML = html;
                    this.textContent = 'Ocultar Análise';
                    this.disabled = false;
                })
                .catch(error => {
                    resultDiv.innerHTML = '<div class="alert alert-danger">Erro ao contactar o serviço de análise.</div>';
                    this.textContent = 'Tentar Novamente';
                    this.disabled = false;
                    console.error('Error:', error);
                });
        });
    });
});
</script>