<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('America/Sao_Paulo');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'conexao.php';

if (empty($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$id_paciente = (int)($_GET['paciente_id'] ?? $_GET['id'] ?? $_POST['id_paciente'] ?? 0);

if ($id_paciente <= 0) {
    die("Paciente não informado.");
}

try {
    $stmt = $pdo->prepare("SELECT id, nome, telefone, valor_consulta FROM pacientes WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id_paciente]);
    $paciente = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$paciente) {
        die("Paciente não encontrado no sistema.");
    }
} catch (PDOException $e) {
    die("Erro no banco de dados: " . $e->getMessage());
}

// Cria um nome de sala único e seguro baseado no ID do paciente
$nome_sala_jitsi = "EspacoPsico_Sessao_" . $paciente['id'] . "_" . date('Ymd');
$link_jitsi = "https://meet.jit.si/" . $nome_sala_jitsi;

$data_br = new DateTime('now', new DateTimeZone('America/Sao_Paulo'));
$data_hora_mysql = $data_br->format('Y-m-d H:i:s');
$data_hora_formatada = $data_br->format('d/m/Y \à\s H:i');

$valor_padrao = number_format($paciente['valor_consulta'] ?? 0, 2, ',', '.');
$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'finalizar_sessao') {
    $anotacoes = trim($_POST['anotacoes'] ?? '');
    $tipo_consulta = $_POST['tipo_consulta'] ?? 'padrao';
    $valor_input = trim($_POST['valor_final'] ?? '0');
    
    $valor_final = str_replace(['R$', ' ', '.'], '', $valor_input);
    $valor_final = (float)str_replace(',', '.', $valor_final);

    if ($tipo_consulta === 'social' && empty($_POST['valor_final'])) {
        $valor_final = 0.00;
    }

    try {
        if (!empty($anotacoes)) {
            $sqlProntuario = "INSERT INTO prontuarios (paciente_id, psicologo_id, anotacoes, data_atendimento) 
                              VALUES (:paciente_id, :psicologo_id, :anotacoes, :data_atendimento)";
            $stmtP = $pdo->prepare($sqlProntuario);
            $stmtP->execute([
                ':paciente_id'      => $id_paciente,
                ':psicologo_id'     => $_SESSION['usuario_id'],
                ':anotacoes'        => $anotacoes,
                ':data_atendimento' => $data_hora_mysql
            ]);
        }

        $_SESSION['pagamento'] = [
            'paciente_id'   => $id_paciente,
            'paciente_nome' => $paciente['nome'],
            'tipo_consulta' => $tipo_consulta,
            'valor'         => $valor_final,
            'data_sessao'   => $data_hora_formatada
        ];

        header("Location: pagamento_pix.php");
        exit;

    } catch (PDOException $e) {
        $mensagem = "Erro ao registrar sessão: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sessão Jitsi Meet | Espaço Psico</title>
    <!-- API externa oficial do Jitsi Meet -->
    <script src="https://meet.jit.si/external_api.js"></script>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0; color: #333; }
        
        .header { background: #1b4965; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { margin: 0; font-size: 20px; }

        .main-layout { display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 20px; max-width: 1400px; margin: 20px auto; padding: 0 20px; }
        @media (max-width: 992px) { .main-layout { grid-template-columns: 1fr; } }

        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .card h2 { margin-top: 0; color: #1b4965; border-bottom: 2px solid #eef2f5; padding-bottom: 10px; font-size: 18px; }

        #jitsi-container { width: 100%; height: 500px; border-radius: 8px; overflow: hidden; background: #000; margin-bottom: 15px; }

        .patient-box { background: #eef2f5; border-left: 4px solid #62b6cb; padding: 12px 15px; margin-bottom: 20px; border-radius: 0 4px 4px 0; }
        .patient-box strong { color: #1b4965; font-size: 16px; }

        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; color: #1b4965; font-size: 14px; }
        .form-group textarea, .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; }

        .radio-group { display: flex; gap: 10px; margin-top: 5px; }
        .radio-option { display: flex; align-items: center; gap: 6px; background: #f8f9fa; padding: 10px; border: 1px solid #ddd; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600; flex: 1; }

        .btn-whatsapp { display: inline-block; width: 100%; background: #25d366; color: white; padding: 12px; border-radius: 6px; font-weight: bold; font-size: 14px; text-align: center; border: none; cursor: pointer; margin-bottom: 15px; }
        .btn-whatsapp:hover { background: #20ba5a; }

        .btn-finalizar { background: #28a745; color: white; border: none; padding: 14px; width: 100%; border-radius: 5px; font-weight: bold; font-size: 15px; cursor: pointer; margin-top: 10px; }
        .btn-finalizar:hover { background: #218838; }

        .btn-voltar { display: inline-block; background: #6c757d; color: white; text-decoration: none; padding: 8px 15px; border-radius: 4px; font-size: 13px; font-weight: bold; }
    </style>
</head>
<body>

<div class="header">
    <h1>📹 Atendimento via Jitsi Meet</h1>
    <a href="prontuario.php?id=<?= $paciente['id'] ?>" class="btn-voltar">← Voltar ao Prontuário</a>
</div>

<div class="main-layout">

    <!-- ÁREA DE VIDEOCHAMADA (JITSI EMBUTIDO) -->
    <div class="card">
        <h2>🎥 Videochamada Integrada</h2>
        <div id="jitsi-container"></div>

        <?php if (!empty($paciente['telefone'])): ?>
            <?php $num_whatsapp = preg_replace('/[^0-9]/', '', $paciente['telefone']); ?>
            <button type="button" onclick="enviarWhatsApp('<?= $num_whatsapp ?>')" class="btn-whatsapp">
                📲 Enviar Link da Sala via WhatsApp
            </button>
        <?php endif; ?>
    </div>

    <!-- ÁREA DE REGISTRO DO PRONTUÁRIO E FINALIZAÇÃO -->
    <div class="card">
        <h2>📝 Evolução e Pagamento</h2>

        <div class="patient-box">
            Paciente: <strong><?= htmlspecialchars($paciente['nome']) ?></strong><br>
            Data/Hora (Brasília): <strong><?= $data_hora_formatada ?></strong><br>
            <small>Valor Cadastrado: R$ <?= $valor_padrao ?></small>
        </div>

        <?php if (!empty($mensagem)): ?>
            <p style="color: red; font-weight: bold;"><?= htmlspecialchars($mensagem) ?></p>
        <?php endif; ?>

        <form method="POST" action="iniciar_sessao_admin.php?paciente_id=<?= $paciente['id'] ?>">
            <input type="hidden" name="acao" value="finalizar_sessao">
            <input type="hidden" name="id_paciente" value="<?= $paciente['id'] ?>">

            <div class="form-group">
                <label>Evolução do Paciente (Anotações)</label>
                <textarea name="anotacoes" rows="8" placeholder="Registre as observações do atendimento..."></textarea>
            </div>

            <div class="form-group">
                <label>Tipo de Atendimento</label>
                <div class="radio-group">
                    <label class="radio-option">
                        <input type="radio" name="tipo_consulta" value="padrao" checked onclick="definirValor('padrao')">
                        Padrão
                    </label>
                    <label class="radio-option">
                        <input type="radio" name="tipo_consulta" value="social" onclick="definirValor('social')">
                        Social / Gratuita
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label>Valor da Sessão (R$)</label>
                <input type="text" id="valor_final" name="valor_final" value="<?= $valor_padrao ?>" required>
            </div>

            <button type="submit" class="btn-finalizar">🏁 Finalizar e Gerar PIX</button>
        </form>
    </div>

</div>

<script>
// Inicializa o Jitsi Meet incorporado na página
const domain = "meet.jit.si";
const options = {
    roomName: "<?= $nome_sala_jitsi ?>",
    width: "100%",
    height: 500,
    parentNode: document.querySelector('#jitsi-container'),
    userInfo: {
        displayName: "Psicólogo(a)"
    },
    configOverwrite: {
        startWithAudioMuted: false,
        startWithVideoMuted: false
    }
};
const api = new JitsiMeetExternalAPI(domain, options);

const linkSala = "<?= $link_jitsi ?>";
const valorPadrao = "<?= $valor_padrao ?>";

function definirValor(tipo) {
    const inputValor = document.getElementById('valor_final');
    if (tipo === 'social') {
        inputValor.value = "0,00";
    } else {
        inputValor.value = valorPadrao;
    }
}

function enviarWhatsApp(numero) {
    const mensagem = encodeURIComponent('Olá! Acesse a nossa sala de atendimento pelo link: ' + linkSala);
    window.open('https://api.whatsapp.com/send?phone=55' + numero + '&text=' + mensagem, '_blank');
}
</script>

</body>
</html>
