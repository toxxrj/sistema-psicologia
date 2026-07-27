<?php
// atualizar_admin.php
require_once 'conexao.php';

$email = 'admin@suporte.com';
$senhaPura = 'qws12axx';
$nome = 'Administrador do Sistema';
$perfil = 'admin';

// Gera o hash seguro da senha
$senhaHash = password_hash($senhaPura, PASSWORD_DEFAULT);

try {
    // Verifica se o usuário já existe
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $usuario = $stmt->fetch();

    if ($usuario) {
        // Atualiza a senha e perfil se já existir
        $stmtUpdate = $pdo->prepare("UPDATE usuarios SET senha = :senha, perfil = :perfil WHERE email = :email");
        $stmtUpdate->execute([
            ':senha'  => $senhaHash,
            ':perfil' => $perfil,
            ':email'  => $email
        ]);
        echo "<h2>✅ Administrador atualizado com sucesso!</h2>";
    } else {
        // Insere o novo administrador
        $stmtInsert = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, perfil) VALUES (:nome, :email, :senha, :perfil)");
        $stmtInsert->execute([
            ':nome'   => $nome,
            ':email'  => $email,
            ':senha'  => $senhaHash,
            ':perfil' => $perfil
        ]);
        echo "<h2>✅ Administrador cadastrado com sucesso!</h2>";
    }

    echo "<p><strong>E-mail:</strong> $email<br><strong>Senha:</strong> $senhaPura</p>";
    echo "<a href='login.php'>Ir para o Login</a>";

} catch (PDOException $e) {
    die("Erro no banco de dados: " . $e->getMessage());
}
