<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';
include_once '../includes/db.php';

redirectIfNotAdmin();

$usuario = $_SESSION['usuario'] ?? null;

$stats = [
    'pacientes' => $pdo->query("SELECT COUNT(*) FROM pacientes")->fetchColumn(),
    'dentistas' => $pdo->query("SELECT COUNT(*) FROM dentistas")->fetchColumn(),
    'agendamentos' => $pdo->query("SELECT COUNT(*) FROM agendamentos")->fetchColumn(),
    'procedimentos' => $pdo->query("SELECT COUNT(*) FROM procedimentos")->fetchColumn(),
    'especializacoes' => $pdo->query("SELECT COUNT(*) FROM especializacoes")->fetchColumn(),
    'administradores' => $pdo->query("SELECT COUNT(*) FROM usuarios WHERE tipo = 'Adm'")->fetchColumn()
];
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }

        .stat-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border: 1px solid #e0e0e0;
            min-height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        .stat-card h3 {
            margin: 0 0 0.5rem 0;
            font-size: 1rem;
            color: var(--text-color);
        }

        .stat-card p {
            margin: 0;
            font-size: 2rem;
            font-weight: bold;
            color: var(--secondary-color);
        }

        .card-grid .card {
            position: relative;
            overflow: hidden;
        }

        .card-grid .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Estilos específicos para o painel admin */
        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .admin-welcome {
            font-weight: 600;
            color: var(--primary-color);
            background: var(--light-bg);
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            border-left: 4px solid var(--secondary-color);
        }
    </style>
</head>

