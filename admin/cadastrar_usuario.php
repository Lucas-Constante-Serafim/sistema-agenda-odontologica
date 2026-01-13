<?php
include_once '../includes/auth.php';
include_once '../includes/functions.php';

redirectIfNotAdmin();

$error = '';
$success = '';

if (isset($_POST['action']) && $_POST['action'] === 'cadastrar') {
    $tipo = $_POST['tipo'];
    $nome = $_POST['nome'];
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf']);
    $senha = $_POST['senha'];

    $erros_validacao = [];

    if (empty($tipo) || empty($cpf) || empty($senha)) {
        $erros_validacao[] = 'Por favor, preencha todos os campos obrigatórios.';
    }

    if ($tipo !== 'Adm' && empty($nome)) {
        $erros_validacao[] = 'Por favor, preencha o nome.';
    }

    $cpf_limpo = preg_replace('/[^0-9]/', '', $cpf);
    if (strlen($cpf_limpo) !== 11) {
        $erros_validacao[] = 'CPF deve conter 11 dígitos.';
    } elseif (!validarCPF($cpf_limpo)) {
        $erros_validacao[] = 'CPF inválido.';
    }

    if (!validarSenhaForte($senha)) {
        $erros_validacao[] = 'A senha deve ter pelo menos 8 caracteres, incluindo letras maiúsculas, minúsculas e números.';
    }

    if ($tipo === 'Paciente') {
        $dataNascimento = $_POST['dataNascimentoPaciente'] ?? '';
        if (empty($dataNascimento)) {
            $erros_validacao[] = 'Data de nascimento é obrigatória para pacientes.';
        } else {
            $dataNasc = DateTime::createFromFormat('Y-m-d', $dataNascimento);
            $hoje = new DateTime();
            $idade = $dataNasc->diff($hoje)->y;

            if ($idade < 13) {
                $erros_validacao[] = 'Paciente deve ter pelo menos 13 anos de idade.';
            }

            if ($dataNasc > $hoje) {
                $erros_validacao[] = 'Data de nascimento não pode ser futura.';
            }
        }
    }

    if ($tipo === 'Dentista') {
        $dataNascimento = $_POST['dataNascimentoDentista'] ?? '';
        if (!empty($dataNascimento)) {
            $dataNasc = DateTime::createFromFormat('Y-m-d', $dataNascimento);
            $hoje = new DateTime();

            if ($dataNasc > $hoje) {
                $erros_validacao[] = 'Data de nascimento não pode ser futura.';
            }
        }

        $cro = $_POST['cro'] ?? '';
        if (empty($cro)) {
            $erros_validacao[] = 'CRO é obrigatório para dentistas.';
        } elseif (!preg_match('/^[A-Za-z0-9]{2,5}$/', $cro)) {
            $erros_validacao[] = 'CRO deve conter entre 2 e 5 caracteres alfanuméricos.';
        }

        $uf = $_POST['uf'] ?? '';
        if (empty($uf)) {
            $erros_validacao[] = 'UF é obrigatória para dentistas.';
        }

        $especializacoes = $_POST['especializacoes'] ?? [];
        if (empty($especializacoes)) {
            $erros_validacao[] = 'Pelo menos uma especialização é obrigatória para dentistas.';
        }
    }

    if (empty($erros_validacao)) {
        if ($tipo === 'Paciente' && (!isset($_FILES['fotoPerfilPaciente']) || $_FILES['fotoPerfilPaciente']['error'] !== 0)) {
            $error = 'Foto de perfil é obrigatória para pacientes.';
        } elseif ($tipo === 'Dentista' && (!isset($_FILES['fotoPerfil']) || $_FILES['fotoPerfil']['error'] !== 0)) {
            $error = 'Foto de perfil é obrigatória para dentistas.';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT idUsuario FROM usuarios WHERE cpf = ?");
                $stmt->execute([$cpf]);
                if ($stmt->fetch()) {
                    $error = 'CPF já cadastrado no sistema.';
                } else {
                    $pdo->beginTransaction();

                    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

                    $stmt = $pdo->prepare("INSERT INTO usuarios (senha, tipo, cpf) VALUES (?, ?, ?)");
                    $stmt->execute([$senhaHash, $tipo, $cpf]);

                    if ($tipo === 'Paciente') {
                        $dataNascimento = $_POST['dataNascimentoPaciente'] ?? null;
                        $telefone = preg_replace('/[^0-9]/', '', $_POST['telefone'] ?? '');
                        $endereco = $_POST['endereco'] ?? '';
                        $fotoPerfil = null;

                        if (isset($_FILES['fotoPerfilPaciente']) && $_FILES['fotoPerfilPaciente']['error'] === 0) {
                            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                            $maxSize = 2 * 1024 * 1024; 

                            if (
                                in_array($_FILES['fotoPerfilPaciente']['type'], $allowedTypes) &&
                                $_FILES['fotoPerfilPaciente']['size'] <= $maxSize
                            ) {

                                $ext = pathinfo($_FILES['fotoPerfilPaciente']['name'], PATHINFO_EXTENSION);
                                $filename = 'patient_' . $cpf . '_' . time() . '.' . $ext;
                                $uploadPath = '../assets/uploads/' . $filename;

                                if (!is_dir('../assets/uploads')) {
                                    mkdir('../assets/uploads', 0777, true);
                                }

                                if (move_uploaded_file($_FILES['fotoPerfilPaciente']['tmp_name'], $uploadPath)) {
                                    $fotoPerfil = $filename;
                                }
                            }
                        }

                        $stmt = $pdo->prepare("INSERT INTO pacientes (nome, dataNascimento, cpf, telefone, endereco, fotoPerfil) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$nome, $dataNascimento, $cpf, $telefone, $endereco, $fotoPerfil]);
                    } elseif ($tipo === 'Dentista') {
                        $cro = $_POST['cro'] ?? '';
                        $uf = $_POST['uf'] ?? '';
                        $dataNascimento = $_POST['dataNascimentoDentista'] ?? null;
                        $especializacoes = $_POST['especializacoes'] ?? [];
                        $fotoPerfil = null;

                        if (isset($_FILES['fotoPerfil']) && $_FILES['fotoPerfil']['error'] === 0) {
                            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                            $maxSize = 2 * 1024 * 1024;

                            if (
                                in_array($_FILES['fotoPerfil']['type'], $allowedTypes) &&
                                $_FILES['fotoPerfil']['size'] <= $maxSize
                            ) {

                                $ext = pathinfo($_FILES['fotoPerfil']['name'], PATHINFO_EXTENSION);
                                $filename = 'dentist_' . $cpf . '_' . time() . '.' . $ext;
                                $uploadPath = '../assets/uploads/' . $filename;

                                if (!is_dir('../assets/uploads')) {
                                    mkdir('../assets/uploads', 0777, true);
                                }

                                if (move_uploaded_file($_FILES['fotoPerfil']['tmp_name'], $uploadPath)) {
                                    $fotoPerfil = $filename;
                                }
                            }
                        }

                        $stmt = $pdo->prepare("INSERT INTO dentistas (nome, cpf, dataNascimento, cro, uf, fotoPerfil) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$nome, $cpf, $dataNascimento, $cro, $uf, $fotoPerfil]);
                        $idDentista = $pdo->lastInsertId();

                        if (!empty($especializacoes)) {
                            foreach ($especializacoes as $idEspecializacao) {
                                $stmt = $pdo->prepare("INSERT INTO dentistaesp (idDentista, idEspecializacao) VALUES (?, ?)");
                                $stmt->execute([$idDentista, $idEspecializacao]);
                            }
                        }
                    } elseif ($tipo === 'Adm') {
                        $success = 'Administrador cadastrado com sucesso!';
                    }

                    $pdo->commit();

                    $success = 'Usuário cadastrado com sucesso!';

                    echo '<script>setTimeout(function(){ window.location.href = "painel.php"; }, 2000);</script>';
                }
            } catch (Exception $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Erro ao cadastrar: ' . $e->getMessage();
            }
        }
    } else {
        $error = implode('<br>', $erros_validacao);
    }
}

$especializacoes = getAllEspecializacoes();
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Usuário - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/img/icon-site.png">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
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
        <h1>Cadastrar Usuário</h1>

        <?php if ($error): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erro no Cadastro',
                        html: `<?php echo addslashes(str_replace('<br>', '\n', $error)); ?>`,
                        confirmButtonColor: '#dc3545',
                        confirmButtonText: 'OK'
                    });
                });
            </script>
        <?php endif; ?>

        <?php if ($success): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Sucesso!',
                        text: '<?php echo addslashes($success); ?>',
                        confirmButtonColor: '#28a745',
                        confirmButtonText: 'OK'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = 'painel.php';
                        }
                    });
                });
            </script>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" enctype="multipart/form-data" id="cadastroForm">
                <input type="hidden" name="action" value="cadastrar">

                <div class="form-group">
                    <label for="tipo">Tipo de Usuário:</label>
                    <select id="tipo" name="tipo" class="form-control" required onchange="toggleFields()">
                        <option value="">Selecione o tipo</option>
                        <option value="Paciente" <?php echo isset($_POST['tipo']) && $_POST['tipo'] === 'Paciente' ? 'selected' : ''; ?>>Paciente</option>
                        <option value="Dentista" <?php echo isset($_POST['tipo']) && $_POST['tipo'] === 'Dentista' ? 'selected' : ''; ?>>Dentista</option>
                        <option value="Adm" <?php echo isset($_POST['tipo']) && $_POST['tipo'] === 'Adm' ? 'selected' : ''; ?>>Administrador</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="nome">Nome Completo:</label>
                    <input type="text" id="nome" name="nome" class="form-control"
                        value="<?php echo isset($_POST['nome']) ? htmlspecialchars($_POST['nome']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="cpf">CPF:</label>
                    <input type="text" id="cpf" name="cpf" class="form-control" required
                        value="<?php echo isset($_POST['cpf']) ? htmlspecialchars($_POST['cpf']) : ''; ?>"
                        oninput="formatarCPF(this)" maxlength="14" placeholder="000.000.000-00">
                </div>

                <div class="form-group password-wrapper">
                    <label for="senha">Senha:</label>
                    <div class="password-container">
                        <input type="password" id="senha" name="senha" class="form-control" required
                            minlength="8" placeholder="Digite uma senha forte"
                            oninput="validarSenhaForca(this.value)">
                        <button type="button" class="toggle-password" onclick="togglePasswordVisibility(this)">
                            👁️
                        </button>
                    </div>
                    <div id="forca-senha" style="margin-top: 5px; font-size: 12px;"></div>
                    <div class="requisitos-senha" style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin-top: 5px; font-size: 12px;">
                        <p><strong>A senha deve conter:</strong></p>
                        <ul style="margin: 5px 0; padding-left: 20px;">
                            <li id="req-tamanho">✓ Pelo menos 8 caracteres</li>
                            <li id="req-maiuscula">✓ Uma letra maiúscula</li>
                            <li id="req-minuscula">✓ Uma letra minúscula</li>
                            <li id="req-numero">✓ Um número</li>
                        </ul>
                    </div>
                </div>

                <div id="campos-paciente" style="display: none;">

                    <div class="form-group">
                        <label for="dataNascimentoPaciente">Data de Nascimento:</label>
                        <input type="date" id="dataNascimentoPaciente" name="dataNascimentoPaciente" class="form-control"
                            max="<?php echo date('Y-m-d'); ?>"
                            value="<?php echo isset($_POST['dataNascimentoPaciente']) ? htmlspecialchars($_POST['dataNascimentoPaciente']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="telefone">Telefone:</label>
                        <input type="text" id="telefone" name="telefone" class="form-control"
                            value="<?php echo isset($_POST['telefone']) ? htmlspecialchars($_POST['telefone']) : ''; ?>"
                            oninput="formatarTelefone(this)" placeholder="(00) 00000-0000">
                    </div>
                    <div class="form-group">
                        <label for="endereco">Endereço:</label>
                        <input type="text" id="endereco" name="endereco" class="form-control"
                            value="<?php echo isset($_POST['endereco']) ? htmlspecialchars($_POST['endereco']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="fotoPerfilPaciente">Foto de Perfil:</label>
                        <input type="file" id="fotoPerfilPaciente" name="fotoPerfilPaciente" class="form-control" accept=".jpg,.jpeg,.png">
                        <small>Apenas arquivos JPG, JPEG ou PNG (máx. 2MB)</small>
                    </div>
                </div>

                <div id="campos-dentista" style="display: none;">

                    <div class="form-group">
                        <label for="dataNascimentoDentista">Data de Nascimento:</label>
                        <input type="date" id="dataNascimentoDentista" name="dataNascimentoDentista" class="form-control"
                            max="<?php echo date('Y-m-d'); ?>"
                            value="<?php echo isset($_POST['dataNascimentoDentista']) ? htmlspecialchars($_POST['dataNascimentoDentista']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="cro">CRO:</label>
                        <input type="text" id="cro" name="cro" class="form-control" maxlength="5"
                            value="<?php echo isset($_POST['cro']) ? htmlspecialchars($_POST['cro']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="uf">UF:</label>
                        <select id="uf" name="uf" class="form-control">
                            <option value="">Selecione o estado</option>
                            <?php
                            $estados = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];
                            foreach ($estados as $estado): ?>
                                <option value="<?php echo $estado; ?>"
                                    <?php echo isset($_POST['uf']) && $_POST['uf'] === $estado ? 'selected' : ''; ?>>
                                    <?php echo $estado; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="especializacoes">Especializações:</label>
                        <select id="especializacoes" name="especializacoes[]" class="form-control multiple-select" multiple onchange="updateSelectedSpecialties()">
                            <?php foreach ($especializacoes as $esp): ?>
                                <option value="<?php echo $esp['idEspecializacao']; ?>"
                                    <?php
                                    if (isset($_POST['especializacoes']) && is_array($_POST['especializacoes'])) {
                                        echo in_array($esp['idEspecializacao'], $_POST['especializacoes']) ? 'selected' : '';
                                    }
                                    ?>>
                                    <?php echo htmlspecialchars($esp['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="select-hint">
                            Segure Ctrl (ou Cmd no Mac) para selecionar múltiplas especializações
                        </div>
                        <div id="selected-specialties" class="selected-specialties" style="display: none;">
                            <strong>Especializações selecionadas:</strong>
                            <div id="specialties-list"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="fotoPerfil">Foto de Perfil:</label>
                        <input type="file" id="fotoPerfil" name="fotoPerfil" class="form-control" accept=".jpg,.jpeg,.png">
                        <small>Apenas arquivos JPG, JPEG ou PNG (máx. 2MB)</small>
                    </div>
                </div>

                <div id="campos-adm" style="display: none;">
                    <div class="alert alert-info">
                        <strong>Informação:</strong> O administrador terá acesso completo ao sistema.
                    </div>
                </div>

                <center>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-secondary" id="btnCadastrar">Cadastrar Usuário</button>
                        <a href="painel.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </center>
            </form>
        </div>
    </div>

    <script>
        function toggleFields() {
            const tipo = document.getElementById('tipo').value;
            const nomeField = document.getElementById('nome');
            const nomeLabel = document.querySelector('label[for="nome"]');

            document.getElementById('campos-paciente').style.display = 'none';
            document.getElementById('campos-dentista').style.display = 'none';
            document.getElementById('campos-adm').style.display = 'none';

            document.querySelectorAll('#campos-paciente input, #campos-paciente select, #campos-paciente input[type="file"]').forEach(campo => campo.removeAttribute('required'));
            document.querySelectorAll('#campos-dentista input, #campos-dentista select, #campos-dentista input[type="file"]').forEach(campo => campo.removeAttribute('required'));

            if (tipo === 'Adm') {
                nomeField.removeAttribute('required');
                nomeField.style.display = 'none';
                if (nomeLabel) nomeLabel.style.display = 'none';
                document.getElementById('campos-adm').style.display = 'block';
            } else {
                nomeField.setAttribute('required', 'required');
                nomeField.style.display = 'block';
                if (nomeLabel) nomeLabel.style.display = 'block';

                if (tipo === 'Paciente') {
                    document.getElementById('campos-paciente').style.display = 'block';
                    const fotoPaciente = document.getElementById('fotoPerfilPaciente');
                    if (fotoPaciente) fotoPaciente.setAttribute('required', 'required');

                } else if (tipo === 'Dentista') {
                    document.getElementById('campos-dentista').style.display = 'block';
                    const cro = document.getElementById('cro');
                    const uf = document.getElementById('uf');
                    const especializacoes = document.getElementById('especializacoes');
                    const fotoDentista = document.getElementById('fotoPerfil');

                    if (cro) cro.setAttribute('required', 'required');
                    if (uf) uf.setAttribute('required', 'required');
                    if (especializacoes) especializacoes.setAttribute('required', 'required');
                    if (fotoDentista) fotoDentista.setAttribute('required', 'required');

                    updateSelectedSpecialties();
                }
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

        function togglePasswordVisibility(button) {
            const passwordInput = document.getElementById('senha');
            if (!passwordInput) return;

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                button.innerHTML = '🔒';
                button.setAttribute('aria-label', 'Ocultar senha');
            } else {
                passwordInput.type = 'password';
                button.innerHTML = '👁️';
                button.setAttribute('aria-label', 'Mostrar senha');
            }
        }

        function formatarCPF(campo) {
            let cpf = campo.value.replace(/\D/g, '');

            if (cpf.length > 11) {
                cpf = cpf.substring(0, 11);
            }

            if (cpf.length > 3 && cpf.length <= 6) {
                cpf = cpf.replace(/(\d{3})(\d)/, '$1.$2');
            } else if (cpf.length > 6 && cpf.length <= 9) {
                cpf = cpf.replace(/(\d{3})(\d{3})(\d)/, '$1.$2.$3');
            } else if (cpf.length > 9) {
                cpf = cpf.replace(/(\d{3})(\d{3})(\d{3})(\d)/, '$1.$2.$3-$4');
            }

            campo.value = cpf;
        }

        function formatarTelefone(campo) {
            let telefone = campo.value.replace(/\D/g, '');

            if (telefone.length > 11) {
                telefone = telefone.substring(0, 11);
            }

            if (telefone.length === 11) {
                telefone = telefone.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
            } else if (telefone.length === 10) {
                telefone = telefone.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
            } else if (telefone.length > 6) {
                telefone = telefone.replace(/(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3');
            } else if (telefone.length > 2) {
                telefone = telefone.replace(/(\d{2})(\d{0,5})/, '($1) $2');
            }

            campo.value = telefone;
        }

        document.addEventListener('DOMContentLoaded', function() {
            toggleFields();

            const errorAlert = document.getElementById('error-alert');
            const successAlert = document.getElementById('success-alert');

            const dataNascPaciente = document.getElementById('dataNascimentoPaciente');
            if (dataNascPaciente) {
                dataNascPaciente.addEventListener('change', function() {
                    if (this.value && !validarDataNascimento(this.value, 'Paciente')) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Idade insuficiente',
                            text: 'Paciente deve ter pelo menos 13 anos.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        this.value = '';
                        this.focus();
                    }
                });
            }

            const dataNascDentista = document.getElementById('dataNascimentoDentista');
            if (dataNascDentista) {
                dataNascDentista.addEventListener('change', function() {
                    if (this.value) {
                        const dataNasc = new Date(this.value);
                        const hoje = new Date();
                        if (dataNasc > hoje) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Data futura',
                                text: 'Data de nascimento não pode ser futura.',
                                confirmButtonColor: '#ffc107',
                                confirmButtonText: 'OK'
                            });
                            this.value = ''; 
                            this.focus();
                        }
                    }
                });
            }

            if (errorAlert) {
                Swal.fire({
                    icon: 'error',
                    title: 'Erro!',
                    text: '<?php echo addslashes($error); ?>',
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'OK'
                });
            }

            if (successAlert) {
                Swal.fire({
                    icon: 'success',
                    title: 'Sucesso!',
                    text: '<?php echo addslashes($success); ?>',
                    confirmButtonColor: '#28a745',
                    confirmButtonText: 'OK'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'painel.php';
                    }
                });
            }

            document.getElementById('cadastroForm').addEventListener('submit', function(e) {
                const tipo = document.getElementById('tipo').value;
                const senha = document.getElementById('senha').value;
                const cpf = document.getElementById('cpf').value;
                const cpfNumeros = cpf.replace(/\D/g, '');

                if (!tipo) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Campo obrigatório',
                        text: 'Por favor, selecione o tipo de usuário.',
                        confirmButtonColor: '#ffc107',
                        confirmButtonText: 'OK'
                    });
                    return;
                }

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
                        text: 'A senha deve ter pelo menos 8 caracteres, incluindo letras maiúsculas, minúsculas, números e caracteres especiais.',
                        confirmButtonColor: '#ffc107',
                        confirmButtonText: 'OK'
                    });
                    return;
                }

                if (tipo !== 'Adm') {
                    const nome = document.getElementById('nome').value;
                    if (!nome || nome.trim() === '') {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Campo obrigatório',
                            text: 'Por favor, preencha o nome completo.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }
                }

                if (tipo === 'Paciente') {
                    const dataNascimento = document.getElementById('dataNascimentoPaciente').value;
                    if (!dataNascimento) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Campo obrigatório',
                            text: 'Data de nascimento é obrigatória para pacientes.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    if (!validarDataNascimento(dataNascimento, 'Paciente')) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Idade inválida',
                            text: 'Paciente deve ter pelo menos 13 anos de idade.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    const fotoPaciente = document.getElementById('fotoPerfilPaciente');
                    if (!fotoPaciente.files || fotoPaciente.files.length === 0) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Foto obrigatória',
                            text: 'Por favor, selecione uma foto de perfil para o paciente.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }
                }

                if (tipo === 'Dentista') {
                    const cro = document.getElementById('cro').value;
                    const uf = document.getElementById('uf').value;
                    const especializacoesSelect = document.getElementById('especializacoes');
                    const especializacoes = Array.from(especializacoesSelect.selectedOptions).map(option => option.value);
                    const fotoDentista = document.getElementById('fotoPerfil');

                    if (!cro || !uf || especializacoes.length === 0) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Campos obrigatórios',
                            text: 'Por favor, preencha todos os campos obrigatórios do dentista.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    if (cro.length > 5) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'CRO inválido',
                            text: 'CRO deve ter no máximo 5 caracteres.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }

                    const dataNascimento = document.getElementById('dataNascimentoDentista').value;
                    if (dataNascimento) {
                        const dataNasc = new Date(dataNascimento);
                        const hoje = new Date();
                        if (dataNasc > hoje) {
                            e.preventDefault();
                            Swal.fire({
                                icon: 'warning',
                                title: 'Data inválida',
                                text: 'Data de nascimento não pode ser futura.',
                                confirmButtonColor: '#ffc107',
                                confirmButtonText: 'OK'
                            });
                            return;
                        }
                    }

                    if (!fotoDentista.files || fotoDentista.files.length === 0) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Foto obrigatória',
                            text: 'Por favor, selecione uma foto de perfil para o dentista.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return;
                    }
                }
            });

            const style = document.createElement('style');
            style.textContent = `
        .swal2-confirm {
            background-color: #28a745 !important;
            border: none !important;
            padding: 10px 20px !important;
            border-radius: 5px !important;
            color: white !important;
            font-weight: 600 !important;
        }
        
        .swal2-confirm.swal2-error {
            background-color: #dc3545 !important;
        }
        
        .swal2-confirm.swal2-warning {
            background-color: #ffc107 !important;
            color: #212529 !important;
        }
        
        .swal2-popup {
            font-family: inherit;
        }
        
        /* Esconde os alerts nativos quando usar SweetAlert2 */
        .alert {
            display: none;
        }

        .requisito-atendido {
            color: #27ae60 !important;
            font-weight: bold !important;
        }

        .requisito-nao-atendido {
            color: #e74c3c !important;
            font-weight: normal !important;
        }

        .campo-valido {
            border-color: #28a745 !important;
        }

        .campo-invalido {
            border-color: #dc3545 !important;
        }
        
        .multiple-select {
            height: 120px !important;
        }
    `;
            document.head.appendChild(style);
        });

        function validarSenhaForca(senha) {
            const forcaElement = document.getElementById('forca-senha');
            const requisitos = {
                tamanho: document.getElementById('req-tamanho'),
                maiuscula: document.getElementById('req-maiuscula'),
                minuscula: document.getElementById('req-minuscula'),
                numero: document.getElementById('req-numero')
            };

            let pontos = 0;
            let mensagem = '';
            let cor = '';

            const temTamanho = senha.length >= 8;
            const temMaiuscula = /[A-Z]/.test(senha);
            const temMinuscula = /[a-z]/.test(senha);
            const temNumero = /[0-9]/.test(senha);

            atualizarRequisito(requisitos.tamanho, temTamanho);
            atualizarRequisito(requisitos.maiuscula, temMaiuscula);
            atualizarRequisito(requisitos.minuscula, temMinuscula);
            atualizarRequisito(requisitos.numero, temNumero);

            if (temTamanho) pontos++;
            if (temMaiuscula) pontos++;
            if (temMinuscula) pontos++;
            if (temNumero) pontos++;

            switch (pontos) {
                case 0:
                case 1:
                    mensagem = 'Senha muito fraca';
                    cor = '#e74c3c';
                    break;
                case 2:
                    mensagem = 'Senha fraca';
                    cor = '#e67e22';
                    break;
                case 3:
                    mensagem = 'Senha média';
                    cor = '#f1c40f';
                    break;
                case 4:
                    mensagem = 'Senha forte';
                    cor = '#2ecc71';
                    break;
            }

            if (forcaElement) {
                forcaElement.textContent = mensagem;
                forcaElement.style.color = cor;
                forcaElement.style.fontWeight = 'bold';
            }
        }

        function atualizarRequisito(elemento, atendido) {
            if (atendido) {
                elemento.style.color = '#27ae60';
                elemento.style.fontWeight = 'bold';
            } else {
                elemento.style.color = '#e74c3c';
                elemento.style.fontWeight = 'normal';
            }
        }

        function validarCPFJS(cpf) {
            cpf = cpf.replace(/\D/g, '');

            if (cpf.length !== 11) return false;

            if (/^(\d)\1+$/.test(cpf)) return false;

            let soma = 0;
            for (let i = 0; i < 9; i++) {
                soma += parseInt(cpf.charAt(i)) * (10 - i);
            }

            let resto = soma % 11;
            let digito1 = resto < 2 ? 0 : 11 - resto;

            if (digito1 !== parseInt(cpf.charAt(9))) return false;

            soma = 0;
            for (let i = 0; i < 10; i++) {
                soma += parseInt(cpf.charAt(i)) * (11 - i);
            }

            resto = soma % 11;
            let digito2 = resto < 2 ? 0 : 11 - resto;

            return digito2 === parseInt(cpf.charAt(10));
        }

        function validarFormulario() {
            const tipo = document.getElementById('tipo').value;
            const senha = document.getElementById('senha').value;
            const cpf = document.getElementById('cpf').value;
            const cpfNumeros = cpf.replace(/\D/g, '');

            if (cpfNumeros.length !== 11 || !validarCPFJS(cpf)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'CPF inválido',
                    text: 'Por favor, digite um CPF válido.',
                    confirmButtonColor: '#ffc107',
                    confirmButtonText: 'OK'
                });
                return false;
            }

            if (!validarSenhaForteJS(senha)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Senha fraca',
                    text: 'A senha deve ter pelo menos 8 caracteres, incluindo letras maiúsculas, minúsculas, números e caracteres especiais.',
                    confirmButtonColor: '#ffc107',
                    confirmButtonText: 'OK'
                });
                return false;
            }

            return true;
        }

        function validarSenhaForteJS(senha) {
            const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;
            return regex.test(senha);
        }

        function validarDataNascimento(dataNascimento, tipo) {
            if (!dataNascimento) return true; 

            const dataNasc = new Date(dataNascimento);
            const hoje = new Date();
            const idade = hoje.getFullYear() - dataNasc.getFullYear();

            const mesAtual = hoje.getMonth();
            const diaAtual = hoje.getDate();
            const mesNasc = dataNasc.getMonth();
            const diaNasc = dataNasc.getDate();

            const idadeCorreta = (mesAtual < mesNasc) ||
                (mesAtual === mesNasc && diaAtual < diaNasc) ?
                idade - 1 : idade;

            if (tipo === 'Paciente' && idadeCorreta < 13) {
                return false;
            }

            return true;
        }
    </script>

    <?php include_once '../includes/footer.php'; ?>
</body>

</html>