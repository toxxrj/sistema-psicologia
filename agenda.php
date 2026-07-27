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

$mensagem = '';
$tipo_mensagem = '';

// 1. NOVO AGENDAMENTO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'agendar') {
    $paciente_id   = filter_input(INPUT_POST, 'paciente_id', FILTER_VALIDATE_INT);
    $data_consulta = trim($_POST['data_consulta'] ?? '');
    $horario       = trim($_POST['horario'] ?? '');
    $tipo          = trim($_POST['tipo'] ?? 'Sessão Individual');
    $observacoes   = trim($_POST['observacoes'] ?? '');

    if ($paciente_id && !empty($data_consulta) && !empty($horario)) {
        try {
            $sql = "INSERT INTO agendamentos (paciente_id, data_consulta, horario, tipo, observacoes) 
                    VALUES (:paciente_id, :data_consulta, :horario, :tipo, :observacoes)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':paciente_id'   => $paciente_id,
                ':data_consulta' => $data_consulta,
                ':horario'       => $horario,
                ':tipo'          => $tipo,
                ':observacoes'   => !empty($observacoes) ? $observacoes : null
            ]);

            $mensagem = "Consulta agendada com sucesso!";
            $tipo_mensagem = "sucesso";
        } catch (PDOException $e) {
            $mensagem = "Erro ao agendar consulta: " . $e->getMessage();
            $tipo_mensagem = "erro";
        }
    } else {
        $mensagem = "Selecione o paciente, a data e o horário!";
        $tipo_mensagem = "erro";
    }
}

