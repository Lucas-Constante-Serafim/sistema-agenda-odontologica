<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';
include_once '../includes/db.php';

redirectIfNotAdmin();

$error = '';
$success = '';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: listar_procedimento.php');
    exit();
}

$id = $_GET['id'];

$stmt = $pdo->query("SELECT * FROM especializacoes ORDER BY nome");
$especializacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

try {
    $stmt = $pdo->prepare("SELECT * FROM procedimentos WHERE idProcedimento = ?");
    $stmt->execute([$id]);
    $procedimento = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$procedimento) {
        header('Location: listar_procedimento.php');
        exit();
    }
} catch (PDOException $e) {
    $error = 'Erro ao buscar procedimento: ' . $e->getMessage();
}

if (isset($_POST['action']) && $_POST['action'] === 'editar') {
    $nome = $_POST['nome'];
    $descricao = $_POST['descricao'];
    $preco = $_POST['preco'];
    $duracao = $_POST['duracao'];
    $complexidade = $_POST['complexidade'];
    $anestesia = $_POST['anestesia'];
    $ativo = $_POST['ativo'];
    $idEspecializacao = !empty($_POST['idEspecializacao']) ? $_POST['idEspecializacao'] : null;

    try {
        $stmt = $pdo->prepare("UPDATE procedimentos SET nome = ?, descricao = ?, preco = ?, duracao = ?, complexidade = ?, anestesia = ?, ativo = ?, idEspecializacao = ? WHERE idProcedimento = ?");
        $stmt->execute([$nome, $descricao, $preco, $duracao, $complexidade, $anestesia, $ativo, $idEspecializacao, $id]);
        $success = 'Procedimento atualizado com sucesso!';

        $procedimento['nome'] = $nome;
        $procedimento['descricao'] = $descricao;
        $procedimento['preco'] = $preco;
        $procedimento['duracao'] = $duracao;
        $procedimento['complexidade'] = $complexidade;
        $procedimento['anestesia'] = $anestesia;
        $procedimento['ativo'] = $ativo;
        $procedimento['idEspecializacao'] = $idEspecializacao;
    } catch (PDOException $e) {
        $error = 'Erro ao atualizar procedimento: ' . $e->getMessage();
    }
}

