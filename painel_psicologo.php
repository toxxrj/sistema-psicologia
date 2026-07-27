<?php
// Diagnóstico de erros em desenvolvimento
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'conexao.php';

// ===================================================
// 1. VERIFICAÇÃO E AUTENTICAÇÃO DO PSICÓLOGO
// ===================================================

// Se não estiver logado, redireciona para a tela de login
if (empty($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Busca as informações do usuário para validar se ele é psicólogo (ou admin)
try {
    $stmtUser = $pdo->prepare("SELECT id, nome, email, crp, tipo FROM usuarios WHERE id = :id LIMIT 1");
    $stmtUser->execute([':id' => $_SESSION['usuario_id']]);
    $usuarioLogado = $stmtUser->fetch(PDO::FETCH_ASSOC);

    // Se o usuário não existir no banco, força o logout
    if (!$usuarioLogado) {
        header("Location: logout.php");
        exit;
    }
} catch (PDOException $e) {
    die("Erro ao validar sessão: " . $e->getMessage());
}

// ===================================================
// 2. CONSULTAS DE DADOS PARA O PSICÓLOGO
// ===================================================

// Busca os pacientes cadastrados no sistema
try {
    $stmtPacientes = $pdo->query("SELECT id, nome, cpf, telefone, data_nascimento FROM pacientes ORDER BY nome ASC");
    $pacientes = $stmtPacientes->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pacientes = [];
}

// Busca os agendamentos recentes ou do dia
try {
    $sqlAgendamentos = "SELECT a.*, p.nome AS paciente_nome, p.telefone 
                        FROM agendamentos a 
                        JOIN pacientes p ON a.paciente_id = p.id 
                        ORDER BY a.data_consulta ASC, a.horario ASC 
                        LIMIT 10";
    $stmtAgendamentos = $pdo->query($sqlAgendamentos);
    $agendamentos = $stmtAgendamentos->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $agendamentos = [];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Psicólogo | Espaço Psico</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0; color: #333; }
        
        .header { background: #1b4965; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { margin: 0; font-size: 20px; }
        
        .user-info { display: flex; align-items: center; gap: 15px; }
        .user-badge { background: #62b6cb; color: #1b4965; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; text-transform: uppercase; }
        .user-details { text-align: right; font-size: 13px; }
        .user-details strong { display: block; color: #fff; }
        .user-details span { color: #cbd5e1; font-size: 12px; }

        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        @media (max-width: 900px) { .grid { grid-template-columns: 1fr; } }
        
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .card h2 { margin-top: 0; color: #1b4965; border-bottom: 2px solid #eef2f5; padding-bottom: 10px; font-size: 18px; display: flex; justify-content: space-between; align-items: center; }
        
        .search-box { margin-bottom: 15px; }
        .search-box input { width: 100%; padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table th, table td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        table th { background: #f8f9fa; color: #1b4965; }
        
        .btn-prontuario { background: #28a745; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; }
        .btn-prontuario:hover { background: #218838; }
        .btn-admin { background: #007bff; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; margin-right: 10px; }
        .btn-logout { background: #dc3545; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 13px; font-weight: bold; }
    </style>
</head>
<body>

<div class="header">
    <h1>🧠 Painel de Atendimento Psicológico</h1>
    
    <div class="user-info">
        <div class="user-details">
            <strong><?= htmlspecialchars($usuarioLogado['nome']) ?></strong>
            <span>
                <?= !empty($usuarioLogado['crp']) ? 'CRP: ' . htmlspecialchars($usuarioLogado['crp']) : htmlspecialchars($usuarioLogado['email']) ?>
            </span>
        </div>
        <span class="user-badge"><?= htmlspecialchars($usuarioLogado['tipo']) ?></span>
        
        <?php if (strtolower($usuarioLogado['tipo']) === 'admin'): ?>
            <a href="dashboard_admin.php" class="btn-admin">Painel Admin</a>
        <?php endif; ?>
        
        <a href="logout.php" class="btn-logout">Sair</a>
    </div>
</div>

<div class="container">

    <div class="grid">
        <!-- LISTA PRINCIPAL DE PACIENTES PARA ATENDIMENTO -->
        <div class="card">
            <h2>👥 Meus Pacientes</h2>
            
            <div class="search-box">
                <input type="text" id="inputBusca" onkeyup="filtrarPacientes()" placeholder="Buscar paciente por nome...">
            </div>

            <?php if (!empty($pacientes)): ?>
                <table id="tabelaPacientes">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Telefone</th>
                            <th>Nascimento</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pacientes as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['nome']) ?></strong></td>
                                <td><?= htmlspecialchars($p['telefone'] ?? '---') ?></td>
                                <td>
                                    <?= !empty($p['data_nascimento']) ? date('d/m/Y', strtotime($p['data_nascimento'])) : '---' ?>
                                </td>
                                <td>
                                    <a href="prontuario.php?id=<?= $p['id'] ?>" class="btn-prontuario">📋 Abrir Prontuário</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #777; font-size: 14px;">Nenhum paciente encontrado no sistema.</p>
            <?php endif; ?>
        </div>

        <!-- AGENDA E PRÓXIMAS CONSULTAS -->
        <div class="card">
            <h2>📅 Próximas Consultas</h2>
            <?php if (!empty($agendamentos)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Paciente</th>
                            <th>Data/Hora</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agendamentos as $ag): ?>
                            <tr>
                                <td><?= htmlspecialchars($ag['paciente_nome']) ?></td>
                                <td>
                                    <?= date('d/m/Y', strtotime($ag['data_consulta'])) ?><br>
                                    <small style="color:#666;"><?= htmlspecialchars($ag['horario']) ?></small>
                                </td>
                                <td>
                                    <a href="prontuario.php?id=<?= $ag['paciente_id'] ?>" class="btn-prontuario" style="padding: 3px 6px; font-size: 11px;">Atender</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #777; font-size: 13px;">Nenhum agendamento para os próximos dias.</p>
            <?php endif; ?>
        </div>
    </div>

</div>

<script>
// Filtro em tempo real para busca rápida de pacientes na tabela
function filtrarPacientes() {
    let input = document.getElementById("inputBusca");
    let filter = input.value.toLowerCase();
    let table = document.getElementById("tabelaPacientes");
    let tr = table.getElementsByTagName("tr");

    for (let i = 1; i < tr.length; i++) {
        let tdNome = tr[i].getElementsByTagName("td")[0];
        if (tdNome) {
            let txtValue = tdNome.textContent || tdNome.innerText;
            if (txtValue.toLowerCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    }
}
</script>

</body>
</html>
