<?php
// video_sala.php
require_once 'auth.php';
require_once 'conexao.php';

$atendimento_id = filter_input(INPUT_GET, 'atendimento_id', FILTER_VALIDATE_INT);

if (!$atendimento_id) {
    die("Atendimento não informado.");
}

$stmt = $pdo->prepare("
    SELECT a.*, p.nome AS paciente_nome, p.id AS paciente_id 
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
$duracaoMinutos = (int)$sessao['duracao_minutos'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Sessão com <?= htmlspecialchars($sessao['paciente_nome']) ?></title>
    <style>
        body, html { margin: 0; padding: 0; height: 100%; overflow: hidden; font-family: Arial, sans-serif; background: #111; }
        #bar-superior { height: 50px; background: #222; color: #fff; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; }
        .timer { font-size: 18px; font-weight: bold; background: #dc3545; padding: 6px 12px; border-radius: 4px; }
        .btn-pix { background: #28a745; color: white; border: none; padding: 8px 16px; border-radius: 4px; font-weight: bold; cursor: pointer; }
        #jitsi-container { width: 100vw; height: calc(100vh - 50px); }
    </style>
    <script src="https://meet.jit.si/external_api.js"></script>
</head>
<body>

<div id="bar-superior">
    <div>Paciente: <strong><?= htmlspecialchars($sessao['paciente_nome']) ?></strong> (R$ <?= number_format($sessao['valor_consulta'], 2, ',', '.') ?>)</div>
    <div class="timer">⏱️ <span id="tempo">--:--</span></div>
    <div><button class="btn-pix" onclick="encerrarEIrParaPix()">Encerrar e Ir para PIX</button></div>
</div>

<div id="jitsi-container"></div>

<script>
    let tempoSegundos = <?= $duracaoMinutos ?> * 60;
    const elementoTempo = document.getElementById('tempo');

    const cronometro = setInterval(() => {
        let min = Math.floor(tempoSegundos / 60);
        let seg = tempoSegundos % 60;
        elementoTempo.innerText = `${min < 10 ? '0'+min : min}:${seg < 10 ? '0'+seg : seg}`;

        if (tempoSegundos <= 0) {
            clearInterval(cronometro);
            alert("Tempo da sessão finalizado!");
            encerrarEIrParaPix();
        }
        tempoSegundos--;
    }, 1000);

    const domain = "meet.jit.si";
    const options = {
        roomName: "<?= htmlspecialchars($nomeSala) ?>",
        width: "100%",
        height: "100%",
        parentNode: document.querySelector('#jitsi-container'),
        userInfo: { displayName: "Psicóloga" }
    };
    const api = new JitsiMeetExternalAPI(domain, options);

    function encerrarEIrParaPix() {
        const atendimentoId = <?= $sessao['id'] ?>;
        const pacienteId = <?= $sessao['paciente_id'] ?>;
        window.location.href = `pagamento_pix.php?atendimento_id=${atendimentoId}&paciente_id=${pacienteId}`;
    }
</script>

</body>
</html>
