var questionString = 'Faça uma pergunta...';
var errorString = 'Ocorreu um erro! Por favor, tente novamente mais tarde.';

export const init = (data) => {

    const blockId = data['blockId'];
    const api_type = data['api_type'];
    const persistConvo = data['persistConvo'];

    // Inicializa o armazenamento de dados local, se necessário
    // Se um ID de thread existir para este bloco, faça uma solicitação API para obter mensagens existentes
    if (api_type === 'assistant') {
        chatData = localStorage.getItem("block_maristtela_data");
        if (chatData) {
            chatData = JSON.parse(chatData);
            if (chatData[blockId] && chatData[blockId]['threadId'] && persistConvo === "1") {
                fetch(`${M.cfg.wwwroot}/blocks/maristtela/api/thread.php?thread_id=${chatData[blockId]['threadId']}`)
                .then(response => response.json())
                .then(data => {
                    for (let message of data) {
                        addToChatLog(message.role === 'user' ? 'user' : 'bot', message.message);
                    }
                })
                // Algum tipo de erro na chamada da API. Provavelmente a thread não existe mais, então vamos resetá-la
                .catch(error => {
                    chatData[blockId] = {};
                    localStorage.setItem("block_maristtela_data", JSON.stringify(chatData));
                });
            // O ID do bloco não existe no objeto de dados de chat, então vamos criá-lo
            } else {
                chatData[blockId] = {};
            }
        // Não temos nem um objeto de dados de chat, então vamos criar um
        } else {
            chatData = {[blockId]: {}};
        }
        localStorage.setItem("block_maristtela_data", JSON.stringify(chatData));
    }

    // Previne que a barra lateral feche quando o teclado surgir (correção para MDL-77957)
    window.addEventListener('resize', event => {
        event.stopImmediatePropagation();
    }, true);

    document.querySelector('#openai_input').addEventListener('keyup', e => {
        if (e.which === 13 && e.target.value !== "") {
            addToChatLog('user', e.target.value);
            createCompletion(e.target.value, blockId, api_type);
            e.target.value = '';
        }
    });
    document.querySelector('.block_maristtela #go').addEventListener('click', e => {
        const input = document.querySelector('#openai_input');
        if (input.value !== "") {
            addToChatLog('user', input.value);
            createCompletion(input.value, blockId, api_type);
            input.value = '';
        }
    });

    document.querySelector('.block_maristtela #refresh').addEventListener('click', e => {
        clearHistory(blockId);
    });

    document.querySelector('.block_maristtela #popout').addEventListener('click', e => {
        if (document.querySelector('.drawer.drawer-right')) {
            document.querySelector('.drawer.drawer-right').style.zIndex = '1041';
        }
        document.querySelector('.block_maristtela').classList.toggle('expanded');
    });

    require(['core/str'], function(str) {
        var strings = [
            {
                key: 'askaquestion',
                component: 'block_maristtela'
            },
            {
                key: 'erroroccurred',
                component: 'block_maristtela'
            },
        ];
        str.get_strings(strings).then((results) => {
            questionString = results[0];
            errorString = results[1];
        });
    });
}

/**
 * Adiciona uma mensagem à interface de chat
 * @param {string} type Lado da interface em que a mensagem deve aparecer. Pode ser "user" ou "bot"
 * @param {string} message O texto da mensagem a ser adicionada
 */
const addToChatLog = (type, message) => {
    let messageContainer = document.querySelector('#openai_chat_log');
    
    const messageElem = document.createElement('div');
    messageElem.classList.add('openai_message');
    for (let className of type.split(' ')) {
        messageElem.classList.add(className);
    }

    const messageText = document.createElement('span');
    messageText.innerHTML = message;
    messageElem.append(messageText);

    messageContainer.append(messageElem);
    if (messageText.offsetWidth) {
        messageElem.style.width = (messageText.offsetWidth + 40) + "px";
    }
    messageContainer.scrollTop = messageContainer.scrollHeight;
    messageContainer.closest('.block_maristtela > div').scrollTop = messageContainer.scrollHeight;
}

/**
 * Limpa o ID da thread do armazenamento local e remove as mensagens da interface para atualizar o chat
 */
const clearHistory = (blockId) => {
    chatData = localStorage.getItem("block_maristtela_data");
    if (chatData) {
        chatData = JSON.parse(chatData);
        if (chatData[blockId]) {
            chatData[blockId] = {};
            localStorage.setItem("block_maristtela_data", JSON.stringify(chatData));
        }
    }
    document.querySelector('#openai_chat_log').innerHTML = "";
}

/**
 * Faz uma solicitação à API para obter uma resposta do GPT-3 e adiciona ao log de chat
 * @param {string} message O texto para o qual se deseja obter uma resposta
 * @param {int} blockId O ID do bloco de onde esta mensagem está sendo enviada — usado para sobrescrever configurações, se necessário
 * @param {string} api_type "assistant" | "chat" O tipo de API a ser usada
 */
const createCompletion = (message, blockId, api_type) => {
    let threadId = null;
    let chatData;

    // Se o tipo for assistente, tenta buscar um ID de thread
    if (api_type === 'assistant') {
        chatData = localStorage.getItem("block_maristtela_data");
        if (chatData) {
            chatData = JSON.parse(chatData);
            if (chatData[blockId]) {
                threadId = chatData[blockId]['threadId'] || null;
            }
        } else {
            // Cria o item de dados de chat, se necessário
            chatData = {[blockId]: {}};
        }
    }  

    const history = buildTranscript();

    document.querySelector('.block_maristtela #control_bar').classList.add('disabled');
    document.querySelector('#openai_input').classList.remove('error');
    document.querySelector('#openai_input').placeholder = questionString;
    document.querySelector('#openai_input').blur();
    addToChatLog('bot loading', '...');

    fetch(`${M.cfg.wwwroot}/blocks/maristtela/api/completion.php`, {
        method: 'POST',
        body: JSON.stringify({
            message: message,
            history: history,
            blockId: blockId,
            threadId: threadId
        })
    })
    .then(response => {
        let messageContainer = document.querySelector('#openai_chat_log');
        messageContainer.removeChild(messageContainer.lastElementChild);
        document.querySelector('.block_maristtela #control_bar').classList.remove('disabled');

        if (!response.ok) {
            throw Error(response.statusText);
        } else {
            return response.json();
        }
    })
    .then(data => {
        try {
            addToChatLog('bot', data.message);
            if (data.thread_id) {
                chatData[blockId]['threadId'] = data.thread_id;
                localStorage.setItem("block_maristtela_data", JSON.stringify(chatData));
            }
        } catch (error) {
            console.log(error);
            addToChatLog('bot', data.error.message);
        }
        document.querySelector('#openai_input').focus();
    })
    .catch(error => {
        console.log(error);
        document.querySelector('#openai_input').classList.add('error');
        document.querySelector('#openai_input').placeholder = errorString;
    });
}

/**
 * Usando as mensagens existentes no histórico do chat, cria uma string que pode ser usada para ajudar na conclusão
 * @return {JSONObject} Uma transcrição da conversa até este ponto
 */
const buildTranscript = () => {
    let transcript = [];
    document.querySelectorAll('.openai_message').forEach((message, index) => {
        if (index === document.querySelectorAll('.openai_message').length - 1) {
            return;
        }

        let user = userName;
        if (message.classList.contains('bot')) {
            user = assistantName;
        }
        transcript.push({"user": user, "message": message.innerText});
    });

    return transcript;
}
