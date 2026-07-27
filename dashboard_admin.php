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
// 1. VERIFICAÇÃO E AUTENTICAÇÃO DO ADMINISTRADOR
// ===================================================

if (empty($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

try {
    $stmtUser = $pdo->prepare("SELECT id, nome, email, tipo FROM usuarios WHERE id = :id LIMIT 1");
    $stmtUser->execute([':id' => $_SESSION['usuario_id']]);
    $usuarioLogado = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$usuarioLogado || strtolower($usuarioLogado['tipo']) !== 'admin') {
        if ($usuarioLogado && strtolower($usuarioLogado['tipo']) === 'psicologo') {
            header("Location: painel_psicologo.php");
            exit;
        } else {
            die("Acesso negado: Apenas administradores podem acessar esta página.");
        }
    }
} catch (PDOException $e) {
    die("Erro ao validar sessão: " . $e->getMessage());
}

$mensagem = '';
$tipo_mensagem = '';

// ===================================================
// 2. PROCESSAMENTO DO CADASTRO DE PACIENTE
// ===================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'cadastrar_paciente') { 
    $nome           = trim($_POST['nome'] ?? ''); 
    $cpf            = trim($_POST['cpf'] ?? ''); 
    $telefone       = trim($_POST['telefone'] ?? ''); 
    $data_nasc      = trim($_POST['data_nascimento'] ?? ''); 
    $observacoes    = trim($_POST['observacoes'] ?? ''); 
    $valor_raw      = trim($_POST['valor_consulta'] ?? '0');
    $valor_consulta = str_replace(',', '.', $valor_raw);

    if (empty($nome)) { 
        $mensagem = "O campo 'Nome Completo' do paciente é obrigatório!"; 
        $tipo_mensagem = "erro"; 
    } else { 
        $data_mysql = null; 
        if (!empty($data_nasc)) { 
            if (strpos($data_nasc, '/') !== false) {
                $partes = explode('/', $data_nasc); 
                if (count($partes) === 3) { 
                    $data_mysql = "{$partes[2]}-{$partes[1]}-{$partes[0]}"; 
                }
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_nasc)) {
                $data_mysql = $data_nasc;
            }
        } 

        try { 
            $sql = "INSERT INTO pacientes (nome, cpf, telefone, data_nascimento, observacoes, valor_consulta) 
                    VALUES (:nome, :cpf, :telefone, :data_nascimento, :observacoes, :valor_consulta)"; 
            
            $stmt = $pdo->prepare($sql); 
            $stmt->execute([ 
                ':nome'            => $nome, 
                ':cpf'             => !empty($cpf) ? $cpf : null, 
                ':telefone'        => !empty($telefone) ? $telefone : null, 
                ':data_nascimento' => $data_mysql, 
                ':observacoes'     => !empty($observacoes) ? $observacoes : null,
                ':valor_consulta'  => is_numeric($valor_consulta) ? $valor_consulta : 0.00
            ]); 

            $novo_id = $pdo->lastInsertId(); 
            header("Location: prontuario.php?id=" . $novo_id); 
            exit; 

        } catch (PDOException $e) { 
            $mensagem = "Erro ao cadastrar paciente: " . $e->getMessage(); 
            $tipo_mensagem = "erro"; 
        } 
    } 
} 

// ===================================================
// 3. ATUALIZAÇÃO DO VALOR DA CONSULTA DO PACIENTE
// ===================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'editar_valor_paciente') {
    $id_paciente = (int)($_POST['id_paciente'] ?? 0);
    $valor_raw   = trim($_POST['valor_consulta'] ?? '0');
    $valor       = str_replace(',', '.', $valor_raw);

    if ($id_paciente > 0 && is_numeric($valor)) {
        try {
            $stmt = $pdo->prepare("UPDATE pacientes SET valor_consulta = :valor WHERE id = :id");
            $stmt->execute([
                ':valor' => $valor,
                ':id'    => $id_paciente
            ]);

            $mensagem = "Valor da consulta atualizado com sucesso!";
            $tipo_mensagem = "sucesso";
        } catch (PDOException $e) {
            $mensagem = "Erro ao atualizar valor da consulta: " . $e->getMessage();
            $tipo_mensagem = "erro";
        }
    } else {
        $mensagem = "Valor ou paciente inválido!";
        $tipo_mensagem = "erro";
    }
}

