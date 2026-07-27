<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Define o fuso horário padrão para Brasília
date_default_timezone_set('America/Sao_Paulo');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'conexao.php';

if (empty($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['pagamento'])) {
    die("Nenhum pagamento pendente encontrado na sessão. <br><a href='index.php'>Voltar ao Painel</a>");
}

$pagamento     = $_SESSION['pagamento'];
$id_paciente   = $pagamento['paciente_id'];
$nome_paciente = $pagamento['paciente_nome'];
$tipo_consulta = $pagamento['tipo_consulta'];
$valor         = (float)$pagamento['valor'];

if (!empty($pagamento['data_sessao'])) {
    $data_sessao = $pagamento['data_sessao'];
} else {
    $data_br = new DateTime('now', new DateTimeZone('America/Sao_Paulo'));
    $data_sessao = $data_br->format('d/m/Y \à\s H:i');
}

// Configuração da sua Chave PIX
$chave_pix        = "4f32269a-7de4-4819-bab5-3b46d7e401e8"; 
$nome_recebedor   = "Psicologia";
$cidade_recebedor = "RIO DE JANEIRO";

// Função para montar o Payload oficial do PIX padrão Banco Central (BR Code)
function montarPayloadPix($chave, $nome, $cidade, $valor) {
    $valor_formatado = number_format($valor, 2, '.', '');
    
    $len_chave  = sprintf("%02d", strlen($chave));
    $len_nome   = sprintf("%02d", strlen($nome));
    $len_cidade = sprintf("%02d", strlen($cidade));
    $len_valor  = sprintf("%02d", strlen($valor_formatado));

    $merchant_account = "0014BR.GOV.BCB.PIX01" . $len_chave . $chave;
    $len_merchant     = sprintf("%02d", strlen($merchant_account));

    $payload = "000201"
             . "26" . $len_merchant . $merchant_account
             . "52040000"
             . "5303986";

    if ($valor > 0) {
        $payload .= "54" . $len_valor . $valor_formatado;
    }

    $payload .= "5802BR"
              . "59" . $len_nome . $nome
              . "60" . $len_cidade . $cidade
              . "62070503***"
              . "6304";

    // Cálculo do Checksum CRC16
    $polinomio = 0x1021;
    $resultado = 0xFFFF;

    if (($length = strlen($payload)) > 0) {
        for ($offset = 0; $offset < $length; $offset++) {
            $resultado ^= (ord($payload[$offset]) << 8);
            for ($bitwise = 0; $bitwise < 8; $bitwise++) {
                if (($resultado <<= 1) & 0x10000) {
                    $resultado ^= $polinomio;
                }
                $resultado &= 0xFFFF;
            }
        }
    }

    return $payload . strtoupper(str_pad(dechex($resultado), 4, '0', STR_PAD_LEFT));
}

// Gera o código 'Copia e Cola' válido
$payload_pix = montarPayloadPix($chave_pix, $nome_recebedor, $cidade_recebedor, $valor);

// Gera a imagem do QR Code
$qr_code_url = "https://quickchart.io/qr?text=" . urlencode($payload_pix) . "&size=250";
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamento via PIX | Espaço Psico</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0; color: #333; }
        .header { background: #1b4965; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { margin: 0; font-size: 20px; }
        .container { max-width: 550px; margin: 30px auto; padding: 0 20px; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); text-align: center; }
        .patient-info { background: #eef2f5; border-left: 4px solid #62b6cb; padding: 15px; margin-bottom: 20px; text-align: left; border-radius: 0 4px 4px 0; }
        .patient-info h3 { margin: 0 0 5px 0; color: #1b4965; }
        .valor-box { font-size: 32px; font-weight: bold; color: #28a745; margin: 15px 0; }
        .qr-code { width: 220px; height: 220px; margin: 15px auto; border: 1px solid #ddd; padding: 10px; border-radius: 8px; background: #fff; display: block; }
        .pix-copia-cola { width: 100%; padding: 10px; font-size: 13px; border: 1px solid #ccc; border-radius: 5px; background: #f8f9fa; margin-bottom: 12px; word-break: break-all; }
        .btn-copiar { background: #17a2b8; color: white; border: none; padding: 11px 20px; border-radius: 5px; font-weight: bold; cursor: pointer; transition: background 0.2s; margin-bottom: 15px; width: 100%; }
        .btn-copiar:hover { background: #138496; }
        .btn-concluir { display: block; background: #28a745; color: white; text-decoration: none; padding: 14px; border-radius: 5px; font-weight: bold; font-size: 16px; margin-top: 15px; }
        .btn-concluir:hover { background: #218838; }
        .btn-voltar { display: inline-block; background: #6c757d; color: white; text-decoration: none; padding: 8px 15px; border-radius: 4px; font-size: 13px; font-weight: bold; }
    </style>
</head>
<body>

<div class="header">
    <h1>💳 Pagamento da Consulta</h1>
    <a href="prontuario.php?id=<?= $id_paciente ?>" class="btn-voltar">← Voltar ao Prontuário</a>
</div>

<div class="container">
    <div class="card">
        
        <div class="patient-info">
            <h3><?= htmlspecialchars($nome_paciente) ?></h3>
            <small>Modalidade: <strong><?= ucfirst($tipo_consulta) ?></strong></small><br>
            <small>Data da Sessão (Brasília): <strong><?= $data_sessao ?></strong></small>
        </div>

        <?php if ($valor > 0): ?>
            <p style="margin-bottom: 0; font-size: 14px; color: #666;">Valor a pagar:</p>
            <div class="valor-box">R$ <?= number_format($valor, 2, ',', '.') ?></div>

            <img src="<?= $qr_code_url ?>" alt="QR Code PIX" class="qr-code">

            <p style="font-size: 13px; color: #666; margin-bottom: 5px; text-align: left;"><strong>Código PIX Copia e Cola:</strong></p>
            <input type="text" id="pix_code" class="pix-copia-cola" value="<?= htmlspecialchars($payload_pix) ?>" readonly>
            
            <button type="button" onclick="copiarPix()" class="btn-copiar">📋 Copiar Código PIX</button>
        <?php else: ?>
            <div class="valor-box" style="color: #17a2b8;">Gratuito / Social</div>
            <p style="color: #666;">Esta consulta foi realizada como gratuita ou atendimento social.</p>
        <?php endif; ?>

        <a href="prontuario.php?id=<?= $id_paciente ?>" class="btn-concluir">✅ Concluir Atendimento</a>

    </div>
</div>

<script>
function copiarPix() {
    const copyText = document.getElementById("pix_code");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(copyText.value);
    alert("Código PIX copiado com sucesso!");
}
</script>

</body>
</html>
