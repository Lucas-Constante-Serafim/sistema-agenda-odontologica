<?php
include_once 'auth.php';
include_once 'functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['idNotificacao'])) {
    $idNotificacao = $_POST['idNotificacao'];
    $success = marcarNotificacaoComoLida($idNotificacao);
    
    echo json_encode(['success' => $success]);
} else {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
}
?>