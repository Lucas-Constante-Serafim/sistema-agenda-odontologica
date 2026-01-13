<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';

redirectIfNotAdmin();

$error = '';
$success = '';

$stmt = $pdo->query("SELECT * FROM especializacoes ORDER BY nome");
$especializacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cadastrar') {
    $nome = trim($_POST['nome']);
    $descricao = trim($_POST['descricao']);
    $preco = $_POST['preco'];
    $duracao = $_POST['duracao'];
    $complexidade = $_POST['complexidade'];
    $anestesia = $_POST['anestesia'];
    $idEspecializacao = !empty($_POST['idEspecializacao']) ? $_POST['idEspecializacao'] : null;

    try {
        $stmt = $pdo->prepare("INSERT INTO procedimentos (nome, descricao, preco, duracao, complexidade, anestesia, ativo, idEspecializacao) VALUES (?, ?, ?, ?, ?, ?, 'Sim', ?)");
        $stmt->execute([$nome, $descricao, $preco, $duracao, $complexidade, $anestesia, $idEspecializacao]);
        $success = 'Procedimento cadastrado com sucesso!';

        $_POST = [];
    } catch (PDOException $e) {
        $error = 'Erro ao cadastrar procedimento: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Procedimento - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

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

        .btn:hover {
            opacity: 0.9;
        }

        small {
            color: #6c757d;
            font-size: 0.875rem;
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
                        <a href="cadastrar_usuario.php" class="nav-link active">Cadastrar Usuário</a>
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

                <div class="hamburger">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </nav>
    </header>

    <div class="container">
        <div class="header-actions">
            <h1>Cadastrar Procedimento</h1>
            <a href="listar_procedimento.php" class="btn btn-secondary">
                ← Voltar para Lista
            </a>
        </div>

        <div class="form-container">
            <form method="POST" id="procedimento-form">
                <input type="hidden" name="action" value="cadastrar">

                <div class="form-group">
                    <label for="nome">Nome do Procedimento *</label>
                    <input type="text" id="nome" name="nome" class="form-control" required
                        value="<?php echo htmlspecialchars($_POST['nome'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="descricao">Descrição *</label>
                    <textarea id="descricao" name="descricao" class="form-control" rows="4" required><?php echo htmlspecialchars($_POST['descricao'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="preco">Preço (R$) *</label>
                    <input type="number" id="preco" name="preco" class="form-control" step="0.01" min="0" required
                        value="<?php echo htmlspecialchars($_POST['preco'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="duracao">Duração (minutos) *</label>
                    <input type="number" id="duracao" name="duracao" class="form-control" min="1" required
                        value="<?php echo htmlspecialchars($_POST['duracao'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="complexidade">Complexidade *</label>
                    <select id="complexidade" name="complexidade" class="form-control" required>
                        <option value="">Selecione...</option>
                        <option value="Baixa" <?php echo ($_POST['complexidade'] ?? '') === 'Baixa' ? 'selected' : ''; ?>>Baixa</option>
                        <option value="Média" <?php echo ($_POST['complexidade'] ?? '') === 'Média' ? 'selected' : ''; ?>>Média</option>
                        <option value="Alta" <?php echo ($_POST['complexidade'] ?? '') === 'Alta' ? 'selected' : ''; ?>>Alta</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="anestesia">Necessita Anestesia *</label>
                    <select id="anestesia" name="anestesia" class="form-control" required>
                        <option value="">Selecione...</option>
                        <option value="Sim" <?php echo ($_POST['anestesia'] ?? '') === 'Sim' ? 'selected' : ''; ?>>Sim</option>
                        <option value="Não" <?php echo ($_POST['anestesia'] ?? '') === 'Não' ? 'selected' : ''; ?>>Não</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="idEspecializacao">Especialização Vinculada</label>
                    <select id="idEspecializacao" name="idEspecializacao" class="form-control">
                        <option value="">-- Selecione uma especialização --</option>
                        <?php foreach ($especializacoes as $esp): ?>
                            <option value="<?php echo $esp['idEspecializacao']; ?>"
                                <?php echo ($_POST['idEspecializacao'] ?? '') == $esp['idEspecializacao'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($esp['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small>Opcional - Vincule o procedimento a uma especialização específica</small>
                </div>

                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn">Cadastrar Procedimento</button>
                    <a href="listar_procedimento.php" class="btn btn-secondary">Cancelar</a>
                </div>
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
                        window.location.href = 'listar_procedimento.php';
                    }
                });
            <?php endif; ?>

            const form = document.getElementById('procedimento-form');

            form.addEventListener('submit', function(e) {
                const preco = parseFloat(document.getElementById('preco').value);
                const duracao = parseInt(document.getElementById('duracao').value);

                if (preco <= 0) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Valor inválido',
                        text: 'O preço deve ser maior que zero.',
                        confirmButtonColor: '#ffc107',
                        confirmButtonText: 'Corrigir'
                    });
                    return false;
                }

                if (duracao <= 0) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Duração inválida',
                        text: 'A duração deve ser maior que zero.',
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