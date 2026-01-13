<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';

redirectIfNotAdmin();

$error = '';
$success = '';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: listar_especialidade.php');
    exit();
}

$idEspecializacao = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM especializacoes WHERE idEspecializacao = ?");
$stmt->execute([$idEspecializacao]);
$especialidade = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$especialidade) {
    header('Location: listar_especialidade.php');
    exit();
}

if (isset($_POST['action']) && $_POST['action'] === 'editar') {
    $nome = trim($_POST['nome']);
    $descricao = trim($_POST['descricao']);

    try {
        $stmt = $pdo->prepare("UPDATE especializacoes SET nome = ?, descricao = ? WHERE idEspecializacao = ?");
        $stmt->execute([$nome, $descricao, $idEspecializacao]);
        $success = 'Especialização atualizada com sucesso!';

        $especialidade['nome'] = $nome;
        $especialidade['descricao'] = $descricao;
    } catch (PDOException $e) {
        $error = 'Erro ao atualizar especialização: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Especialização - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-logo">
                    <a href="index.php">
                        <img src="../assets/img/OrthoLuxe.png" alt="Logo" width="100" height="100">
                    </a>
                </div>

                <ul class="nav-menu">
                    <li class="nav-item"><a href="painel.php" class="nav-link">Dashboard</a></li>
                    <li class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle">Gerenciar</a>
                        <div class="dropdown-menu">
                            <a href="listar_pacientes.php" class="dropdown-item">Pacientes</a>
                            <a href="listar_dentistas.php" class="dropdown-item">Dentistas</a>
                            <a href="listar_procedimento.php" class="dropdown-item">Procedimentos</a>
                            <a href="listar_agendamentos.php" class="dropdown-item">Agendamentos</a>
                            <a href="listar_adms.php" class="dropdown-item">Administradores</a>
                            <a href="listar_especialidade.php" class="dropdown-item">Especializações</a>
                        </div>
                    </li>
                    <li class="nav-item">
                        <a href="cadastrar_usuario.php" class="nav-link">Cadastrar Usuário</a>
                    </li>
                    <li class="nav-item">
                        <a href="../index.php" class="nav-link">Voltar ao Site</a>
                    </li>
                    <li class="nav-item">
                        <div class="notifications-container">
                            <button class="notifications-btn" id="notificationsBtn">
                                <i class="fas fa-bell"></i>

                                <?php
                                $totalNotificacoes = getTotalNotificacoesNaoLidas($_SESSION['user_id']);
                                if ($totalNotificacoes > 0): ?>
                                    <span class="notification-badge"><?= $totalNotificacoes ?></span>
                                <?php endif; ?>
                            </button>

                            <div class="notifications-dropdown" id="notificationsDropdown">
                                <div class="notifications-header">
                                    <h4>Notificações</h4>

                                    <?php if ($totalNotificacoes > 0): ?>
                                        <button class="mark-all-read" id="markAllRead">Marcar todas como lidas</button>
                                    <?php endif; ?>
                                </div>

                                <div class="notifications-list" id="notificationsList">
                                    <?php
                                    $notificacoes = getNotificacoesNaoLidas($_SESSION['user_id']);

                                    if (!empty($notificacoes)):
                                        foreach ($notificacoes as $notificacao): ?>
                                            <div class="notification-item" data-id="<?= $notificacao['idNotificacao'] ?>">
                                                <div class="notification-icon">
                                                    <?php
                                                    switch ($notificacao['tipo']) {
                                                        case 'agendamento_status':
                                                            echo '📅';
                                                            break;
                                                        case 'novo_agendamento':
                                                            echo '🆕';
                                                            break;
                                                        default:
                                                            echo '💡';
                                                    }
                                                    ?>
                                                </div>

                                                <div class="notification-content">
                                                    <div class="notification-title"><?= htmlspecialchars($notificacao['titulo']) ?></div>
                                                    <div class="notification-message"><?= htmlspecialchars($notificacao['mensagem']) ?></div>

                                                    <div class="notification-time">
                                                        <?php
                                                        $data = new DateTime($notificacao['data_criacao']);
                                                        echo $data->format('d/m/Y H:i');
                                                        ?>
                                                    </div>
                                                </div>

                                                <button class="notification-close" data-id="<?= $notificacao['idNotificacao'] ?>">&times;</button>
                                            </div>
                                        <?php endforeach;
                                    else: ?>
                                        <div class="notification-empty">
                                            <i class="fas fa-bell-slash"></i>
                                            <p>Nenhuma notificação</p>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="notifications-footer">
                                    <a href="ver_notificacoes.php">Ver todas</a>
                                </div>
                            </div>
                        </div>
                    </li>
                    <li class="nav-item">
                        <a href="../logout.php" class="nav-link" style="color: var(--accent-color);">Sair</a>
                    </li>
                </ul>

                <div class="user-menu">
                    <span style="font-weight:600; color:var(--primary-color);">
                        👤 <?php echo htmlspecialchars($_SESSION['nome'] ?? 'Administrador'); ?>
                    </span>
                </div>

                <div class="hamburger">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </nav>
    </header>

    <div class="container">
        <h1>Editar Especialização</h1>

        <div class="form-container">
            <form method="POST" id="especialidade-form">
                <input type="hidden" name="action" value="editar">

                <div class="form-group">
                    <label for="nome">Nome da Especialização:</label>
                    <input type="text" id="nome" name="nome" class="form-control" required
                        value="<?php echo htmlspecialchars($especialidade['nome']); ?>">
                </div>

                <div class="form-group">
                    <label for="descricao">Descrição:</label>
                    <textarea id="descricao" name="descricao" class="form-control" rows="5" required><?php echo htmlspecialchars($especialidade['descricao']); ?></textarea>
                </div>

                <button type="submit" class="btn">Atualizar Especialização</button>
                <a href="listar_especialidade.php" class="btn btn-secondary" style="margin-left: 10px;">Cancelar</a>
            </form>
        </div>
    </div>

    <?php include_once '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($error): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Erro!',
                    text: '<?php echo addslashes($error); ?>',
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'OK'
                });
            <?php endif; ?>

            <?php if ($success): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Sucesso!',
                    text: '<?php echo addslashes($success); ?>',
                    confirmButtonColor: '#28a745',
                    confirmButtonText: 'OK'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'listar_especialidade.php';
                    }
                });
            <?php endif; ?>

            const form = document.getElementById('especialidade-form');

            form.addEventListener('submit', function(e) {
                const nome = document.getElementById('nome').value.trim();
                const descricao = document.getElementById('descricao').value.trim();

                if (nome.length < 2) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Nome muito curto',
                        text: 'O nome da especialização deve ter pelo menos 2 caracteres.',
                        confirmButtonColor: '#ffc107',
                        confirmButtonText: 'Corrigir'
                    });
                    return false;
                }

                if (descricao.length < 10) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Descrição muito curta',
                        text: 'A descrição deve ter pelo menos 10 caracteres.',
                        confirmButtonColor: '#ffc107',
                        confirmButtonText: 'Corrigir'
                    });
                    return false;
                }
            });
        });
    </script>
</body>

</html>