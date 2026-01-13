<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';

redirectIfNotAdmin();

$stmt = $pdo->query("SELECT * FROM pacientes ORDER BY nome");
$pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['excluir'])) {
    $idPaciente = $_GET['excluir'];

    try {
        $stmt = $pdo->prepare("DELETE FROM agendamentos WHERE idPaciente = ?");
        $stmt->execute([$idPaciente]);

        $stmt = $pdo->prepare("SELECT cpf FROM pacientes WHERE idPaciente = ?");
        $stmt->execute([$idPaciente]);
        $paciente = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($paciente) {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE cpf = ?");
            $stmt->execute([$paciente['cpf']]);

            $stmt = $pdo->prepare("DELETE FROM pacientes WHERE idPaciente = ?");
            $stmt->execute([$idPaciente]);

            header('Location: listar_pacientes.php?success=1');
            exit();
        }
    } catch (PDOException $e) {
        $error = 'Erro ao excluir paciente: ' . $e->getMessage();
    }
}
?>
<html lang="pt-br">

<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Pacientes - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .endereco-container {
            max-width: 250px;
            word-wrap: break-word;
        }

        .endereco-curto {
            display: block;
            word-break: break-word;
        }

        .endereco-completo {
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

        /* Garante que todas as células da tabela quebrem texto corretamente */
        .table td {
            vertical-align: top;
            word-wrap: break-word;
        }

        /* Estilo específico para a coluna de endereço */
        .table td:nth-child(6) {
            max-width: 250px;
            min-width: 150px;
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
    <h1>Gerenciar Pacientes</h1>

    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3>Lista de Pacientes</h3>
            <a href="cadastrar_usuario.php?tipo=Paciente" class="btn">Novo Paciente</a>
        </div>

        <?php if ($pacientes && count($pacientes) > 0): ?>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nome</th>
                            <th>CPF</th>
                            <th>Telefone</th>
                            <th>Data Nasc.</th>
                            <th>Endereço</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pacientes as $paciente): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($paciente['fotoPerfil'])): ?>
                                        <img src="../assets/uploads/<?php echo htmlspecialchars($paciente['fotoPerfil']); ?>"
                                            alt="Foto" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div style="width: 50px; height: 50px; border-radius: 50%; background: #ccc; display: none; align-items: center; justify-content: center;">
                                            <span style="font-size: 0.8rem;">Erro</span>
                                        </div>
                                    <?php else: ?>
                                        <img src="../assets/img/paciente-default.png" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;" alt="Dr(a). <?php echo htmlspecialchars($paciente['nome']); ?>">
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($paciente['nome']); ?></td>
                                <td><?php echo htmlspecialchars($paciente['cpf']); ?></td>
                                <td><?php echo htmlspecialchars($paciente['telefone']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($paciente['dataNascimento'])); ?></td>
                                <td>
                                    <div class="endereco-container">
                                        <span class="endereco-curto" id="endereco-curto-<?php echo $paciente['idPaciente']; ?>">
                                            <?php
                                            $endereco = htmlspecialchars($paciente['endereco']);
                                            if (strlen($endereco) > 40) {
                                                echo substr($endereco, 0, 40) . '...';
                                            } else {
                                                echo $endereco;
                                            }
                                            ?>
                                        </span>

                                        <?php if (strlen($paciente['endereco']) > 40): ?>
                                            <span class="endereco-completo" id="endereco-completo-<?php echo $paciente['idPaciente']; ?>">
                                                <?php echo $endereco; ?>
                                            </span>
                                            <span class="mostrar-mais" onclick="toggleEndereco(<?php echo $paciente['idPaciente']; ?>)">
                                                Mostrar mais
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="acoes-botoes">
                                        <a href="editar_paciente.php?id=<?php echo $paciente['idPaciente']; ?>" class="btn btn-acao">Editar</a>
                                        <button type="button" class="btn btn-acao btn-excluir" style="background: #dc3545;"
                                            data-id="<?php echo $paciente['idPaciente']; ?>"
                                            data-nome="<?php echo htmlspecialchars($paciente['nome']); ?>">
                                            Excluir
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; padding: 2rem; color: var(--text-light);">Nenhum paciente cadastrado.</p>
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
                text: 'Paciente excluído com sucesso!',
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
                const idPaciente = this.getAttribute('data-id');
                const nomePaciente = this.getAttribute('data-nome');

                Swal.fire({
                    title: 'Tem certeza?',
                    html: `Você está prestes a excluir o paciente <strong>"${nomePaciente}"</strong>.<br>Esta ação não pode ser desfeita!`,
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
                        window.location.href = `?excluir=${idPaciente}`;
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

    function toggleEndereco(id) {
        const enderecoCurto = document.getElementById('endereco-curto-' + id);
        const enderecoCompleto = document.getElementById('endereco-completo-' + id);
        const link = enderecoCurto.nextElementSibling.nextElementSibling;

        if (enderecoCompleto.style.display === 'none' || enderecoCompleto.style.display === '') {
            enderecoCurto.style.display = 'none';
            enderecoCompleto.style.display = 'block';
            link.textContent = 'Mostrar menos';
        } else {
            enderecoCurto.style.display = 'block';
            enderecoCompleto.style.display = 'none';
            link.textContent = 'Mostrar mais';
        }
    }
</script>

<?php include_once '../includes/footer.php'; ?>

</html>