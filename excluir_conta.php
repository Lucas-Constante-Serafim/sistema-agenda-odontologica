<?php
include_once 'includes/header.php';
include_once 'includes/auth.php';
include_once 'includes/functions.php';

redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar'])) {
    $userId = $_SESSION['user_id'];
    $tipo = $_SESSION['tipo'];
    $cpf = $_SESSION['cpf'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE idUsuario = ?");
        $stmt->execute([$userId]);
        
        if ($tipo === 'Paciente') {
            $stmt = $pdo->prepare("DELETE FROM pacientes WHERE cpf = ?");
        } elseif ($tipo === 'Dentista') {
            $stmt = $pdo->prepare("DELETE FROM dentistas WHERE cpf = ?");
        }
        
        if (isset($stmt)) {
            $stmt->execute([$cpf]);
        }
        
        session_destroy();
        
        header('Location: index.php?conta_excluida=1');
        exit();
        
    } catch (PDOException $e) {
        $error = 'Erro ao excluir conta: ' . $e->getMessage();
    }
}
?>

<div class="container">
    <div class="form-container">
        <h2>Confirmar Exclusão de Conta</h2>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="alert alert-error">
            <h3>⚠️ ATENÇÃO</h3>
            <p>Esta ação <strong>NÃO PODE</strong> ser desfeita!</p>
            <p>Todos os seus dados, agendamentos e histórico serão permanentemente excluídos.</p>
        </div>
        
        <form method="POST">
            <div style="text-align: center; margin: 2rem 0;">
                <button type="submit" name="confirmar" class="btn" style="background: #dc3545; margin-right: 1rem;">
                    SIM, EXCLUIR MINHA CONTA
                </button>
                <a href="perfil.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>