<?php
include_once 'auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

validateSession();

$usuario = $_SESSION['usuario'] ?? null;
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/img/icon-site.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        html {
            scroll-behavior: smooth;
        }

        @media (prefers-reduced-motion: no-preference) {
            html {
                scroll-behavior: smooth;
            }
        }

        .smooth-scroll {
            transition: all 0.3s ease-in-out;
        }

        section {
            transition: opacity 0.3s ease-in-out;
        }
    </style>
</head>

<body>
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-logo">
                    <a href="index.php">
                        <img src="assets/img/OrthoLuxe.png" alt="Logo" width="100" height="100">
                    </a>
                </div>

                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="index.php#home" class="nav-link smooth-scroll">Home</a>
                    </li>

                    <li class="nav-item">
                        <a href="index.php#sobre" class="nav-link smooth-scroll">Sobre Nós</a>
                    </li>

                    <li class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle">Especialidades</a>
                        <div class="dropdown-menu">
                            <a href="index.php#especialistas" class="dropdown-item smooth-scroll">Nossos Especialistas</a>
                            <a href="index.php#tratamentos" class="dropdown-item smooth-scroll">Tratamentos</a>
                        </div>
                    </li>

                    <li class="nav-item">
                        <a href="index.php#contato" class="nav-link smooth-scroll">Dúvidas?</a>
                    </li>

                    <?php if (isLoggedIn()): ?>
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
                    <?php endif; ?>

                    <li class="nav-item">
                        <a href="perfil.php" class="nav-link">
                            <?= isLoggedIn() ? 'Meu Perfil' : 'Entrar' ?>
                        </a>
                    </li>

                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item">
                            <a href="logout.php" class="nav-link" style="color: var(--accent-color);">Sair</a>
                        </li>
                    <?php endif; ?>

                    <?php if (!isLoggedIn()): ?>
                        <li class="nav-item">
                            <a href="perfil.php" class="nav-link btn-agendar">Agendar Consulta</a>
                        </li>
                    <?php else: ?>
                        <?php if (isPaciente()): ?>
                            <li class="nav-item">
                                <a href="agendar.php" class="nav-link btn-agendar">Agendar Consulta</a>
                            </li>
                        <?php endif; ?>

                        <?php if (isAdmin()): ?>
                            <li class="nav-item">
                                <a href="admin/painel.php" class="nav-link btn-admin">Painel Admin</a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>

                <div class="hamburger">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </nav>
    </header>

    <script>
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                const script = document.createElement('script');
                script.src = 'assets/js/script.js';
                document.body.appendChild(script);
            });
        } else {
            const script = document.createElement('script');
            script.src = 'assets/js/script.js';
            document.body.appendChild(script);
        }
    </script>
</body>
</html>