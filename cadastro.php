<?php
// cadastro.php: Recebe dados do formulário de cadastro e armazena no banco de dados

// Inclui o arquivo de conexão com o banco de dados (conexao.php)
include "conexao.php";

// Recebe os dados enviados pelo formulário via método POST
$usuario = $_POST['usuario']; // Obtém o nome de usuário digitado
$senha = $_POST['senha'];     // Obtém a senha digitada

// Verifica se o usuário já existe no banco de dados
$sql = "SELECT * FROM usuarios WHERE usuario = ?"; // Consulta SQL com parâmetro (placeholder ?)
$stmt = $conn->prepare($sql);                     // Prepara a consulta SQL para evitar SQL Injection
$stmt->bind_param("s", $usuario);                 // Substitui o placeholder pelo valor da variável $usuario (s = string)
$stmt->execute();                                 // Executa a consulta
$resultado = $stmt->get_result();                 // Obtém o resultado da consulta

// Se encontrar um ou mais registros, o usuário já está cadastrado
if ($resultado->num_rows > 0) {
    // Exibe mensagem informando que o usuário já está cadastrado e oferece link para login
    echo "Usuário já cadastrado. <a href='index.html'>Fazer login</a>";
} else {
    // Se não encontrou, significa que o usuário é novo

    // Cria um hash seguro da senha antes de armazenar no banco
    // Isso é essencial para proteger a senha em caso de invasão ao banco
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

    // Prepara o comando SQL para inserir o novo usuário no banco
    $sql = "INSERT INTO usuarios (usuario, senha) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);                       // Prepara a inserção
    $stmt->bind_param("ss", $usuario, $senha_hash);     // Substitui os placeholders por usuário e senha criptografada (ss = duas strings)

    // Executa a inserção no banco de dados
    if ($stmt->execute()) {
        // Se o cadastro foi bem-sucedido, exibe mensagem com link para login
        echo "Cadastro realizado com sucesso! <a href='index.html'>Login</a>";
    } else {
        // Em caso de erro na inserção, exibe o erro do MySQL
        echo "Erro ao cadastrar: " . $conn->error;
    }
}

// Fecha a conexão com o banco de dados
$conn->close();
?>

