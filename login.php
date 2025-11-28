<?php
// login.php: Valida login do usuário

session_start(); // Inicia a sessão para poder armazenar e acessar dados entre páginas (como o nome do usuário logado)

// Inclui o arquivo de conexão com o banco de dados (conexao.php)
include "conexao.php";

// Recebe os dados enviados pelo formulário de login via método POST
$usuario = $_POST['usuario']; // Armazena o nome de usuário digitado
$senha = $_POST['senha'];     // Armazena a senha digitada

// Prepara uma consulta SQL para buscar o usuário no banco de dados
$sql = "SELECT * FROM usuarios WHERE usuario = ?"; // Consulta com parâmetro para evitar SQL Injection
$stmt = $conn->prepare($sql);                     // Prepara a consulta
$stmt->bind_param("s", $usuario);                 // Substitui o placeholder "?" pelo nome de usuário informado
$stmt->execute();                                 // Executa a consulta
$resultado = $stmt->get_result();                 // Obtém os resultados da consulta

// Verifica se foi encontrado exatamente 1 usuário com o nome informado
if ($resultado->num_rows == 1) {
    // Usuário encontrado, busca os dados do banco (usuário e senha criptografada)
    $dados = $resultado->fetch_assoc();

    // Verifica se a senha informada corresponde ao hash armazenado no banco de dados
    if (password_verify($senha, $dados['senha'])) {
        // Senha válida: login bem-sucedido
        // Salva o nome do usuário na sessão para manter o login ativo entre páginas
        $_SESSION['usuario'] = $usuario;

        // Redireciona para a página principal do sistema
        header("Location: karen.php");
        exit(); // Encerra o script após redirecionamento
    } else {
        // Senha incorreta
        echo "Senha incorreta. <a href='index.html'>Tente novamente</a>";
    }
} else {
    // Nenhum usuário encontrado com o nome informado
    echo "Usuário não encontrado. <a href='cadastro.html'>Cadastre-se</a>";
}

// Fecha a conexão com o banco de dados
$conn->close();
?>
