<?php
// cadastrar_psicologa.php
require_once 'auth.php';
require_once 'conexao.php';

// TRAVA DE SEGURANÇA: Somente Administrador acessa
if (empty($_SESSION['usuario_perfil']) || $_SESSION['usuario_perfil'] !== 'admin') {
    die("<div style='color:red; font-family:sans-serif; padding:20px; text-align:center;'>
            <h2>Acesso Negado 🚫</h2>
            <p>Apenas o Administrador tem permissão para cadastrar novas psicólogas.</p>
            <a href='painel_admin.php'>Voltar ao Painel</a>
         </div>");
}

$mensagem = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (!empty($nome) && !empty($email) && !empty($senha)) {
        // Criptografa a senha
        $hashSenha = password_hash($senha, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, perfil) VALUES (:nome, :email, :senha, 'psicologa')");
            $stmt->execute([
                ':nome'  => $nome,
                ':email' => $email,
                ':senha' => $hashSenha
            ]);
            $mensagem = "Psicóloga cadastrada com sucesso!";
        } catch (PDOException $e) {
            $erro = "Erro ao cadastrar (E-mail já existente ou erro no banco).";
        }
    } else {
        $erro = "Preencha todos os campos obrigatórios.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastrar Psicóloga - Admin</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; padding: 20px; }
        .card { max-width: 450px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; background: #007bff; color: white; border: none; padding: 12px; font-size: 16px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .sucesso { color: green; font-weight: bold; margin-bottom: 10px; }
        .erro { color: red; font-weight: bold; margin-bottom: 10px; }
    </style>
</head>
<body>

<div class="card">
    <a href="painel_admin.php" style="text-decoration:none; color:#6c757d;">← Voltar ao Painel</a>
    <h2 style="margin-top:15px;">👩‍⚕️ Cadastrar Psicóloga</h2>

    <?php if ($mensagem): ?><div class="sucesso"><?= $mensagem ?></div><?php endif; ?>
    <?php if ($erro): ?><div class="erro"><?= $erro ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Nome Completo *</label>
            <input type="text" name="nome" required>
        </div>
        <div class="form-group">
            <label>E-mail (Login) *</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Senha de Acesso *</label>
            <input type="password" name="senha" required>
        </div>
        <button type="submit">Cadastrar Psicóloga</button>
    </form>
</div>

</body>
</html>
