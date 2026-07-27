<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Define o fuso horário oficial para Brasília
date_default_timezone_set('America/Sao_Paulo');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'conexao.php';

// Verificação de autenticação
if (empty($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

// Obtém o ID do paciente via GET ou POST
$id_paciente = (int)($_GET['id'] ?? $_GET['paciente_id'] ?? $_POST['id_paciente'] ?? 0);

if ($id_paciente <= 0) {
    die("Paciente não informado.");
}

// Busca os dados do paciente (sem a coluna 'email')
try {
    $stmt = $pdo->prepare("SELECT id, nome, telefone, valor_consulta, data_nascimento FROM pacientes WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id_paciente]);
    $paciente = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$paciente) {
        die("Paciente não encontrado.");
    }
} catch (PDOException $e) {
    die("Erro ao buscar paciente: " . $e->getMessage());
}

// Busca o histórico de prontuários (evoluções anteriores)
try {
    $stmtP = $pdo->prepare("SELECT p.*, u.nome as nome_psicologo 
                            FROM prontuarios p 
                            LEFT JOIN usuarios u ON p.psicologo_id = u.id 
                            WHERE p.paciente_id = :paciente_id 
                            ORDER BY p.data_atendimento DESC");
    $stmtP->execute([':paciente_id' => $id_paciente]);
    $historico_prontuarios = $stmtP->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $historico_prontuarios = [];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prontuário - <?= htmlspecialchars($paciente['nome']) ?> | Espaço Psico</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0; color: #333; }
        
        .header { background: #1b4965; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { margin: 0; font-size: 20px; }

        .container { max-width: 1100px; margin: 25px auto; padding: 0 20px; }

        /* Card de Informações do Paciente + Botão Iniciar Sessão */
        .patient-card { 
            background: white; 
            padding: 25px; 
            border-radius: 8px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.08); 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            flex-wrap: wrap; 
            gap: 15px; 
            margin-bottom: 25px; 
            border-left: 5px solid #62b6cb;
        }

        .patient-info h2 { margin: 0 0 8px 0; color: #1b4965; font-size: 22px; }
        .patient-details { color: #555; font-size: 14px; display: flex; gap: 20px; flex-wrap: wrap; }
        .patient-details span { display: inline-flex; align-items: center; gap: 5px; }

        /* Estilo do Botão Iniciar Sessão */
        .btn-iniciar-sessao {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: #28a745;
            color: white;
            padding: 12px 22px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 15px;
            transition: background-color 0.2s, transform 0.1s;
            box-shadow: 0 3px 6px rgba(40, 167, 69, 0.25);
        }

        .btn-iniciar-sessao:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }

        /* Histórico de Evoluções */
        .section-title { font-size: 18px; color: #1b4965; margin-bottom: 15px; border-bottom: 2px solid #eef2f5; padding-bottom: 8px; }

        .timeline-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 15px; }
        .timeline-header { display: flex; justify-content: space-between; border-bottom: 1px solid #eee; padding-bottom: 8px; margin-bottom: 12px; font-size: 13px; color: #777; }
        .timeline-header strong { color: #1b4965; }
        .timeline-body { font-size: 14px; line-height: 1.6; color: #444; whitespace: pre-wrap; }

        .btn-voltar { display: inline-block; background: #6c757d; color: white; text-decoration: none; padding: 8px 15px; border-radius: 4px; font-size: 13px; font-weight: bold; }
        .btn-voltar:hover { background: #5a6268; }

        .empty-history { background: white; padding: 30px; text-align: center; color: #777; border-radius: 8px; font-style: italic; }
    </style>
</head>
<body>

<div class="header">
    <h1>📂 Prontuário do Paciente</h1>
    <a href="painel_psicologo.php" class="btn-voltar">← Voltar ao Painel</a>
</div>

<div class="container">

    <!-- CARD PRINCIPAL COM DADOS DO PACIENTE E O BOTÃO DE INICIAR SESSÃO -->
    <div class="patient-card">
        <div class="patient-info">
            <h2><?= htmlspecialchars($paciente['nome']) ?></h2>
            <div class="patient-details">
                <span>📞 <?= htmlspecialchars($paciente['telefone'] ?? 'Não informado') ?></span>
                <span>💰 Consulta: R$ <?= number_format($paciente['valor_consulta'] ?? 0, 2, ',', '.') ?></span>
            </div>
        </div>

        <!-- BOTÃO PARA INICIAR A SESSÃO -->
        <a href="iniciar_sessao_admin.php?paciente_id=<?= $paciente['id'] ?>" class="btn-iniciar-sessao">
            🎥 Iniciar Sessão
        </a>
    </div>

    <!-- HISTÓRICO DE ATENDIMENTOS -->
    <h3 class="section-title">📋 Histórico de Evoluções e Anotações</h3>

    <?php if (!empty($historico_prontuarios)): ?>
        <?php foreach ($historico_prontuarios as $registro): ?>
            <?php 
                $data_formatada = date('d/m/Y \à\s H:i', strtotime($registro['data_atendimento']));
            ?>
            <div class="timeline-card">
                <div class="timeline-header">
                    <span>Atendimento em <strong><?= $data_formatada ?></strong></span>
                    <span>Profissional: <strong><?= htmlspecialchars($registro['nome_psicologo'] ?? 'Psicólogo') ?></strong></span>
                </div>
                <div class="timeline-body"><?= nl2br(htmlspecialchars($registro['anotacoes'])) ?></div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-history">
            Nenhuma evolução registrada para este paciente ainda.<br>
            Clique em <strong>"Iniciar Sessão"</strong> acima para realizar e registrar o primeiro atendimento.
        </div>
    <?php endif; ?>

</div>

</body>
</html>
