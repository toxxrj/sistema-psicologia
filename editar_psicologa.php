<?php
// editar_psicologa.php
require_once 'auth.php';
require_once 'conexao.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$mensagem = '';
$erro = '';

if (!$id) {
    header('Location: cadastrar_psicologa.php');
    exit;
}

// Busca os dados do usuário a ser editado
$stmt = $pdo->prepare("SELECT id, nome, email, cro_crp FROM usuarios WHERE id = :id");
$stmt->execute([':id' => $id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    die("Profissional não encontrado.");
}

// Processa a atualização dos dados
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $crp   = filter_input(INPUT_POST, 'cro_crp', FILTER_SANITIZE_SPECIAL_CHARS);
    $senha = $_POST['senha'] ?? '';

    if ($nome && $email) {
        // Verifica se o e-mail já pertence a outro usuário
        $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email AND id != :id");
        $stmtCheck->execute([':email' => $email, ':id' => $id]);

        if ($stmtCheck->fetch()) {
            $erro = "Este e-mail já está em uso por outro profissional.";
        } else {
            // Se informou uma nova senha, atualiza o hash da senha também
            if (!empty($senha)) {
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
                $sql = "UPDATE usuarios SET nome = :nome, email = :email, cro_crp = :crp, senha = :senha WHERE id = :id";
                $params = [
                    ':nome'  => $nome,
                    ':email' => $email,
                    ':crp'   => $crp,
                    ':senha' => $senhaHash,
                    ':id'    => $id
                ];
            } else {
                // Atualiza sem alterar a senha
                $sql = "UPDATE usuarios SET nome = :nome, email = :email, cro_crp = :crp WHERE id = :id";
                $params = [
                    ':nome'  => $nome,
                    ':email' => $email,
                    ':crp'   => $crp,
                    ':id'    => $id
                ];
            }

            $stmtUpdate = $pdo->prepare($sql);
            $stmtUpdate->execute($params);

            $mensagem = "Dados atualizados com sucesso!";
            
            // Atualiza os dados exibidos na tela
            $usuario['nome']    = $nome;
            $usuario['email']   = $email;
            $usuario['cro_crp'] = $crp;
        }
    } else {
        $erro = "Nome e e-mail são obrigatórios.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar Psicóloga</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background-color: #f4f6f9; }
        .nav-bar { background: #343a40; color: #fff; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }
        .nav-bar a { color: #ff6b6b; text-decoration: none; font-weight: bold; }
        .container { max-width: 600px; margin: 30px auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        h2 { color: #333; margin-top: 0; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="email"], input[type="password"] { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { background-color: #007bff; color: white; border: none; padding: 10px 15px; cursor: pointer; border-radius: 4px; font-weight: bold; }
        button:hover { background-color: #0056b3; }
        .alerta { padding: 10px; background-color: #d4edda; color: #155724; margin-bottom: 15px; border-radius: 4px; }
        .erro { padding: 10px; background-color: #f8d7da; color: #721c24; margin-bottom: 15px; border-radius: 4px; }
        .voltar-btn { display: inline-block; margin-bottom: 15px; color: #007bff; text-decoration: none; font-weight: bold; }
        .dica { font-size: 12px; color: #666; margin-top: 3px; }
    </style>
</head>
<body>

<div class="nav-bar">
    <span>Bem-vindo(a), <strong><?= htmlspecialchars($_SESSION['usuario_nome']) ?></strong> (<?= htmlspecialchars($_SESSION['usuario_crp'] ?? 'Sem CRP') ?>)</span>
    <a href="logout.php">Sair</a>
</div>

<div class="container">
    <a href="cadastrar_psicologa.php" class="voltar-btn">← Voltar para a lista</a>
    
    <h2>Editar Profissional</h2>

    <?php if ($mensagem): ?>
        <div class="alerta"><?= $mensagem ?></div>
    <?php endif; ?>

    <?php if ($erro): ?>
        <div class="erro"><?= $erro ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Nome Completo *</label>
            <input type="text" name="nome" value="<?= htmlspecialchars($usuario['nome']) ?>" required>
        </div>
        <div class="form-group">
            <label>E-mail *</label>
            <input type="email" name="email" value="<?= htmlspecialchars($usuario['email']) ?>" required>
        </div>
        <div class="form-group">
            <label>CRP / Registro Profissional</label>
            <input type="text" name="cro_crp" value="<?= htmlspecialchars($usuario['cro_crp'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Nova Senha</label>
            <input type="password" name="senha" placeholder="••••••••">
            <div class="dica">Deixe em branco caso não queira alterar a senha do profissional.</div>
        </div>
        <button type="submit">Salvar Alterações</button>
    </form>
</div>

</body>
</html>
