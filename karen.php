<?php

require __DIR__ . '/vendor/autoload.php'; // carrega o Composer

// Carregar .env (usa o diretório do projeto)
if (class_exists('\\Dotenv\\Dotenv')) {
    try {
        $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
        // safeLoad evita exception se .env não existir
        $dotenv->safeLoad();
    } catch (Exception $e) {
        error_log("Dotenv load error: " . $e->getMessage());
    }
}

session_start();

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario'])) {
    header("Location: index.html");
    exit();
}

// Configuração da API Grok
// Tenta buscar a chave do .env / variáveis de ambiente
// Forçar leitura direta do .env (teste)
$env_api_key = $_ENV['GROK_API_KEY'] ?? getenv('GROK_API_KEY') ?? '';
define('GROK_API_KEY', $env_api_key);

// Arquivo de memória (usa caminho absoluto para segurança)
$memory_dir = __DIR__ . '/data';
$user_slug = preg_replace('/[^a-z0-9_-]/i', '_', strtolower($_SESSION['usuario']));
$memory_file = $memory_dir . '/memory_' . $user_slug . '.json';

// Criar diretório data se não existir  
if (!file_exists($memory_dir)) {
    mkdir($memory_dir, 0755, true);
}

// Inicializar memória se não existir
if (!file_exists($memory_file)) {
    $initial_memory = [
        'user_name' => $_SESSION['usuario'],
        'conversations' => [],
        'tasks' => [],
        'notes' => [],
        'preferences' => [],
        'created_at' => date('Y-m-d H:i:s'),
        'last_update' => date('Y-m-d H:i:s')
    ];
    file_put_contents($memory_file, json_encode($initial_memory, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// Função para carregar memória
function load_memory() {
    global $memory_file;
    
    error_log("=== CARREGANDO MEMORY ===");
    error_log("Arquivo: $memory_file");
    error_log("Usuário: " . $_SESSION['usuario']);
    
    if (!file_exists($memory_file)) {
        error_log("Arquivo não existe, criando novo...");
        $initial = [
            'user_name' => $_SESSION['usuario'],
            'conversations' => [],
            'tasks' => [],
            'notes' => [],
            'preferences' => [],
            'created_at' => date('Y-m-d H:i:s'),
            'last_update' => date('Y-m-d H:i:s')
        ];
        save_memory($initial);
        return $initial;
    }
    
    $content = file_get_contents($memory_file);
    if ($content === false) {
        error_log("ERRO: Não foi possível ler o arquivo");
        return [
            'user_name' => $_SESSION['usuario'],
            'conversations' => [],
            'tasks' => [],
            'notes' => [],
            'preferences' => []
        ];
    }
    
    $decoded = json_decode($content, true);
    if (!is_array($decoded)) {
        error_log("ERRO: JSON inválido, reinicializando...");
        $initial = [
            'user_name' => $_SESSION['usuario'],
            'conversations' => [],
            'tasks' => [],
            'notes' => [],
            'preferences' => []
        ];
        save_memory($initial);
        return $initial;
    }
    
    error_log("Memória carregada com sucesso");
    return $decoded;
}

// Função para salvar memória
function save_memory($memory) {
    global $memory_file;
    
    // Atualizar timestamp
    $memory['last_update'] = date('Y-m-d H:i:s');
    $memory['user_name'] = $_SESSION['usuario']; // Garantir que o nome está correto
    
    // Debug
    error_log("=== SALVANDO MEMORY ===");
    error_log("Arquivo: $memory_file");
    error_log("Usuário: " . $_SESSION['usuario']);
    error_log("Total conversas: " . count($memory['conversations'] ?? []));
    error_log("Total tarefas: " . count($memory['tasks'] ?? []));
    error_log("Total notas: " . count($memory['notes'] ?? []));
    
    $json_content = json_encode($memory, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $result = file_put_contents($memory_file, $json_content);
    
    if ($result === false) {
        error_log("ERRO: Não foi possível salvar!");
        return false;
    } else {
        error_log("SUCESSO: $result bytes salvos");
        return true;
    }
}

// Processar AJAX (mantendo compatibilidade com seu front original que usa POST com FormData)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    
    $action = $_POST['action'];
    
    if ($action === 'send_message') {
    $message = $_POST['message'] ?? '';
    $message = trim($message);
    
    if (empty($message)) {
        echo json_encode(['error' => 'Mensagem vazia'], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    // Verificar comandos de memória
    $memory_response = process_memory_command($message);
    if ($memory_response) {
        // Salvar a conversa na memória AQUI também
        $memory = load_memory();
        $memory['conversations'][] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'user' => $message,
            'assistant' => $memory_response,
            'type' => 'memory_command'
        ];
        save_memory($memory);
        
        echo json_encode(['response' => $memory_response], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    // Chamar API Grok
    $response = call_grok_api($message);
    
    // Salvar na memória
    $memory = load_memory();
    $memory['conversations'][] = [
        'timestamp' => date('Y-m-d H:i:s'),
        'user' => $message,
        'assistant' => $response,
        'type' => 'chat'
    ];
    save_memory($memory);
    
    echo json_encode(['response' => $response], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($action === 'get_status') {
        $memory = load_memory();
        $tasks_count = count($memory['tasks'] ?? []);
        $notes_count = count($memory['notes'] ?? []);
        
        echo json_encode([
            'time' => date('H:i:s'),
            'tasks' => $tasks_count,
            'notes' => $notes_count
        ], JSON_UNESCAPED_UNICODE);
        exit();

        echo json_encode(['error' => 'Ação inválida'], JSON_UNESCAPED_UNICODE);
    exit();

    }

}

// Processar comandos de memória
// Processar comandos de memória
function process_memory_command($message) {
    $msg_lower = strtolower($message);
    
    // Lembre-se / Lembre-me
    if (preg_match('/lembre[- ]?(?:se|me)(?: que| de)?\s+(.+?)(?:\.|$)/i', $message, $matches)) {
        $info = trim($matches[1]);
        $memory = load_memory();
        $memory['notes'][] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'title' => 'Lembrete',
            'content' => $info,
            'priority' => 'importante'
        ];
        save_memory($memory);
        return "✅ Anotado! Vou lembrar que: $info";
    }
    
    // Anote / Marque tarefa
    if (preg_match('/(?:anote|marque)(?: que)?\s+(.+?)(?:\.|$)/i', $message, $matches)) {
        $task = trim($matches[1]);
        $memory = load_memory();
        $memory['tasks'][] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'description' => $task,
            'completed' => false
        ];
        save_memory($memory);
        return "✅ Tarefa registrada: $task";
    }
    
    // Desmarque / Cancele
    if (preg_match('/(?:desmarque|cancele|remova|desmarcar)(?: a| o| minha| meu)?\s+(.+?)(?:\.|$)/i', $message, $matches)) {
        $item = trim($matches[1]);
        $memory = load_memory();
        
        // Procurar e remover da lista de tasks
        $found = false;
        foreach ($memory['tasks'] as $key => $task) {
            if (stripos($task['description'], $item) !== false) {
                unset($memory['tasks'][$key]);
                $memory['tasks'] = array_values($memory['tasks']); // Reindexar
                $found = true;
                break;
            }
        }
        
        // Procurar e remover da lista de notes se não encontrou em tasks
        if (!$found) {
            foreach ($memory['notes'] as $key => $note) {
                if (stripos($note['content'], $item) !== false) {
                    unset($memory['notes'][$key]);
                    $memory['notes'] = array_values($memory['notes']);
                    $found = true;
                    break;
                }
            }
        }
        
        if ($found) {
            save_memory($memory);
            return "✅ Item desmarcado/cancelado com sucesso!";
        } else {
            return "❌ Não encontrei nenhum item relacionado a '$item' para desmarcar.";
        }
    }
    
    // Agende / Marque (para qualquer tipo de compromisso)
    if (preg_match('/(?:agende|marque)(?: a| o| minha| meu)?\s+(.+?)\s+(?:para|às?)\s+(.+?)(?:\.|$)/i', $message, $matches)) {
        $tipo = trim($matches[1]);
        $horario = trim($matches[2]);
        $memory = load_memory();
        $memory['preferences'][$tipo] = $horario;
        save_memory($memory);
        return "✅ Agendado! Seu(a) $tipo está marcado(a) para $horario";
    }
    
    // Preferências gerais (formato: "meu X é Y")
    if (preg_match('/(?:meu|minha)\s+(.+?)\s+(?:é|eh)\s+(.+?)(?:\.|$)/i', $message, $matches)) {
        $pref = trim($matches[1]);
        $value = trim($matches[2]);
        $memory = load_memory();
        $memory['preferences'][$pref] = $value;
        save_memory($memory);
        return "✅ Preferência salva! Anotei que seu(a) $pref é $value";
    }
    
    // O que tenho para hoje / Verificar agenda
    if (preg_match('/(?:o que tenho|tenho algo|qual|que horas).+(?:hoje|agora)/i', $message)) {
        $memory = load_memory();
        $hoje = date('Y-m-d');
        $response = "📅 Sua agenda de hoje:\n\n";
        
        // Listar preferências (compromissos agendados)
        if (!empty($memory['preferences'])) {
            $response .= "**Compromissos agendados:**\n";
            foreach ($memory['preferences'] as $tipo => $horario) {
                $response .= "• $tipo: $horario\n";
            }
            $response .= "\n";
        }
        
        // Listar tarefas pendentes
        $tasks_pendentes = array_filter($memory['tasks'] ?? [], function($t) {
            return !isset($t['completed']) || !$t['completed'];
        });
        if (!empty($tasks_pendentes)) {
            $response .= "Tarefas pendentes:\n";
            foreach ($tasks_pendentes as $task) {
                $response .= "• " . $task['description'] . "\n";
            }
            $response .= "\n";
        }
        
        // Listar lembretes recentes
        if (!empty($memory['notes'])) {
            $response .= "**Lembretes:**\n";
            foreach (array_slice($memory['notes'], -3) as $note) {
                $response .= "• " . $note['content'] . "\n";
            }
        }
        
        if (empty($memory['preferences']) && empty($tasks_pendentes) && empty($memory['notes'])) {
            $response = "📅 Você não tem nada agendado para hoje ainda. Quer que eu marque algo?";
        }
        
        return $response;
    }
    
    return null;
}

// Chamar API Grok
function call_grok_api($message) {
    // Verificar se a chave está configurada
    if (!defined('GROK_API_KEY') || empty(GROK_API_KEY)) {
        return "⚠️ Configure sua GROK_API_KEY no arquivo .env para usar a IA. Por enquanto, estou em modo de teste. Você disse: \"$message\"";
    }

    $memory = load_memory();
    
    // PEGAR O NOME DO USUÁRIO DA SESSÃO, NÃO DO MEMORY
    $user_name = $_SESSION['usuario'] ?? 'Desconhecido';
    
    $context = "Informações sobre o usuário:\n";
    $context .= "- Nome: " . $user_name . "\n";
    
    if (!empty($memory['preferences'])) {
        $prefs = [];
        foreach ($memory['preferences'] as $k => $v) {
            $prefs[] = "$k=$v";
        }
        $context .= "- Preferências: " . implode(', ', $prefs) . "\n";
    }
    
    // Adicionar histórico recente (últimas 5 mensagens)
    if (!empty($memory['conversations'])) {
        $context .= "\nHistórico recente:\n";
        $recent = array_slice($memory['conversations'], -5);
        foreach ($recent as $conv) {
            $context .= "Usuário: " . $conv['user'] . "\n";
            $context .= "Assistente: " . $conv['assistant'] . "\n";
        }
    }
    
    $messages = [
        [
            'role' => 'system',
            'content' => "Você é K.A.R.E.N, uma assistente virtual prestativa e amigável. SEMPRE chame o usuário pelo nome dele: {$user_name}. $context"
        ],
        [
            'role' => 'user',
            'content' => $message
        ]
    ];
    
    
    $data = [
        'model' => 'grok-3',
        'messages' => $messages,
        'temperature' => 0.7,
        'stream' => false
    ];
    
    $ch = curl_init(GROK_API_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . GROK_API_KEY
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    // Log de debug (remova em produção)
    error_log("Grok API Response Code: $http_code");
    error_log("Grok API Response: " . ($response === false ? 'FALSE' : $response));
    
    if ($curl_error) {
        return "❌ Erro de conexão: $curl_error";
    }
    
    if ($response === false) {
        return "❌ Erro: resposta vazia da API Grok.";
    }
    
    $result = json_decode($response, true);

    if ($result === null) {
        // mostra o raw no log para debugging
        error_log("Grok raw response (invalid json): " . $response);
        return "❌ Erro ao decodificar a resposta da API Grok.";
    }
    
    // Se o http code indicar erro, tenta extrair mensagem
    if ($http_code < 200 || $http_code >= 300) {
        $error_msg = "Código HTTP: $http_code";
        if (isset($result['error']['message'])) {
            $error_msg .= " - " . $result['error']['message'];
        } elseif (isset($result['message'])) {
            $error_msg .= " - " . $result['message'];
        } else {
            // adiciona parte do payload para debugging
            $error_msg .= " - " . substr(json_encode($result, JSON_UNESCAPED_UNICODE), 0, 400);
        }
        return "❌ Erro ao conectar com a API Grok. $error_msg";
    }
    
    // Verificar formatos possíveis da resposta
    if (isset($result['choices'][0]['message']['content'])) {
        return $result['choices'][0]['message']['content'];
    }
    if (isset($result['choices'][0]['output_text'])) {
        return $result['choices'][0]['output_text'];
    }
    if (isset($result['choices'][0]['text'])) {
        return $result['choices'][0]['text'];
    }

    // Se não reconhecer a estrutura, log e retorno de erro amigável
    error_log("Invalid Grok response structure: " . print_r($result, true));
    return "❌ Erro: Resposta inválida da API. Estrutura: " . substr(json_encode($result, JSON_UNESCAPED_UNICODE), 0, 800);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💻 K.A.R.E.N - Agente Virtual</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Roboto+Mono:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at top, #1b1b1b, #0e0e0e);
            min-height: 100vh;
            padding: 20px;
            color: #fff;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: linear-gradient(145deg, #2a2a2a, #1a1a1a);
            border-radius: 20px;
            box-shadow: 0 0 60px rgba(0, 0, 0, 0.9), inset 0 1px 1px rgba(255, 255, 255, 0.1);
            border: 1px solid #333;
            padding: 15px;
            position: relative;
        }

        .container::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 20px;
            width: 12px;
            height: 12px;
            background: #ff5f57;
            border-radius: 50%;
            box-shadow: 20px 0 0 #ffbd2e, 40px 0 0 #28ca42;
            z-index: 1000;
        }

        .title {
            color: #00b3ff;
            font-size: 32px;
            font-weight: 700;
            text-align: center;
            margin: 30px 0 10px 0;
            text-shadow: 0 0 20px rgba(0, 179, 255, 0.5);
            letter-spacing: 1px;
        }

        .subtitle {
            color: #888;
            font-size: 14px;
            text-align: center;
            margin-bottom: 25px;
        }

        .status-bar {
            background: linear-gradient(135deg, #1a1a1a, #0f0f0f);
            border: 1px solid #333;
            border-radius: 12px;
            padding: 12px 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .status-indicator {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #00ff88;
            animation: pulse 2s ease-in-out infinite;
            box-shadow: 0 0 15px #00ff88;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(1.3); }
        }

        .status-text {
            color: #00b3ff;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header-bar {
            background: rgba(255, 255, 255, 0.05);
            padding: 12px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .user-info {
            color: #00b3ff;
            font-weight: 600;
        }

        .logout-btn {
            background: linear-gradient(145deg, #ff5f57, #cc4a47);
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 95, 87, 0.4);
        }

        .chatbox {
            background: linear-gradient(135deg, #0a0a0a, #000000);
            border: 2px solid #2a2a2a;
            border-radius: 12px;
            height: 500px;
            padding: 20px;
            overflow-y: auto;
            margin-bottom: 20px;
            box-shadow: inset 0 0 30px rgba(0, 0, 0, 0.8);
        }

        .message {
            padding: 16px 20px;
            border-radius: 12px;
            margin: 12px 0;
            font-size: 16px;
            line-height: 1.6;
            animation: slideIn 0.3s ease-out;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            max-width: 80%;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .message.user {
            background: linear-gradient(135deg, rgba(0, 179, 255, 0.25), rgba(0, 179, 255, 0.15));
            border-left: 4px solid #00b3ff;
            margin-left: auto;
        }

        .message.bot {
            background: linear-gradient(135deg, rgba(123, 97, 255, 0.25), rgba(123, 97, 255, 0.15));
            border-left: 4px solid #7b61ff;
        }

        .input-area {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        #messageInput {
            flex: 1;
            background: #1a1a1a;
            border: 2px solid #2a2a2a;
            border-radius: 10px;
            padding: 14px;
            font-size: 14px;
            color: #fff;
            font-family: 'Roboto Mono', monospace;
            transition: all 0.3s;
        }

        #messageInput:focus {
            outline: none;
            border-color: #00b3ff;
            box-shadow: 0 0 20px rgba(0, 179, 255, 0.3);
        }

        button {
            padding: 12px 28px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 13px;
        }

        .btn-primary {
            background: linear-gradient(145deg, #00b3ff, #0077cc);
            color: white;
            box-shadow: 0 4px 15px rgba(0, 179, 255, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(0, 179, 255, 0.5);
        }

        .btn-secondary {
            background: linear-gradient(145deg, #7b61ff, #5541cc);
            color: white;
            box-shadow: 0 4px 15px rgba(123, 97, 255, 0.3);
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(123, 97, 255, 0.5);
        }

        .footer-info {
            text-align: center;
            margin-top: 25px;
            padding: 15px;
            background: linear-gradient(135deg, rgba(0, 179, 255, 0.05), rgba(123, 97, 255, 0.05));
            border-radius: 10px;
            border: 1px solid #2a2a2a;
            color: #00b3ff;
            font-size: 12px;
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #1a1a1a;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #00b3ff, #7b61ff);
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="title">💻 K.A.R.E.N</div>
        <div class="subtitle">Sua assistente virtual</div>

        <div class="header-bar">
            <div class="user-info">👤 Bem-vindo, <?php echo htmlspecialchars($_SESSION['usuario']); ?>!</div>
            <a href="logout.php" class="logout-btn">Sair</a>
        </div>

        <div class="status-bar">
            <div class="status-indicator">
                <div class="status-dot"></div>
                <span class="status-text">Sistema Online</span>
            </div>
            <span class="status-text" id="statusDetails">Carregando...</span>
        </div>

        <div class="chatbox" id="chatbox">
            <div class="message bot">
                👋 Olá! Sou a K.A.R.E.N, sua assistente virtual. Como posso ajudar você hoje?
            </div>
        </div>

        <div class="input-area">
            <input type="text" id="messageInput" placeholder="Envie sua mensagem...">
            <button class="btn-primary" onclick="sendMessage()">📤 Enviar</button>
            <button class="btn-secondary" onclick="clearChat()">🗑️ Limpar</button>
        </div>

        <div class="footer-info">
            <strong>K.A.R.E.N </strong>
        </div>
    </div>

    <script>
        const chatbox = document.getElementById('chatbox');
        const messageInput = document.getElementById('messageInput');

        // Enter para enviar
        messageInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                sendMessage();
            }
        });

        function addMessage(text, isUser) {
            const message = document.createElement('div');
            message.className = 'message ' + (isUser ? 'user' : 'bot');
            message.innerHTML = text;
            chatbox.appendChild(message);
            chatbox.scrollTop = chatbox.scrollHeight;
        }

        async function sendMessage() {
            const text = messageInput.value.trim();
            if (!text) return;

            addMessage(text, true);
            messageInput.value = '';

            // Mensagem de processamento
            addMessage('⏳ Processando...', false);

            try {
                const formData = new FormData();
                formData.append('action', 'send_message');
                formData.append('message', text);

                const response = await fetch('karen.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                // Remove mensagem de processamento
                chatbox.removeChild(chatbox.lastChild);

                if (data.error) {
                    addMessage('❌ Erro: ' + data.error, false);
                } else if (data.response) {
                    const timestamp = new Date().toLocaleTimeString('pt-BR');
                    const responseText = data.response + 
                        `<div style='font-size: 13px; color: #00b3ff; margin-top: 10px; text-align: right;'>⏱️ ${timestamp}</div>`;
                    addMessage(responseText, false);
                } else {
                    addMessage('❌ Erro: Resposta indefinida do servidor', false);
                }

                updateStatus();
            } catch (error) {
                chatbox.removeChild(chatbox.lastChild);
                addMessage('❌ Erro de conexão: ' + error.message, false);
            }
        }

        function clearChat() {
            chatbox.innerHTML = '<div class="message bot">💬 Chat limpo! Como posso ajudar?</div>';
        }

        async function updateStatus() {
            try {
                const statusElement = document.getElementById('statusDetails');
                
                const formData = new FormData();
                formData.append('action', 'get_status');

                const response = await fetch('karen.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                
                if (statusElement && data.time) {
                    const statusText = `${data.time} • TAREFAS: ${data.tasks} | NOTAS: ${data.notes}`;
                    statusElement.textContent = statusText;
                }
                
            } catch (error) {
                console.error('Erro ao atualizar status:', error);
            }
        }

        // Atualizar status ao carregar e a cada 5 segundos
        document.addEventListener('DOMContentLoaded', function() {
            updateStatus();
            setInterval(updateStatus, 5000);
        });
    </script>
</body>
</html>
