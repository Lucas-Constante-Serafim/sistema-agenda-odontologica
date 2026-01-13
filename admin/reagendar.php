<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';

redirectIfNotAdmin();

$error = '';
$success = '';

$idAgendamento = $_GET['id'] ?? '';

if ($idAgendamento) {
    try {
        global $pdo;
        $stmt = $pdo->prepare("
            SELECT a.*, p.nome as nomePaciente, d.nome as nomeDentista, pr.nome as nomeProcedimento 
            FROM agendamentos a 
            LEFT JOIN pacientes p ON a.paciente_id = p.idPaciente 
            LEFT JOIN dentistas d ON a.dentista_id = d.idDentista 
            LEFT JOIN procedimentos pr ON a.procedimento_id = pr.idProcedimento 
            WHERE a.idAgendamento = ?
        ");
        $stmt->execute([$idAgendamento]);
        $agendamento = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$agendamento) {
            $error = 'Agendamento não encontrado.';
        }
    } catch (PDOException $e) {
        $error = 'Erro ao buscar agendamento: ' . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reagendar'])) {
    $idAgendamento = $_POST['idAgendamento'];
    $novaData = $_POST['nova_data'];
    $novaHora = $_POST['nova_hora'];

    if (empty($novaData) || empty($novaHora)) {
        $error = 'Data e hora são obrigatórias.';
    } else {
        $dataHoraAgendamento = new DateTime($novaData . ' ' . $novaHora);
        $agora = new DateTime();

        if ($dataHoraAgendamento < $agora) {
            $error = 'Não é possível reagendar para uma data/hora no passado.';
        } else {
            try {
                global $pdo;
                
                $stmt = $pdo->prepare("SELECT data, hora FROM agendamentos WHERE idAgendamento = ?");
                $stmt->execute([$idAgendamento]);
                $agendamentoAntigo = $stmt->fetch(PDO::FETCH_ASSOC);
                
                $dataAntiga = $agendamentoAntigo['data'];
                $horaAntiga = $agendamentoAntigo['hora'];
                
                $stmt = $pdo->prepare("UPDATE agendamentos SET data = ?, hora = ?, status = 'Confirmado' WHERE idAgendamento = ?");
                $stmt->execute([$novaData, $novaHora, $idAgendamento]);

                criarNotificacaoReagendamento($idAgendamento, $dataAntiga, $horaAntiga, $novaData, $novaHora);

                $success = 'Consulta reagendada com sucesso! Notificações enviadas para todos os envolvidos.';

                header('Refresh: 2; URL=listar_agendamentos.php');
            } catch (PDOException $e) {
                $error = 'Erro ao reagendar consulta: ' . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reagendar Consulta - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .card {
            max-width: 600px;
            margin: 2rem auto;
        }

        .info-agendamento {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            border-left: 4px solid var(--primary-color);
        }

        .info-item {
            margin-bottom: 0.75rem;
            display: flex;
        }

        .info-label {
            font-weight: 600;
            color: #495057;
            min-width: 120px;
        }

        .info-value {
            color: #333;
        }

        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .btn-voltar {
            background: #6c757d;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-right: 1rem;
        }

        .btn-voltar:hover {
            background: #5a6268;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: #0056b3;
        }

        .alert {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background: #d4edda;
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
        <div class="card">
            <h1>Reagendar Consulta</h1>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if (isset($agendamento) && $agendamento): ?>
                <div class="info-agendamento">
                    <h3>Informações do Agendamento Atual</h3>
                    <div class="info-item">
                        <span class="info-label">Paciente:</span>
                        <span class="info-value"><?php echo htmlspecialchars($agendamento['nomePaciente']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Procedimento:</span>
                        <span class="info-value"><?php echo htmlspecialchars($agendamento['nomeProcedimento']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Dentista:</span>
                        <span class="info-value"><?php echo htmlspecialchars($agendamento['nomeDentista']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Data Atual:</span>
                        <span class="info-value"><?php echo date('d/m/Y', strtotime($agendamento['data'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Hora Atual:</span>
                        <span class="info-value"><?php echo $agendamento['hora']; ?></span>
                    </div>
                    <?php if (!empty($agendamento['observacoes'])): ?>
                        <div class="info-item">
                            <span class="info-label">Observações:</span>
                            <span class="info-value"><?php echo htmlspecialchars($agendamento['observacoes']); ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-container">
                    <form method="POST" id="formReagendar">
                        <input type="hidden" name="idAgendamento" value="<?php echo $agendamento['idAgendamento']; ?>">
                        <input type="hidden" name="reagendar" value="1">

                        <div class="form-group">
                            <label for="nova_data">Nova Data *</label>
                            <input type="date" id="nova_data" name="nova_data" class="form-control" required
                                min="<?php echo date('Y-m-d'); ?>"
                                value="<?php echo date('Y-m-d'); ?>">
                        </div>

                        <div class="form-group">
                            <label for="nova_hora">Nova Hora *</label>
                            <input type="time" id="nova_hora" name="nova_hora" class="form-control" required
                                value="<?php echo date('H:i'); ?>">
                        </div>

                        <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                            <a href="listar_agendamentos.php" class="btn-voltar">
                                <i class="fas fa-arrow-left"></i> Voltar
                            </a>
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-calendar-check"></i> Confirmar Reagendamento
                            </button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="alert alert-error">
                    Agendamento não encontrado ou ID inválido.
                </div>
                <a href="listar_agendamentos.php" class="btn-voltar">
                    <i class="fas fa-arrow-left"></i> Voltar para Lista de Agendamentos
                </a>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('formReagendar');

            form.addEventListener('submit', function(e) {
                const novaData = document.getElementById('nova_data').value;
                const novaHora = document.getElementById('nova_hora').value;

                if (!novaData || !novaHora) {
                    e.preventDefault();
                    Swal.fire({
                        title: 'Campos obrigatórios',
                        text: 'Por favor, preencha tanto a data quanto a hora para o reagendamento.',
                        icon: 'warning',
                        confirmButtonText: 'Entendi'
                    });
                    return;
                }

                const dataSelecionada = new Date(novaData + 'T' + novaHora);
                const agora = new Date();

                if (dataSelecionada < agora) {
                    e.preventDefault();
                    Swal.fire({
                        title: 'Data inválida',
                        text: 'Não é possível reagendar para uma data/hora no passado.',
                        icon: 'error',
                        confirmButtonText: 'Entendi'
                    });
                }
            });
        });
    </script>

    <?php include_once '../includes/footer.php'; ?>
</body>

</html>