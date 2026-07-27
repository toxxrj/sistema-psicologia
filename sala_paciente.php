<?php
// sala_paciente.php
require_once 'conexao.php';

$atendimento_id = filter_input(INPUT_GET, 'atendimento_id', FILTER_VALIDATE_INT);

if (!$atendimento_id) {
    die("Sessão não informada.");
}

// Busca os dados da sessão do paciente
$stmt = $pdo->prepare("
    SELECT a.*, p.nome AS paciente_nome 
    FROM atendimentos_instantaneos a
    JOIN pacientes p ON a.paciente_id = p.id
    WHERE a.id = :id
");
$stmt->execute([':id' => $atendimento_id]);
$sessao = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sessao) {
    die("Sessão não encontrada.");
}

parse_str(parse_url($sessao['link_sala'], PHP_URL_QUERY), $queryVars);
$nomeSala = $queryVars['sala'] ?? 'SessaoPsicologia';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Sessão Online - <?= htmlspecialchars($sessao['paciente_nome']) ?></title>
    <style>
        body, html { margin: 0; padding: 0; height: 100%; overflow: hidden; font-family: Arial, sans-serif; background: #111; }
        #bar-superior { height: 50px; background: #222; color: #fff; display: flex; align-items: center; justify-content: space-between; padding: 0 20px; }
        #jitsi-container { width: 100vw; height: calc(100vh - 50px); }
    </style>
    <script src="https://meet.jit.si/external_api.js"></script>
</head>
<body>

<div id="bar-superior">
    <div>Consulta Online: <strong><?= htmlspecialchars($sessao['paciente_nome']) ?></strong></div>
    <div style="color: #28a745;">🟢 Conectado à sala</div>
</div>

<div id="jitsi-container"></div>

<script>
    const domain = "meet.jit.si";
    const options = {
        roomName: "<?= htmlspecialchars($nomeSala) ?>",
        width: "100%",
        height: "100%",
        parentNode: document.querySelector('#jitsi-container'),
        userInfo: { 
            displayName: "<?= htmlspecialchars($sessao['paciente_nome']) ?>" 
        }
    };
    const api = new JitsiMeetExternalAPI(domain, options);
</script>

</body>
</html>
