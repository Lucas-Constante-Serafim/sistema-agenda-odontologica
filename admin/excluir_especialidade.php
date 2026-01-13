<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';

redirectIfNotAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'excluir') {
    $idEspecializacao = $_POST['idEspecializacao'] ?? null;
    
    if ($idEspecializacao && is_numeric($idEspecializacao)) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM dentistaesp WHERE idEspecializacao = ?");
            $stmt->execute([$idEspecializacao]);
            $count = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($count['total'] > 0) {
                $_SESSION['error'] = 'Não é possível excluir uma especialização com dentistas vinculados.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM especializacoes WHERE idEspecializacao = ?");
                $stmt->execute([$idEspecializacao]);
                $_SESSION['success'] = 'Especialidade excluída com sucesso!';
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Erro ao excluir especialidade: ' . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = 'ID da especialidade inválido.';
    }
}

header('Location: listar_especialidade.php');
exit();
?>