<?php
include_once 'includes/auth.php';
include_once 'includes/functions.php';

validateSession();

$error = '';
$success = '';
$login_success = false;
$redirect_url = '';

$filtro_status = $_GET['filtro_status'] ?? '';
$filtro_data = $_GET['filtro_data'] ?? '';
$filtro_pesquisa = $_GET['pesquisa'] ?? '';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirmar_agendamento_paciente') {
    if (isPaciente()) {
        $idAgendamento = $_POST['idAgendamento'] ?? null;

        if ($idAgendamento) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM agendamentos WHERE idAgendamento = ? AND idPaciente = ?");
                $stmt->execute([$idAgendamento, $_SESSION['paciente_id']]);
                $agendamento = $stmt->fetch();

                if ($agendamento) {
                    $stmt = $pdo->prepare("UPDATE agendamentos SET status = 'Confirmado' WHERE idAgendamento = ?");
                    $stmt->execute([$idAgendamento]);

                    $success = 'Agendamento confirmado com sucesso!';

                    header('Location: perfil.php?success=agendamento_confirmado');
                    exit();
                } else {
                    $error = 'Agendamento não encontrado ou não pertence a você.';
                }
            } catch (PDOException $e) {
                $error = 'Erro ao confirmar agendamento: ' . $e->getMessage();
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancelar_agendamento_paciente') {
    if (isPaciente()) {
        $idAgendamento = $_POST['idAgendamento'] ?? null;

        if ($idAgendamento) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM agendamentos WHERE idAgendamento = ? AND idPaciente = ?");
                $stmt->execute([$idAgendamento, $_SESSION['paciente_id']]);
                $agendamento = $stmt->fetch();

                if ($agendamento) {
                    $dataHoraAgendamento = new DateTime($agendamento['data'] . ' ' . $agendamento['hora']);
                    $agora = new DateTime();
                    $limiteCancelamento = (clone $agora)->modify('+24 hours');

                    if ($dataHoraAgendamento > $limiteCancelamento) {
                        $stmt = $pdo->prepare("UPDATE agendamentos SET status = 'Cancelado' WHERE idAgendamento = ?");
                        $stmt->execute([$idAgendamento]);

                        $success = 'Agendamento cancelado com sucesso!';

                        header('Location: perfil.php?success=agendamento_cancelado');
                        exit();
                    } else {
                        $error = 'Não é possível cancelar o agendamento. O cancelamento deve ser feito com pelo menos 24 horas de antecedência.';
                    }
                } else {
                    $error = 'Agendamento não encontrado ou não pertence a você.';
                }
            } catch (PDOException $e) {
                $error = 'Erro ao cancelar agendamento: ' . $e->getMessage();
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    error_log("Processando login...");

    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf']);
    $senha = $_POST['senha'];

    error_log("CPF: $cpf, Senha: " . (empty($senha) ? 'vazia' : 'preenchida'));

    if (empty($cpf) || empty($senha)) {
        $error = 'Por favor, preencha CPF e senha.';
        error_log("Erro: Campos vazios");
    } else {
        $user = getUserByCPF($cpf);

        if ($user) {
            error_log("Usuário encontrado: " . $user['idUsuario']);
            error_log("Senha fornecida: $senha");
            error_log("Senha no BD: " . $user['senha']);
            error_log("Senhas coincidem: " . (password_verify($senha, $user['senha']) ? 'SIM' : 'NÃO'));

            if ($user && password_verify($senha, $user['senha'])) {
                error_log("Login válido - configurando sessão");

                $_SESSION['user_id'] = $user['idUsuario'];
                $_SESSION['tipo'] = $user['tipo'];
                $_SESSION['cpf'] = $user['cpf'];

                if ($user['tipo'] === 'Paciente') {
                    $paciente = getPacienteByCPF($cpf);
                    if ($paciente) {
                        $_SESSION['paciente_id'] = $paciente['idPaciente'];
                        $_SESSION['nome'] = $paciente['nome'];
                        $_SESSION['fotoPerfil'] = $paciente['fotoPerfil'];
                        error_log("Sessão paciente configurada: " . $paciente['nome']);
                    }
                    $login_success = true;
                    $redirect_url = 'index.php';
                } elseif ($user['tipo'] === 'Dentista') {
                    $dentista = getDentistaByCPF($cpf);
                    if ($dentista) {
                        $_SESSION['dentista_id'] = $dentista['idDentista'];
                        $_SESSION['nome'] = $dentista['nome'];
                        $_SESSION['fotoPerfil'] = $dentista['fotoPerfil'];
                        $_SESSION['cro'] = $dentista['cro'];
                        $_SESSION['uf'] = $dentista['uf'];
                        error_log("Sessão dentista configurada: " . $dentista['nome']);
                    }
                    $login_success = true;
                    $redirect_url = 'perfil.php';
                } elseif ($user['tipo'] === 'Adm') {
                    $_SESSION['nome'] = 'Administrador';
                    $_SESSION['admin_id'] = $user['idUsuario'];
                    error_log("Sessão admin configurada");
                    $login_success = true;
                    $redirect_url = 'admin/painel.php';
                }
            } else {
                $error = 'CPF ou senha inválidos!';
                error_log("Erro de login: CPF ou senha inválidos");
            }
        } else {
            $error = 'CPF ou senha inválidos!';
            error_log("Erro de login: Usuário não encontrado");
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cadastro') {
    error_log("Processando cadastro...");

    $nome = trim($_POST['nome']);
    $dataNascimento = $_POST['dataNascimento'];
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf']);
    $telefone = $_POST['telefone'];
    $endereco = trim($_POST['endereco']);
    $senha = $_POST['senha'];
    $fotoPerfil = null;

    $erros_validacao = [];

    if (empty($nome) || strlen($nome) < 2) {
        $erros_validacao[] = 'Nome deve ter pelo menos 2 caracteres.';
    }

    if (!validarCPF($cpf)) {
        $erros_validacao[] = 'CPF inválido.';
    }

    $dataNasc = DateTime::createFromFormat('Y-m-d', $dataNascimento);
    $hoje = new DateTime();
    $idade = $dataNasc->diff($hoje)->y;

    if ($idade < 13) {
        $erros_validacao[] = 'Você deve ter pelo menos 13 anos para se cadastrar.';
    }

    if (!validarSenhaForte($senha)) {
        $erros_validacao[] = 'A senha deve ter pelo menos 8 caracteres, incluindo letras maiúsculas, minúsculas e números';
    }

    if (!empty($erros_validacao)) {
        $error = implode('<br>', $erros_validacao);
    } else {
        if (isset($_FILES['fotoPerfil']) && $_FILES['fotoPerfil']['error'] === 0) {
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            $maxSize = 2 * 1024 * 1024;

            if (in_array($_FILES['fotoPerfil']['type'], $allowedTypes) && $_FILES['fotoPerfil']['size'] <= $maxSize) {
                $ext = pathinfo($_FILES['fotoPerfil']['name'], PATHINFO_EXTENSION);
                $filename = 'profile_' . $cpf . '_' . time() . '.' . $ext;
                $uploadPath = 'assets/uploads/' . $filename;

                if (!is_dir('assets/uploads')) {
                    mkdir('assets/uploads', 0777, true);
                }

                if (move_uploaded_file($_FILES['fotoPerfil']['tmp_name'], $uploadPath)) {
                    $fotoPerfil = $filename;
                }
            }
        }

        try {
            $stmt = $pdo->prepare("SELECT idPaciente FROM pacientes WHERE cpf = ?");
            $stmt->execute([$cpf]);
            $pacienteExistente = $stmt->fetch();

            if ($pacienteExistente) {
                $error = 'CPF já cadastrado no sistema!';
            } else {
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("INSERT INTO pacientes (nome, dataNascimento, cpf, telefone, endereco, fotoPerfil) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nome, $dataNascimento, $cpf, $telefone, $endereco, $fotoPerfil]);

                $stmt = $pdo->prepare("INSERT INTO usuarios (senha, tipo, cpf) VALUES (?, 'Paciente', ?)");
                $stmt->execute([$senhaHash, $cpf]);

                $success = 'Cadastro realizado com sucesso! Faça login para continuar.';

                $_POST = [];
            }
        } catch (PDOException $e) {
            $error = 'Erro ao cadastrar: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'excluir_conta') {
    if (isLoggedIn()) {
        try {
            $transactionStarted = false;

            if (isAdmin()) {
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'Adm'");
                $stmt->execute();
                $totalAdmins = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

                if ($totalAdmins <= 1) {
                    $error = 'Não é possível excluir a conta. Você é o único administrador do sistema.';
                } else {
                    $pdo->beginTransaction();
                    $transactionStarted = true;

                    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE cpf = ? AND tipo = 'Adm'");
                    $stmt->execute([$_SESSION['cpf']]);

                    $pdo->commit();
                }
            } else {
                $pdo->beginTransaction();
                $transactionStarted = true;

                if (isPaciente()) {
                    $stmt = $pdo->prepare("DELETE FROM pacientes WHERE idPaciente = ?");
                    $stmt->execute([$_SESSION['paciente_id']]);

                    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE cpf = ?");
                    $stmt->execute([$_SESSION['cpf']]);
                } elseif (isDentista()) {
                    $stmt = $pdo->prepare("DELETE FROM dentistas WHERE idDentista = ?");
                    $stmt->execute([$_SESSION['dentista_id']]);

                    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE cpf = ?");
                    $stmt->execute([$_SESSION['cpf']]);
                }

                $pdo->commit();
            }

            if (empty($error) && $transactionStarted) {
                session_destroy();
                header('Location: index.php?conta_excluida=success');
                exit();
            }
        } catch (PDOException $e) {
            if ($transactionStarted) {
                $pdo->rollBack();
            }
            $error = 'Erro ao excluir conta: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'atualizar_status') {
    if (isDentista() || isAdmin()) {
        $idAgendamento = $_POST['idAgendamento'] ?? null;
        $novoStatus = $_POST['novoStatus'] ?? null;

        if ($idAgendamento && $novoStatus) {
            try {
                $stmt = $pdo->prepare("UPDATE agendamentos SET status = ? WHERE idAgendamento = ?");
                $stmt->execute([$novoStatus, $idAgendamento]);

                criarNotificacaoStatusAgendamento($idAgendamento, $novoStatus);

                $success = 'Status do agendamento atualizado com sucesso!';

                header('Location: perfil.php?success=status_updated');
                exit();
            } catch (PDOException $e) {
                $error = 'Erro ao atualizar status: ' . $e->getMessage();
            }
        } else {
            $error = 'Dados insuficientes para atualizar o status.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reagendar_consulta') {
    if (isPaciente() || isDentista()) {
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
                $error = 'Agendamento não encontrado.';
            } else {
                $dataAntiga = $agendamentoAtual['data'];
                $horaAntiga = $agendamentoAtual['hora'];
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

                    criarNotificacaoReagendamento($idAgendamento, $dataAntiga, $horaAntiga, $novaData, $novaHora);

                    $success = 'Consulta reagendada com sucesso! O status foi alterado para "Pendente" e aguarda confirmação do dentista. Notificações foram enviadas para todos os envolvidos.';
                } else {
                    $error = implode('<br>', $erros_validacao);
                }
            }
        } catch (PDOException $e) {
            $error = 'Erro ao reagendar consulta: ' . $e->getMessage();
        }
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: perfil.php');
    exit();
}

$dentista_info = null;
$agendamentos_hoje = 0;
$proxima_consulta = null;

if (isDentista()) {
    $stmt = $pdo->prepare("SELECT d.*, GROUP_CONCAT(e.nome SEPARATOR ', ') as especialidades 
                          FROM dentistas d 
                          LEFT JOIN dentistaesp de ON d.idDentista = de.idDentista 
                          LEFT JOIN especializacoes e ON de.idEspecializacao = e.idEspecializacao 
                          WHERE d.idDentista = ? 
                          GROUP BY d.idDentista");
    $stmt->execute([$_SESSION['dentista_id']]);
    $dentista_info = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM agendamentos a 
                          JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp 
                          WHERE de.idDentista = ? AND a.data = CURDATE() AND a.status IN ('Pendente', 'Confirmado')");
    $stmt->execute([$_SESSION['dentista_id']]);
    $agendamentos_hoje = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt = $pdo->prepare("SELECT a.*, p.nome as nome_paciente, proc.nome as nome_procedimento 
                          FROM agendamentos a 
                          JOIN pacientes p ON a.idPaciente = p.idPaciente 
                          JOIN procedimentos proc ON a.idProcedimento = proc.idProcedimento 
                          JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp 
                          WHERE de.idDentista = ? AND a.data >= CURDATE() AND a.status IN ('Pendente', 'Confirmado') 
                          ORDER BY a.data, a.hora ASC 
                          LIMIT 1");
    $stmt->execute([$_SESSION['dentista_id']]);
    $proxima_consulta = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (isset($_GET['test'])) {
    $cpf_test = '99988877766';
    $senha_test = 'senha123';

    $senhaHash = password_hash($senha_test, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE cpf = ?");
        $stmt->execute([$cpf_test]);

        $stmt = $pdo->prepare("INSERT INTO usuarios (senha, tipo, cpf) VALUES (?, 'Paciente', ?)");
        $stmt->execute([$senhaHash, $cpf_test]);

        $test_success = "Usuário teste criado: CPF: $cpf_test, Senha: $senha_test";
    } catch (Exception $e) {
        $test_error = "Erro: " . $e->getMessage();
    }
}

include_once 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="assets/img/icon-site.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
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

        .swal2-container {
            z-index: 100000 !important;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .profile-picture {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #ddd;
        }

        .profile-picture-placeholder {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: #ccc;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: bold;
            color: #fff;
        }

        .profile-info h2 {
            margin: 0;
        }

        .profile-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--accent-color), #c0392b);
            padding: 0.75rem 1.5rem;
            font-size: 0.9rem;
        }

        .btn-warning {
            background: linear-gradient(135deg, #ffc107, #e0a800);
            padding: 0.75rem 1.5rem;
            font-size: 0.9rem;
            color: white;
        }

        .btn-danger:hover {
            box-shadow: 0 6px 20px rgba(149, 165, 166, 0.4);
        }

        .btn-warning:hover {
            box-shadow: 0 6px 20px rgba(255, 193, 7, 0.4);
        }

        .no-appointments {
            border: 2px dashed #dee2e6;
            transition: all 0.3s ease;
        }

        .no-appointments:hover {
            border-color: var(--secondary-color);
            background: #e9ecef;
        }

        .form-control {
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 4rem 2rem 0;
            width: 100%;
        }

        .form-container {
            max-width: 900px;
            margin: 2rem auto;
            background: var(--white);
            padding: 3rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            border: 1px solid rgba(0, 0, 0, 0.05);
            position: relative;
            z-index: 1;
        }

        .campo-valido {
            border-color: #2ecc71 !important;
        }

        .campo-invalido {
            border-color: #e74c3c !important;
        }

        .requisitos-senha {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-top: 5px;
            font-size: 12px;
        }

        .requisito-atendido {
            color: #27ae60 !important;
            font-weight: bold !important;
        }

        .requisito-nao-atendido {
            color: #e74c3c !important;
            font-weight: normal !important;
        }

        .stats-container {
            margin: 2rem 0;
        }

        .stat-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-pendente {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .status-confirmado {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .status-cancelado {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .status-finalizado {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
            margin: 0.1rem;
        }

        .btn-info {
            background: #17a2b8;
            color: white;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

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

        .alert-info {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
            padding: 1rem;
            border-radius: 8px;
            border: none;
            text-align: center;
            margin-bottom: 1rem;
        }

        .btn-danger[disabled] {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .patient-actions {
            display: flex;
            gap: 0.25rem;
            flex-wrap: wrap;
            justify-content: center;
        }
    </style>
</head>

<body>

    <?php if (isset($login_success) && $login_success): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Login realizado com sucesso!',
                    text: 'Bem-vindo de volta!',
                    confirmButtonColor: '#28a745',
                    confirmButtonText: 'OK',
                    timer: 2000,
                    timerProgressBar: true,
                    didClose: () => {
                        window.location.href = '<?php echo $redirect_url; ?>';
                    }
                });
            });
        </script>
    <?php endif; ?>

    <div class="container">
        <?php if (!isLoggedIn()): ?>
            <div id="login-form" class="form-container">
                <h2 style="text-align: center;">Login</h2>
                <form method="POST" id="loginForm">
                    <input type="hidden" name="action" value="login">
                    <div class="form-group">
                        <label for="cpf">CPF:</label>
                        <input type="text" id="cpf" name="cpf" class="form-control" required
                            placeholder="Digite seu CPF (apenas números)" maxlength="14"
                            value="<?php echo isset($_POST['cpf']) ? htmlspecialchars($_POST['cpf']) : ''; ?>">
                    </div>
                    <div class="form-group password-wrapper">
                        <label for="senha">Senha:</label>
                        <div class="password-container">
                            <input type="password" id="senha" name="senha" class="form-control" required
                                placeholder="Digite sua senha">
                            <button type="button" class="toggle-password" onclick="togglePassword('senha', this)">
                                👁️
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn">Entrar</button>
                    <p style="text-align: center; margin-top: 1rem;">
                        Não tem conta? <a href="#" onclick="toggleAuthForm()"
                            style="color: var(--secondary-color); text-decoration: underline;">Cadastre-se</a>
                    </p>
                </form>
            </div>

            <div id="cadastro-form" class="form-container" style="display: none;">
                <h2 style="text-align: center;">Cadastrar-se</h2>
                <form method="POST" enctype="multipart/form-data" id="cadastroForm">
                    <input type="hidden" name="action" value="cadastro">
                    <div class="form-group">
                        <label for="nome">Nome Completo:</label>
                        <input type="text" id="nome" name="nome" class="form-control" required
                            value="<?php echo isset($_POST['nome']) ? htmlspecialchars($_POST['nome']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="dataNascimento">Data de Nascimento:</label>
                        <input type="date" id="dataNascimento" name="dataNascimento" class="form-control" required
                            value="<?php echo isset($_POST['dataNascimento']) ? htmlspecialchars($_POST['dataNascimento']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="cpf_cadastro">CPF:</label>
                        <input type="text" id="cpf_cadastro" name="cpf" class="form-control" required maxlength="14"
                            value="<?php echo isset($_POST['cpf']) ? htmlspecialchars($_POST['cpf']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="telefone">Telefone:</label>
                        <input type="text" id="telefone" name="telefone" class="form-control" required
                            value="<?php echo isset($_POST['telefone']) ? htmlspecialchars($_POST['telefone']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="endereco">Endereço:</label>
                        <input type="text" id="endereco" name="endereco" class="form-control" required
                            value="<?php echo isset($_POST['endereco']) ? htmlspecialchars($_POST['endereco']) : ''; ?>">
                    </div>
                    <div class="form-group password-wrapper">
                        <label for="senha_cadastro">Senha:</label>
                        <div class="password-container">
                            <input type="password" id="senha_cadastro" name="senha" class="form-control" required
                                placeholder="Digite uma senha forte" minlength="8">
                            <button type="button" class="toggle-password" onclick="togglePassword('senha_cadastro', this)">
                                👁️
                            </button>
                        </div>
                        <div class="requisitos-senha">
                            <p><strong>A senha deve conter:</strong></p>
                            <ul style="margin: 5px 0; padding-left: 20px;">
                                <li id="req-tamanho" class="requisito-nao-atendido">✓ Pelo menos 8 caracteres</li>
                                <li id="req-maiuscula" class="requisito-nao-atendido">✓ Uma letra maiúscula</li>
                                <li id="req-minuscula" class="requisito-nao-atendido">✓ Uma letra minúscula</li>
                                <li id="req-numero" class="requisito-nao-atendido">✓ Um número</li>
                            </ul>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="fotoPerfil">Foto de Perfil:</label>
                        <input type="file" id="fotoPerfil" name="fotoPerfil" class="form-control" accept=".jpg,.jpeg,.png">
                        <small>Apenas arquivos JPG, JPEG ou PNG (máx. 2MB)</small>
                    </div>
                    <button type="submit" class="btn">Cadastrar</button>
                    <p style="text-align: center; margin-top: 1rem;">
                        Já tem conta? <a href="#" onclick="toggleAuthForm()"
                            style="color: var(--secondary-color); text-decoration: underline;">Faça login</a>
                    </p>
                </form>
            </div>

        <?php else: ?>
            <div class="form-container">
                <div class="profile-header" style="position: relative;">
                    <?php if (!empty($_SESSION['fotoPerfil'])): ?>
                        <img src="assets/uploads/<?php echo htmlspecialchars($_SESSION['fotoPerfil']); ?>" alt="Foto de Perfil"
                            class="profile-picture">
                    <?php else: ?>
                        <div class="profile-picture-placeholder">
                            <img src="assets/img/dentista-default.png"
                                style="width: 82px; height: 82px; border-radius: 50%; object-fit: cover;" alt="Foto de perfil">
                        </div>
                    <?php endif; ?>
                    <div class="profile-info">
                        <h2>Meu Perfil</h2>
                        <p><strong>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome'] ?? 'Usuário'); ?>!</strong></p>
                        <p><strong>Tipo:</strong> <?php echo htmlspecialchars($_SESSION['tipo']); ?></p>

                        <?php if (isDentista() && $dentista_info): ?>
                            <p><strong>CRO:</strong> <?php echo htmlspecialchars($dentista_info['cro'] ?? ''); ?> - <?php echo htmlspecialchars($dentista_info['uf'] ?? ''); ?></p>
                            <p><strong>Especializações:</strong> <?php echo htmlspecialchars($dentista_info['especialidades'] ?? 'Não informado'); ?></p>
                        <?php endif; ?>
                        <div class="profile-actions" style="margin-top: 1rem;">
                            <?php if (isPaciente()): ?>
                                <a href="editar_perfil.php" class="btn btn-secondary" style="margin-right: 0.5rem;">
                                    Editar Perfil
                                </a>
                            <?php else: ?>
                                <button type="button" class="btn btn-secondary" onclick="editarPerfil()"
                                    style="margin-right: 0.5rem;">
                                    Editar Perfil
                                </button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-danger" onclick="excluirConta()">
                                Excluir Conta
                            </button>
                        </div>
                    </div>
                </div>
                <?php if (isDentista()): ?>
                    <div class="stats-container" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin: 2rem 0;">
                        <div class="stat-card" style="background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 1.5rem; border-radius: 10px; text-align: center;">
                            <h3 style="margin: 0; font-size: 2rem;"><?php echo $agendamentos_hoje; ?></h3>
                            <p style="margin: 0.5rem 0 0 0; font-size: 0.9rem;">Consultas Hoje</p>
                        </div>

                        <?php if ($proxima_consulta):
                            $data_consulta = date('d/m/Y', strtotime($proxima_consulta['data']));
                            $hoje = date('d/m/Y');
                            $mostrar_data = $data_consulta !== $hoje;
                        ?>
                            <div class="stat-card" style="background: linear-gradient(135deg, #2ecc71, #27ae60); color: white; padding: 1.5rem; border-radius: 10px; text-align: center;">
                                <h3 style="margin: 0; font-size: 1.2rem;">
                                    <?php echo date('H:i', strtotime($proxima_consulta['hora'])); ?>
                                    <?php if ($mostrar_data): ?>
                                        <br><small><?php echo $data_consulta; ?></small>
                                    <?php endif; ?>
                                </h3>
                                <p style="margin: 0.5rem 0 0 0; font-size: 0.8rem;">
                                    Próxima: <?php echo htmlspecialchars($proxima_consulta['nome_paciente']); ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (isPaciente()): ?>
                    <h3 style="text-align: center">Meus Agendamentos</h3>
                    <?php
                    $stmt = $pdo->prepare("SELECT COUNT(*) as total_pendentes FROM agendamentos 
                                          WHERE idPaciente = ? AND status = 'Pendente'");
                    $stmt->execute([$_SESSION['paciente_id']]);
                    $totalPendentes = $stmt->fetch(PDO::FETCH_ASSOC)['total_pendentes'];
                    ?>

                    <div class="alert alert-info">
                        <strong>Agendamentos Pendentes: <?php echo $totalPendentes; ?>/2</strong>
                        <?php if ($totalPendentes >= 2): ?>
                            <br><small>Você atingiu o limite máximo. Confirme ou cancele algum agendamento para fazer um novo.</small>
                        <?php endif; ?>
                    </div>

                    <?php
                    $agendamentos = getAgendamentosByUserWithCancelInfo($_SESSION['paciente_id'], 'Paciente');
                    if ($agendamentos): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Hora</th>
                                    <th>Procedimento</th>
                                    <th>Dentista</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($agendamentos as $agendamento):
                                    $podeCancelar = $agendamento['pode_cancelar'] && $agendamento['status'] !== 'Cancelado';
                                    $dataHoraAgendamento = new DateTime($agendamento['data'] . ' ' . $agendamento['hora']);
                                    $agora = new DateTime();
                                    $diferenca = $agora->diff($dataHoraAgendamento);
                                ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($agendamento['data'])); ?></td>
                                        <td><?php echo $agendamento['hora']; ?></td>
                                        <td><?php echo htmlspecialchars($agendamento['nome_procedimento']); ?></td>
                                        <td><?php echo htmlspecialchars($agendamento['nome_dentista']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($agendamento['status']); ?>">
                                                <?php echo htmlspecialchars($agendamento['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="patient-actions">
                                                <?php if ($agendamento['status'] === 'Pendente'): ?>
                                                    <button type="button" class="btn btn-sm btn-success"
                                                        onclick="confirmarAgendamentoPaciente(<?php echo $agendamento['idAgendamento']; ?>)"
                                                        style="padding: 0.25rem 0.5rem; font-size: 0.8rem; margin: 0.1rem;">
                                                        ✓ Confirmar
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($agendamento['status'] !== 'Cancelado' && $agendamento['status'] !== 'Finalizado'): ?>
                                                    <button type="button" class="btn btn-sm btn-danger"
                                                        onclick="cancelarAgendamentoPaciente(<?php echo $agendamento['idAgendamento']; ?>, <?php echo $podeCancelar ? 'true' : 'false'; ?>)"
                                                        style="padding: 0.25rem 0.5rem; font-size: 0.8rem; margin: 0.1rem;"
                                                        <?php echo !$podeCancelar ? 'title="Só é possível cancelar com 24h de antecedência"' : ''; ?>>
                                                        ✕ Cancelar
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-warning"
                                                    onclick="abrirModalReagendar(<?php echo $agendamento['idAgendamento']; ?>, '<?php echo $agendamento['data']; ?>', '<?php echo $agendamento['hora']; ?>', '<?php echo htmlspecialchars($agendamento['nome_procedimento']); ?>', '<?php echo htmlspecialchars($agendamento['nome_dentista']); ?>')"
                                                    style="padding: 0.25rem 0.5rem; font-size: 0.8rem; margin: 0.1rem;">
                                                    ↺ Reagendar
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-appointments" style="text-align: center; padding: 2rem; background: #f8f9fa; border-radius: 8px; margin: 1rem 0;">
                            <div style="font-size: 48px; margin-bottom: 1rem;">📅</div>
                            <h4 style="color: #6c757d; margin-bottom: 0.5rem;">Nenhum agendamento encontrado</h4>
                            <p style="color: #6c757d; margin-bottom: 1.5rem;">
                                Você ainda não possui agendamentos marcados.<br>
                                Que tal agendar sua primeira consulta?
                            </p>
                            <a href="agendar.php" class="btn" style="background: var(--secondary-color); color: white;">
                                Agendar Consulta
                            </a>
                        </div>
                    <?php endif; ?>

                <?php elseif (isDentista()): ?>
                    <h3 style="text-align: center">Meus Agendamentos</h3>
                    <div class="search-container">
                        <form method="GET" class="search-form" id="searchFormDentista">
                            <input type="text" name="pesquisa" class="search-input"
                                placeholder="Pesquisar por nome do paciente ou procedimento..."
                                value="<?php echo htmlspecialchars($filtro_pesquisa); ?>"
                                id="searchInputDentista">

                            <?php if (!empty($filtro_status)): ?>
                                <input type="hidden" name="filtro_status" value="<?php echo htmlspecialchars($filtro_status); ?>">
                            <?php endif; ?>
                            <?php if (!empty($filtro_data)): ?>
                                <input type="hidden" name="filtro_data" value="<?php echo htmlspecialchars($filtro_data); ?>">
                            <?php endif; ?>

                            <button type="submit" style="display: none;">Pesquisar</button>
                            <button type="button" class="search-icon" id="searchButtonDentista">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>

                    <form method="GET" id="filtroForm" style="margin: 1rem 0; display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                        <strong>Filtrar por:</strong>

                        <input type="hidden" name="pesquisa" value="<?php echo htmlspecialchars($filtro_pesquisa); ?>">

                        <select id="filtroStatus" name="filtro_status" class="form-control" style="width: auto;">
                            <option value="">Todos os status</option>
                            <option value="Pendente" <?php echo $filtro_status === 'Pendente' ? 'selected' : ''; ?>>Pendente</option>
                            <option value="Confirmado" <?php echo $filtro_status === 'Confirmado' ? 'selected' : ''; ?>>Confirmado</option>
                            <option value="Cancelado" <?php echo $filtro_status === 'Cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                            <option value="Finalizado" <?php echo $filtro_status === 'Finalizado' ? 'selected' : ''; ?>>Finalizado</option>
                        </select>
                        <input type="date" id="filtroData" name="filtro_data" class="form-control" style="width: auto;" value="<?php echo htmlspecialchars($filtro_data); ?>">
                        <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem;">
                            Aplicar Filtros
                        </button>
                        <?php if ($filtro_status || $filtro_data || $filtro_pesquisa): ?>
                            <a href="perfil.php" class="btn btn-secondary" style="padding: 0.5rem 1rem;">
                                Limpar Filtros
                            </a>
                        <?php endif; ?>
                    </form>

                    <?php if (!empty($filtro_status) || !empty($filtro_data) || !empty($filtro_pesquisa)): ?>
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
                        </div>
                    <?php endif; ?>

                    <?php
                    $agendamentos = getAgendamentosDentistaComFiltros($_SESSION['dentista_id'], $filtro_status, $filtro_data, $filtro_pesquisa);
                    if ($agendamentos): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Hora</th>
                                        <th>Paciente</th>
                                        <th>Procedimento</th>
                                        <th>Duração</th>
                                        <th>Status</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($agendamentos as $agendamento):
                                        $stmt = $pdo->prepare("SELECT duracao FROM procedimentos WHERE idProcedimento = ?");
                                        $stmt->execute([$agendamento['idProcedimento']]);
                                        $procedimento = $stmt->fetch(PDO::FETCH_ASSOC);
                                        $duracao = $procedimento ? $procedimento['duracao'] . ' min' : '—';
                                    ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($agendamento['data'])); ?></td>
                                            <td><?php echo date('H:i', strtotime($agendamento['hora'])); ?></td>
                                            <td><?php echo htmlspecialchars($agendamento['nomePaciente'] ?? '—'); ?></td>
                                            <td><?php echo htmlspecialchars($agendamento['nomeProcedimento'] ?? '—'); ?></td>
                                            <td><?php echo $duracao; ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower($agendamento['status']); ?>">
                                                    <?php echo htmlspecialchars($agendamento['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($agendamento['status'] === 'Pendente'): ?>
                                                    <button type="button" class="btn btn-sm btn-success"
                                                        onclick="confirmarAgendamento(<?php echo $agendamento['idAgendamento']; ?>)"
                                                        style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                                        ✓ Confirmar
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-warning"
                                                    onclick="abrirModalReagendar(<?php echo $agendamento['idAgendamento']; ?>, '<?php echo $agendamento['data']; ?>', '<?php echo $agendamento['hora']; ?>', '<?php echo htmlspecialchars($agendamento['nomeProcedimento'] ?? ''); ?>', '<?php echo htmlspecialchars($agendamento['nomePaciente'] ?? ''); ?>')"
                                                    style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                                    Reagendar
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="no-appointments"
                            style="text-align: center; padding: 2rem; background: #f8f9fa; border-radius: 8px; margin: 1rem 0;">
                            <div style="font-size: 48px; margin-bottom: 1rem;">📅</div>
                            <h4 style="color: #6c757d; margin-bottom: 0.5rem;">Nenhum agendamento encontrado</h4>
                            <p style="color: #6c757d; margin-bottom: 1.5rem;">
                                <?php echo ($filtro_status || $filtro_data || $filtro_pesquisa) ?
                                    'Nenhum agendamento corresponde aos filtros aplicados.' :
                                    'Você ainda não possui agendamentos marcados.'; ?>
                            </p>
                            <?php if ($filtro_status || $filtro_data || $filtro_pesquisa): ?>
                                <a href="perfil.php" class="btn" style="background: var(--secondary-color); color: white;">
                                    Limpar Filtros
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <form id="excluirContaForm" method="POST" style="display: none;">
                    <input type="hidden" name="action" value="excluir_conta">
                </form>

                <form id="atualizarStatusForm" method="POST" style="display: none;">
                    <input type="hidden" name="action" value="atualizar_status">
                    <input type="hidden" name="idAgendamento" id="idAgendamento">
                    <input type="hidden" name="novoStatus" id="novoStatus">
                </form>

                <form id="reagendarConsultaForm" method="POST" style="display: none;">
                    <input type="hidden" name="action" value="reagendar_consulta">
                    <input type="hidden" name="idAgendamento" id="reagendar_idAgendamento">
                    <input type="hidden" name="nova_data" id="reagendar_nova_data">
                    <input type="hidden" name="nova_hora" id="reagendar_nova_hora">
                </form>

                <form id="confirmarAgendamentoPacienteForm" method="POST" style="display: none;">
                    <input type="hidden" name="action" value="confirmar_agendamento_paciente">
                    <input type="hidden" name="idAgendamento" id="confirmar_idAgendamento">
                </form>

                <form id="cancelarAgendamentoPacienteForm" method="POST" style="display: none;">
                    <input type="hidden" name="action" value="cancelar_agendamento_paciente">
                    <input type="hidden" name="idAgendamento" id="cancelar_idAgendamento">
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div id="modalReagendar" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #eee;">
                <h3 class="modal-title" style="font-size: 1.25rem; font-weight: 600; color: #333; margin: 0;">Reagendar Consulta</h3>
                <button type="button" class="close-modal" onclick="fecharModalReagendar()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #6c757d; padding: 0; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;">&times;</button>
            </div>

            <div class="info-agendamento" style="background: #f8f9fa; padding: 1rem; border-radius: 4px; margin-bottom: 1.5rem; font-size: 0.9rem;">
                <?php if (isPaciente()): ?>
                    <p><span class="info-label" style="font-weight: 600; color: #495057;">Procedimento:</span> <span id="modal_procedimento"></span></p>
                    <p><span class="info-label" style="font-weight: 600; color: #495057;">Dentista:</span> <span id="modal_dentista"></span></p>
                <?php elseif (isDentista()): ?>
                    <p><span class="info-label" style="font-weight: 600; color: #495057;">Procedimento:</span> <span id="modal_procedimento"></span></p>
                    <p><span class="info-label" style="font-weight: 600; color: #495057;">Paciente:</span> <span id="modal_paciente"></span></p>
                <?php endif; ?>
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

            <div class="modal-footer" style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #eee;">
                <button type="button" class="btn-secondary" onclick="fecharModalReagendar()" style="background: #6c757d; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem;">Cancelar</button>
                <button type="button" class="btn-primary" onclick="validarReagendamento()" style="background: var(--primary-color); color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem;">Verificar Disponibilidade</button>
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

            fetch('perfil.php', {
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
               <strong>Observação:</strong> O status será alterado para "Pendente" e aguardará confirmação.<br>
               <strong>Notificações serão enviadas para o dentista e administradores.</strong>`,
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
                        text: 'Aguarde enquanto processamos o reagendamento e enviamos as notificações.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    document.getElementById('reagendar_idAgendamento').value = agendamentoAtualId;
                    document.getElementById('reagendar_nova_data').value = novaData;
                    document.getElementById('reagendar_nova_hora').value = novaHora;

                    setTimeout(() => {
                        document.getElementById('reagendarConsultaForm').submit();
                    }, 500);
                }
            });
        }

        function formatarDataBR(data) {
            const partes = data.split('-');
            return `${partes[2]}/${partes[1]}/${partes[0]}`;
        }

        function confirmarAgendamentoPaciente(idAgendamento) {
            Swal.fire({
                title: 'Confirmar este agendamento?',
                text: 'Você está confirmando sua presença nesta consulta.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sim, confirmar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Confirmando...',
                        text: 'Aguarde enquanto confirmamos seu agendamento.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    document.getElementById('confirmar_idAgendamento').value = idAgendamento;

                    setTimeout(() => {
                        document.getElementById('confirmarAgendamentoPacienteForm').submit();
                    }, 500);
                }
            });
        }

        function cancelarAgendamentoPaciente(idAgendamento, podeCancelar) {
            if (!podeCancelar) {
                Swal.fire({
                    title: 'Cancelamento não permitido',
                    text: 'Só é possível cancelar agendamentos com pelo menos 24 horas de antecedência.',
                    icon: 'warning',
                    confirmButtonColor: '#ffc107',
                    confirmButtonText: 'Entendi'
                });
                return;
            }

            Swal.fire({
                title: 'Cancelar este agendamento?',
                text: 'Esta ação não pode ser desfeita. Certifique-se de que realmente deseja cancelar.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sim, cancelar',
                cancelButtonText: 'Manter agendamento'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Cancelando...',
                        text: 'Aguarde enquanto cancelamos seu agendamento.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    document.getElementById('cancelar_idAgendamento').value = idAgendamento;

                    setTimeout(() => {
                        document.getElementById('cancelarAgendamentoPacienteForm').submit();
                    }, 500);
                }
            });
        }

        function abrirModalReagendar(idAgendamento, dataAtual, horaAtual, procedimento, nomeOutro) {
            agendamentoAtualId = idAgendamento;

            const dataFormatada = new Date(dataAtual + 'T' + horaAtual).toLocaleDateString('pt-BR');
            const horaFormatada = horaAtual.substring(0, 5);

            document.getElementById('modal_procedimento').textContent = procedimento;
            <?php if (isPaciente()): ?>
                document.getElementById('modal_dentista').textContent = nomeOutro;
            <?php elseif (isDentista()): ?>
                document.getElementById('modal_paciente').textContent = nomeOutro;
            <?php endif; ?>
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

        function confirmarAgendamento(idAgendamento) {
            console.log('Confirmando agendamento:', idAgendamento); 

            Swal.fire({
                title: 'Confirmar este agendamento?',
                text: 'O status será alterado para "Confirmado".',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sim, confirmar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    console.log('Usuário confirmou, enviando formulário...');

                    document.getElementById('idAgendamento').value = idAgendamento;
                    document.getElementById('novoStatus').value = 'Confirmado';

                    Swal.fire({
                        title: 'Confirmando...',
                        text: 'Aguarde enquanto confirmamos o agendamento.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    setTimeout(() => {
                        document.getElementById('atualizarStatusForm').submit();
                    }, 500);
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const searchFormDentista = document.getElementById('searchFormDentista');
            const searchInputDentista = document.getElementById('searchInputDentista');
            const searchButtonDentista = document.getElementById('searchButtonDentista');

            if (searchFormDentista && searchInputDentista && searchButtonDentista) {
                searchButtonDentista.addEventListener('click', function() {
                    searchFormDentista.submit();
                });

                searchInputDentista.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        searchFormDentista.submit();
                    }
                });
            }

            window.addEventListener('click', function(event) {
                const modal = document.getElementById('modalReagendar');
                if (event.target === modal) {
                    fecharModalReagendar();
                }
            });
        });

        function excluirConta() {
            <?php if (isAdmin()): ?>
                Swal.fire({
                    title: 'Excluir Conta Administrativa',
                    html: `Tem certeza que deseja excluir sua conta de administrador?<br><br>
                           <strong>Esta ação não pode ser desfeita!</strong>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sim, excluir minha conta!',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('excluirContaForm').submit();
                    }
                });
            <?php else: ?>
                Swal.fire({
                    title: 'Excluir Conta',
                    text: 'Tem certeza que deseja excluir sua conta? Esta ação não pode ser desfeita!',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sim, excluir!',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('excluirContaForm').submit();
                    }
                });
            <?php endif; ?>
        }

        <?php if ($error): ?>
            Swal.fire({
                icon: 'error',
                title: 'Erro!',
                html: `<?php echo addslashes(str_replace('<br>', '<br>', $error)); ?>`,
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
            });
        <?php endif; ?>

        <?php if (isset($test_success)): ?>
            Swal.fire({
                icon: 'success',
                title: 'Usuário de Teste Criado!',
                html: `<?php echo addslashes($test_success); ?>`,
                confirmButtonColor: '#28a745',
                confirmButtonText: 'OK'
            }).then((result) => {
                window.location.href = 'perfil.php';
            });
        <?php endif; ?>

        <?php if (isset($test_error)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Erro no Teste!',
                text: '<?php echo addslashes($test_error); ?>',
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'OK'
            });
        <?php endif; ?>

        function aplicarMascaraCPF(campo) {
            let value = campo.value.replace(/\D/g, '');
            if (value.length > 11) value = value.substring(0, 11);

            if (value.length > 0) {
                if (value.length <= 3) value = value;
                else if (value.length <= 6) value = value.substring(0, 3) + '.' + value.substring(3);
                else if (value.length <= 9) value = value.substring(0, 3) + '.' + value.substring(3, 6) + '.' + value.substring(6);
                else value = value.substring(0, 3) + '.' + value.substring(3, 6) + '.' + value.substring(6, 9) + '-' + value.substring(9, 11);
            }
            campo.value = value;
        }

        function validarCPFJS(cpf) {
            cpf = cpf.replace(/\D/g, '');
            if (cpf.length !== 11) return false;

            if (/^(\d)\1+$/.test(cpf)) return false;

            return true;
        }

        function validarSenhaForteJS(senha) {
            const temMinimo8 = senha.length >= 8;
            const temMaiuscula = /[A-Z]/.test(senha);
            const temMinuscula = /[a-z]/.test(senha);
            const temNumero = /[0-9]/.test(senha);

            return temMinimo8 && temMaiuscula && temMinuscula && temNumero;
        }

        function mostrarForcaSenha(senha) {
            const requisitos = {
                tamanho: document.getElementById('req-tamanho'),
                maiuscula: document.getElementById('req-maiuscula'),
                minuscula: document.getElementById('req-minuscula'),
                numero: document.getElementById('req-numero')
            };

            const temMinimo8 = senha.length >= 8;
            const temMaiuscula = /[A-Z]/.test(senha);
            const temMinuscula = /[a-z]/.test(senha);
            const temNumero = /[0-9]/.test(senha);

            requisitos.tamanho.className = temMinimo8 ? 'requisito-atendido' : 'requisito-nao-atendido';
            requisitos.maiuscula.className = temMaiuscula ? 'requisito-atendido' : 'requisito-nao-atendido';
            requisitos.minuscula.className = temMinuscula ? 'requisito-atendido' : 'requisito-nao-atendido';
            requisitos.numero.className = temNumero ? 'requisito-atendido' : 'requisito-nao-atendido';
        }

        function validarDataNascimento(data) {
            const dataNasc = new Date(data);
            const hoje = new Date();
            const idade = hoje.getFullYear() - dataNasc.getFullYear();
            const mes = hoje.getMonth() - dataNasc.getMonth();

            if (mes < 0 || (mes === 0 && hoje.getDate() < dataNasc.getDate())) {
                return idade - 1 >= 13;
            }
            return idade >= 13;
        }

        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                button.textContent = '🙈';
            } else {
                input.type = 'password';
                button.textContent = '👁️';
            }
        }

        function toggleAuthForm() {
            const loginForm = document.getElementById('login-form');
            const cadastroForm = document.getElementById('cadastro-form');

            if (loginForm.style.display === 'none') {
                loginForm.style.display = 'block';
                cadastroForm.style.display = 'none';
            } else {
                loginForm.style.display = 'none';
                cadastroForm.style.display = 'block';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const cpfLogin = document.getElementById('cpf');
            const cpfCadastro = document.getElementById('cpf_cadastro');

            if (cpfLogin) {
                cpfLogin.addEventListener('input', function() {
                    aplicarMascaraCPF(this);
                });
            }

            if (cpfCadastro) {
                cpfCadastro.addEventListener('input', function() {
                    aplicarMascaraCPF(this);
                });
            }

            const telefoneInput = document.getElementById('telefone');
            if (telefoneInput) {
                telefoneInput.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\D/g, '');
                    if (value.length > 11) value = value.substring(0, 11);
                    if (value.length > 0) {
                        if (value.length <= 2) value = '(' + value;
                        else if (value.length <= 6) value = '(' + value.substring(0, 2) + ') ' + value.substring(2);
                        else if (value.length <= 10) value = '(' + value.substring(0, 2) + ') ' + value.substring(2, 6) + '-' + value.substring(6);
                        else value = '(' + value.substring(0, 2) + ') ' + value.substring(2, 7) + '-' + value.substring(7);
                    }
                    e.target.value = value;
                });
            }

            const senhaInput = document.getElementById('senha_cadastro');
            if (senhaInput) {
                senhaInput.addEventListener('input', function() {
                    mostrarForcaSenha(this.value);
                });
            }

            const dataNascInput = document.getElementById('dataNascimento');
            if (dataNascInput) {
                dataNascInput.addEventListener('change', function() {
                    if (this.value && !validarDataNascimento(this.value)) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Idade insuficiente',
                            text: 'Você deve ter pelo menos 13 anos para se cadastrar.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        this.value = '';
                        this.focus();
                    }
                });

                const today = new Date();
                const offset = today.getTimezoneOffset();
                today.setMinutes(today.getMinutes() - offset);
                const maxDate = today.toISOString().split('T')[0];
                dataNascInput.setAttribute('max', maxDate);
            }

            const cadastroForm = document.getElementById('cadastroForm');
            if (cadastroForm) {
                cadastroForm.addEventListener('submit', function(e) {
                    const senha = document.getElementById('senha_cadastro').value;
                    const cpf = document.getElementById('cpf_cadastro').value;
                    const dataNascimento = document.getElementById('dataNascimento').value;
                    const cpfNumeros = cpf.replace(/\D/g, '');

                    if (cpfNumeros.length !== 11 || !validarCPFJS(cpf)) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'CPF inválido',
                            text: 'Por favor, digite um CPF válido com 11 dígitos.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    if (!validarSenhaForteJS(senha)) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Senha não atende aos requisitos',
                            text: 'A senha deve ter pelo menos 8 caracteres, incluindo letras maiúsculas, minúsculas e números.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    if (!validarDataNascimento(dataNascimento)) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Idade insuficiente',
                            text: 'Você deve ter pelo menos 13 anos para se cadastrar.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }
                });
            }

            const loginForm = document.getElementById('loginForm');
            if (loginForm) {
                loginForm.addEventListener('submit', function(e) {
                    const cpf = document.getElementById('cpf').value;
                    const cpfNumeros = cpf.replace(/\D/g, '');

                    if (cpfNumeros.length !== 11 || !validarCPFJS(cpf)) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'CPF inválido',
                            text: 'Por favor, digite um CPF válido com 11 dígitos.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }
                });
            }

            <?php if (isset($_POST['action']) && $_POST['action'] === 'cadastro' && $error): ?>
                toggleAuthForm();
            <?php endif; ?>
        });

        function editarPerfil() {
            <?php if (isPaciente()): ?>
                window.location.href = 'editar_perfil.php';
            <?php elseif (isDentista()): ?>
                window.location.href = 'editar_perfil_dentista.php';
            <?php elseif (isAdmin()): ?>
                Swal.fire({
                    title: 'Editar Perfil',
                    text: 'Como administrador, utilize o painel administrativo para gerenciar perfis.',
                    icon: 'info',
                    confirmButtonText: 'Entendi'
                });
            <?php else: ?>
                Swal.fire({
                    title: 'Editar Perfil',
                    text: 'Esta funcionalidade estará disponível em breve!',
                    icon: 'info',
                    confirmButtonText: 'OK'
                });
            <?php endif; ?>
        }
    </script>

</html>