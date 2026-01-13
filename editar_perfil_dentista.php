<?php
include_once 'includes/auth.php';
include_once 'includes/functions.php';

validateSession();

if (!isDentista()) {
    header('Location: perfil.php');
    exit();
}

$dentista_id = $_SESSION['dentista_id'];
$dentista = getDentistaById($dentista_id);

if (!$dentista) {
    header('Location: perfil.php');
    exit();
}

$idUsuario = $dentista['idUsuario'] ?? null;
$especializacoes = getAllEspecializacoes();
$especializacoesAtuais = [];
if ($dentista_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT de.idDentistaEsp, de.idEspecializacao, e.nome 
            FROM dentistaesp de 
            JOIN especializacoes e ON de.idEspecializacao = e.idEspecializacao 
            WHERE de.idDentista = ?
        ");
        $stmt->execute([$dentista_id]);
        $especializacoesAtuais = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $error = 'Erro ao carregar especializações: ' . $e->getMessage();
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'editar') {
    $senha = $_POST['senha'];
    $fotoPerfil = $dentista['fotoPerfil'];
    $especializacoesSelecionadas = $_POST['especializacoes'] ?? [];

    if (isset($_FILES['fotoPerfil']) && $_FILES['fotoPerfil']['error'] === 0) {
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        $maxSize = 2 * 1024 * 1024; 

        if (in_array($_FILES['fotoPerfil']['type'], $allowedTypes) && $_FILES['fotoPerfil']['size'] <= $maxSize) {
            $ext = pathinfo($_FILES['fotoPerfil']['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $dentista['cpf'] . '_' . time() . '.' . $ext;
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

        $stmt = $pdo->prepare("UPDATE dentistas SET fotoPerfil = ? WHERE idDentista = ?");
        $stmt->execute([$fotoPerfil, $dentista_id]);

        if (!empty(trim($senha)) && $idUsuario) {
            if (!validarSenhaForte($senha)) {
                throw new Exception('A senha deve ter pelo menos 8 caracteres, incluindo letras maiúsculas, minúsculas e números');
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
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE idDentistaEsp = ? AND status != 'Cancelado'");
                        $stmt->execute([$idDentistaEspParaRemover]);
                        $countAgendamentos = $stmt->fetchColumn();
                        
                        if ($countAgendamentos > 0) {
                            $especializacoesParaRemover = array_diff($especializacoesParaRemover, [$idEspecializacaoRemover]);
                            
                            $especializacoesSelecionadas[] = $idEspecializacaoRemover;
                        }
                    }
                }
            }
            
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
                        $stmt = $pdo->prepare("DELETE FROM dentistaesp WHERE idDentistaEsp = ?");
                        $stmt->execute([$idDentistaEspParaRemover]);
                    }
                }
            }
            
            if (!empty($especializacoesParaAdicionar)) {
                foreach ($especializacoesParaAdicionar as $idEspecializacao) {
                    $stmt = $pdo->prepare("SELECT idDentistaEsp FROM dentistaesp WHERE idDentista = ? AND idEspecializacao = ?");
                    $stmt->execute([$dentista_id, $idEspecializacao]);
                    
                    if (!$stmt->fetch()) {
                        $stmt = $pdo->prepare("INSERT INTO dentistaesp (idDentista, idEspecializacao) VALUES (?, ?)");
                        $stmt->execute([$dentista_id, $idEspecializacao]);
                    }
                }
            }
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM dentistaesp WHERE idDentista = ?");
            $stmt->execute([$dentista_id]);
            $totalEspecializacoes = $stmt->fetchColumn();
            
            if ($totalEspecializacoes == 0) {
                throw new Exception('Não é possível remover todas as especializações. Pelo menos uma especialização deve permanecer devido a agendamentos ativos.');
            }
            
        } else {
            throw new Exception('Selecione pelo menos uma especialização.');
        }

        $pdo->commit();

        $success = 'Perfil atualizado com sucesso!';
        
        $dentista = getDentistaById($dentista_id);
        
        $stmt = $pdo->prepare("
            SELECT de.idDentistaEsp, de.idEspecializacao, e.nome 
            FROM dentistaesp de 
            JOIN especializacoes e ON de.idEspecializacao = e.idEspecializacao 
            WHERE de.idDentista = ?
        ");
        $stmt->execute([$dentista_id]);
        $especializacoesAtuais = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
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
                    <?php if (!empty($dentista['fotoPerfil'])): ?>
                        <img src="assets/uploads/<?php echo htmlspecialchars($dentista['fotoPerfil']); ?>"
                            alt="Foto de Perfil" class="profile-picture">
                    <?php else: ?>
                        <div class="profile-picture-placeholder">
                            <img src="assets/img/dentista-default.png" style="width: 82px; height: 82px; border-radius: 50%; object-fit: cover;" alt="Foto de perfil">
                        </div>
                    <?php endif; ?>
                    <div class="profile-info">
                        <h3>Dr(a). <?php echo htmlspecialchars($dentista['nome']); ?></h3>
                        <p><strong>CPF:</strong> <?php echo htmlspecialchars($dentista['cpf']); ?></p>
                        <p><strong>CRO:</strong> <?php echo htmlspecialchars($dentista['cro']); ?> - <?php echo htmlspecialchars($dentista['uf']); ?></p>
                    </div>
                </div>

                <div class="form-group">
                    <label for="especializacoes" style="font-weight: bold; color: var(--primary-color);">Especializações *</label>
                    <select id="especializacoes" name="especializacoes[]" class="form-control multiple-select" multiple onchange="updateSelectedSpecialties()" required>
                        <?php foreach ($especializacoes as $esp): 
                            $selected = false;
                            foreach ($especializacoesAtuais as $espAtual) {
                                if ($espAtual['idEspecializacao'] == $esp['idEspecializacao']) {
                                    $selected = true;
                                    break;
                                }
                            }
                            
                            $temAgendamentos = false;
                            if ($selected) {
                                foreach ($especializacoesAtuais as $espAtual) {
                                    if ($espAtual['idEspecializacao'] == $esp['idEspecializacao']) {
                                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE idDentistaEsp = ? AND status != 'Cancelado'");
                                        $stmt->execute([$espAtual['idDentistaEsp']]);
                                        $temAgendamentos = $stmt->fetchColumn() > 0;
                                        break;
                                    }
                                }
                            }
                        ?>
                            <option value="<?php echo $esp['idEspecializacao']; ?>" 
                                <?php echo $selected ? 'selected' : ''; ?>
                                <?php echo $temAgendamentos ? 'style="background-color: #e9ecef; color: #6c757d;"' : ''; ?>
                                <?php echo $temAgendamentos ? 'disabled' : ''; ?>>
                                <?php echo htmlspecialchars($esp['nome']); ?>
                                <?php echo $temAgendamentos ? ' (com agendamentos)' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="select-hint">
                        Segure Ctrl (ou Cmd no Mac) para selecionar múltiplas especializações.<br>
                        <small style="color: #6c757d; font-style: italic;">
                            Especializações com agendamentos ativos não podem ser removidas.
                        </small>
                    </div>
                    <div id="selected-specialties" class="selected-specialties" style="<?php echo !empty($especializacoesAtuais) ? 'display: block;' : 'display: none;'; ?>">
                        <strong>Especializações selecionadas:</strong>
                        <div id="specialties-list">
                            <?php foreach ($especializacoesAtuais as $espAtual): 
                                $stmt = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE idDentistaEsp = ? AND status != 'Cancelado'");
                                $stmt->execute([$espAtual['idDentistaEsp']]);
                                $temAgendamentos = $stmt->fetchColumn() > 0;
                            ?>
                                <span class="specialty-tag <?php echo $temAgendamentos ? 'specialty-locked' : ''; ?>" 
                                      title="<?php echo $temAgendamentos ? 'Não pode ser removida - possui agendamentos ativos' : ''; ?>">
                                    <?php echo htmlspecialchars($espAtual['nome']); ?>
                                    <?php echo $temAgendamentos ? ' 🔒' : ''; ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="form-group password-wrapper">
                    <label for="senha" style="font-weight: bold; color: var(--primary-color);">Nova Senha (Opcional)</label>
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
                    <label for="fotoPerfil" style="font-weight: bold; color: var(--primary-color);">Alterar Foto de Perfil</label>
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

        function updateSelectedSpecialties() {
            const select = document.getElementById('especializacoes');
            const selectedContainer = document.getElementById('selected-specialties');
            const specialtiesList = document.getElementById('specialties-list');
            
            const selectedOptions = Array.from(select.selectedOptions).filter(option => !option.disabled);
            
            if (selectedOptions.length > 0) {
                specialtiesList.innerHTML = '';
                selectedOptions.forEach(option => {
                    const tag = document.createElement('span');
                    tag.className = 'specialty-tag';
                    tag.textContent = option.text.replace(' (com agendamentos)', '');
                    specialtiesList.appendChild(tag);
                });
                selectedContainer.style.display = 'block';
            } else {
                selectedContainer.style.display = 'none';
            }
        }

        function confirmarAtualizacao() {
            const senha = document.getElementById('senha').value;
            const especializacoesSelect = document.getElementById('especializacoes');
            const especializacoes = Array.from(especializacoesSelect.selectedOptions)
                .filter(option => !option.disabled)
                .map(option => option.value);

            if (especializacoes.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Especialização obrigatória',
                    text: 'Selecione pelo menos uma especialização.',
                    confirmButtonColor: '#ffc107',
                    confirmButtonText: 'OK'
                });
                return;
            }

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
                html: `Deseja atualizar suas especializações e dados do perfil?<br><br>
                       <small><strong>Nota:</strong> Especializações com agendamentos ativos não serão removidas.</small>`,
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
            const senhaInput = document.getElementById('senha');
            if (senhaInput) {
                senhaInput.addEventListener('input', function() {
                    mostrarForcaSenha(this.value);
                });
            }
            
            updateSelectedSpecialties();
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

        .multiple-select {
            height: 120px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 10px;
        }

        .multiple-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
        }

        .select-hint {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
            font-style: italic;
        }

        .selected-specialties {
            margin-top: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid var(--primary-color);
        }

        .specialty-tag {
            display: inline-block;
            background: var(--primary-color);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 14px;
            margin: 3px;
            font-weight: 500;
        }

        .specialty-locked {
            background: #6c757d !important;
            cursor: not-allowed;
        }

        .form-group label {
            margin-bottom: 8px;
            display: block;
        }
        
        option:disabled {
            background-color: #e9ecef;
            color: #6c757d;
        }
    </style>

    <?php include_once 'includes/footer.php'; ?>
</body>
</html>