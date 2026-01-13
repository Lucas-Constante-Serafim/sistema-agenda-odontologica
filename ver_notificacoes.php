<?php
include_once 'includes/header.php';
include_once 'includes/auth.php';
include_once 'includes/functions.php';

redirectIfNotLoggedIn();

$stmt = $pdo->prepare("SELECT * FROM notificacoes WHERE idUsuario = ? ORDER BY data_criacao DESC");
$stmt->execute([$_SESSION['user_id']]);
$todasNotificacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

marcarTodasNotificacoesComoLidas($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificações - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="assets/img/icon-site.png">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1>Minhas Notificações</h1>
                <a href="perfil.php" class="btn btn-secondary">Voltar ao Perfil</a>
            </div>

            <?php if (!empty($todasNotificacoes)): ?>
                <div class="notifications-full-list">
                    <?php foreach ($todasNotificacoes as $notificacao): ?>
                        <div class="notification-full-item">
                            <div class="notification-icon">
                                <?php 
                                switch($notificacao['tipo']) {
                                    case 'agendamento_status': echo '📅'; break;
                                    case 'novo_agendamento': echo '🆕'; break;
                                    default: echo '💡';
                                }
                                ?>
                            </div>
                            <div class="notification-content">
                                <div class="notification-title"><?php echo htmlspecialchars($notificacao['titulo']); ?></div>
                                <div class="notification-message"><?php echo htmlspecialchars($notificacao['mensagem']); ?></div>
                                <div class="notification-time">
                                    <?php 
                                    $data = new DateTime($notificacao['data_criacao']);
                                    echo $data->format('d/m/Y H:i');
                                    ?>
                                </div>
                            </div>
                            <div class="notification-status <?php echo $notificacao['lida'] === 'Sim' ? 'read' : 'unread'; ?>">
                                <?php echo $notificacao['lida'] === 'Sim' ? 'Lida' : 'Não lida'; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-notifications" style="text-align: center; padding: 3rem;">
                    <div style="font-size: 4rem; margin-bottom: 1rem;">🔔</div>
                    <h3 style="color: var(--text-light); margin-bottom: 1rem;">Nenhuma notificação</h3>
                    <p style="color: var(--text-light);">Você não tem notificações no momento.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <style>
        .notifications-full-list {
            max-width: 800px;
            margin: 0 auto;
        }

        .notification-full-item {
            display: flex;
            align-items: flex-start;
            padding: 1.5rem;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .notification-full-item:hover {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .notification-full-item .notification-icon {
            font-size: 1.5rem;
            margin-right: 1rem;
            margin-top: 0.25rem;
            flex-shrink: 0;
        }

        .notification-full-item .notification-content {
            flex: 1;
        }

        .notification-full-item .notification-title {
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .notification-full-item .notification-message {
            color: var(--text-light);
            line-height: 1.5;
            margin-bottom: 0.5rem;
        }

        .notification-full-item .notification-time {
            color: #999;
            font-size: 0.85rem;
        }

        .notification-status {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 1rem;
            flex-shrink: 0;
        }

        .notification-status.unread {
            background: var(--secondary-color);
            color: white;
        }

        .notification-status.read {
            background: #e0e0e0;
            color: #666;
        }
    </style>

    <?php include_once 'includes/footer.php'; ?>
    
</body>
</html>