// ===================================================
// 4. PROCESSAMENTO DO CADASTRO DE PSICÓLOGO
// ===================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'cadastrar_psicologo') {
    $nome    = trim($_POST['nome_psicologo'] ?? '');
    $email   = trim($_POST['email_psicologo'] ?? '');
    $crp     = trim($_POST['crp'] ?? '');
    $senha   = trim($_POST['senha_psicologo'] ?? '');

    if (empty($nome) || empty($email) || empty($senha)) {
        $mensagem = "Preencha o Nome, E-mail e Senha do psicólogo!";
        $tipo_mensagem = "erro";
    } else {
        try {
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

            $sql = "INSERT INTO usuarios (nome, email, crp, senha, tipo) VALUES (:nome, :email, :crp, :senha, 'psicologo')";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nome'  => $nome,
                ':email' => $email,
                ':crp'   => !empty($crp) ? $crp : null,
                ':senha' => $senha_hash
            ]);

            $mensagem = "Psicólogo(a) cadastrado(a) com sucesso!";
            $tipo_mensagem = "sucesso";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000 || strpos($e->getMessage(), '1062') !== false) {
                $mensagem = "O e-mail '{$email}' já está cadastrado para outro usuário!";
            } else {
                $mensagem = "Erro ao cadastrar psicólogo: " . $e->getMessage();
            }
            $tipo_mensagem = "erro";
        }
    }
}

