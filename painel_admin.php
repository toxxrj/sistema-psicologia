<?php
// painel_admin.php
require_once 'auth.php';
require_once 'conexao.php';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Painel do Administrador</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 20px; }
        .nav-bar { background: #343a40; color: #fff; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; border-radius: 4px; }
        .nav-bar a { color: #ff6b6b; text-decoration: none; font-weight: bold; }
        .container { max-width: 900px; margin: 20px auto; }
        
        /* Caixa de Alerta Flutuante */
        .alerta-box {
            display: none;
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .alerta-sucesso { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alerta-info { background-color: #cce5ff; color: #004085; border: 1px solid #b8daff; }
        
        .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .btn { display: inline-block; padding: 8px 15px; background: #28a745; color: white; border-radius: 4px; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

<div class="nav-bar">
    <span>Bem-vindo(a), <strong><?= htmlspecialchars($_SESSION['usuario_nome'] ?? 'Admin') ?></strong></span>
    <a href="logout.php">Sair</a>
</div>

<div class="container">
    <!-- Caixas de Alerta acionadas via AJAX -->
    <div id="alertaPagamento" class="alerta-box alerta-sucesso"></div>
    <div id="alertaFila" class="alerta-box alerta-info"></div>

    <div class="card">
        <h2>Painel de Controle</h2>
        <p>O sistema está monitorando pagamentos e solicitações em tempo real.</p>
        <a href="iniciar_sessao_admin.php" class="btn">🎥 Iniciar Nova Sessão</a>
    </div>
</div>

<script>
    // IDs dos itens já notificados para não repetir o alerta
    let pagamentosNotificados = [];

    function consultarNotificacoesAJAX() {
        fetch('verificar_notificacoes_ajax.php')
            .then(response => response.json())
            .then(data => {
                if (!data.sucesso) return;

                // 1. Processa Notificações de Pagamento
                if (data.pagamentos.length > 0) {
                    data.pagamentos.forEach(p => {
                        if (!pagamentosNotificados.includes('pag_' + p.id)) {
                            pagamentosNotificados.push('pag_' + p.id);
                            
                            exibirNotificacao(
                                'alertaPagamento', 
                                `✅ Pagamento OK! Paciente: ${p.paciente_nome} (R$ ${parseFloat(p.valor).toFixed(2).replace('.', ',')})`
                            );
                        }
                    });
                }

                // 2. Processa Notificações de Fila de Espera
                if (data.fila.length > 0) {
                    const totalAguardando = data.fila.length;
                    const primeiroPaciente = data.fila[0].paciente_nome;
                    
                    exibirNotificacao(
                        'alertaFila', 
                        `⏳ Paciente ${primeiroPaciente} aguardando atendimento! (${totalAguardando} na fila)`
                    );
                } else {
                    document.getElementById('alertaFila').style.display = 'none';
                }
            })
            .catch(error => console.error('Erro na chamada AJAX:', error));
    }

    function exibirNotificacao(elementId, mensagem) {
        const elemento = document.getElementById(elementId);
        elemento.innerText = mensagem;
        elemento.style.display = 'block';

        // Executa um sinal sonoro leve
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const osc = audioContext.createOscillator();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, audioContext.currentTime); // Nota Re
            osc.connect(audioContext.destination);
            osc.start();
            osc.stop(audioContext.currentTime + 0.2);
        } catch(e) {}
    }

    // Executa imediatamente ao carregar a página
    consultarNotificacoesAJAX();

    // Executa a chamada AJAX a cada 4 segundos (4000 ms)
    setInterval(consultarNotificacoesAJAX, 4000);
</script>

</body>
</html>
