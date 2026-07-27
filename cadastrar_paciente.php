<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'conexao.php';

// Bloqueia se não estiver logado
if (empty($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome        = trim($_POST['nome'] ?? '');
    $cpf         = trim($_POST['cpf'] ?? '');
    $telefone    = trim($_POST['telefone'] ?? '');
    $data_nasc   = trim($_POST['data_nascimento'] ?? '');
    $observacoes = trim($_POST['observacoes'] ?? '');

    if (empty($nome)) {
        $erro = "O campo 'Nome Completo' é obrigatório!";
    } else {
        // Converte a data do formato BR (dd/mm/aaaa) para o formato MySQL (aaaa-mm-dd)
        $data_mysql = null;
        if (!empty($data_nasc)) {
            $partes = explode('/', $data_nasc);
            if (count($partes) === 3) {
                $data_mysql = "{$partes[2]}-{$partes[1]}-{$partes[0]}";
            }
        }

        try {
            $sql = "INSERT INTO pacientes (nome, cpf, telefone, data_nascimento, observacoes) 
                    VALUES (:nome, :cpf, :telefone, :data_nascimento, :observacoes)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nome'            => $nome,
                ':cpf'             => !empty($cpf) ? $cpf : null,
                ':telefone'        => !empty($telefone) ? $telefone : null,
                ':data_nascimento' => $data_mysql,
                ':observacoes'     => !empty($observacoes) ? $observacoes : null
            ]);

            $novo_id = $pdo->lastInsertId();
            header("Location: prontuario.php?id=" . $novo_id);
            exit;

        } catch (PDOException $e) {
            $erro = "Erro ao cadastrar paciente: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Paciente - Painel Admin</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 25px; }
        .card { max-width: 650px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e9ecef; padding-bottom: 15px; margin-bottom: 20px; }
        .header h2 { margin: 0; color: #1b2a47; font-size: 22px; }
        .btn-voltar { background: #6c757d; color: white; text-decoration: none; padding: 8px 14px; border-radius: 4px; font-size: 14px; font-weight: bold; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 6px; color: #495057; font-size: 14px; }
        .form-group label span.req { color: #dc3545; }
        .form-control { width: 100%; padding: 10px 12px; border: 1px solid #ced4da; border-radius: 5px; box-sizing: border-box; font-size: 14px; }
        .form-control:focus { border-color: #007bff; outline: none; }
        textarea.form-control { resize: vertical; min-height: 110px; }
        .btn-salvar { background: #28a745; color: white; border: none; padding: 12px; font-size: 16px; font-weight: bold; border-radius: 5px; cursor: pointer; width: 100%; }
        .btn-salvar:hover { background: #218838; }
        .erro-alert { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 4px; border: 1px solid #f5c6cb; margin-bottom: 20px; font-size: 14px; }
    </style>
</head>
<body>

<div class="card">
    <div class="header">
        <h2>👤 Cadastrar Novo Paciente</h2>
        <a href="dashboard_admin.php" class="btn-voltar">← Voltar</a>
    </div>

    <?php if (!empty($erro)): ?>
        <div class="erro-alert"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST" action="cadastrar_paciente.php">
        <div class="form-group">
            <label for="nome">Nome Completo <span class="req">*</span></label>
            <input type="text" id="nome" name="nome" class="form-control" placeholder="Ex: Maria Silva" required autofocus>
        </div>

        <div class="form-group">
            <label for="cpf">CPF</label>
            <input type="text" id="cpf" name="cpf" class="form-control" placeholder="000.000.000-00" maxlength="14">
        </div>

        <div class="form-group">
            <label for="telefone">Telefone / WhatsApp</label>
            <input type="text" id="telefone" name="telefone" class="form-control" placeholder="(00) 99999-9999" maxlength="15">
        </div>

        <div class="form-group">
            <label for="data_nascimento">Data de Nascimento</label>
            <input type="text" id="data_nascimento" name="data_nascimento" class="form-control" placeholder="dd/mm/aaaa" maxlength="10">
        </div>

        <div class="form-group">
            <label for="observacoes">Observações Iniciais / Demanda Inicial</label>
            <textarea id="observacoes" name="observacoes" class="form-control" placeholder="Insira o motivo da consulta ou histórico prévio..."></textarea>
        </div>

        <button type="submit" class="btn-salvar">💾 Salvar Paciente</button>
    </form>
</div>

<!-- Scripts de Máscaras Automáticas para os Campos -->
<script>
    // Máscara CPF: 000.000.000-00
    document.getElementById('cpf').addEventListener('input', function(e) {
        let v = e.target.value.replace(/\D/g, '');
        v = v.replace(/(\d{3})(\d)/, '$1.$2');
        v = v.replace(/(\d{3})(\d)/, '$1.$2');
        v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        e.target.value = v;
    });

    // Máscara Telefone/WhatsApp: (00) 99999-9999
    document.getElementById('telefone').addEventListener('input', function(e) {
        let v = e.target.value.replace(/\D/g, '');
        v = v.replace(/^(\d{2})(\d)/g, '($1) $2');
        v = v.replace(/(\d)(\d{4})$/, '$1-$2');
        e.target.value = v;
    });

    // Máscara Data: dd/mm/aaaa
    document.getElementById('data_nascimento').addEventListener('input', function(e) {
        let v = e.target.value.replace(/\D/g, '');
        v = v.replace(/(\d{2})(\d)/, '$1/$2');
        v = v.replace(/(\d{2})(\d)/, '$1/$2');
        e.target.value = v;
    });
</script>

</body>
</html>
