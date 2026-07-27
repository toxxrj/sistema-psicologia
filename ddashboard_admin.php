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
    $nome        = trim($_POST['nome'] ?? ''); 
    $cpf         = trim($_POST['cpf'] ?? ''); 
    $telefone    = trim($_POST['telefone'] ?? ''); 
    $data_nasc   = trim($_POST['data_nascimento'] ?? ''); 
    $observacoes = trim($_POST['observacoes'] ?? ''); 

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
            $mensagem = "Erro ao cadastrar paciente: " . $e->getMessage(); 
            $tipo_mensagem = "erro"; 
        } 
    } 
} 

// ===================================================
// 3. PROCESSAMENTO DO CADASTRO DE PSICÓLOGO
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
            $mensagem = "Erro ao cadastrar psicólogo: " . $e->getMessage();
            $tipo_mensagem = "erro";
        }
    }
}

// ===================================================
// 4. CONSULTAS GERAIS PARA O PAINEL
// ===================================================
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
    $stmtPacientes = $pdo->query("SELECT * FROM pacientes ORDER BY id DESC LIMIT 5"); 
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
        
        /* HEADER - MESMO ESTILO DO PAINEL PSICÓLOGO */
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
        
        /* CARDS E FORMULÁRIOS */
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .card h2 { margin-top: 0; color: #1b4965; border-bottom: 2px solid #eef2f5; padding-bottom: 10px; font-size: 18px; }
        
        .alert { padding: 12px; border-radius: 5px; margin-bottom: 20px; font-weight: bold; font-size: 14px; }
        .alert-erro { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-sucesso { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }

        .form-group { margin-bottom: 12px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #1b4965; }
        .form-group input, .form-group textarea { width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #62b6cb; }

        /* BOTÕES PADRONIZADOS */
        .btn-submit { width: 100%; padding: 10px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 14px; color: white; transition: background 0.2s; }
        .btn-paciente { background: #28a745; }
        .btn-paciente:hover { background: #218838; }
        .btn-psicologo { background: #1b4965; }
        .btn-psicologo:hover { background: #113043; }

        /* TABELAS */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table th, table td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        table th { background: #f8f9fa; color: #1b4965; }
        
        .btn-prontuario { background: #28a745; color: white; padding: 4px 8px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; }
        .btn-prontuario:hover { background: #218838; }
        .btn-painel-psico { background: #62b6cb; color: #1b4965; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; margin-right: 10px; }
        .btn-logout { background: #dc3545; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 13px; font-weight: bold; }
    </style>
</head>
<body>

<!-- HEADER PADRONIZADO -->
<div class="header">
    <h1>⚙️ Painel do Administrador</h1>
    
    <div class="user-info">
        <div class="user-details">
            <strong><?= htmlspecialchars($usuarioLogado['nome']) ?></strong>
            <span><?= htmlspecialchars($usuarioLogado['email']) ?></span>
        </div>
        <span class="user-badge"><?= htmlspecialchars($usuarioLogado['tipo']) ?></span>
        
        <!-- BOTÃO PARA ALTERNAR PARA O PAINEL DO PSICÓLOGO -->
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
        
        <!-- FORMULÁRIO 1: CADASTRO DE PACIENTE -->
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
                    <label>Observações</label>
                    <textarea name="observacoes" rows="2" placeholder="Notas iniciais..."></textarea>
                </div>

                <button type="submit" class="btn-submit btn-paciente">Cadastrar e Abrir Prontuário</button>
            </form>
        </div>

        <!-- FORMULÁRIO 2: CADASTRO DE PSICÓLOGO -->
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
                            <th>Telefone</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pacientes as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['nome']) ?></strong></td>
                                <td><?= htmlspecialchars($p['telefone'] ?? '---') ?></td>
                                <td><a href="prontuario.php?id=<?= $p['id'] ?>" class="btn-prontuario">Abrir</a></td>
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

</body>
</html>
