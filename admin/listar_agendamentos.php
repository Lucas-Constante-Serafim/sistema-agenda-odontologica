<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';

redirectIfNotAdmin();

$filtro_data = $_GET['data'] ?? '';
$filtro_status = $_GET['status'] ?? '';
$filtro_pesquisa = $_GET['pesquisa'] ?? '';

function construirQueryString($data, $status, $pesquisa, $parametros_extra = [])
{
    $query_params = [];
    if (!empty($data))
        $query_params['data'] = $data;
    if (!empty($status))
        $query_params['status'] = $status;
    if (!empty($pesquisa))
        $query_params['pesquisa'] = $pesquisa;

    foreach ($parametros_extra as $key => $value) {
        $query_params[$key] = $value;
    }

    return !empty($query_params) ? '?' . http_build_query($query_params) : '';
}

if (!empty($filtro_data) || !empty($filtro_status) || !empty($filtro_pesquisa)) {
    $agendamentos = getAgendamentosFallback($filtro_data, $filtro_status, $filtro_pesquisa);
} else {
    $agendamentos = getAgendamentosByUser(null, 'Admin');
}

if (isset($_GET['excluir'])) {
    $idAgendamento = $_GET['excluir'];

    try {
        global $pdo;

        $stmt_check = $pdo->prepare("SELECT idAgendamento FROM agendamentos WHERE idAgendamento = ?");
        $stmt_check->execute([$idAgendamento]);
        $agendamento_existe = $stmt_check->fetch();

        if ($agendamento_existe) {
            $stmt = $pdo->prepare("DELETE FROM agendamentos WHERE idAgendamento = ?");
            $stmt->execute([$idAgendamento]);

            $query_params = [];
            if (!empty($filtro_data))
                $query_params['data'] = $filtro_data;
            if (!empty($filtro_status))
                $query_params['status'] = $filtro_status;
            if (!empty($filtro_pesquisa))
                $query_params['pesquisa'] = $filtro_pesquisa;
            $query_params['success'] = '1';

            $query_string = !empty($query_params) ? '?' . http_build_query($query_params) : '?success=1';
            header('Location: listar_agendamentos.php' . $query_string);
            exit();
        } else {
            $error = 'Agendamento não encontrado.';
        }
    } catch (PDOException $e) {
        $error = 'Erro ao excluir agendamento: ' . $e->getMessage();
    }
}

