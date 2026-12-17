<?php

class block_maristtela extends block_base {
    public function init() {
        // Inicializa o bloco com um título
        // CORREÇÃO: Usando a chave 'pluginname' que existe no arquivo de idioma.
        $this->title = get_string('pluginname', 'block_maristtela');
    }

    public function has_config() {
        // Indica que este bloco possui configurações
        return true;
    }

    function applicable_formats() {
        // Define os formatos onde o bloco pode ser aplicado
        return array('all' => true);
    }

    public function specialization() {
        // Especializa o bloco com base nas configurações específicas
        if (!empty($this->config->title)) {
            $this->title = $this->config->title;
        }
    }

    public function get_content() {
        global $OUTPUT;
        global $PAGE;

        // Se o conteúdo já foi definido, retorna-o
        if ($this->content !== null) {
            return $this->content;
        }

        // Obtém a configuração para persistência de conversa
        $persistconvo = get_config('block_maristtela', 'persistconvo');
        if (!empty($this->config)) {
            $persistconvo = (property_exists($this->config, 'persistconvo') && get_config('block_maristtela', 'allowinstancesettings')) ? $this->config->persistconvo : $persistconvo;
        }

        // Envia dados para o front-end através de JavaScript
        $this->page->requires->js_call_amd('block_maristtela/lib', 'init', [[
            'blockId' => $this->instance->id,
            'api_type' => get_config('block_maristtela', 'type') ? get_config('block_maristtela', 'type') : 'chat',
            'persistConvo' => $persistconvo
        ]]);

        // Verifica se os rótulos de nome devem ser exibidos
        $showlabelscss = '';
        if (!empty($this->config) && !$this->config->showlabels) {
            $showlabelscss = '
                .openai_message:before {
                    display: none;
                }
                .openai_message {
                    margin-bottom: 0.5rem;
                }
            ';
        }

        // Obtém as configurações globais ou padrões
        $assistantname = get_config('block_maristtela', 'assistantname') ? get_config('block_maristtela', 'assistantname') : get_string('defaultassistantname', 'block_maristtela');
        $username = get_config('block_maristtela', 'username') ? get_config('block_maristtela', 'username') : get_string('defaultusername', 'block_maristtela');

        // Substitui pelas configurações locais, se disponíveis
        if (!empty($this->config)) {
            $assistantname = (property_exists($this->config, 'assistantname') && $this->config->assistantname) ? $this->config->assistantname : $assistantname;
            $username = (property_exists($this->config, 'username') && $this->config->username) ? $this->config->username : $username;
        }
        $assistantname = format_string($assistantname, true, ['context' => $this->context]);
        $username = format_string($username, true, ['context' => $this->context]);
        // Versoes seguras para uso dentro de <script> e de strings CSS.
        $assistantname_js = json_encode(strip_tags($assistantname));
        $username_js = json_encode(strip_tags($username));
        $assistantname_css = addcslashes(strip_tags($assistantname), "\\\"\n\r");
        $username_css = addcslashes(strip_tags($username), "\\\"\n\r");

        // Imagem da assistente: URL configurada, ou pix/maristela.png se existir; caso contrario, nao exibe.
        $avatarurl = trim((string)get_config('block_maristtela', 'avatarurl'));
        if ($avatarurl === '' && file_exists(__DIR__ . '/pix/maristela.png')) {
            $avatarurl = (new moodle_url('/blocks/maristtela/pix/maristela.png'))->out(false);
        }
        $avatarcss = '';
        $avatarhtml = '';
        if ($avatarurl !== '') {
            $avatarcss = '.chat-avatar { width: 100%; max-width: 250px; height: 180px; background-size: contain; background-repeat: no-repeat; background-position: center; margin: 0 auto; display: block; background-image: url("' . addcslashes($avatarurl, "\\\"\n\r") . '"); }';
            $avatarhtml = '<div class="chat-avatar" role="img" aria-label="' . s($assistantname) . '"></div>';
        }

        // Define o conteúdo HTML e CSS do bloco
        $this->content = new stdClass;
        $this->content->text = '

            <script>
                var assistantName = ' . $assistantname_js . ';
                var userName = ' . $username_js . ';
            </script>

            <style>
                ' . $showlabelscss . '
                .openai_message.user:before {
                    content: "' . $username_css . '";
                    font-weight: bold;
                }
                .openai_message.bot:before {
                    content: "' . $assistantname_css . '";
                    font-weight: bold;
                }
           
                ' . $avatarcss . '
            </style>

            <div id="openai_chat_log" role="log"></div>
            ' . $avatarhtml . '
            
        ';
        // Verifica se a chave da API está configurada
        if (
            empty(get_config('block_maristtela', 'apikey')) && 
            (!get_config('block_maristtela', 'allowinstancesettings') || empty($this->config->apikey))
        ) {
            $this->content->footer = get_string('apikeymissing', 'block_maristtela');
        } else {
            // Prepara dados de contexto para o template do controle
            $contextdata = [
                'logging_enabled' => get_config('block_maristtela', 'logging'),
                'is_edit_mode' => $PAGE->user_is_editing(),
                'pix_popout' => '/blocks/maristtela/pix/arrow-up-right-from-square.svg',
                'pix_logo' => '/blocks/maristtela/pix/arrow-up-right-from-square-logo.svg',
                'pix_arrow_right' => '/blocks/maristtela/pix/arrow-right.svg',
                'pix_refresh' => '/blocks/maristtela/pix/refresh.svg',
            ];

            // Renderiza o rodapé do bloco usando um template
            $this->content->footer = $OUTPUT->render_from_template('block_maristtela/control_bar', $contextdata);
        }

        return $this->content;
    }
}