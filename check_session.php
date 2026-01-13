<?php
session_start();

if (isset($_SESSION['user_id']) && (!isset($_SESSION['tipo']) || empty($_SESSION['tipo']))) {
    session_destroy();
    echo json_encode(['status' => 'invalid', 'message' => 'Sessão inválida']);
} else {
    echo json_encode(['status' => 'valid', 'user_type' => $_SESSION['tipo'] ?? 'guest']);
}
?>