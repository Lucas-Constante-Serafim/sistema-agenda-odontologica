<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';

redirectIfNotAdmin();

$stmt = $pdo->query("SELECT * FROM especializacoes ORDER BY nome");
$especialidades = $stmt->fetchAll(PDO::FETCH_ASSOC);

$especialidadesCount = [];
foreach ($especialidades as $esp) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM dentistaesp WHERE idEspecializacao = ?");
    $stmt->execute([$esp['idEspecializacao']]);
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    $especialidadesCount[$esp['idEspecializacao']] = $count['total'];
}

if (isset($_GET['excluir'])) {
    $idEspecialidade = $_GET['excluir'];

    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM dentistaesp WHERE idEspecializacao = ?");
        $stmt->execute([$idEspecialidade]);
        $count = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($count['total'] == 0) {
            $stmt = $pdo->prepare("DELETE FROM especializacoes WHERE idEspecializacao = ?");
            $stmt->execute([$idEspecialidade]);

            header('Location: listar_especialidade.php?success=1');
            exit();
        } else {
            $error = 'Não é possível excluir uma especialização com dentistas vinculados.';
        }
    } catch (PDOException $e) {
        $error = 'Erro ao excluir: ' . $e->getMessage();
    }
}
?>
<html lang="pt-br">

<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Especializações - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .descricao-container {
            max-width: 300px;
            word-wrap: break-word;
        }

        .descricao-curta {
            display: block;
            word-break: break-word;
        }

        .descricao-completa {
            display: none;
            white-space: normal;
            word-break: break-word;
            overflow-wrap: break-word;
        }

        .mostrar-mais {
            color: var(--primary-color);
            cursor: pointer;
            font-size: 0.8rem;
            margin-top: 0.25rem;
            display: inline-block;
        }

        .mostrar-mais:hover {
            text-decoration: underline;
        }

        .acoes-botoes {
            display: flex;
            gap: 0.5rem;
            flex-wrap: nowrap;
        }

        .btn-acao {
            padding: 0.25rem 0.5rem !important;
            font-size: 0.8rem !important;
            white-space: nowrap;
        }

        .badge {
            background: var(--primary-color);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .btn-disabled {
            background: #6c757d !important;
            color: white !important;
            cursor: not-allowed;
            opacity: 0.6;
        }

        /* Garante que todas as células da tabela quebrem texto corretamente */
        .table td {
            vertical-align: top;
            word-wrap: break-word;
        }

        /* Estilo específico para a coluna de descrição */
        .table td:nth-child(3) {
            max-width: 300px;
            min-width: 200px;
        }
    </style>
</head>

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
                    <a href="../logout.php" class="nav-link" style="color: var(--accent-color);">
                        Sair
                    </a>
                </li>
            </ul>

            <div class="user-menu">
                <span style="font-weight:600; color:var(--primary-color);">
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

<div class="container">
    <h1>Gerenciar Especializações</h1>

    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3>Lista de Especializações</h3>
            <a href="cadastrar_especialidade.php" class="btn">Nova Especialização</a>
        </div>

        <?php if ($especialidades && count($especialidades) > 0): ?>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th>Descrição</th>
                            <th>Dentistas Vinculados</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($especialidades as $esp): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($esp['idEspecializacao']); ?></td>
                                <td><?php echo htmlspecialchars($esp['nome']); ?></td>
                                <td>
                                    <div class="descricao-container">
                                        <span class="descricao-curta" id="desc-curta-<?php echo $esp['idEspecializacao']; ?>">
                                            <?php
                                            $descricao = htmlspecialchars($esp['descricao']);
                                            if (strlen($descricao) > 50) {
                                                echo substr($descricao, 0, 50) . '...';
                                            } else {
                                                echo $descricao;
                                            }
                                            ?>
                                        </span>

                                        <?php if (strlen($esp['descricao']) > 50): ?>
                                            <span class="descricao-completa" id="desc-completa-<?php echo $esp['idEspecializacao']; ?>">
                                                <?php echo $descricao; ?>
                                            </span>
                                            <span class="mostrar-mais" onclick="toggleDescricao(<?php echo $esp['idEspecializacao']; ?>)">
                                                Mostrar mais
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge"><?php echo $especialidadesCount[$esp['idEspecializacao']]; ?> dentista(s)</span>
                                </td>
                                <td>
                                    <div class="acoes-botoes">
                                        <a href="editar_especialidade.php?id=<?php echo $esp['idEspecializacao']; ?>" class="btn btn-acao">Editar</a>
                                        <?php if ($especialidadesCount[$esp['idEspecializacao']] == 0): ?>
                                            <button type="button" class="btn btn-acao btn-excluir" style="background: #dc3545;"
                                                data-id="<?php echo $esp['idEspecializacao']; ?>"
                                                data-nome="<?php echo htmlspecialchars($esp['nome']); ?>">
                                                Excluir
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-acao btn-disabled" title="Não é possível excluir especialização com dentistas vinculados">
                                                Excluir
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; padding: 2rem; color: var(--text-light);">Nenhuma especialização cadastrada.</p>
        <?php endif; ?>
    </div>

    <div style="margin-top: 2rem;">
        <a href="painel.php" class="btn btn-secondary">Voltar ao Painel</a>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('success')) {
            Swal.fire({
                title: 'Sucesso!',
                text: 'Especialização excluída com sucesso!',
                icon: 'success',
                confirmButtonColor: '#28a745',
                confirmButtonText: 'OK',
                customClass: {
                    confirmButton: 'btn-success'
                }
            }).then(() => {
                const newUrl = window.location.pathname;
                window.history.replaceState({}, document.title, newUrl);
            });
        }

        const botoesExcluir = document.querySelectorAll('.btn-excluir');

        botoesExcluir.forEach(botao => {
            botao.addEventListener('click', function() {
                const idEspecialidade = this.getAttribute('data-id');
                const nomeEspecialidade = this.getAttribute('data-nome');

                Swal.fire({
                    title: 'Tem certeza?',
                    html: `Você está prestes a excluir a especialidade <strong>"${nomeEspecialidade}"</strong>.<br>Esta ação não pode ser desfeita!`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sim, excluir!',
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true,
                    customClass: {
                        confirmButton: 'btn-confirm',
                        cancelButton: 'btn-cancel'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `?excluir=${idEspecialidade}`;
                    }
                });
            });
        });

        const style = document.createElement('style');
        style.textContent = `
        .btn-confirm {
            background-color: #dc3545 !important;
            border: none !important;
            padding: 10px 20px !important;
            border-radius: 5px !important;
            color: white !important;
            font-weight: 600 !important;
        }
        
        .btn-cancel {
            background-color: #6c757d !important;
            border: none !important;
            padding: 10px 20px !important;
            border-radius: 5px !important;
            color: white !important;
            font-weight: 600 !important;
        }
        
        .btn-success {
            background-color: #28a745 !important;
            border: none !important;
            padding: 10px 20px !important;
            border-radius: 5px !important;
            color: white !important;
            font-weight: 600 !important;
        }
        
        .btn-confirm:hover {
            background-color: #c82333 !important;
        }
        
        .btn-cancel:hover {
            background-color: #5a6268 !important;
        }
        
        .btn-success:hover {
            background-color: #218838 !important;
        }
        
        .swal2-popup {
            font-family: inherit;
        }
    `;
        document.head.appendChild(style);
    });

    function toggleDescricao(id) {
        const descCurta = document.getElementById('desc-curta-' + id);
        const descCompleta = document.getElementById('desc-completa-' + id);
        const link = descCurta.nextElementSibling.nextElementSibling;

        if (descCompleta.style.display === 'none' || descCompleta.style.display === '') {
            descCurta.style.display = 'none';
            descCompleta.style.display = 'block';
            link.textContent = 'Mostrar menos';
        } else {
            descCurta.style.display = 'block';
            descCompleta.style.display = 'none';
            link.textContent = 'Mostrar mais';
        }
    }
</script>

<?php include_once '../includes/footer.php'; ?>

</html>