// 2. ATUALIZAR STATUS DA CONSULTA
if (isset($_GET['mudar_status']) && isset($_GET['id'])) {
    $id_agendamento = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $novo_status     = trim($_GET['mudar_status']);
    
    $status_validos = ['Agendado', 'Confirmado', 'Realizado', 'Cancelado'];
    if ($id_agendamento && in_array($novo_status, $status_validos)) {
        $stmt = $pdo->prepare("UPDATE agendamentos SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $novo_status, ':id' => $id_agendamento]);
        header("Location: agenda.php");
        exit;
    }
}

// 3. EXCLUIR CONSULTA
if (isset($_GET['excluir'])) {
    $id_excluir = filter_input(INPUT_GET, 'excluir', FILTER_VALIDATE_INT);
    if ($id_excluir) {
        $stmt = $pdo->prepare("DELETE FROM agendamentos WHERE id = :id");
        $stmt->execute([':id' => $id_excluir]);
        header("Location: agenda.php");
        exit;
    }
}

// BUSCA LISTA DE PACIENTES PARA O SELECT
$pacientes = $pdo->query("SELECT id, nome FROM pacientes ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);

// BUSCA OS AGENDAMENTOS
$sqlAgendamentos = "SELECT a.*, p.nome AS paciente_nome, p.telefone 
                    FROM agendamentos a 
                    JOIN pacientes p ON a.paciente_id = p.id 
                    ORDER BY a.data_consulta DESC, a.horario ASC";
$agendamentos = $pdo->query($sqlAgendamentos)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda de Consultas</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0; color: #333; }
        .navbar { background: #1b2a47; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h1 { margin: 0; font-size: 20px; }
        .btn-top { background: #6c757d; color: white; text-decoration: none; padding: 7px 14px; border-radius: 4px; font-size: 13px; font-weight: bold; }
        
        .container { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        
        .card { background: white; border-radius: 8px; padding: 25px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h2 { margin-top: 0; color: #1b2a47; font-size: 18px; border-bottom: 2px solid #e9ecef; padding-bottom: 10px; margin-bottom: 20px; }
        
        .form-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 15px; }
        .form-group { margin-bottom: 15px; }
        .form-group.full { grid-column: span 4; }
        .form-group label { display: block; font-weight: bold; font-size: 13px; margin-bottom: 5px; color: #495057; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ced4da; border-radius: 5px; font-size: 14px; }
        
        .btn-salvar { background: #28a745; color: white; border: none; padding: 12px 20px; font-size: 15px; font-weight: bold; border-radius: 5px; cursor: pointer; }
        .btn-salvar:hover { background: #218838; }

        .alert { padding: 12px; border-radius: 4px; margin-bottom: 20px; font-size: 14px; }
        .alert-erro { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-sucesso { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table th, table td { padding: 12px; text-align: left; border-bottom: 1px solid #e9ecef; font-size: 14px; }
        table th { background: #f8f9fa; color: #495057; }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .badge-Agendado { background: #ffeba2; color: #856404; }
        .badge-Confirmado { background: #cce5ff; color: #004085; }
        .badge-Realizado { background: #d4edda; color: #155724; }
        .badge-Cancelado { background: #f8d7da; color: #721c24; }

        .action-link { text-decoration: none; font-size: 12px; margin-right: 8px; font-weight: bold; }
        .link-del { color: #dc3545; }
    </style>
</head>
<body>

<div class="navbar">
    <h1>📅 Agenda de Consultas</h1>
    <div>
        <a href="dashboard_admin.php" class="btn-top">← Voltar ao Painel</a>
    </div>
</div>

<div class="container">

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?= $tipo_mensagem ?>"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>

    <!-- NOVO AGENDAMENTO -->
    <div class="card">
        <h2>➕ Marcar Nova Consulta</h2>
        <form method="POST" action="agenda.php">
            <input type="hidden" name="acao" value="agendar">
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="paciente_id">Paciente *</label>
                    <select id="paciente_id" name="paciente_id" class="form-control" required>
                        <option value="">Selecione o paciente...</option>
                        <?php foreach ($pacientes as $pac): ?>
                            <option value="<?= $pac['id'] ?>"><?= htmlspecialchars($pac['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="data_consulta">Data *</label>
                    <input type="date" id="data_consulta" name="data_consulta" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="horario">Horário *</label>
                    <input type="time" id="horario" name="horario" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="tipo">Tipo de Atendimento</label>
                    <select id="tipo" name="tipo" class="form-control">
                        <option value="Sessão Individual">Sessão Individual</option>
                        <option value="Primeira Consulta">Primeira Consulta</option>
                        <option value="Retorno">Retorno</option>
                        <option value="Terapia de Casal">Terapia de Casal</option>
                    </select>
                </div>

                <div class="form-group full">
                    <label for="observacoes">Observações da Consulta</label>
                    <input type="text" id="observacoes" name="observacoes" class="form-control" placeholder="Ex: Paciente solicitou modalidade online">
                </div>
            </div>

            <button type="submit" class="btn-salvar">🗓️ Confirmar Agendamento</button>
        </form>
    </div>

    <!-- LISTA DE CONSULTAS -->
    <div class="card">
        <h2>📋 Consultas Marcadas</h2>
        <?php if (!empty($agendamentos)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Data e Hora</th>
                        <th>Paciente</th>
                        <th>Contato</th>
                        <th>Tipo</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($agendamentos as $agenda): ?>
                        <tr>
                            <td>
                                <strong><?= date('d/m/Y', strtotime($agenda['data_consulta'])) ?></strong> 
                                às <?= date('H:i', strtotime($agenda['horario'])) ?>
                            </td>
                            <td>
                                <a href="prontuario.php?id=<?= $agenda['paciente_id'] ?>" style="color:#007bff; text-decoration:none; font-weight:bold;">
                                    <?= htmlspecialchars($agenda['paciente_nome']) ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($agenda['telefone'] ?? '---') ?></td>
                            <td><?= htmlspecialchars($agenda['tipo']) ?></td>
                            <td>
                                <span class="badge badge-<?= $agenda['status'] ?>">
                                    <?= $agenda['status'] ?>
                                </span>
                            </td>
                            <td>
                                <!-- Mudar Status -->
                                <select onchange="location = this.value;" style="padding: 4px; border-radius: 4px; font-size: 12px;">
                                    <option value="">Alterar Status...</option>
                                    <option value="agenda.php?mudar_status=Agendado&id=<?= $agenda['id'] ?>">Agendado</option>
                                    <option value="agenda.php?mudar_status=Confirmado&id=<?= $agenda['id'] ?>">Confirmado</option>
                                    <option value="agenda.php?mudar_status=Realizado&id=<?= $agenda['id'] ?>">Realizado</option>
                                    <option value="agenda.php?mudar_status=Cancelado&id=<?= $agenda['id'] ?>">Cancelado</option>
                                </select>
                                <a href="agenda.php?excluir=<?= $agenda['id'] ?>" class="action-link link-del" onclick="return confirm('Deseja cancelar este agendamento?')">Excluir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color: #6c757d; font-style: italic;">Nenhuma consulta agendada no momento.</p>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
