<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';
include_once '../includes/db.php';

redirectIfNotAdmin();

$error = '';
$success = '';
$dentista = [];
$idDentista = 0;

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $idDentista = (int)$_GET['id'];
    $dentista = getDentistaById($idDentista);
}

if (!$dentista || empty($dentista)) {
    header('Location: listar_dentistas.php');
    exit();
}

$idUsuario = $dentista['idUsuario'] ?? null;

$especializacoes = getAllEspecializacoes();

$especializacoesAtuais = [];
if ($idDentista) {
    try {
        $stmt = $pdo->prepare("
            SELECT de.idDentistaEsp, de.idEspecializacao, e.nome 
            FROM dentistaesp de 
            JOIN especializacoes e ON de.idEspecializacao = e.idEspecializacao 
            WHERE de.idDentista = ?
        ");
        $stmt->execute([$idDentista]);
        $especializacoesAtuais = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $error = 'Erro ao carregar especializações: ' . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar') {
    $senha = $_POST['senha'] ?? '';
    $fotoPerfil = $dentista['fotoPerfil'] ?? ''; 
    $especializacoesSelecionadas = $_POST['especializacoes'] ?? [];

    if (isset($_FILES['fotoPerfil']) && $_FILES['fotoPerfil']['error'] === 0) {
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        $maxSize = 2 * 1024 * 1024; 

        if (in_array($_FILES['fotoPerfil']['type'], $allowedTypes) && $_FILES['fotoPerfil']['size'] <= $maxSize) {
            $ext = pathinfo($_FILES['fotoPerfil']['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . ($dentista['cpf'] ?? 'unknown') . '_' . time() . '.' . $ext;
            $uploadPath = '../assets/uploads/' . $filename;

            if (!is_dir('../assets/uploads')) {
                mkdir('../assets/uploads', 0777, true);
            }

            if (move_uploaded_file($_FILES['fotoPerfil']['tmp_name'], $uploadPath)) {
                $fotoPerfil = $filename;
            }
        }
    }

    try {
        if (!isset($pdo)) {
            throw new Exception('Erro de conexão com o banco de dados');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE dentistas SET fotoPerfil = ? WHERE idDentista = ?");
        $stmt->execute([$fotoPerfil, $idDentista]);

        if (!empty(trim($senha)) && $idUsuario) {
            if (function_exists('validarSenhaForte') && !validarSenhaForte($senha)) {
                throw new Exception('A senha deve ter pelo menos 8 caracteres, incluindo letras maiúsculas, minúsculas e números');
            }

            if (!function_exists('validarSenhaForte')) {
                if (strlen($senha) < 8 || !preg_match('/[A-Z]/', $senha) || !preg_match('/[a-z]/', $senha) || !preg_match('/[0-9]/', $senha)) {
                    throw new Exception('A senha deve ter pelo menos 8 caracteres, incluindo letras maiúsculas, minúsculas e números');
                }
            }

            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("UPDATE usuarios SET senha = ? WHERE idUsuario = ?");
            $stmt->execute([$senhaHash, $idUsuario]);
        }

        if (!empty($especializacoesSelecionadas)) {
            $especializacoesAtuaisIds = array_column($especializacoesAtuais, 'idEspecializacao');

            $especializacoesParaAdicionar = array_diff($especializacoesSelecionadas, $especializacoesAtuaisIds);

            $especializacoesParaRemover = array_diff($especializacoesAtuaisIds, $especializacoesSelecionadas);

            if (!empty($especializacoesParaRemover)) {
                foreach ($especializacoesParaRemover as $idEspecializacaoRemover) {
                    $idDentistaEspParaRemover = null;
                    foreach ($especializacoesAtuais as $espAtual) {
                        if ($espAtual['idEspecializacao'] == $idEspecializacaoRemover) {
                            $idDentistaEspParaRemover = $espAtual['idDentistaEsp'];
                            break;
                        }
                    }

                    if ($idDentistaEspParaRemover) {
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE idDentistaEsp = ?");
                        $stmt->execute([$idDentistaEspParaRemover]);
                        $countAgendamentos = $stmt->fetchColumn();

                        if ($countAgendamentos > 0) {
                            throw new Exception("Não é possível remover esta especialização pois existem agendamentos vinculados a ela.");
                        }

                        $stmt = $pdo->prepare("DELETE FROM dentistaesp WHERE idDentistaEsp = ?");
                        $stmt->execute([$idDentistaEspParaRemover]);
                    }
                }
            }

            if (!empty($especializacoesParaAdicionar)) {
                foreach ($especializacoesParaAdicionar as $idEspecializacao) {
                    $stmt = $pdo->prepare("SELECT idDentistaEsp FROM dentistaesp WHERE idDentista = ? AND idEspecializacao = ?");
                    $stmt->execute([$idDentista, $idEspecializacao]);

                    if (!$stmt->fetch()) {
                        $stmt = $pdo->prepare("INSERT INTO dentistaesp (idDentista, idEspecializacao) VALUES (?, ?)");
                        $stmt->execute([$idDentista, $idEspecializacao]);
                    }
                }
            }
        } else {
            throw new Exception('Pelo menos uma especialização deve ser selecionada.');
        }

        $pdo->commit();

        $success = 'Dentista atualizado com sucesso!';
        $dentista = getDentistaById($idDentista);

        $stmt = $pdo->prepare("
            SELECT de.idDentistaEsp, de.idEspecializacao, e.nome 
            FROM dentistaesp de 
            JOIN especializacoes e ON de.idEspecializacao = e.idEspecializacao 
            WHERE de.idDentista = ?
        ");
        $stmt->execute([$idDentista]);
        $especializacoesAtuais = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        if (isset($pdo)) {
            $pdo->rollBack();
        }
        $error = 'Erro ao atualizar: ' . $e->getMessage();
    }
}

if (isset($_POST['action']) && $_POST['action'] === 'excluir') {
    try {
        if (!isset($pdo)) {
            throw new Exception('Erro de conexão com o banco de dados');
        }

        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM agendamentos a 
            JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp 
            WHERE de.idDentista = ?
        ");
        $stmt->execute([$idDentista]);
        $countAgendamentos = $stmt->fetchColumn();

        if ($countAgendamentos > 0) {
            throw new Exception("Não é possível excluir o dentista pois existem agendamentos vinculados a ele. Primeiro cancele ou finalize os agendamentos.");
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("DELETE FROM dentistaesp WHERE idDentista = ?");
        $stmt->execute([$idDentista]);

        $stmt = $pdo->prepare("DELETE FROM dentistas WHERE idDentista = ?");
        $stmt->execute([$idDentista]);

        if ($idUsuario) {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE idUsuario = ?");
            $stmt->execute([$idUsuario]);
        }

        $pdo->commit();

        header('Location: listar_dentistas.php?success=Dentista excluído com sucesso!');
        exit();
    } catch (Exception $e) {
        if (isset($pdo)) {
            $pdo->rollBack();
        }
        $error = 'Erro ao excluir dentista: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Dentista - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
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
        <h1>Editar Dentista</h1>

        <?php if (!$dentista): ?>
            <div class="alert alert-error">
                Dentista não encontrado.
            </div>
        <?php else: ?>
            <div class="form-container">
                <form method="POST" enctype="multipart/form-data" id="formEditarDentista">
                    <input type="hidden" name="action" value="editar">

                    <div class="profile-header">
                        <?php if (!empty($dentista['fotoPerfil'])): ?>
                            <img src="../assets/uploads/<?php echo htmlspecialchars($dentista['fotoPerfil']); ?>" alt="Foto atual" class="profile-picture">
                        <?php else: ?>
                            <div class="profile-picture" style="background: #ddd; display: flex; align-items: center; justify-content: center; color: #666;">
                                Sem Foto
                            </div>
                        <?php endif; ?>
                        <div class="profile-info">
                            <h3>Dr(a). <?php echo htmlspecialchars($dentista['nome'] ?? ''); ?></h3>
                            <p><strong>CPF:</strong> <?php echo htmlspecialchars($dentista['cpf'] ?? ''); ?></p>
                            <p><strong>CRO:</strong> <?php echo htmlspecialchars($dentista['cro'] ?? ''); ?> - <?php echo htmlspecialchars($dentista['uf'] ?? ''); ?></p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="especializacoes">Especializações:</label>
                        <select id="especializacoes" name="especializacoes[]" class="form-control multiple-select" multiple onchange="updateSelectedSpecialties()">
                            <?php foreach ($especializacoes as $esp):
                                $selected = false;
                                foreach ($especializacoesAtuais as $espAtual) {
                                    if ($espAtual['idEspecializacao'] == $esp['idEspecializacao']) {
                                        $selected = true;
                                        break;
                                    }
                                }
                            ?>
                                <option value="<?php echo $esp['idEspecializacao']; ?>" <?php echo $selected ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($esp['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="select-hint">
                            Segure Ctrl (ou Cmd no Mac) para selecionar múltiplas especializações
                        </div>
                        <div id="selected-specialties" class="selected-specialties" style="<?php echo !empty($especializacoesAtuais) ? 'display: block;' : 'display: none;'; ?>">
                            <strong>Especializações selecionadas:</strong>
                            <div id="specialties-list">
                                <?php foreach ($especializacoesAtuais as $espAtual): ?>
                                    <span class="specialty-tag"><?php echo htmlspecialchars($espAtual['nome']); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-group password-wrapper">
                        <label for="senha">Nova Senha (Opcional):</label>
                        <div class="password-container">
                            <input type="password" id="senha" name="senha" class="form-control"
                                placeholder="Deixe em branco para manter a senha atual" minlength="8">
                            <button type="button" class="toggle-password" onclick="togglePassword('senha', this)">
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

                    <div class="form-buttons">
                        <button type="button" id="btnAtualizar" class="btn">Atualizar</button>
                        <a href="listar_dentistas.php" class="btn btn-secondary">Cancelar</a>
                        <button type="button" id="btnExcluir" class="btn btn-danger">Excluir Dentista</button>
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
        function validarSenhaForteJS(senha) {
            const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;
            return regex.test(senha);
        }

        function mostrarForcaSenha(senha) {
            const requisitos = {
                tamanho: document.getElementById('req-tamanho'),
                maiuscula: document.getElementById('req-maiuscula'),
                minuscula: document.getElementById('req-minuscula'),
                numero: document.getElementById('req-numero')
            };

            const temTamanho = senha.length >= 8;
            const temMaiuscula = /[A-Z]/.test(senha);
            const temMinuscula = /[a-z]/.test(senha);
            const temNumero = /[0-9]/.test(senha);

            atualizarRequisito(requisitos.tamanho, temTamanho);
            atualizarRequisito(requisitos.maiuscula, temMaiuscula);
            atualizarRequisito(requisitos.minuscula, temMinuscula);
            atualizarRequisito(requisitos.numero, temNumero);
        }

        function atualizarRequisito(elemento, atendido) {
            if (atendido) {
                elemento.classList.remove('requisito-nao-atendido');
                elemento.classList.add('requisito-atendido');
            } else {
                elemento.classList.remove('requisito-atendido');
                elemento.classList.add('requisito-nao-atendido');
            }
        }

        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                button.textContent = '🔒';
            } else {
                input.type = 'password';
                button.textContent = '👁️';
            }
        }

        function updateSelectedSpecialties() {
            const select = document.getElementById('especializacoes');
            const selectedContainer = document.getElementById('selected-specialties');
            const specialtiesList = document.getElementById('specialties-list');

            const selectedOptions = Array.from(select.selectedOptions);

            if (selectedOptions.length > 0) {
                specialtiesList.innerHTML = '';
                selectedOptions.forEach(option => {
                    const tag = document.createElement('span');
                    tag.className = 'specialty-tag';
                    tag.textContent = option.text;
                    specialtiesList.appendChild(tag);
                });
                selectedContainer.style.display = 'block';
            } else {
                selectedContainer.style.display = 'none';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('formEditarDentista');
            const btnAtualizar = document.getElementById('btnAtualizar');
            const btnExcluir = document.getElementById('btnExcluir');

            if (!form || !btnAtualizar || !btnExcluir) return;

            const senhaInput = document.getElementById('senha');
            if (senhaInput) {
                senhaInput.addEventListener('input', function() {
                    mostrarForcaSenha(this.value);
                });
            }

            btnAtualizar.addEventListener('click', function(e) {
                e.preventDefault();

                const senha = document.getElementById('senha')?.value || '';
                const fotoPerfil = document.getElementById('fotoPerfil')?.files[0];
                const especializacoesSelect = document.getElementById('especializacoes');
                const especializacoes = Array.from(especializacoesSelect.selectedOptions).map(option => option.value);

                if (senha && !validarSenhaForteJS(senha)) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Senha não atende aos requisitos',
                        text: 'A senha deve ter pelo menos 8 caracteres, incluindo letras maiúsculas, minúsculas e números.',
                        confirmButtonColor: '#ffc107',
                        confirmButtonText: 'OK'
                    });
                    return;
                }

                if (especializacoes.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Especialização obrigatória',
                        text: 'Selecione pelo menos uma especialização para o dentista.',
                        confirmButtonColor: '#ffc107',
                        confirmButtonText: 'OK'
                    });
                    return;
                }

                let mensagemAlteracoes = 'Você está prestes a atualizar as seguintes informações:\n\n';
                let temAlteracoes = false;

                if (senha) {
                    mensagemAlteracoes += '• Senha do usuário\n';
                    temAlteracoes = true;
                }

                if (fotoPerfil) {
                    mensagemAlteracoes += '• Foto de perfil\n';
                    temAlteracoes = true;
                }

                mensagemAlteracoes += '• Especializações (' + especializacoes.length + ' selecionadas)\n';
                temAlteracoes = true;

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
                    text: "Você está prestes a excluir o dentista Dr(a). <?php echo htmlspecialchars($dentista['nome'] ?? ''); ?>. Esta ação não pode ser desfeita!",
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

    <style>
        .form-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 2rem;
            justify-content: center;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            padding: 0.75rem 1.5rem;
            font-size: 0.9rem;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-secondary:hover {
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--accent-color), #c0392b);
            padding: 0.75rem 1.5rem;
            font-size: 0.9rem;
        }

        .btn-danger:hover {
            box-shadow: 0 6px 20px rgba(149, 165, 166, 0.4);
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

        .password-wrapper {
            margin-bottom: 1rem;
        }

        .password-container {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-container input {
            padding-right: 45px;
            width: 100%;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            padding: 5px;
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

        .profile-picture {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #ddd;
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

        /* ✅ ESTILOS PARA ESPECIALIZAÇÕES */
        .multiple-select {
            height: 120px;
        }

        .select-hint {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }

        .selected-specialties {
            margin-top: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 4px solid #007bff;
        }

        .specialty-tag {
            display: inline-block;
            background: #007bff;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            margin: 2px;
        }
    </style>

    <?php include_once '../includes/footer.php'; ?>
</body>

</html>