if (isset($_GET['atualizar_status'])) {
    $idAgendamento = $_GET['idAgendamento'];
    $status = $_GET['status'];

    try {
        global $pdo;

        $stmt_check = $pdo->prepare("SELECT idAgendamento FROM agendamentos WHERE idAgendamento = ?");
        $stmt_check->execute([$idAgendamento]);
        $agendamento_existe = $stmt_check->fetch();

        if ($agendamento_existe) {
            $stmt = $pdo->prepare("UPDATE agendamentos SET status = ? WHERE idAgendamento = ?");
            $stmt->execute([$status, $idAgendamento]);

            criarNotificacaoStatusAgendamento($idAgendamento, $status);

            $query_params = [];
            if (!empty($filtro_data))
                $query_params['data'] = $filtro_data;
            if (!empty($filtro_status))
                $query_params['status'] = $filtro_status;
            if (!empty($filtro_pesquisa))
                $query_params['pesquisa'] = $filtro_pesquisa;
            $query_params['status_updated'] = '1';

            $query_string = !empty($query_params) ? '?' . http_build_query($query_params) : '?status_updated=1';
            header('Location: listar_agendamentos.php' . $query_string);
            exit();
        } else {
            $error = 'Agendamento não encontrado para atualização.';
        }
    } catch (PDOException $e) {
        $error = 'Erro ao atualizar status: ' . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'validar_reagendamento') {
    header('Content-Type: application/json');

    $idAgendamento = $_POST['idAgendamento'] ?? null;
    $novaData = $_POST['nova_data'] ?? null;
    $novaHora = $_POST['nova_hora'] ?? null;

    if ($idAgendamento && $novaData && $novaHora) {
        try {
            $stmt = $pdo->prepare("SELECT a.*, de.idDentistaEsp, p.duracao 
                                  FROM agendamentos a
                                  JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp
                                  JOIN procedimentos p ON a.idProcedimento = p.idProcedimento
                                  WHERE a.idAgendamento = ?");
            $stmt->execute([$idAgendamento]);
            $agendamentoAtual = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($agendamentoAtual) {
                $idDentistaEsp = $agendamentoAtual['idDentistaEsp'];
                $duracao = $agendamentoAtual['duracao'];

                $hora_fim = date('H:i:s', strtotime("+{$duracao} minutes", strtotime($novaHora)));

                $stmt = $pdo->prepare("SELECT a.*, p.nome as procedimento_nome, pac.nome as paciente_nome
                                      FROM agendamentos a
                                      JOIN procedimentos p ON a.idProcedimento = p.idProcedimento
                                      JOIN pacientes pac ON a.idPaciente = pac.idPaciente
                                      WHERE a.idDentistaEsp = ?
                                      AND a.idAgendamento != ?
                                      AND a.data = ?
                                      AND a.status != 'Cancelado'
                                      AND (
                                          (a.hora BETWEEN ? AND ?)
                                          OR (? BETWEEN a.hora AND DATE_ADD(a.hora, INTERVAL p.duracao MINUTE))
                                      )");
                $stmt->execute([
                    $idDentistaEsp,
                    $idAgendamento,
                    $novaData,
                    $novaHora,
                    $hora_fim,
                    $novaHora
                ]);
                $conflitoDentista = $stmt->fetch();

                if ($conflitoDentista) {
                    $horario_conflito = date('H:i', strtotime($conflitoDentista['hora']));
                    $procedimento_conflito = $conflitoDentista['procedimento_nome'];
                    $paciente_conflito = $conflitoDentista['paciente_nome'];

                    echo json_encode([
                        'success' => false,
                        'message' => "O dentista já possui um agendamento para $horario_conflito (Paciente: $paciente_conflito - Procedimento: $procedimento_conflito). Por favor, escolha outro horário."
                    ]);
                } else {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Horário disponível!'
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Agendamento não encontrado.'
                ]);
            }
        } catch (PDOException $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Erro ao validar reagendamento: ' . $e->getMessage()
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Dados insuficientes para validação.'
        ]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reagendar_consulta') {
    header('Content-Type: application/json');

    $idAgendamento = $_POST['idAgendamento'];
    $novaData = $_POST['nova_data'];
    $novaHora = $_POST['nova_hora'];

    try {
        $stmt = $pdo->prepare("SELECT a.*, de.idDentistaEsp, p.duracao 
                              FROM agendamentos a
                              JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp
                              JOIN procedimentos p ON a.idProcedimento = p.idProcedimento
                              WHERE a.idAgendamento = ?");
        $stmt->execute([$idAgendamento]);
        $agendamentoAtual = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$agendamentoAtual) {
            echo json_encode([
                'success' => false,
                'message' => 'Agendamento não encontrado.'
            ]);
            exit;
        } else {
            $idDentistaEsp = $agendamentoAtual['idDentistaEsp'];
            $duracao = $agendamentoAtual['duracao'];

            $erros_validacao = [];

            $diaSemana = date('w', strtotime($novaData));
            if ($diaSemana == 0 || $diaSemana == 6) {
                $erros_validacao[] = 'Não é possível reagendar para finais de semana.';
            }

            if (strtotime($novaHora) < strtotime('08:00') || strtotime($novaHora) > strtotime('18:00')) {
                $erros_validacao[] = 'Horário fora do expediente comercial (08:00 às 18:00).';
            }

            $hora_fim = date('H:i:s', strtotime("+{$duracao} minutes", strtotime($novaHora)));

            $stmt = $pdo->prepare("SELECT a.*, p.nome as procedimento_nome, pac.nome as paciente_nome
                                  FROM agendamentos a
                                  JOIN procedimentos p ON a.idProcedimento = p.idProcedimento
                                  JOIN pacientes pac ON a.idPaciente = pac.idPaciente
                                  WHERE a.idDentistaEsp = ?
                                  AND a.idAgendamento != ?
                                  AND a.data = ?
                                  AND a.status != 'Cancelado'
                                  AND (
                                      (a.hora BETWEEN ? AND ?)
                                      OR (? BETWEEN a.hora AND DATE_ADD(a.hora, INTERVAL p.duracao MINUTE))
                                  )");
            $stmt->execute([
                $idDentistaEsp,
                $idAgendamento,
                $novaData,
                $novaHora,
                $hora_fim,
                $novaHora
            ]);
            $conflitoDentista = $stmt->fetch();

            if ($conflitoDentista) {
                $horario_conflito = date('H:i', strtotime($conflitoDentista['hora']));
                $procedimento_conflito = $conflitoDentista['procedimento_nome'];
                $paciente_conflito = $conflitoDentista['paciente_nome'];

                $erros_validacao[] = "O dentista já possui um agendamento para $horario_conflito (Paciente: $paciente_conflito - Procedimento: $procedimento_conflito).";
            }

            if (empty($erros_validacao)) {
                $stmt = $pdo->prepare("UPDATE agendamentos SET data = ?, hora = ?, status = 'Pendente' WHERE idAgendamento = ?");
                $stmt->execute([$novaData, $novaHora, $idAgendamento]);

                echo json_encode([
                    'success' => true,
                    'message' => 'Consulta reagendada com sucesso! O status foi alterado para "Pendente" e aguarda confirmação do dentista.',
                    'nova_data' => date('d/m/Y', strtotime($novaData)),
                    'nova_hora' => $novaHora
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => implode('<br>', $erros_validacao)
                ]);
            }
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erro ao reagendar consulta: ' . $e->getMessage()
        ]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Agendamentos - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .status-select {
            margin-top: 5px;
            padding: 6px 10px;
            border: 1px solid #ddd;
            border-radius: 20px;
            background: white;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
            width: 120px;
            text-align: center;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 12px;
        }

        .status-select:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        /* Estilos para cada status */
        .status-select.status-pendente {
            background-color: #fff3cd;
            color: #856404;
            border-color: #ffeaa7;
        }

        .status-select.status-confirmado {
            background-color: #d1ecf1;
            color: #0c5460;
            border-color: #bee5eb;
        }

        .status-select.status-cancelado {
            background-color: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }

        .status-select.status-finalizado {
            background-color: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }

        /* Remover as classes antigas de status-badge */
        .status-badge {
            display: none;
        }

        .observacoes-container {
            max-width: 250px;
            word-wrap: break-word;
        }

        .observacoes-curtas {
            display: block;
            word-break: break-word;
            font-size: 12px;
            color: #666;
            line-height: 1.3;
        }

        .observacoes-completas {
            display: none;
            white-space: normal;
            word-break: break-word;
            overflow-wrap: break-word;
            font-size: 12px;
            color: #666;
            line-height: 1.4;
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

        .sem-observacoes {
            font-style: italic;
            color: #999;
            font-size: 11px;
        }

        .btn-excluir {
            background: #dc3545;
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
            color: white;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            margin-bottom: 0.25rem;
        }

        .btn-excluir:hover {
            background: #c82333;
        }

        /* ✅ NOVO ESTILO PARA BOTÃO DE REAGENDAR */
        .btn-reagendar {
            background: linear-gradient(135deg, #ffc107, #e0a800);
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
            color: white;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            margin-bottom: 0.25rem;
            transition: all 0.3s ease;
        }

        .btn-reagendar:hover {
            background: linear-gradient(135deg, #e0a800, #d39e00);
            box-shadow: 0 4px 8px rgba(255, 193, 7, 0.3);
            transform: translateY(-1px);
        }

        /* Garante que todas as células da tabela quebrem texto corretamente */
        .table td {
            vertical-align: top;
            word-wrap: break-word;
        }

        /* Estilo específico para a coluna de observações */
        .table td:nth-child(7) {
            max-width: 250px;
            min-width: 150px;
        }

        /* Estilo para a barra de pesquisa */
        .search-container {
            position: relative;
            margin-bottom: 1rem;
        }

        .search-input {
            width: 100%;
            padding: 10px 40px 10px 15px;
            border: 1px solid #ddd;
            border-radius: 25px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
        }

        .search-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            cursor: pointer;
            background: none;
            border: none;
            padding: 8px;
        }

        .search-icon:hover {
            color: var(--primary-color);
        }

        .filtros-ativos {
            margin-top: 1rem;
            padding: 0.75rem;
            background: #e9ecef;
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .filtros-ativos small {
            display: block;
            margin-bottom: 0.25rem;
        }

        .btn-limpar-filtro {
            background: none;
            border: none;
            color: #dc3545;
            cursor: pointer;
            font-size: 0.8rem;
            margin-left: 5px;
        }

        .btn-limpar-filtro:hover {
            text-decoration: underline;
        }

        /* ✅ MODAL DE REAGENDAMENTO ATUALIZADO */
        .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            overflow: auto;
        }

        /* Quando o modal estiver aberto, desabilita o scroll do body */
        body.modal-open {
            overflow: hidden;
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 10001;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }

        .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
            margin: 0;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #6c757d;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-modal:hover {
            color: #333;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
        }

        .btn-primary:hover {
            background: #0056b3;
        }

        .info-agendamento {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }

        .info-agendamento p {
            margin: 0.25rem 0;
        }

        .info-label {
            font-weight: 600;
            color: #495057;
        }

        .acoes-container {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .filtros-container {
            margin-bottom: 2rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .filtros-form {
            display: flex;
            gap: 1rem;
            align-items: end;
            flex-wrap: wrap;
        }

        /* CORREÇÃO: Estilo uniforme para o botão Limpar Filtros */
        .btn-limpar-filtros {
            background: #6c757d;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            white-space: nowrap;
        }

        .btn-limpar-filtros:hover {
            background: #5a6268;
            color: white;
            text-decoration: none;
        }

        /* Loader para AJAX */
        .loader {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid #f3f3f3;
            border-radius: 50%;
            border-top: 2px solid #3498db;
            animation: spin 1s linear infinite;
            margin-right: 10px;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .btn-with-loader {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ✅ NOVOS ESTILOS PARA REQUISITOS DE REAGENDAMENTO */
        .requisitos-reagendamento {
            background: #e7f3ff;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            border-left: 4px solid #3498db;
        }

        .requisitos-reagendamento h4 {
            margin: 0 0 0.5rem 0;
            color: #2c3e50;
            font-size: 0.9rem;
        }

        .requisitos-reagendamento ul {
            margin: 0;
            padding-left: 1.2rem;
            color: #34495e;
        }

        .requisitos-reagendamento li {
            margin-bottom: 0.25rem;
        }

        /* ✅ GARANTIR QUE SWEETALERT2 FIQUE ACIMA DE TUDO */
        .swal2-container {
            z-index: 100000 !important;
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
        <h1>Gerenciar Agendamentos</h1>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3>Lista de Agendamentos</h3>
                <a href="../agendar.php" class="btn">Agendar Consulta</a>
            </div>

            <div class="search-container">
                <form method="GET" class="search-form" id="searchForm">
                    <input type="text" name="pesquisa" class="search-input"
                        placeholder="Pesquisar por nome do paciente..."
                        value="<?php echo htmlspecialchars($filtro_pesquisa); ?>" id="searchInput">
                    <?php if (!empty($filtro_data)): ?>
                        <input type="hidden" name="data" value="<?php echo htmlspecialchars($filtro_data); ?>">
                    <?php endif; ?>
                    <?php if (!empty($filtro_status)): ?>
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($filtro_status); ?>">
                    <?php endif; ?>
                    <button type="submit" style="display: none;">Pesquisar</button>
                    <button type="button" class="search-icon" id="searchButton">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>

            <div class="filtros-container">
                <h4 style="margin-top: 0; margin-bottom: 1rem;">Filtrar Agendamentos</h4>
                <form method="GET" class="filtros-form">
                    <input type="hidden" name="pesquisa" value="<?php echo htmlspecialchars($filtro_pesquisa); ?>">

                    <div class="form-group" style="flex: 1; min-width: 200px;">
                        <label for="data" style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Data da
                            Consulta</label>
                        <input type="date" id="data" name="data" value="<?php echo htmlspecialchars($filtro_data); ?>"
                            class="form-control">
                    </div>

                    <div class="form-group" style="flex: 1; min-width: 200px;">
                        <label for="status"
                            style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="">Todos os status</option>
                            <option value="Pendente" <?php echo $filtro_status === 'Pendente' ? 'selected' : ''; ?>>
                                Pendente</option>
                            <option value="Confirmado" <?php echo $filtro_status === 'Confirmado' ? 'selected' : ''; ?>>
                                Confirmado</option>
                            <option value="Cancelado" <?php echo $filtro_status === 'Cancelado' ? 'selected' : ''; ?>>
                                Cancelado</option>
                            <option value="Finalizado" <?php echo $filtro_status === 'Finalizado' ? 'selected' : ''; ?>>
                                Finalizado</option>
                        </select>
                    </div>

                    <div class="form-group" style="display: flex; gap: 0.5rem;">
                        <button type="submit" class="btn" style="white-space: nowrap;">Aplicar Filtros</button>
                        <a href="listar_agendamentos.php" class="btn-limpar-filtros">Limpar Filtros</a>
                    </div>
                </form>

                <?php if (!empty($filtro_data) || !empty($filtro_status) || !empty($filtro_pesquisa)): ?>
                    <div class="filtros-ativos">
                        <small>
                            <strong>Filtros ativos:</strong>
                            <?php
                            $filtros_ativos = [];
                            if (!empty($filtro_pesquisa)) {
                                $filtros_ativos[] = "Pesquisa: \"" . htmlspecialchars($filtro_pesquisa) . "\"";
                            }
                            if (!empty($filtro_data)) {
                                $filtros_ativos[] = "Data: " . date('d/m/Y', strtotime($filtro_data));
                            }
                            if (!empty($filtro_status)) {
                                $filtros_ativos[] = "Status: " . $filtro_status;
                            }
                            echo implode(', ', $filtros_ativos);
                            ?>
                        </small>
                        <small><strong>Resultados:</strong> <?php echo count($agendamentos); ?> agendamento(s)
                            encontrado(s)</small>

                        <?php if (!empty($filtro_pesquisa)): ?>
                            <small>
                                <a href="listar_agendamentos.php?<?php
                                                                    $params = [];
                                                                    if (!empty($filtro_data))
                                                                        $params['data'] = $filtro_data;
                                                                    if (!empty($filtro_status))
                                                                        $params['status'] = $filtro_status;
                                                                    echo http_build_query($params);
                                                                    ?>" class="btn-limpar-filtro">
                                    ✕ Limpar apenas pesquisa
                                </a>
                            </small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (empty($agendamentos)): ?>
                <p style="margin-top:20px; text-align: center; padding: 2rem;">
                    <?php if (!empty($filtro_data) || !empty($filtro_status) || !empty($filtro_pesquisa)): ?>
                        ❌ Nenhum agendamento encontrado com os filtros aplicados.
                        <br><small><a href="listar_agendamentos.php" style="color: var(--primary-color);">Clique aqui para ver
                                todos os agendamentos</a></small>
                    <?php else: ?>
                        📝 Nenhum agendamento cadastrado no momento.
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Paciente</th>
                                <th>Procedimento</th>
                                <th>Dentista</th>
                                <th>Data</th>
                                <th>Hora</th>
                                <th>Observações</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agendamentos as $agendamento): ?>
                                <tr id="agendamento-<?php echo $agendamento['idAgendamento']; ?>">
                                    <td><?php echo $agendamento['idAgendamento']; ?></td>
                                    <td><?php echo htmlspecialchars($agendamento['nomePaciente']); ?></td>
                                    <td><?php echo htmlspecialchars($agendamento['nomeProcedimento']); ?></td>
                                    <td><?php echo htmlspecialchars($agendamento['nomeDentista']); ?></td>
                                    <td class="data-agendamento"><?php echo date('d/m/Y', strtotime($agendamento['data'])); ?>
                                    </td>
                                    <td class="hora-agendamento"><?php echo $agendamento['hora']; ?></td>
                                    <td>
                                        <div class="observacoes-container">
                                            <?php if (!empty($agendamento['observacoes'])): ?>
                                                <span class="observacoes-curtas"
                                                    id="obs-curta-<?php echo $agendamento['idAgendamento']; ?>">
                                                    <?php
                                                    $observacoes = htmlspecialchars($agendamento['observacoes']);
                                                    if (strlen($observacoes) > 50) {
                                                        echo substr($observacoes, 0, 50) . '...';
                                                    } else {
                                                        echo $observacoes;
                                                    }
                                                    ?>
                                                </span>

                                                <?php if (strlen($agendamento['observacoes']) > 50): ?>
                                                    <span class="observacoes-completas"
                                                        id="obs-completa-<?php echo $agendamento['idAgendamento']; ?>">
                                                        <?php echo $observacoes; ?>
                                                    </span>
                                                    <span class="mostrar-mais"
                                                        onclick="toggleObservacoes(<?php echo $agendamento['idAgendamento']; ?>)">
                                                        Mostrar mais
                                                    </span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="sem-observacoes">Nenhuma observação</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <select class="status-select status-<?php echo strtolower($agendamento['status']); ?>"
                                            data-id="<?php echo $agendamento['idAgendamento']; ?>"
                                            data-paciente="<?php echo htmlspecialchars($agendamento['nomePaciente']); ?>"
                                            data-data="<?php echo date('d/m/Y', strtotime($agendamento['data'])); ?>"
                                            data-hora="<?php echo $agendamento['hora']; ?>"
                                            data-status-atual="<?php echo $agendamento['status']; ?>">
                                            <option value="Pendente" <?php echo $agendamento['status'] === 'Pendente' ? 'selected' : ''; ?>>Pendente</option>
                                            <option value="Confirmado" <?php echo $agendamento['status'] === 'Confirmado' ? 'selected' : ''; ?>>Confirmado</option>
                                            <option value="Cancelado" <?php echo $agendamento['status'] === 'Cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                            <option value="Finalizado" <?php echo $agendamento['status'] === 'Finalizado' ? 'selected' : ''; ?>>Finalizado</option>
                                        </select>
                                    </td>
                                    <td>
                                        <div class="acoes-container">
                                            <button type="button" class="btn-reagendar"
                                                onclick="abrirModalReagendar(<?php echo $agendamento['idAgendamento']; ?>, '<?php echo $agendamento['data']; ?>', '<?php echo $agendamento['hora']; ?>', '<?php echo htmlspecialchars($agendamento['nomeProcedimento']); ?>', '<?php echo htmlspecialchars($agendamento['nomePaciente']); ?>', '<?php echo htmlspecialchars($agendamento['nomeDentista']); ?>')"
                                                style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                                Reagendar
                                            </button>                                            
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <div style="margin-top: 2rem;">
            <a href="painel.php" class="btn">Voltar ao Painel</a>
        </div>
    </div>

    <div id="modalReagendar" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Reagendar Consulta</h3>
                <button type="button" class="close-modal" onclick="fecharModalReagendar()">&times;</button>
            </div>

            <div class="info-agendamento" style="background: #f8f9fa; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; font-size: 0.9rem;">
                <p><span class="info-label" style="font-weight: 600; color: #495057;">Paciente:</span> <span id="modal_paciente"></span></p>
                <p><span class="info-label" style="font-weight: 600; color: #495057;">Procedimento:</span> <span id="modal_procedimento"></span></p>
                <p><span class="info-label" style="font-weight: 600; color: #495057;">Dentista:</span> <span id="modal_dentista"></span></p>
                <p><span class="info-label" style="font-weight: 600; color: #495057;">Data Atual:</span> <span id="modal_data_atual"></span></p>
                <p><span class="info-label" style="font-weight: 600; color: #495057;">Hora Atual:</span> <span id="modal_hora_atual"></span></p>
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="nova_data_modal" style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #333;">Nova Data *</label>
                <input type="date" id="nova_data_modal" class="form-control" required min="<?php echo date('Y-m-d'); ?>" style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem;">
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label for="nova_hora_modal" style="display: block; margin-bottom: 0.5rem; font-weight: 500; color: #333;">Nova Hora *</label>
                <input type="time" id="nova_hora_modal" class="form-control" required style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem;">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="fecharModalReagendar()">Cancelar</button>
                <button type="button" class="btn-primary" onclick="validarReagendamento()">Verificar Disponibilidade</button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <script>
        let agendamentoAtualId = null;

        function validarReagendamento() {
            const novaData = document.getElementById('nova_data_modal').value;
            const novaHora = document.getElementById('nova_hora_modal').value;

            if (!novaData || !novaHora) {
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
                Swal.fire({
                    title: 'Data inválida',
                    text: 'Não é possível reagendar para uma data/hora no passado.',
                    icon: 'error',
                    confirmButtonText: 'Entendi'
                });
                return;
            }

            const diaSemana = dataSelecionada.getDay();
            if (diaSemana === 0 || diaSemana === 6) {
                Swal.fire({
                    title: 'Final de semana',
                    text: 'Não é possível agendar consultas aos finais de semana.',
                    icon: 'warning',
                    confirmButtonText: 'Entendi'
                });
                return;
            }

            const horaNum = parseInt(novaHora.replace(':', ''));
            if (horaNum < 800 || horaNum > 1800) {
                Swal.fire({
                    title: 'Horário inválido',
                    text: 'Por favor, selecione um horário entre 08:00 e 18:00.',
                    icon: 'warning',
                    confirmButtonText: 'Entendi'
                });
                return;
            }

            Swal.fire({
                title: 'Verificando disponibilidade...',
                text: 'Validando horário e verificando conflitos...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            const formData = new FormData();
            formData.append('action', 'validar_reagendamento');
            formData.append('idAgendamento', agendamentoAtualId);
            formData.append('nova_data', novaData);
            formData.append('nova_hora', novaHora);

            fetch('listar_agendamentos.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    Swal.close();

                    if (data.success) {
                        confirmarReagendamentoFinal(novaData, novaHora);
                    } else {
                        Swal.fire({
                            title: 'Conflito de agendamento',
                            html: data.message,
                            icon: 'warning',
                            confirmButtonText: 'Entendi'
                        });
                    }
                })
                .catch(error => {
                    Swal.close();
                    console.error('Erro na validação:', error);
                    Swal.fire({
                        title: 'Erro',
                        text: 'Erro ao validar reagendamento. Tente novamente.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                });
        }
        function confirmarReagendamentoFinal(novaData, novaHora) {
            Swal.fire({
                title: 'Confirmar reagendamento?',
                html: `Deseja realmente reagendar esta consulta?<br><br>
                       <strong>Nova Data:</strong> ${formatarDataBR(novaData)}<br>
                       <strong>Nova Hora:</strong> ${novaHora}<br><br>
                       <strong>Observação:</strong> O status será alterado para "Pendente" e aguardará confirmação.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sim, reagendar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Reagendando...',
                        text: 'Aguarde enquanto processamos o reagendamento.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    const formData = new FormData();
                    formData.append('action', 'reagendar_consulta');
                    formData.append('idAgendamento', agendamentoAtualId);
                    formData.append('nova_data', novaData);
                    formData.append('nova_hora', novaHora);

                    fetch('listar_agendamentos.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            Swal.close();

                            if (data.success) {
                                fecharModalReagendar();

                                Swal.fire({
                                    title: 'Sucesso!',
                                    html: data.message,
                                    icon: 'success',
                                    confirmButtonColor: '#28a745',
                                    confirmButtonText: 'OK'
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        window.location.reload();
                                    }
                                });

                            } else {
                                Swal.fire({
                                    title: 'Erro!',
                                    html: data.message,
                                    icon: 'error',
                                    confirmButtonText: 'Entendi'
                                });
                            }
                        })
                        .catch(error => {
                            Swal.close();
                            console.error('Erro no reagendamento:', error);
                            Swal.fire({
                                title: 'Erro!',
                                text: 'Ocorreu um erro ao processar o reagendamento.',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        });
                }
            });
        }

        function formatarDataBR(data) {
            const partes = data.split('-');
            return `${partes[2]}/${partes[1]}/${partes[0]}`;
        }

        function abrirModalReagendar(idAgendamento, dataAtual, horaAtual, procedimento, paciente, dentista) {
            agendamentoAtualId = idAgendamento;

            const dataFormatada = new Date(dataAtual + 'T' + horaAtual).toLocaleDateString('pt-BR');
            const horaFormatada = horaAtual.substring(0, 5);

            document.getElementById('modal_paciente').textContent = paciente;
            document.getElementById('modal_procedimento').textContent = procedimento;
            document.getElementById('modal_dentista').textContent = dentista;
            document.getElementById('modal_data_atual').textContent = dataFormatada;
            document.getElementById('modal_hora_atual').textContent = horaFormatada;

            document.getElementById('nova_data_modal').min = new Date().toISOString().split('T')[0];

            document.getElementById('nova_data_modal').value = '';
            document.getElementById('nova_hora_modal').value = '';

            document.body.classList.add('modal-open');

            document.getElementById('modalReagendar').style.display = 'block';
        }

        function fecharModalReagendar() {
            document.body.classList.remove('modal-open');
            document.getElementById('modalReagendar').style.display = 'none';
            agendamentoAtualId = null;
        }

        document.addEventListener('DOMContentLoaded', function() {
            const searchForm = document.getElementById('searchForm');
            const searchInput = document.getElementById('searchInput');
            const searchButton = document.getElementById('searchButton');

            searchButton.addEventListener('click', function() {
                searchForm.submit();
            });

            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    searchForm.submit();
                }
            });

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('success')) {
                Swal.fire({
                    title: 'Sucesso!',
                    text: 'Agendamento excluído com sucesso!',
                    icon: 'success',
                    confirmButtonColor: '#28a745',
                    confirmButtonText: 'OK',
                    customClass: {
                        confirmButton: 'btn-success'
                    }
                }).then(() => {
                    const newUrl = window.location.pathname + window.location.search.replace(/[?&]success=1/, '').replace(/[?&]status_updated=1/, '').replace(/[?&]reagendado=1/, '');
                    window.history.replaceState({}, document.title, newUrl);
                });
            }

            if (urlParams.has('status_updated')) {
                Swal.fire({
                    title: 'Sucesso!',
                    text: 'Status do agendamento atualizado com sucesso!',
                    icon: 'success',
                    confirmButtonColor: '#28a745',
                    confirmButtonText: 'OK',
                    customClass: {
                        confirmButton: 'btn-success'
                    }
                }).then(() => {
                    const newUrl = window.location.pathname + window.location.search.replace(/[?&]success=1/, '').replace(/[?&]status_updated=1/, '').replace(/[?&]reagendado=1/, '');
                    window.history.replaceState({}, document.title, newUrl);
                });
            }

            const botoesExcluir = document.querySelectorAll('.btn-excluir');

            botoesExcluir.forEach(botao => {
                botao.addEventListener('click', function() {
                    const idAgendamento = this.getAttribute('data-id');
                    const nomePaciente = this.getAttribute('data-paciente');
                    const dataAgendamento = this.getAttribute('data-data');
                    const horaAgendamento = this.getAttribute('data-hora');

                    Swal.fire({
                        title: 'Tem certeza?',
                        html: `Você está prestes a excluir o agendamento de <strong>"${nomePaciente}"</strong><br>
                   para o dia <strong>${dataAgendamento}</strong> às <strong>${horaAgendamento}</strong>.<br><br>
                   Esta ação não pode ser desfeita!`,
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
                            window.location.href = `?excluir=${idAgendamento}`;
                        }
                    });
                });
            });

            const selectsStatus = document.querySelectorAll('.status-select');

            selectsStatus.forEach(select => {
                select.addEventListener('change', function() {
                    const idAgendamento = this.getAttribute('data-id');
                    const nomePaciente = this.getAttribute('data-paciente');
                    const dataAgendamento = this.getAttribute('data-data');
                    const horaAgendamento = this.getAttribute('data-hora');
                    const statusAtual = this.getAttribute('data-status-atual');
                    const novoStatus = this.value;

                    if (statusAtual === novoStatus) {
                        return;
                    }

                    Swal.fire({
                        title: 'Confirmar alteração de status',
                        html: `Deseja alterar o status do agendamento de <strong>"${nomePaciente}"</strong><br>
                       para o dia <strong>${dataAgendamento}</strong> às <strong>${horaAgendamento}</strong><br>
                       de <span class="status-${statusAtual.toLowerCase()}" style="padding: 2px 6px; border-radius: 3px;">${statusAtual}</span> 
                       para <span class="status-${novoStatus.toLowerCase()}" style="padding: 2px 6px; border-radius: 3px;">${novoStatus}</span>?`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Sim, alterar!',
                        cancelButtonText: 'Cancelar',
                        reverseButtons: true,
                        customClass: {
                            confirmButton: 'btn-confirm-status',
                            cancelButton: 'btn-cancel'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = `?atualizar_status=1&idAgendamento=${idAgendamento}&status=${novoStatus}`;
                        } else {
                            this.value = statusAtual;
                        }
                    });
                });
            });

            window.addEventListener('click', function(event) {
                const modal = document.getElementById('modalReagendar');
                if (event.target === modal) {
                    fecharModalReagendar();
                }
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
        
        .btn-confirm-status {
            background-color: #28a745 !important;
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
        
        .btn-confirm-status:hover {
            background-color: #218838 !important;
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
        
        .status-pendente { background-color: #fff3cd; color: #856404; }
        .status-confirmado { background-color: #d1ecf1; color: #0c5460; }
        .status-cancelado { background-color: #f8d7da; color: #721c24; }
        .status-finalizado { background-color: #d4edda; color: #155724; }
    `;
            document.head.appendChild(style);
        });

        function toggleObservacoes(id) {
            const obsCurta = document.getElementById('obs-curta-' + id);
            const obsCompleta = document.getElementById('obs-completa-' + id);
            const link = obsCurta.nextElementSibling.nextElementSibling;

            if (obsCompleta.style.display === 'none' || obsCompleta.style.display === '') {
                obsCurta.style.display = 'none';
                obsCompleta.style.display = 'block';
                link.textContent = 'Mostrar menos';
            } else {
                obsCurta.style.display = 'block';
                obsCompleta.style.display = 'none';
                link.textContent = 'Mostrar mais';
            }
        }
    </script>

    <?php include_once '../includes/footer.php'; ?>
</body>

</html>