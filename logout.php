<?php
// logout.php: Arquivo responsável por encerrar a sessão do usuário e redirecioná-lo para a página de login

session_start(); // Inicia a sessão (necessário para poder destruí-la)

// Destroi todos os dados da sessão atual (encerra o login do usuário)
session_destroy();

// Redireciona o usuário de volta para a página de login (index.html)
header("Location: index.html");

// Encerra o script imediatamente após o redirecionamento
exit();
?>
