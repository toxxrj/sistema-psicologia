<?php
// webhook_pix.php
require_once 'config.php';
require_once 'conexao.php';

// Lê o corpo da requisição enviada pelo Mercado Pago
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// O Mercado Pago envia id de pagamento via JSON ou via parâmetros de URL (data.id / id)
$payment_id = $data['data']['id'] ?? $_GET['data_id'] ?? $_GET['id'] ?? null;
$type = $data['type'] ?? $_GET['topic'] ?? null;

if ($payment_id && ($type === 'payment' || $type === 'payment.updated')) {

    // Consulta o status atualizado do pagamento diretamente na API do Mercado Pago
    $ch = curl_init("https://api.mercadopago.com/v1/payments/" . $payment_id);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . MP_ACCESS_TOKEN
    ]);
    
    $response = curl_exec($ch);
    curl_close($ch);

    $payment_data = json_decode($response, true);

    if (isset($payment_data['status']) && $payment_data['status'] === 'approved') {
        // Atualiza a transação para aprovada no banco de dados
        $stmt = $pdo->prepare("
            UPDATE pagamentos_pix 
            SET status = 'approved', pago_em = NOW() 
            WHERE transaction_id = :tx_id
        ");
        $stmt->execute([':tx_id' => $payment_id]);
    }
}

// Retorna HTTP 200 para confirmar o recebimento do Webhook
http_response_code(200);
echo json_encode(['status' => 'received']);
