
<?php
$servidor = "localhost";
$usuario = "root";
$senha = "root";
$banco = "karen";

$conn = new mysqli($servidor, $usuario, $senha, $banco);

if ($conn->connect_error) {
    die("Conexão falhou: " . $conn->connect_error);
}
?>
