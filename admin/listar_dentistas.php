<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';

redirectIfNotAdmin();

$stmt = $pdo->query("SELECT d.*, GROUP_CONCAT(e.nome SEPARATOR ', ') as especialidades 
                     FROM dentistas d 
                     LEFT JOIN dentistaesp de ON d.idDentista = de.idDentista 
                     LEFT JOIN especializacoes e ON de.idEspecializacao = e.idEspecializacao 
                     GROUP BY d.idDentista 
                     ORDER BY d.nome");
$dentistas = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['excluir'])) {
    $idDentista = $_GET['excluir'];

    try {
        $stmt = $pdo->prepare("SELECT cpf FROM dentistas WHERE idDentista = ?");
        $stmt->execute([$idDentista]);
        $dentista = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($dentista) {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("DELETE FROM agendamentos WHERE idDentistaEsp IN (SELECT idDentistaEsp FROM dentistaesp WHERE idDentista = ?)");
            $stmt->execute([$idDentista]);

            $stmt = $pdo->prepare("DELETE FROM dentistaesp WHERE idDentista = ?");
            $stmt->execute([$idDentista]);

            $stmt = $pdo->prepare("DELETE FROM dentistas WHERE idDentista = ?");
            $stmt->execute([$idDentista]);

            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE cpf = ?");
            $stmt->execute([$dentista['cpf']]);

            $pdo->commit();

            header('Location: listar_dentistas.php?success=1');
            exit();
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Erro ao excluir dentista: ' . $e->getMessage();
    }
}
?>
<html lang="pt-br">

<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Dentistas - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
    <h1>Gerenciar Dentistas</h1>

    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3>Lista de Dentistas</h3>
            <a href="cadastrar_usuario.php?tipo=Dentista" class="btn">Novo Dentista</a>
        </div>

        <?php if ($dentistas && count($dentistas) > 0): ?>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nome</th>
                            <th>CPF</th>
                            <th>CRO/UF</th>
                            <th>Especializações</th>
                            <th>Data Nasc.</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dentistas as $dentista): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($dentista['fotoPerfil'])): ?>
                                        <img src="../assets/uploads/<?php echo htmlspecialchars($dentista['fotoPerfil']); ?>"
                                            alt="Foto" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div style="width: 50px; height: 50px; border-radius: 50%; background: #ccc; display: none; align-items: center; justify-content: center;">
                                            <span style="font-size: 0.8rem;">Erro</span>
                                        </div>
                                    <?php else: ?>
                                        <img src="../assets/img/dentista-default.png" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;" alt="Dr(a). <?php echo htmlspecialchars($dentista['nome']); ?>">
                                    <?php endif; ?>
                                </td>
                                <td>Dr(a). <?php echo htmlspecialchars($dentista['nome']); ?></td>
                                <td><?php echo htmlspecialchars($dentista['cpf']); ?></td>
                                <td><?php echo htmlspecialchars($dentista['cro']); ?>/<?php echo htmlspecialchars($dentista['uf']); ?></td>
                                <td>
                                    <?php if (!empty($dentista['especialidades'])): ?>
                                        <?php echo htmlspecialchars($dentista['especialidades']); ?>
                                    <?php else: ?>
                                        <span style="color: var(--text-light);">Sem especializações</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($dentista['dataNascimento'])); ?></td>
                                <td>
                                    <a href="editar_dentista.php?id=<?php echo $dentista['idDentista']; ?>" class="btn" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">Editar</a>
                                    <button type="button" class="btn btn-excluir" style="background: #dc3545; padding: 0.25rem 0.5rem; font-size: 0.8rem;"
                                        data-id="<?php echo $dentista['idDentista']; ?>"
                                        data-nome="<?php echo htmlspecialchars($dentista['nome']); ?>">
                                        Excluir
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; padding: 2rem; color: var(--text-light);">Nenhum dentista cadastrado.</p>
        <?php endif; ?>
    </div>

    <div style="margin-top: 2rem;">
        <a href="painel.php" class="btn btn-secondary">Voltar ao Painel</a>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('success')) {
            Swal.fire({
                title: 'Sucesso!',
                text: 'Dentista excluído com sucesso!',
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
                const idDentista = this.getAttribute('data-id');
                const nomeDentista = this.getAttribute('data-nome');

                Swal.fire({
                    title: 'Tem certeza?',
                    html: `Você está prestes a excluir o dentista <strong>"Dr(a). ${nomeDentista}"</strong>.<br>Esta ação não pode ser desfeita!`,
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
                        window.location.href = `?excluir=${idDentista}`;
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
</script>

</html>