if (isset($_POST['action']) && $_POST['action'] === 'excluir') {
    try {
        if (!isset($pdo)) {
            throw new Exception('Erro de conexão com o banco de dados');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("DELETE FROM procedimentos WHERE idProcedimento = ?");
        $stmt->execute([$id]);

        $pdo->commit();

        header('Location: listar_procedimento.php?success=Procedimento excluído com sucesso!');
        exit();
    } catch (Exception $e) {
        if (isset($pdo)) {
            $pdo->rollBack();
        }
        $error = 'Erro ao excluir procedimento: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Procedimento - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        small {
            color: #6c757d;
            font-size: 0.875rem;
        }

        .form-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 2rem;
            justify-content: center;
        }

        .btn {
            background: var(--primary-color);
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            text-decoration: none;
            display: inline-block;
        }

        .btn-secondary {
            background: #6c757d;
        }

        .btn-danger {
            background: var(--accent-color);
        }

        .btn:hover {
            opacity: 0.9;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 2rem;
        }

        .profile-info h3 {
            margin: 0;
            color: var(--primary-color);
        }

        .profile-info p {
            margin: 0.25rem 0;
            color: #666;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
    </style>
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
                        <a href="../logout.php" class="nav-link" style="color: var(--accent-color);">
                            Sair
                        </a>
                    </li>
                </ul>

                <div class="user-menu">
                    <span style="font-weight:600; color:var(--primary-color);">
                        👤 <?php echo htmlspecialchars($_SESSION['usuario_nome'] ?? 'Administrador'); ?>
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
        <h1>Editar Procedimento</h1>

        <?php if (!$procedimento): ?>
            <div class="alert alert-error">
                Procedimento não encontrado.
            </div>
        <?php else: ?>
            <div class="form-container">
                <form method="POST" id="formEditarProcedimento">
                    <input type="hidden" name="action" value="editar">

                    <div class="profile-header">
                        <div class="profile-info">
                            <h3><?php echo htmlspecialchars($procedimento['nome']); ?></h3>
                            <p><strong>ID:</strong> <?php echo htmlspecialchars($procedimento['idProcedimento']); ?></p>
                            <p><strong>Status:</strong> <?php echo ($procedimento['ativo'] === 'Sim') ? 'Ativo' : 'Inativo'; ?></p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nome">Nome do Procedimento:</label>
                        <input type="text" id="nome" name="nome" class="form-control" value="<?php echo htmlspecialchars($procedimento['nome'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="descricao">Descrição:</label>
                        <textarea id="descricao" name="descricao" class="form-control" rows="3" required><?php echo htmlspecialchars($procedimento['descricao'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="preco">Preço (R$):</label>
                        <input type="number" id="preco" name="preco" class="form-control" step="0.01" min="0" value="<?php echo htmlspecialchars($procedimento['preco'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="duracao">Duração (minutos):</label>
                        <input type="number" id="duracao" name="duracao" class="form-control" min="1" value="<?php echo htmlspecialchars($procedimento['duracao'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="complexidade">Complexidade:</label>
                        <select id="complexidade" name="complexidade" class="form-control" required>
                            <option value="Baixa" <?php echo ($procedimento['complexidade'] ?? '') === 'Baixa' ? 'selected' : ''; ?>>Baixa</option>
                            <option value="Média" <?php echo ($procedimento['complexidade'] ?? '') === 'Média' ? 'selected' : ''; ?>>Média</option>
                            <option value="Alta" <?php echo ($procedimento['complexidade'] ?? '') === 'Alta' ? 'selected' : ''; ?>>Alta</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="anestesia">Necessita Anestesia:</label>
                        <select id="anestesia" name="anestesia" class="form-control" required>
                            <option value="Sim" <?php echo ($procedimento['anestesia'] ?? '') === 'Sim' ? 'selected' : ''; ?>>Sim</option>
                            <option value="Não" <?php echo ($procedimento['anestesia'] ?? '') === 'Não' ? 'selected' : ''; ?>>Não</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="idEspecializacao">Especialização Vinculada</label>
                        <select id="idEspecializacao" name="idEspecializacao" class="form-control">
                            <option value="">-- Selecione uma Especialização --</option>
                            <?php foreach ($especializacoes as $esp): ?>
                                <option value="<?php echo $esp['idEspecializacao']; ?>"
                                    <?php echo ($procedimento['idEspecializacao'] ?? '') == $esp['idEspecializacao'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($esp['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Opcional - Vincule o procedimento a uma Especialização específica</small>
                    </div>

                    <div class="form-group">
                        <label for="ativo">Status:</label>
                        <select id="ativo" name="ativo" class="form-control" required>
                            <option value="Sim" <?php echo ($procedimento['ativo'] ?? '') === 'Sim' ? 'selected' : ''; ?>>Ativo</option>
                            <option value="Não" <?php echo ($procedimento['ativo'] ?? '') === 'Não' ? 'selected' : ''; ?>>Inativo</option>
                        </select>
                    </div>

                    <div class="form-buttons">
                        <button type="button" id="btnAtualizar" class="btn">Atualizar</button>
                        <a href="listar_procedimento.php" class="btn btn-secondary">Cancelar</a>
                        <button type="button" id="btnExcluir" class="btn btn-danger">Excluir Procedimento</button>
                    </div>
                </form>

                <form method="POST" id="deleteForm" style="display: none;">
                    <input type="hidden" name="action" value="excluir">
                </form>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('formEditarProcedimento');
            const btnAtualizar = document.getElementById('btnAtualizar');
            const btnExcluir = document.getElementById('btnExcluir');

            if (!form || !btnAtualizar || !btnExcluir) return;

            btnAtualizar.addEventListener('click', function(e) {
                e.preventDefault();

                const nome = document.getElementById('nome')?.value;
                const descricao = document.getElementById('descricao')?.value;
                const preco = document.getElementById('preco')?.value;
                const duracao = document.getElementById('duracao')?.value;
                const complexidade = document.getElementById('complexidade')?.value;
                const anestesia = document.getElementById('anestesia')?.value;
                const ativo = document.getElementById('ativo')?.value;
                const idEspecializacao = document.getElementById('idEspecializacao')?.value;

                let mensagemAlteracoes = 'Você está prestes a atualizar as seguintes informações:\n\n';
                let temAlteracoes = false;

                if (nome !== '<?php echo htmlspecialchars($procedimento['nome']); ?>') {
                    mensagemAlteracoes += '• Nome do procedimento\n';
                    temAlteracoes = true;
                }

                if (descricao !== '<?php echo htmlspecialchars($procedimento['descricao']); ?>') {
                    mensagemAlteracoes += '• Descrição\n';
                    temAlteracoes = true;
                }

                if (preco !== '<?php echo htmlspecialchars($procedimento['preco']); ?>') {
                    mensagemAlteracoes += '• Preço\n';
                    temAlteracoes = true;
                }

                if (duracao !== '<?php echo htmlspecialchars($procedimento['duracao']); ?>') {
                    mensagemAlteracoes += '• Duração\n';
                    temAlteracoes = true;
                }

                if (complexidade !== '<?php echo htmlspecialchars($procedimento['complexidade']); ?>') {
                    mensagemAlteracoes += '• Complexidade\n';
                    temAlteracoes = true;
                }

                if (anestesia !== '<?php echo htmlspecialchars($procedimento['anestesia']); ?>') {
                    mensagemAlteracoes += '• Anestesia\n';
                    temAlteracoes = true;
                }

                if (ativo !== '<?php echo htmlspecialchars($procedimento['ativo']); ?>') {
                    mensagemAlteracoes += '• Status\n';
                    temAlteracoes = true;
                }

                if (idEspecializacao !== '<?php echo htmlspecialchars($procedimento['idEspecializacao'] ?? ''); ?>') {
                    mensagemAlteracoes += '• Especialização vinculada\n';
                    temAlteracoes = true;
                }

                if (!temAlteracoes) {
                    mensagemAlteracoes = 'Nenhuma alteração foi detectada. Deseja continuar mesmo assim?';
                }

                Swal.fire({
                    title: 'Confirmar Atualização',
                    text: temAlteracoes ? mensagemAlteracoes : 'Nenhuma alteração detectada. Deseja continuar?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Sim, atualizar!',
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: 'Atualizando...',
                            text: 'Por favor, aguarde.',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        form.submit();
                    }
                });
            });

            btnExcluir.addEventListener('click', function() {
                Swal.fire({
                    title: 'Tem certeza?',
                    text: "Você está prestes a excluir o procedimento '<?php echo htmlspecialchars($procedimento['nome']); ?>'. Esta ação não pode ser desfeita!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sim, excluir!',
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true,
                    backdrop: true,
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: 'Excluindo...',
                            text: 'Por favor, aguarde.',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        document.getElementById('deleteForm').submit();
                    }
                });
            });
        });

        <?php if (!empty($success)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Sucesso!',
                    text: '<?php echo $success; ?>',
                    icon: 'success',
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'OK'
                });
            });
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Erro!',
                    text: '<?php echo $error; ?>',
                    icon: 'error',
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'OK'
                });
            });
        <?php endif; ?>
    </script>

    <?php include_once '../includes/footer.php'; ?>
</body>

</html>