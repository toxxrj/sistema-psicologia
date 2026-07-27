<?php
// cadastrar_admin.php
require_once 'conexao.php';

$nome  = 'Administrador';
$email = 'admin@suporte.com';
$senha = 'qws12axx'; // Insira a senha que desejar aqui
$crp   = 'CRP 00/000000';

// Criptografa a senha com a função nativa do PHP
$senhaHash = password_hash($senha, PASSWORD_DEFAULT);

try {
    // Remove se já existir para evitar duplicidade
    $stmtDelete = $pdo->prepare("DELETE FROM usuarios WHERE email = :email");
    $stmtDelete->execute([':email' => $email]);

    // Insere o novo usuário
    $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, cro_crp) VALUES (:nome, :email, :senha, :crp)");
    $stmt->execute([
        ':nome'  => $nome,
        ':email' => $email,
        ':senha' => $senhaHash,
        ':crp'   => $crp
    ]);

    echo "<h2 style='color: green;'>Usuário $email cadastrado com sucesso!</h2>";
    echo "<p>Agora acesse <a href='login.php'>login.php</a> e faça login com a senha: <strong>$senha</strong></p>";
} catch (PDOException $e) {
    echo "<h2 style='color: red;'>Erro ao cadastrar: " . $e->getMessage() . "</h2>";
}
?>
