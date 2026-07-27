<?php
// api_admin.php
require_once 'auth.php';
require_once 'conexao.php';

header('Content-Type: application/json');

// Trava de Segurança: Apenas administrador pode executar ações nesta API
if (empty($_SESSION['usuario_perfil']) || $_SESSION['usuario_perfil'] !== 'admin') {
    echo json_encode(['sucesso' => false, 'erro' => 'Acesso negado: Apenas o Administrador pode realizar esta operação.']);
    exit;
}

$acao = $_REQUEST['acao'] ?? '';

try {

    // --- 1. CADASTRAR NOVO PACIENTE ---
    if ($acao === 'cadastrar_paciente') {
        $nome     = trim($_POST['nome'] ?? '');
        $cpf      = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');

        if (empty($nome)) {
            echo json_encode(['sucesso' => false, 'erro' => 'O nome do paciente é obrigatório.']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO pacientes (nome, cpf, telefone, criado_em) VALUES (:nome, :cpf, :telefone, NOW())");
        $stmt->execute([
            ':nome'     => $nome,
            ':cpf'      => $cpf,
            ':telefone' => $telefone
        ]);

        echo json_encode(['sucesso' => true, 'mensagem' => 'Paciente cadastrado com sucesso!']);
        exit;
    }

    // --- 2. CADASTRAR NOVA PSICÓLOGA ---
    if ($acao === 'cadastrar_psicologa') {
        $nome  = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if (empty($nome) || empty($email) || empty($senha)) {
            echo json_encode(['sucesso' => false, 'erro' => 'Preencha todos os campos obrigatórios.']);
            exit;
        }

        $hashSenha = password_hash($senha, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, perfil) VALUES (:nome, :email, :senha, 'psicologa')");
        $stmt->execute([
            ':nome'  => $nome,
            ':email' => $email,
            ':senha' => $hashSenha
        ]);

        echo json_encode(['sucesso' => true, 'mensagem' => 'Psicóloga cadastrada com sucesso!']);
        exit;
    }

    // --- 3. LISTAR PACIENTES (COM BUSCA EM TEMPO REAL) ---
    if ($acao === 'listar_pacientes') {
        $busca = trim($_GET['busca'] ?? '');

        if (!empty($busca)) {
            $stmt = $pdo->prepare("SELECT * FROM pacientes WHERE nome LIKE :busca OR cpf LIKE :busca ORDER BY nome ASC");
            $stmt->execute([':busca' => '%' . $busca . '%']);
        } else {
            $stmt = $pdo->query("SELECT * FROM pacientes ORDER BY nome ASC");
        }

        $pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['sucesso' => true, 'pacientes' => $pacientes]);
        exit;
    }

    echo json_encode(['sucesso' => false, 'erro' => 'Ação inválida.']);

} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro no banco de dados: ' . $e->getMessage()]);
}
