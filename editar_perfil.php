<?php
include_once 'includes/auth.php';
include_once 'includes/functions.php';

validateSession();

if (!isPaciente()) {
    header('Location: perfil.php');
    exit();
}

$paciente_id = $_SESSION['paciente_id'];
$paciente = getPacienteById($paciente_id);

if (!$paciente) {
    header('Location: perfil.php');
    exit();
}

$idUsuario = $paciente['idUsuario'] ?? null;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar') {
    $telefone = $_POST['telefone'];
    $endereco = $_POST['endereco'];
    $senha = $_POST['senha'];
    $fotoPerfil = $paciente['fotoPerfil'];

    if (isset($_FILES['fotoPerfil']) && $_FILES['fotoPerfil']['error'] === 0) {
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        $maxSize = 2 * 1024 * 1024;

        if (in_array($_FILES['fotoPerfil']['type'], $allowedTypes) && $_FILES['fotoPerfil']['size'] <= $maxSize) {
            $ext = pathinfo($_FILES['fotoPerfil']['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $paciente['cpf'] . '_' . time() . '.' . $ext;
            $uploadPath = 'assets/uploads/' . $filename;

            if (!is_dir('assets/uploads')) {
                mkdir('assets/uploads', 0777, true);
            }

            if (move_uploaded_file($_FILES['fotoPerfil']['tmp_name'], $uploadPath)) {
                $fotoPerfil = $filename;

                $_SESSION['fotoPerfil'] = $filename;
            }
        }
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE pacientes SET telefone = ?, endereco = ?, fotoPerfil = ? WHERE idPaciente = ?");
        $stmt->execute([$telefone, $endereco, $fotoPerfil, $paciente_id]);

        if (!empty(trim($senha)) && $idUsuario) {
            if (!validarSenhaForte($senha)) {
                throw new Exception('A senha deve ter pelo menos 8 caracteres, incluindo letras maiúsculas, minúsculas e números');
            }

            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("UPDATE usuarios SET senha = ? WHERE idUsuario = ?");
            $stmt->execute([$senhaHash, $idUsuario]);
        }

        $pdo->commit();

        $success = 'Perfil atualizado com sucesso!';
        $paciente = getPacienteById($paciente_id); 
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Erro ao atualizar: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Meu Perfil - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="assets/img/icon-site.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>
    <?php include_once 'includes/header.php'; ?>

    <div class="container">
        <h1 style="text-align: center; margin-bottom: 2rem;">Editar Meu Perfil</h1>

        <?php if ($error): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erro!',
                        text: '<?php echo addslashes($error); ?>',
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
                    }).then(() => {
                        window.location.href = 'perfil.php';
                    });
                });
            </script>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" enctype="multipart/form-data" id="editForm">
                <input type="hidden" name="action" value="editar">

                <div class="profile-header" style="margin-bottom: 2rem;">
                    <?php if (!empty($paciente['fotoPerfil'])): ?>
                        <img src="assets/uploads/<?php echo htmlspecialchars($paciente['fotoPerfil']); ?>"
                            alt="Foto de Perfil" class="profile-picture">
                    <?php else: ?>
                        <div class="profile-picture-placeholder">
                            <img src="assets/img/paciente-default.png" style="width: 82px; height: 82px; border-radius: 50%; object-fit: cover;" alt="Foto de perfil">
                        </div>
                    <?php endif; ?>
                    <div class="profile-info">
                        <h3><?php echo htmlspecialchars($paciente['nome']); ?></h3>
                        <p><strong>CPF:</strong> <?php echo htmlspecialchars($paciente['cpf']); ?></p>
                    </div>
                </div>

                <div class="form-group">
                    <label for="telefone">Telefone:</label>
                    <input type="text" id="telefone" name="telefone" class="form-control"
                        value="<?php echo htmlspecialchars($paciente['telefone']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="endereco">Endereço:</label>
                    <input type="text" id="endereco" name="endereco" class="form-control"
                        value="<?php echo htmlspecialchars($paciente['endereco']); ?>" required>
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
                    <label for="fotoPerfil">Alterar Foto de Perfil:</label>
                    <input type="file" id="fotoPerfil" name="fotoPerfil" class="form-control" accept=".jpg,.jpeg,.png">
                    <small>Apenas arquivos JPG, JPEG ou PNG (máx. 2MB)</small>
                </div>

                <div class="form-buttons">
                    <button type="button" class="btn" onclick="confirmarAtualizacao()">Atualizar Perfil</button>
                    <a href="perfil.php" class="btn btn-danger">Cancelar</a>
                </div>
            </form>
        </div>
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

        function confirmarAtualizacao() {
            const senha = document.getElementById('senha').value;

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

            Swal.fire({
                title: 'Confirmar Atualização',
                text: 'Deseja atualizar seus dados?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sim, atualizar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('editForm').submit();
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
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

            const senhaInput = document.getElementById('senha');
            if (senhaInput) {
                senhaInput.addEventListener('input', function() {
                    mostrarForcaSenha(this.value);
                });
            }
        });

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

        function confirmarAtualizacao() {
            const senha = document.getElementById('senha').value;

            if (senha && senha.length < 6) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Senha muito curta',
                    text: 'A senha deve ter pelo menos 6 caracteres.',
                    confirmButtonColor: '#ffc107',
                    confirmButtonText: 'OK'
                });
                return;
            }

            Swal.fire({
                title: 'Confirmar Atualização',
                text: 'Deseja atualizar seus dados?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sim, atualizar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('editForm').submit();
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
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
        });
    </script>

    <style>
        .form-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 2rem;
            justify-content: center;
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--accent-color), #c0392b);
            padding: 0.75rem 1.5rem;
            font-size: 0.9rem;
        }

        .btn-danger:hover {
            box-shadow: 0 6px 20px rgba(149, 165, 166, 0.4);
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
    </style>

    <?php include_once 'includes/footer.php'; ?>
</body>
</html>