<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';

redirectIfNotAdmin();
function getAllProcedimentosComEspecialidade()
{
    global $pdo;
    try {
        $stmt = $pdo->query("
            SELECT p.*, e.nome as nome_especialidade 
            FROM procedimentos p 
            LEFT JOIN especializacoes e ON p.idEspecializacao = e.idEspecializacao 
            ORDER BY p.nome
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

$procedimentos = getAllProcedimentosComEspecialidade();

if (isset($_GET['excluir'])) {
    $idProcedimento = $_GET['excluir'];

    try {
        $stmt = $pdo->prepare("DELETE FROM procedimentos WHERE idProcedimento = ?");
        $stmt->execute([$idProcedimento]);

        header('Location: listar_procedimento.php?success=1');
        exit();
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
    <title>Lista de Procedimentos - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .descricao-container {
            max-width: 250px;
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

        /* Garante que todas as células da tabela quebrem texto corretamente */
        .table td {
            vertical-align: top;
            word-wrap: break-word;
        }

        /* Estilo para especialidade não vinculada */
        .sem-especialidade {
            color: #6c757d;
            font-style: italic;
            font-size: 0.9rem;
        }

        /* Ajustes de largura das colunas */
        .table td:nth-child(2) {
            /* Descrição */
            max-width: 250px;
            min-width: 150px;
        }

        .table td:nth-child(7) {
            /* Especialidade */
            max-width: 150px;
            min-width: 120px;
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
    <h1>Gerenciar Procedimentos</h1>

    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h3>Lista de Procedimentos</h3>
            <a href="cadastrar_procedimento.php" class="btn">Novo Procedimento</a>
        </div>

        <?php if ($procedimentos && count($procedimentos) > 0): ?>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Descrição</th>
                            <th>Duração</th>
                            <th>Preço</th>
                            <th>Complexidade</th>
                            <th>Anestesia</th>
                            <th>Especialização</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($procedimentos as $proc): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($proc['nome']); ?></td>
                                <td>
                                    <div class="descricao-container">
                                        <span class="descricao-curta" id="desc-curta-<?php echo $proc['idProcedimento']; ?>">
                                            <?php
                                            $descricao = htmlspecialchars($proc['descricao']);
                                            if (strlen($descricao) > 50) {
                                                echo substr($descricao, 0, 50) . '...';
                                            } else {
                                                echo $descricao;
                                            }
                                            ?>
                                        </span>

                                        <?php if (strlen($proc['descricao']) > 50): ?>
                                            <span class="descricao-completa" id="desc-completa-<?php echo $proc['idProcedimento']; ?>">
                                                <?php echo $descricao; ?>
                                            </span>
                                            <span class="mostrar-mais" onclick="toggleDescricao(<?php echo $proc['idProcedimento']; ?>)">
                                                Mostrar mais
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($proc['duracao']); ?> min</td>
                                <td>R$ <?php echo number_format($proc['preco'], 2, ',', '.'); ?></td>
                                <td><?php echo htmlspecialchars($proc['complexidade']); ?></td>
                                <td><?php echo htmlspecialchars($proc['anestesia']); ?></td>
                                <td>
                                    <?php if (!empty($proc['nome_especialidade'])): ?>
                                        <span style="color: var(--primary-color); font-weight: 500;">
                                            <?php echo htmlspecialchars($proc['nome_especialidade']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="sem-especialidade">Não vinculada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="acoes-botoes">
                                        <a href="editar_procedimento.php?id=<?php echo $proc['idProcedimento']; ?>" class="btn btn-acao">Editar</a>
                                        <button type="button" class="btn btn-acao btn-excluir" style="background: #dc3545;"
                                            data-id="<?php echo $proc['idProcedimento']; ?>"
                                            data-nome="<?php echo htmlspecialchars($proc['nome']); ?>">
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
            <p style="text-align: center; padding: 2rem; color: var(--text-light);">Nenhum procedimento cadastrado.</p>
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
                text: 'Procedimento excluído com sucesso!',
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
                const idProcedimento = this.getAttribute('data-id');
                const nomeProcedimento = this.getAttribute('data-nome');

                Swal.fire({
                    title: 'Tem certeza?',
                    html: `Você está prestes a excluir o procedimento <strong>"${nomeProcedimento}"</strong>.<br>Esta ação não pode ser desfeita!`,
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
                        window.location.href = `?excluir=${idProcedimento}`;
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