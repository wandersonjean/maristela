<?php
// Garante que o arquivo só seja executado no contexto do Moodle.
defined('MOODLE_INTERNAL') || die();

// Verifica se as configurações do site estão disponíveis.
if ($hassiteconfig) {

    // Adiciona uma nova página de relatório ao menu de relatórios do Moodle.
    $ADMIN->add('reports', new admin_externalpage(
        'maristtela_report',  // Identificador único da página de relatório.
        // CORREÇÃO: Usando a chave 'openai_chat_logs' que existe no arquivo de idioma.
        get_string('openai_chat_logs', 'block_maristtela'),  // Texto a ser exibido no menu de administração.
        new moodle_url("$CFG->wwwroot/blocks/maristtela/report.php", ['courseid' => 1]),  // URL para o arquivo de relatório.
        'moodle/site:config'  // Capacidade necessária para acessar essa página.
    ));

    // Verifica se a árvore completa de configurações do administrador está disponível.
    if ($ADMIN->fulltree) {

        // Inclui a biblioteca de funções do plugin.
        require_once($CFG->dirroot .'/blocks/maristtela/lib.php');

        // Obtém o tipo de interface a ser exibida (chat ou assistente).
        $type = get_type_to_display();
        $assistant_array = [];
        
        // Se o tipo for 'assistant', carrega uma lista de assistentes disponíveis.
        if ($type === 'assistant') {
            $assistant_array = fetch_assistants_array();
        }

        // Carrega um módulo JavaScript específico para as configurações do plugin.
        global $PAGE;
        $PAGE->requires->js_call_amd('block_maristtela/settings', 'init');

        // Adiciona um campo de texto para inserir a chave da API.
        $settings->add(new admin_setting_configpasswordunmask(
            'block_maristtela/apikey',
            get_string('apikey', 'block_maristtela'),  // Texto descritivo para o campo de chave da API.
            get_string('apikeydesc', 'block_maristtela'),  // Descrição do campo.
            '',  // Valor padrão (vazio).
            PARAM_TEXT  // Tipo de parâmetro: texto.
        ));

        // Adiciona uma lista suspensa para selecionar o tipo de interface (chat, assistente ou Azure).
        $settings->add(new admin_setting_configselect(
            'block_maristtela/type',
            get_string('type', 'block_maristtela'),  // Texto descritivo para o tipo de interface.
            get_string('typedesc', 'block_maristtela'),  // Descrição do campo.
            'assistant',  // Valor padrão (chat).
            ['chat' => 'chat', 'assistant' => 'assistant', 'azure' => 'azure']  // Opções disponíveis.
        ));

        // Registro das conversas (alimenta a area de gestao / relatorios).
        $settings->add(new admin_setting_configcheckbox(
            'block_maristtela/logging',
            get_string('logging', 'block_maristtela'),
            get_string('loggingdesc', 'block_maristtela'),
            1
        ));

        // Modelo usado pela area de gestao (perguntas sobre os dados e analise de acuracia).
        $settings->add(new admin_setting_configtext(
            'block_maristtela/reportmodel',
            get_string('reportmodel', 'block_maristtela'),
            get_string('reportmodeldesc', 'block_maristtela'),
            'gpt-3.5-turbo',
            PARAM_TEXT
        ));

        // Imagem opcional da assistente (a URL antiga em ibb.co deixou de existir).
        $settings->add(new admin_setting_configtext(
            'block_maristtela/avatarurl',
            get_string('avatarurl', 'block_maristtela'),
            get_string('avatarurldesc', 'block_maristtela'),
            '',
            PARAM_URL
        ));

        // Adiciona uma caixa de seleção para restringir o uso do plugin.
        $settings->add(new admin_setting_configcheckbox(
            'block_maristtela/restrictusage',
            get_string('restrictusage', 'block_maristtela'),  // Texto descritivo para a restrição de uso.
            get_string('restrictusagedesc', 'block_maristtela'),  // Descrição do campo.
            1  // Valor padrão (1 - ativo).
        ));

        // Adiciona um campo de texto para definir o nome do assistente.
        $settings->add(new admin_setting_configtext(
            'block_maristtela/assistantname',
            get_string('assistantname', 'block_maristtela'),  // Texto descritivo para o nome do assistente.
            get_string('assistantnamedesc', 'block_maristtela'),  // Descrição do campo.
            'Maristela',  // Valor padrão.
            PARAM_TEXT  // Tipo de parâmetro: texto.
        ));

        // Adiciona um campo de texto para definir o nome do usuário.
        $settings->add(new admin_setting_configtext(
            'block_maristtela/username',
            get_string('username', 'block_maristtela'),  // Texto descritivo para o nome do usuário.
            get_string('usernamedesc', 'block_maristtela'),  // Descrição do campo.
            'Estudante',  // Valor padrão.
            PARAM_TEXT  // Tipo de parâmetro: texto.
        ));

        // Configurações específicas para o tipo 'assistant'.
        if ($type === 'assistant') {
            $settings->add(new admin_setting_heading(
                'block_maristtela/assistantheading',
                get_string('assistantheading', 'block_maristtela'),  // Cabeçalho para a seção de assistentes.
                get_string('assistantheadingdesc', 'block_maristtela')  // Descrição do cabeçalho.
            ));

            // Se houver assistentes disponíveis, adiciona uma lista suspensa para selecioná-los.
            if (count($assistant_array)) {
                $settings->add(new admin_setting_configselect(
                    'block_maristtela/assistant',
                    get_string('assistant', 'block_maristtela'),  // Texto descritivo para a seleção de assistentes.
                    get_string('assistantdesc', 'block_maristtela'),  // Descrição do campo.
                    count($assistant_array) ? reset($assistant_array) : null,  // Valor padrão.
                    $assistant_array  // Array de assistentes disponíveis.
                ));
            } else {
                // Caso contrário, exibe uma mensagem indicando que não há assistentes disponíveis.
                $settings->add(new admin_setting_description(
                    'block_maristtela/noassistants',
                    get_string('assistant', 'block_maristtela'),  // Texto descritivo para assistentes.
                    get_string('noassistants', 'block_maristtela')  // Mensagem indicando ausência de assistentes.
                ));
            }

            // Adiciona uma caixa de seleção para persistir a conversa com o assistente.
            $settings->add(new admin_setting_configcheckbox(
                'block_maristtela/persistconvo',
                get_string('persistconvo', 'block_maristtela'),  // Texto descritivo para persistência de conversa.
                get_string('persistconvodesc', 'block_maristtela'),  // Descrição do campo.
                1  // Valor padrão (1 - ativo).
            ));

        } else {
            // Configurações específicas para o tipo 'chat' ou 'azure'.

            if ($type === 'azure') {
                // Adiciona um cabeçalho específico para configurações do Azure.
                $settings->add(new admin_setting_heading(
                    'block_maristtela/azureheading',
                    get_string('azureheading', 'block_maristtela'),  // Cabeçalho para a seção do Azure.
                    get_string('azureheadingdesc', 'block_maristtela')  // Descrição do cabeçalho.
                ));

                // Adiciona um campo de texto para o nome do recurso Azure.
                $settings->add(new admin_setting_configtext(
                    'block_maristtela/resourcename',
                    get_string('resourcename', 'block_maristtela'),  // Texto descritivo para o nome do recurso.
                    get_string('resourcenamedesc', 'block_maristtela'),  // Descrição do campo.
                    "",  // Valor padrão (vazio).
                    PARAM_TEXT  // Tipo de parâmetro: texto.
                ));

                // Adiciona um campo de texto para o ID de implementação do Azure.
                $settings->add(new admin_setting_configtext(
                    'block_maristtela/deploymentid',
                    get_string('deploymentid', 'block_maristtela'),  // Texto descritivo para o ID de implementação.
                    get_string('deploymentiddesc', 'block_maristtela'),  // Descrição do campo.
                    "",  // Valor padrão (vazio).
                    PARAM_TEXT  // Tipo de parâmetro: texto.
                ));

                // Adiciona um campo de texto para a versão da API do Azure.
                $settings->add(new admin_setting_configtext(
                    'block_maristtela/apiversion',
                    get_string('apiversion', 'block_maristtela'),  // Texto descritivo para a versão da API.
                    get_string('apiversiondesc', 'block_maristtela'),  // Descrição do campo.
                    "2023-09-01-preview",  // Valor padrão.
                    PARAM_TEXT  // Tipo de parâmetro: texto.
                ));
            }

            // Adiciona um cabeçalho específico para configurações do chat.
            $settings->add(new admin_setting_heading(
                'block_maristtela/chatheading',
                get_string('chatheading', 'block_maristtela'),  // Cabeçalho para a seção do chat.
                get_string('chatheadingdesc', 'block_maristtela')  // Descrição do cabeçalho.
            ));

            // Adiciona um campo de texto para definir o prompt inicial da conversa.
            $settings->add(new admin_setting_configtextarea(
                'block_maristtela/prompt',
                get_string('prompt', 'block_maristtela'),  // Texto descritivo para o prompt inicial.
                get_string('promptdesc', 'block_maristtela'),  // Descrição do campo.
                "Oi, sou a Maristtela, sua assistente virtual de APC na UnB, pronta para descomplicar programação e ajudar nos desafios de código! 🚀💻",  // Valor padrão.
                PARAM_TEXT  // Tipo de parâmetro: texto.
            ));
        }

        // Configurações avançadas.

        $settings->add(new admin_setting_heading(
            'block_maristtela/advanced',
            get_string('advanced', 'block_maristtela'),  // Cabeçalho para a seção de configurações avançadas.
            get_string('advanceddesc', 'block_maristtela')  // Descrição do cabeçalho.
        ));
        // Configurações avançadas específicas para 'chat'.
        if ($type !== 'assistant') {
            // Adiciona uma lista suspensa para selecionar o modelo de linguagem usado no chat.
            $settings->add(new admin_setting_configselect(
                'block_maristtela/model',
                get_string('model', 'block_maristtela'),  // Texto descritivo para o modelo de linguagem.
                get_string('modeldesc', 'block_maristtela'),  // Descrição do campo.
                'gpt-3.5-turbo',  // Valor padrão.
                get_models()['models']  // Opções disponíveis de modelos.
            ));

            // Adiciona um campo de texto para definir o comprimento máximo das respostas do modelo.
            $settings->add(new admin_setting_configtext(
                'block_maristtela/maxlength',
                get_string('maxlength', 'block_maristtela'),  // Texto descritivo para o comprimento máximo.
                get_string('maxlengthdesc', 'block_maristtela'),  // Descrição do campo.
                100,  // Valor padrão.
                PARAM_INT  // Tipo de parâmetro: inteiro.
            ));


        }
    }
}