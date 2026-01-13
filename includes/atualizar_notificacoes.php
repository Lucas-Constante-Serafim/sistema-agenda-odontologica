<?php
include_once 'auth.php';
include_once 'functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

try {
    $notificacoes = getNotificacoesNaoLidas($_SESSION['user_id']);
    $totalNaoLidas = getTotalNotificacoesNaoLidas($_SESSION['user_id']);
    
    error_log("📊 Notificações para usuário {$_SESSION['user_id']}: {$totalNaoLidas} não lidas");

    echo json_encode([
        'success' => true,
        'totalNaoLidas' => $totalNaoLidas,
        'notificacoes' => $notificacoes
    ]);
    
} catch (Exception $e) {
    error_log("❌ Erro em atualizar_notificacoes.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erro interno do servidor'
    ]);
}
?>