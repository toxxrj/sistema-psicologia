<?php
// checar_status_pix.php
require_once 'conexao.php';

$tx_id = $_GET['tx_id'] ?? '';

$stmt = $pdo->prepare("SELECT status FROM pagamentos_pix WHERE transaction_id = :tx_id");
$stmt->execute([':tx_id' => $tx_id]);
$res = $stmt->fetch();

header('Content-Type: application/json');
echo json_encode(['status' => $res['status'] ?? 'pending']);
