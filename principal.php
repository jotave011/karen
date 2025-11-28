<?php
// principal.php: Página principal acessada após o login bem-sucedido

session_start(); // Inicia a sessão para acessar as variáveis armazenadas (como o nome do usuário)

// Verifica se o usuário está logado (se existe a variável de sessão 'usuario')
if (!isset($_SESSION['usuario'])) {
    // Se não estiver logado, redireciona para a página de login
    header("Location: index.html");
    exit(); // Encerra o script imediatamente após o redirecionamento
}
?>

<!DOCTYPE html> <!-- Declaração do tipo de documento HTML5 -->
<html lang="pt-br"> <!-- Define o idioma da página como português do Brasil -->
<head>
    <meta charset="UTF-8"> <!-- Define a codificação de caracteres como UTF-8 -->
    <title>Página Principal</title> <!-- Define o título da aba do navegador -->
    <link rel="stylesheet" href="estilo.css"> <!-- Importa o arquivo de estilo CSS -->
</head>
<body>
    <div class="container"> <!-- Container central para o conteúdo da página -->
        <!-- Exibe uma mensagem de boas-vindas com o nome do usuário logado -->
        <h2>Bem-vindo, <?php echo htmlspecialchars($_SESSION['usuario']); ?>!</h2>
        
        <!-- Mensagem informando que o usuário está logado -->
        <p>Você está logado no sistema.</p>

        <!-- Link para a página logout.php, que encerrará a sessão do usuário -->
        <a href="logout.php">Sair</a>
    </div>
</body>
</html>
