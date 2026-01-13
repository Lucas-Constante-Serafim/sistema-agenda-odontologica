<?php
require_once 'db.php';
require_once 'auth.php';
require_once 'functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autorizado']);
    exit;
}

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Acesso negado - apenas administradores']);
    exit;
}

if (!isset($_GET['q']) || empty(trim($_GET['q']))) {
    echo json_encode([]);
    exit;
}

$query = trim($_GET['q']);

try {
    if (!$pdo) {
        throw new Exception('Conexão com o banco de dados não disponível');
    }

    $stmt = $pdo->prepare("
        SELECT idPaciente, nome, cpf, telefone, dataNascimento, endereco
        FROM pacientes 
        WHERE nome LIKE ? OR cpf LIKE ? 
        ORDER BY nome 
        LIMIT 10
    ");
    
    $searchTerm = "%$query%";
    $stmt->execute([$searchTerm, $searchTerm]);
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($patients);
    
} catch (Exception $e) {
    error_log("Erro na busca de pacientes: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Erro interno do servidor: ' . $e->getMessage()]);
}
?>