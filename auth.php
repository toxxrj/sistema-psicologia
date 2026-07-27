<?php
// auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Se não houver ID de usuário logado, redireciona para o login
if (empty($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}
?>
