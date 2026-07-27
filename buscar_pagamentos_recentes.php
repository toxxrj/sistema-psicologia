<?php
// buscar_pagamentos_recentes.php
require_once 'conexao.php';

// Busca pagamentos aprovados nas últimas 2 horas
$stmt = $pdo->query("
    SELECT p.id, pac.nome AS paciente_nome, p.valor 
    FROM pagamentos_pix p
    JOIN pacientes pac ON p.paciente_id = pac.id
    WHERE p.status = 'approved' 
      AND p.pago_em >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
    ORDER BY p.pago_em DESC
");

header('Content-Type: application/json');
echo json_encode($stmt->fetchAll());