// ===================================================
// 5. EDIÇÃO E EXCLUSÃO DE PSICÓLOGOS
// ===================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'editar_psicologo') {
    $id_psi  = (int)($_POST['id_psicologo'] ?? 0);
    $nome    = trim($_POST['nome_psicologo'] ?? '');
    $email   = trim($_POST['email_psicologo'] ?? '');
    $crp     = trim($_POST['crp'] ?? '');
    $senha   = trim($_POST['senha_psicologo'] ?? '');

    if ($id_psi <= 0 || empty($nome) || empty($email)) {
        $mensagem = "Dados inválidos para edição do psicólogo!";
        $tipo_mensagem = "erro";
    } else {
        try {
            if (!empty($senha)) {
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                $sql = "UPDATE usuarios SET nome = :nome, email = :email, crp = :crp, senha = :senha WHERE id = :id AND LOWER(tipo) = 'psicologo'";
                $params = [':nome' => $nome, ':email' => $email, ':crp' => !empty($crp) ? $crp : null, ':senha' => $senha_hash, ':id' => $id_psi];
            } else {
                $sql = "UPDATE usuarios SET nome = :nome, email = :email, crp = :crp WHERE id = :id AND LOWER(tipo) = 'psicologo'";
                $params = [':nome' => $nome, ':email' => $email, ':crp' => !empty($crp) ? $crp : null, ':id' => $id_psi];
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            $mensagem = "Dados do psicólogo atualizados com sucesso!";
            $tipo_mensagem = "sucesso";
        } catch (PDOException $e) {
            $mensagem = "Erro ao atualizar psicólogo: " . $e->getMessage();
            $tipo_mensagem = "erro";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'excluir_psicologo') {
    $id_psi = (int)($_POST['id_psicologo'] ?? 0);
    if ($id_psi > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = :id AND LOWER(tipo) = 'psicologo'");
            $stmt->execute([':id' => $id_psi]);
            $mensagem = "Psicólogo removido com sucesso!";
            $tipo_mensagem = "sucesso";
        } catch (PDOException $e) {
            $mensagem = "Erro ao excluir psicólogo: " . $e->getMessage();
            $tipo_mensagem = "erro";
        }
    }
}

// ===================================================
// 6. CONSULTAS GERAIS PARA O PAINEL
// ===================================================
try {
    $stmtPsicologos = $pdo->query("SELECT id, nome, email, crp FROM usuarios WHERE LOWER(tipo) = 'psicologo' ORDER BY nome ASC");
    $psicologos = $stmtPsicologos->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $psicologos = [];
}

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

try { 
    $stmtPacientes = $pdo->query("SELECT * FROM pacientes ORDER BY id DESC LIMIT 10"); 
    $pacientes = $stmtPacientes->fetchAll(PDO::FETCH_ASSOC); 
} catch (PDOException $e) { 
    $pacientes = []; 
} 
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Administrador | Espaço Psico</title>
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
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media (max-width: 900px) { .grid { grid-template-columns: 1fr; } }
        
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .card h2 { margin-top: 0; color: #1b4965; border-bottom: 2px solid #eef2f5; padding-bottom: 10px; font-size: 18px; display: flex; justify-content: space-between; align-items: center; }
        
        .alert { padding: 12px; border-radius: 5px; margin-bottom: 20px; font-weight: bold; font-size: 14px; }
        .alert-erro { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-sucesso { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }

        .form-group { margin-bottom: 12px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #1b4965; }
        .form-group input, .form-group textarea { width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #62b6cb; }

        .btn-submit { width: 100%; padding: 10px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 14px; color: white; transition: background 0.2s; }
        .btn-paciente { background: #28a745; }
        .btn-paciente:hover { background: #218838; }
        .btn-psicologo { background: #1b4965; }
        .btn-psicologo:hover { background: #113043; }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table th, table td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        table th { background: #f8f9fa; color: #1b4965; }
        
        .btn-prontuario { background: #28a745; color: white; padding: 4px 8px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; }
        .btn-editar { background: #ffc107; color: #333; border: none; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; margin-right: 4px; }
        .btn-editar:hover { background: #e0a800; }
        .btn-valor { background: #17a2b8; color: white; border: none; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; margin-right: 4px; }
        .btn-valor:hover { background: #138496; }
        .btn-excluir { background: #dc3545; color: white; border: none; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; }

        .btn-painel-psico { background: #62b6cb; color: #1b4965; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; margin-right: 10px; }
        .btn-logout { background: #dc3545; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 13px; font-weight: bold; }
        .badge-count { background: #eef2f5; color: #1b4965; padding: 2px 8px; border-radius: 12px; font-size: 12px; font-weight: normal; }

        /* MODAIS */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: white; width: 100%; max-width: 450px; border-radius: 8px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); position: relative; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eef2f5; padding-bottom: 10px; margin-bottom: 15px; }
        .modal-header h3 { margin: 0; color: #1b4965; font-size: 18px; }
        .close-modal { background: none; border: none; font-size: 20px; font-weight: bold; color: #888; cursor: pointer; }
    </style>
</head>
<body>

<div class="header">
    <h1>⚙️ Painel do Administrador</h1>
    
    <div class="user-info">
        <div class="user-details">
            <strong><?= htmlspecialchars($usuarioLogado['nome']) ?></strong>
            <span><?= htmlspecialchars($usuarioLogado['email']) ?></span>
        </div>
        <span class="user-badge"><?= htmlspecialchars($usuarioLogado['tipo']) ?></span>
        
        <a href="painel_psicologo.php" class="btn-painel-psico">Painel Clínico</a>
        <a href="logout.php" class="btn-logout">Sair</a>
    </div>
</div>

<div class="container">

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?= $tipo_mensagem ?>"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>

    <!-- FORMULÁRIOS DE CADASTRO -->
    <div class="grid">
        
        <!-- CADASTRO DE PACIENTE -->
        <div class="card">
            <h2>👤 Cadastrar Paciente</h2>
            <form method="POST" action="dashboard_admin.php">
                <input type="hidden" name="acao" value="cadastrar_paciente">

                <div class="form-group">
                    <label>Nome Completo *</label>
                    <input type="text" name="nome" required placeholder="Ex: Maria Santos">
                </div>

                <div class="form-group">
                    <label>CPF</label>
                    <input type="text" name="cpf" placeholder="000.000.000-00">
                </div>

                <div class="form-group">
                    <label>Telefone / WhatsApp</label>
                    <input type="text" name="telefone" placeholder="(00) 00000-0000">
                </div>

                <div class="form-group">
                    <label>Data de Nascimento</label>
                    <input type="date" name="data_nascimento">
                </div>

                <div class="form-group">
                    <label>Valor da Consulta (R$)</label>
                    <input type="text" name="valor_consulta" placeholder="150,00">
                </div>

                <div class="form-group">
                    <label>Observações</label>
                    <textarea name="observacoes" rows="2" placeholder="Notas iniciais..."></textarea>
                </div>

                <button type="submit" class="btn-submit btn-paciente">Cadastrar e Abrir Prontuário</button>
            </form>
        </div>

        <!-- CADASTRO DE PSICÓLOGO -->
        <div class="card">
            <h2>🧠 Cadastrar Psicólogo(a)</h2>
            <form method="POST" action="dashboard_admin.php">
                <input type="hidden" name="acao" value="cadastrar_psicologo">

                <div class="form-group">
                    <label>Nome Completo *</label>
                    <input type="text" name="nome_psicologo" required placeholder="Ex: Dr. Roberto Alves">
                </div>

                <div class="form-group">
                    <label>E-mail (Login de Acesso) *</label>
                    <input type="email" name="email_psicologo" required placeholder="psicologo@clinica.com">
                </div>

                <div class="form-group">
                    <label>CRP (Registro Profissional)</label>
                    <input type="text" name="crp" placeholder="Ex: CRP 06/123456">
                </div>

                <div class="form-group">
                    <label>Senha de Acesso *</label>
                    <input type="password" name="senha_psicologo" required placeholder="••••••••">
                </div>

                <button type="submit" class="btn-submit btn-psicologo">Cadastrar Psicólogo</button>
            </form>
        </div>

    </div>

    <!-- LISTA DE PSICÓLOGOS CADASTRADOS -->
    <div class="card">
        <h2>
            📋 Psicólogos Cadastrados
            <span class="badge-count"><?= count($psicologos) ?> profissional(is)</span>
        </h2>
        
        <?php if (!empty($psicologos)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>CRP</th>
                        <th style="width: 140px;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($psicologos as $psi): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($psi['nome']) ?></strong></td>
                            <td><?= htmlspecialchars($psi['email']) ?></td>
                            <td><?= !empty($psi['crp']) ? htmlspecialchars($psi['crp']) : '---' ?></td>
                            <td>
                                <button type="button" class="btn-editar" onclick='abrirModalEditarPsi(<?= json_encode($psi) ?>)'>✏️ Editar</button>
                                
                                <form method="POST" action="dashboard_admin.php" style="display:inline;" onsubmit="return confirm('Deseja realmente remover este psicólogo?');">
                                    <input type="hidden" name="acao" value="excluir_psicologo">
                                    <input type="hidden" name="id_psicologo" value="<?= $psi['id'] ?>">
                                    <button type="submit" class="btn-excluir">🗑️</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color: #777; font-size: 13px; margin: 10px 0 0 0;">Nenhum psicólogo cadastrado até o momento.</p>
        <?php endif; ?>
    </div>

    <!-- TABELAS RESUMO DA CLÍNICA -->
    <div class="grid">
        <div class="card">
            <h2>📅 Próximos Agendamentos</h2>
            <?php if (!empty($agendamentos)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Paciente</th>
                            <th>Data</th>
                            <th>Horário</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agendamentos as $ag): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($ag['paciente_nome']) ?></strong></td>
                                <td><?= date('d/m/Y', strtotime($ag['data_consulta'])) ?></td>
                                <td><?= htmlspecialchars($ag['horario']) ?></td>
                                <td><a href="prontuario.php?id=<?= $ag['paciente_id'] ?>" class="btn-prontuario">Prontuário</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #777; font-size: 13px;">Nenhum agendamento pendente.</p>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>👥 Pacientes Recentes</h2>
            <?php if (!empty($pacientes)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Valor/Sessão</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pacientes as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['nome']) ?></strong></td>
                                <td>
                                    <span style="color: #28a745; font-weight: bold;">
                                        R$ <?= number_format($p['valor_consulta'] ?? 0, 2, ',', '.') ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn-valor" onclick='abrirModalValor(<?= json_encode($p) ?>)'>💵 Valor</button>
                                    <a href="prontuario.php?id=<?= $p['id'] ?>" class="btn-prontuario">Abrir</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #777; font-size: 13px;">Nenhum paciente cadastrado.</p>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- MODAL FLUTUANTE PARA EDITAR VALOR DA CONSULTA DO PACIENTE -->
<div id="modalValor" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>💵 Alterar Valor da Consulta</h3>
            <button type="button" class="close-modal" onclick="fecharModalValor()">&times;</button>
        </div>
        
        <form method="POST" action="dashboard_admin.php">
            <input type="hidden" name="acao" value="editar_valor_paciente">
            <input type="hidden" name="id_paciente" id="valor_id_paciente">

            <div class="form-group">
                <label>Paciente</label>
                <input type="text" id="valor_nome_paciente" disabled style="background: #eef2f5; font-weight: bold;">
            </div>

            <div class="form-group">
                <label>Valor da Consulta (R$) *</label>
                <input type="text" name="valor_consulta" id="valor_consulta_input" required placeholder="150,00">
            </div>

            <button type="submit" class="btn-submit btn-paciente" style="margin-top: 10px;">Salvar Valor</button>
        </form>
    </div>
</div>

<!-- MODAL FLUTUANTE PARA EDITAR PSICÓLOGO -->
<div id="modalEditarPsi" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏️ Editar Psicólogo(a)</h3>
            <button type="button" class="close-modal" onclick="fecharModalEditarPsi()">&times;</button>
        </div>
        
        <form method="POST" action="dashboard_admin.php">
            <input type="hidden" name="acao" value="editar_psicologo">
            <input type="hidden" name="id_psicologo" id="edit_id">

            <div class="form-group">
                <label>Nome Completo *</label>
                <input type="text" name="nome_psicologo" id="edit_nome" required>
            </div>

            <div class="form-group">
                <label>E-mail *</label>
                <input type="email" name="email_psicologo" id="edit_email" required>
            </div>

            <div class="form-group">
                <label>CRP</label>
                <input type="text" name="crp" id="edit_crp">
            </div>

            <div class="form-group">
                <label>Nova Senha <small style="color: #666; font-weight: normal;">(Deixe em branco para não alterar)</small></label>
                <input type="password" name="senha_psicologo" placeholder="••••••••">
            </div>

            <button type="submit" class="btn-submit btn-psicologo" style="margin-top: 10px;">Salvar Alterações</button>
        </form>
    </div>
</div>

<script>
// Modal do Valor da Consulta
function abrirModalValor(paciente) {
    document.getElementById('valor_id_paciente').value = paciente.id;
    document.getElementById('valor_nome_paciente').value = paciente.nome;
    
    let valorFormatted = parseFloat(paciente.valor_consulta || 0).toFixed(2).replace('.', ',');
    document.getElementById('valor_consulta_input').value = valorFormatted;
    
    document.getElementById('modalValor').style.display = 'flex';
}

function fecharModalValor() {
    document.getElementById('modalValor').style.display = 'none';
}

// Modal do Psicólogo
function abrirModalEditarPsi(psicologo) {
    document.getElementById('edit_id').value = psicologo.id;
    document.getElementById('edit_nome').value = psicologo.nome;
    document.getElementById('edit_email').value = psicologo.email;
    document.getElementById('edit_crp').value = psicologo.crp || '';
    
    document.getElementById('modalEditarPsi').style.display = 'flex';
}

function fecharModalEditarPsi() {
    document.getElementById('modalEditarPsi').style.display = 'none';
}

// Fechar modais ao clicar fora
window.onclick = function(event) {
    let modalVal = document.getElementById('modalValor');
    let modalPsi = document.getElementById('modalEditarPsi');
    if (event.target === modalVal) fecharModalValor();
    if (event.target === modalPsi) fecharModalEditarPsi();
}
</script>

</body>
</html>
