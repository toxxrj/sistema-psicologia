<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'conexao.php';

// Bloqueia se o usuário não estiver logado
if (empty($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Filtro de busca por nome ou CPF
$busca = trim($_GET['busca'] ?? '');

try {
    if (!empty($busca)) {
        $sql = "SELECT * FROM pacientes 
                WHERE nome LIKE :busca OR cpf LIKE :busca 
                ORDER BY nome ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':busca' => '%' . $busca . '%']);
    } else {
        $sql = "SELECT * FROM pacientes ORDER BY nome ASC";
        $stmt = $pdo->query($sql);
    }
    $pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pacientes = [];
    $erro = "Erro ao carregar pacientes: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Pacientes</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; color: #333; margin: 0; padding: 0; }
        
        .navbar { background: #1b2a47; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h1 { margin: 0; font-size: 20px; }
        .btn-voltar { background: #6c757d; color: white; text-decoration: none; padding: 8px 14px; border-radius: 4px; font-size: 13px; font-weight: bold; }
        .btn-voltar:hover { background: #5a6268; }

        .container { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        
        .card { background: white; border-radius: 8px; padding: 25px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .card-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e9ecef; padding-bottom: 15px; margin-bottom: 20px; }
        .card-header h2 { margin: 0; color: #1b2a47; font-size: 20px; }

        /* Barra de pesquisa */
        .search-box { display: flex; gap: 10px; margin-bottom: 20px; }
        .search-input { flex: 1; padding: 10px; border: 1px solid #ced4da; border-radius: 5px; font-size: 14px; }
        .btn-buscar { background: #1b2a47; color: white; border: none; padding: 10px 20px; border-radius: 5px; font-weight: bold; cursor: pointer; }
        .btn-limpar { background: #e2e6ea; color: #333; text-decoration: none; padding: 10px 15px; border-radius: 5px; font-size: 14px; display: inline-flex; align-items: center; }

        /* Tabela */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table th, table td { padding: 12px; text-align: left; border-bottom: 1px solid #e9ecef; font-size: 14px; vertical-align: middle; }
        table th { background: #f8f9fa; color: #495057; font-weight: bold; }

        /* Botões de Ação */
        .acoes-cell { display: flex; gap: 6px; flex-wrap: wrap; }
        .btn-acao { padding: 6px 10px; border-radius: 4px; font-size: 12px; font-weight: bold; text-decoration: none; color: white; display: inline-flex; align-items: center; gap: 4px; }
        .btn-prontuario { background: #007bff; }
        .btn-prontuario:hover { background: #0056b3; }
        .btn-sessao { background: #28a745; }
        .btn-sessao:hover { background: #218838; }
        .btn-pix { background: #00bdae; }
        .btn-pix:hover { background: #00998d; }

        .total-info { margin-top: 15px; font-size: 13px; color: #6c757d; }
    </style>
</head>
<body>

<div class="navbar">
    <h1>👥 Pacientes Cadastrados</h1>
    <a href="dashboard_admin.php" class="btn-voltar">← Painel Principal</a>
</div>

<div class="container">
    <div class="card">
        <div class="card-header">
            <h2>🔍 Consultar e Iniciar Atendimentos</h2>
        </div>

        <!-- BARRA DE BUSCA -->
        <form method="GET" action="pacientes.php" class="search-box">
            <input type="text" name="busca" class="search-input" placeholder="Buscar paciente por nome ou CPF..." value="<?= htmlspecialchars($busca) ?>">
            <button type="submit" class="btn-buscar">Buscar</button>
            <?php if (!empty($busca)): ?>
                <a href="pacientes.php" class="btn-limpar">Limpar</a>
            <?php endif; ?>
        </form>

        <!-- LISTA DE PACIENTES -->
        <?php if (!empty($pacientes)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Telefone / WhatsApp</th>
                        <th>CPF</th>
                        <th style="text-align: center;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pacientes as $p): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($p['nome']) ?></strong>
                            </td>
                            <td><?= htmlspecialchars($p['telefone'] ?? '---') ?></td>
                            <td><?= htmlspecialchars($p['cpf'] ?? '---') ?></td>
                            <td style="text-align: center;">
                                <div class="acoes-cell">
                                    <!-- AÇÃO 1: Acessar Prontuário -->
                                    <a href="prontuario.php?id=<?= $p['id'] ?>" class="btn-acao btn-prontuario" title="Abrir Prontuário">
                                        📂 Prontuário
                                    </a>

                                    <!-- AÇÃO 2: Iniciar Sessão/Atendimento ao Vivo -->
                                    <a href="iniciar_sessao_admin.php?paciente_id=<?= $p['id'] ?>" class="btn-acao btn-sessao" title="Iniciar Videochamada/Sessão">
                                        🎥 Iniciar Sessão
                                    </a>

                                    <!-- AÇÃO 3: Gerar Pagamento PIX -->
                                    <a href="pagamento_pix.php?paciente_id=<?= $p['id'] ?>" class="btn-acao btn-pix" title="Cobrança PIX">
                                        💳 PIX
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="total-info">
                Exibindo <strong><?= count($pacientes) ?></strong> paciente(s) encontrado(s).
            </div>
        <?php else: ?>
            <p style="color: #6c757d; font-style: italic; text-align: center; padding: 20px 0;">
                Nenhum paciente encontrado.
            </p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