<body>
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-logo">
                    <a href="painel.php">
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
                        <div class="notifications-container">
                            <button class="notifications-btn" id="notificationsBtn" title="Notificações">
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
                                            <div class="notification-item unread" data-id="<?= $notificacao['idNotificacao'] ?>">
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
                                                <button class="notification-close" data-id="<?= $notificacao['idNotificacao'] ?>" title="Fechar">&times;</button>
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
                                    <a href="../ver_notificacoes.php">Ver todas as notificações</a>
                                </div>
                            </div>
                        </div>
                    </li>

                    <li class="nav-item">
                        <a href="../index.php" class="nav-link">Voltar ao Site</a>
                    </li>
                    <li class="nav-item">
                        <a href="../logout.php" class="nav-link" style="color: var(--accent-color);">Sair</a>
                    </li>
                </ul>

                <div class="user-menu">
                    <span class="admin-welcome">
                        👤 <?php echo htmlspecialchars($usuario['nome'] ?? 'Administrador'); ?>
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

    <main>
        <div class="container">
            <h1 style="margin-top:2rem;">Painel Administrativo</h1>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Pacientes</h3>
                    <p><?php echo $stats['pacientes']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Dentistas</h3>
                    <p><?php echo $stats['dentistas']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Agendamentos</h3>
                    <p><?php echo $stats['agendamentos']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Procedimentos</h3>
                    <p><?php echo $stats['procedimentos']; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Especializações</h3>
                    <p><?php echo $stats['especializacoes']; ?></p>
                </div>
            </div>

            <h2>Gerenciar</h2>
            <div class="card-grid">
                <div class="card">
                    <h3>Pacientes</h3>
                    <p>Cadastrar e gerenciar pacientes do sistema</p>
                    <a href="listar_pacientes.php" class="btn">Acessar</a>
                </div>
                <div class="card">
                    <h3>Dentistas</h3>
                    <p>Cadastrar e gerenciar dentistas e especializações</p>
                    <a href="listar_dentistas.php" class="btn">Acessar</a>
                </div>
                <div class="card">
                    <h3>Administradores</h3>
                    <p>Cadastrar e gerenciar outros administradores</p>
                    <a href="listar_adms.php" class="btn">Acessar</a>
                </div>
                <div class="card">
                    <h3>Agendamentos</h3>
                    <p>Visualizar e gerenciar todos os agendamentos</p>
                    <a href="listar_agendamentos.php" class="btn">Acessar</a>
                </div>
                <div class="card">
                    <h3>Procedimentos</h3>
                    <p>Cadastrar e editar procedimentos odontológicos</p>
                    <a href="listar_procedimento.php" class="btn">Acessar</a>
                </div>
                <div class="card">
                    <h3>Especializações</h3>
                    <p>Cadastrar novas especializações para vincular aos dentistas</p>
                    <a href="listar_especialidade.php" class="btn">Acessar</a>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('🔔 Inicializando sistema de notificações no painel admin...');
            
            const notificationsBtn = document.getElementById('notificationsBtn');
            const notificationsDropdown = document.getElementById('notificationsDropdown');
            const markAllReadBtn = document.getElementById('markAllRead');
            const notificationsList = document.getElementById('notificationsList');

            if (notificationsBtn && notificationsDropdown) {
                notificationsBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    notificationsDropdown.classList.toggle('show');

                    if (notificationsDropdown.classList.contains('show')) {
                        atualizarNotificacoes();
                    }
                });
            }

            document.addEventListener('click', function(e) {
                if (notificationsDropdown && !notificationsDropdown.contains(e.target) && 
                    notificationsBtn && !notificationsBtn.contains(e.target)) {
                    notificationsDropdown.classList.remove('show');
                }
            });

            if (markAllReadBtn) {
                markAllReadBtn.addEventListener('click', function() {
                    marcarTodasNotificacoesComoLidas();
                });
            }

            if (notificationsList) {
                notificationsList.addEventListener('click', function(e) {
                    if (e.target.classList.contains('notification-close')) {
                        const idNotificacao = e.target.getAttribute('data-id');
                        marcarNotificacaoComoLida(idNotificacao);
                    }
                });
            }

            setInterval(atualizarNotificacoes, 30000);
            
            const hamburger = document.querySelector('.hamburger');
            const navMenu = document.querySelector('.nav-menu');
            
            if (hamburger && navMenu) {
                hamburger.addEventListener('click', function() {
                    hamburger.classList.toggle('active');
                    navMenu.classList.toggle('active');
                });
            }
        });

        function atualizarNotificacoes() {
            fetch('../includes/atualizar_notificacoes.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        atualizarBadgeNotificacoes(data.totalNaoLidas);
                        if (document.getElementById('notificationsDropdown') && 
                            document.getElementById('notificationsDropdown').classList.contains('show')) {
                            atualizarListaNotificacoes(data.notificacoes);
                        }
                    }
                })
                .catch(error => {
                    console.error('Erro ao atualizar notificações:', error);
                });
        }

        function atualizarBadgeNotificacoes(total) {
            const badge = document.querySelector('.notification-badge');
            const notificationsBtn = document.getElementById('notificationsBtn');
            
            if (!notificationsBtn) return;
            
            if (total > 0) {
                if (!badge) {
                    const newBadge = document.createElement('span');
                    newBadge.className = 'notification-badge';
                    newBadge.textContent = total;
                    notificationsBtn.appendChild(newBadge);
                } else {
                    badge.textContent = total;
                }
            } else {
                if (badge) {
                    badge.remove();
                }
            }
        }

        function atualizarListaNotificacoes(notificacoes) {
            const notificationsList = document.getElementById('notificationsList');
            
            if (!notificationsList) return;
            
            if (notificacoes.length === 0) {
                notificationsList.innerHTML = `
                    <div class="notification-empty">
                        <i class="fas fa-bell-slash"></i>
                        <p>Nenhuma notificação</p>
                    </div>
                `;
                return;
            }
            
            let html = '';
            notificacoes.forEach(notificacao => {
                const icon = getNotificationIcon(notificacao.tipo);
                const time = formatNotificationTime(notificacao.data_criacao);
                
                html += `
                    <div class="notification-item unread" data-id="${notificacao.idNotificacao}">
                        <div class="notification-icon">${icon}</div>
                        <div class="notification-content">
                            <div class="notification-title">${escapeHtml(notificacao.titulo)}</div>
                            <div class="notification-message">${escapeHtml(notificacao.mensagem)}</div>
                            <div class="notification-time">${time}</div>
                        </div>
                        <button class="notification-close" data-id="${notificacao.idNotificacao}">&times;</button>
                    </div>
                `;
            });
            
            notificationsList.innerHTML = html;
        }

        function marcarNotificacaoComoLida(idNotificacao) {
            fetch('../includes/marcar_notificacao_lida.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `idNotificacao=${idNotificacao}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const notificationItem = document.querySelector(`.notification-item[data-id="${idNotificacao}"]`);
                    if (notificationItem) {
                        notificationItem.remove();
                    }
                    atualizarNotificacoes();
                }
            })
            .catch(error => {
                console.error('Erro ao marcar notificação como lida:', error);
            });
        }

        function marcarTodasNotificacoesComoLidas() {
            fetch('../includes/marcar_todas_lidas.php', {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    atualizarNotificacoes();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Notificações marcadas como lidas!',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000,
                            timerProgressBar: true
                        });
                    }
                }
            })
            .catch(error => {
                console.error('Erro ao marcar todas como lidas:', error);
            });
        }

        function getNotificationIcon(tipo) {
            switch(tipo) {
                case 'agendamento_status': return '📅';
                case 'novo_agendamento': return '🆕';
                default: return '💡';
            }
        }

        function formatNotificationTime(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffMs = now - date;
            const diffMins = Math.floor(diffMs / 60000);
            const diffHours = Math.floor(diffMs / 3600000);
            const diffDays = Math.floor(diffMs / 86400000);
            
            if (diffMins < 1) return 'Agora mesmo';
            if (diffMins < 60) return `Há ${diffMins} min`;
            if (diffHours < 24) return `Há ${diffHours} h`;
            if (diffDays < 7) return `Há ${diffDays} dia(s)`;
            
            return date.toLocaleDateString('pt-BR');
        }

        function escapeHtml(unsafe) {
            if (!unsafe) return '';
            return unsafe
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }
    </script>

</body>

</html>