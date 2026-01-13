<?php
include_once 'includes/header.php';
include_once 'includes/functions.php';
include_once 'includes/auth.php';

redirectIfNotLoggedIn();

$error = '';
$success = '';

$procedimentos = getAllProcedimentos();
$dentistas = getAllDentistas();
$pacientes = [];
if (isAdmin()) {
    $stmt = $pdo->query("SELECT * FROM pacientes ORDER BY nome");
    $pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if (isset($_POST['action']) && $_POST['action'] === 'agendar') {

    if (isAdmin()) {
        if (empty($_POST['paciente'])) {
            $error = 'Por favor, selecione um paciente.';
            goto skip_agendamento;
        }
        $idPaciente = $_POST['paciente'];
    } else {
        $idPaciente = $_SESSION['paciente_id'];
    }

    if (isPaciente()) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as total_pendentes 
                                  FROM agendamentos 
                                  WHERE idPaciente = ? AND status = 'Pendente'");
            $stmt->execute([$_SESSION['paciente_id']]);
            $totalPendentes = $stmt->fetch(PDO::FETCH_ASSOC)['total_pendentes'];

            if ($totalPendentes >= 2) {
                $error = 'Você já possui 2 agendamentos pendentes. É necessário confirmar ou cancelar algum agendamento antes de fazer um novo.';
                goto skip_agendamento;
            }
        } catch (PDOException $e) {
            $error = 'Erro ao verificar agendamentos: ' . $e->getMessage();
            goto skip_agendamento;
        }
    }

    $idProcedimento = $_POST['procedimento'];
    $idDentistaEsp = $_POST['dentista'];
    $data = $_POST['data'];
    $hora = $_POST['hora'];
    $observacoes = $_POST['observacoes'];

    if (empty($idProcedimento) || empty($idDentistaEsp) || empty($data) || empty($hora)) {
        $error = 'Por favor, preencha todos os campos obrigatórios.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT de.idDentistaEsp, d.nome AS dentista_nome, e.idEspecializacao, e.nome AS especialidade_nome
                                  FROM dentistaesp de
                                  JOIN dentistas d ON de.idDentista = d.idDentista
                                  JOIN especializacoes e ON de.idEspecializacao = e.idEspecializacao
                                  WHERE de.idDentistaEsp = ?");
            $stmt->execute([$idDentistaEsp]);
            $dentistaInfo = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$dentistaInfo) {
                $error = 'Dentista selecionado não encontrado.';
            } else {
                $stmt = $pdo->prepare("SELECT p.*, e.idEspecializacao, e.nome AS especialidade_necessaria
                                      FROM procedimentos p
                                      JOIN especializacoes e ON p.idEspecializacao = e.idEspecializacao
                                      WHERE p.idProcedimento = ?");
                $stmt->execute([$idProcedimento]);
                $procedimentoInfo = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$procedimentoInfo) {
                    $error = 'Procedimento não encontrado.';
                } else {
                    $especializacaoDentista = $dentistaInfo['idEspecializacao'];
                    $especializacaoProcedimento = $procedimentoInfo['idEspecializacao'];

                    if ($especializacaoDentista != $especializacaoProcedimento) {
                        $dentistaNome = $dentistaInfo['dentista_nome'];
                        $especialidadeDentista = $dentistaInfo['especialidade_nome'];
                        $procedimentoNome = $procedimentoInfo['nome'];
                        $especialidadeNecessaria = $procedimentoInfo['especialidade_necessaria'];

                        $error = "Incompatibilidade de especialização!<br><br>
                                 <strong>Procedimento:</strong> {$procedimentoNome}<br>
                                 <strong>Especialização necessária:</strong> {$especialidadeNecessaria}<br><br>
                                 <strong>Dentista selecionado:</strong> Dr(a). {$dentistaNome}<br>
                                 <strong>Especialização do dentista:</strong> {$especialidadeDentista}<br><br>
                                 Por favor, selecione um dentista com a especialização adequada para este procedimento.";
                    } else {
                        $diaSemana = date('w', strtotime($data));
                        if ($diaSemana == 0 || $diaSemana == 6) {
                            $error = 'Não é possível agendar consultas aos finais de semana.';
                        }
                        elseif (strtotime($hora) < strtotime('08:00') || strtotime($hora) > strtotime('18:00')) {
                            $error = 'Horário fora do expediente comercial (08:00 às 18:00).';
                        } else {
                            $duracao_minutos = $procedimentoInfo['duracao'];
                            $nome_procedimento = $procedimentoInfo['nome'];
                            $hora_inicio = $hora;
                            $hora_fim = date('H:i:s', strtotime("+{$duracao_minutos} minutes", strtotime($hora)));

                            $stmt = $pdo->prepare("SELECT a.*, p.nome as procedimento_nome, p.duracao as procedimento_duracao
                                                  FROM agendamentos a
                                                  JOIN procedimentos p ON a.idProcedimento = p.idProcedimento
                                                  WHERE a.idDentistaEsp = ?
                                                  AND a.data = ?
                                                  AND a.status != 'Cancelado'
                                                  AND (
                                                      (a.hora BETWEEN ? AND ?)
                                                      OR (? BETWEEN a.hora AND DATE_ADD(a.hora, INTERVAL p.duracao MINUTE))
                                                  )");
                            $stmt->execute([
                                $idDentistaEsp,
                                $data,
                                $hora_inicio,
                                $hora_fim,
                                $hora_inicio
                            ]);
                            $conflitoDentista = $stmt->fetch();

                            if ($conflitoDentista) {
                                $horario_conflito = date('H:i', strtotime($conflitoDentista['hora']));
                                $procedimento_conflito = $conflitoDentista['procedimento_nome'];
                                $duracao_conflito = $conflitoDentista['procedimento_duracao'];

                                $error = "O dentista selecionado já possui um agendamento para $horario_conflito (Procedimento: $procedimento_conflito - $duracao_conflito min). Por favor, escolha outro horário.";
                            } else {
                                $stmt = $pdo->prepare("SELECT a.*, p.nome as procedimento_nome, p.duracao as procedimento_duracao
                                                      FROM agendamentos a
                                                      JOIN procedimentos p ON a.idProcedimento = p.idProcedimento
                                                      WHERE a.idPaciente = ?
                                                      AND a.data = ?
                                                      AND a.status != 'Cancelado'
                                                      AND (
                                                          (a.hora BETWEEN ? AND ?)
                                                          OR (? BETWEEN a.hora AND DATE_ADD(a.hora, INTERVAL p.duracao MINUTE))
                                                      )");
                                $stmt->execute([
                                    $idPaciente,
                                    $data,
                                    $hora_inicio,
                                    $hora_fim,
                                    $hora_inicio
                                ]);
                                $conflitoPaciente = $stmt->fetch();

                                if ($conflitoPaciente) {
                                    $horario_conflito = date('H:i', strtotime($conflitoPaciente['hora']));
                                    $procedimento_conflito = $conflitoPaciente['procedimento_nome'];
                                    $duracao_conflito = $conflitoPaciente['procedimento_duracao'];

                                    $error = "Você já possui um agendamento para $horario_conflito (Procedimento: $procedimento_conflito - $duracao_conflito min). Por favor, escolha outro horário.";
                                } else {
                                    $stmt = $pdo->prepare("INSERT INTO agendamentos
        (idPaciente, idProcedimento, idDentistaEsp, data, hora, observacoes, status)
        VALUES (?, ?, ?, ?, ?, ?, 'Pendente')");
                                    $stmt->execute([$idPaciente, $idProcedimento, $idDentistaEsp, $data, $hora, $observacoes]);

                                    $idAgendamento = $pdo->lastInsertId();

                                    criarNotificacaoNovoAgendamento($idAgendamento);

                                    $success = 'Agendamento realizado com sucesso!';
                                }
                            }
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            $error = 'Erro ao agendar: ' . $e->getMessage();
        }
    }
}
skip_agendamento:
?>

<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar Consulta - OrthoLuxe</title>
    <link rel="icon" type="image/png" sizes="32x32" href="assets/img/icon-site.png">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/autocomplete.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <div class="container">
        <h1 style="text-align: center; margin-bottom: 2rem;">Agendar Consulta</h1>

        <?php if ($error): ?>
            <div class="alert alert-error" id="error-alert"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" id="success-alert"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" id="agendamentoForm">
                <input type="hidden" name="action" value="agendar">
                <?php if (isAdmin()): ?>
                    <div class="form-group">
                        <label for="paciente-search">Paciente:</label>
                        <div class="search-container">
                            <input type="text" id="paciente-search" class="form-control search-input"
                                placeholder="Digite o nome ou CPF do paciente..." autocomplete="off">
                            <input type="hidden" id="paciente" name="paciente">
                            <div id="search-results" class="search-results"></div>
                        </div>
                        <small style="color: var(--text-light);">Digite pelo menos 3 caracteres para buscar</small>
                        <div id="selected-patient" class="selected-patient" style="display: none;">
                            <div class="patient-card">
                                <strong>Paciente selecionado:</strong>
                                <span id="patient-name"></span>
                                <button type="button" id="clear-patient" class="btn-clear">×</button>
                            </div>
                        </div>

                        <div id="paciente-error" style="color: #dc3545; font-size: 0.875em; margin-top: 5px; display: none;">
                            Por favor, selecione um paciente da lista.
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="procedimento">Procedimento:</label>
                    <select id="procedimento" name="procedimento" class="form-control" required>
                        <option value="">Selecione um procedimento</option>
                        <?php foreach ($procedimentos as $proc): ?>
                            <option value="<?php echo $proc['idProcedimento']; ?>"
                                data-duracao="<?php echo $proc['duracao']; ?>">
                                <?php echo htmlspecialchars($proc['nome']); ?> - R$
                                <?php echo number_format($proc['preco'], 2, ',', '.'); ?> - <?php echo $proc['duracao']; ?> min
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="dentista">Dentista:</label>
                    <select id="dentista" name="dentista" class="form-control" required>
                        <option value="">Selecione um dentista</option>
                        <?php
                        $stmt = $pdo->query("SELECT de.idDentistaEsp, d.nome, e.nome AS especialidade
                                        FROM dentistaesp de
                                        JOIN dentistas d ON de.idDentista = d.idDentista
                                        JOIN especializacoes e ON de.idEspecializacao = e.idEspecializacao
                                        ORDER BY d.nome");
                        $dentistasEsp = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($dentistasEsp as $dentista): ?>
                            <option value="<?php echo $dentista['idDentistaEsp']; ?>">
                                Dr(a). <?php echo htmlspecialchars($dentista['nome']); ?> -
                                <?php echo htmlspecialchars($dentista['especialidade']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="data">Data:</label>
                    <input type="date" id="data" name="data" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="hora">Hora:</label>
                    <input type="time" id="hora" name="hora" class="form-control" required>
                    <small style="color: var(--text-light);">Horário de funcionamento: 08:00 às 18:00</small>
                    <div id="duracao-info" style="margin-top: 5px; font-size: 0.9em; color: var(--primary); display: none;">
                        <strong>Duração estimada: <span id="duracao-text">0</span> minutos</strong>
                    </div>
                </div>

                <div class="form-group">
                    <label for="observacoes">Observações:</label>
                    <textarea id="observacoes" name="observacoes" class="form-control" rows="3"></textarea>
                </div>

                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <button type="submit" class="btn">Agendar Consulta</button>
                    <a href="index.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>

        <div class="card" style="margin-top: 2rem;">
            <h3>Informações Importantes</h3>
            <ul style="list-style: none; padding-left: 0;">
                <li style="padding: 0.5rem 0;">✅ Chegue 15 minutos antes do horário agendado</li>
                <li style="padding: 0.5rem 0;">✅ Traga documentos pessoais e carteirinha do convênio (se houver)</li>
                <li style="padding: 0.5rem 0;">✅ Cancelamentos devem ser feitos com pelo menos 24h de antecedência</li>
                <li style="padding: 0.5rem 0;">✅ Em caso de emergência, entre em contato pelo telefone (11) 9999-9999</li>
            </ul>
        </div>
    </div>

    <script src="assets/js/autocomplete.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const errorAlert = document.getElementById('error-alert');
            const successAlert = document.getElementById('success-alert');

            if (errorAlert) {
                Swal.fire({
                    icon: 'error',
                    title: 'Erro no Agendamento!',
                    html: '<?php echo addslashes($error); ?>',
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'OK'
                });
            }

            if (successAlert) {
                Swal.fire({
                    icon: 'success',
                    title: 'Agendamento Realizado!',
                    html: '<?php echo addslashes($success); ?><br><br><small style="color: #666;">Você será redirecionado para a página de agendamentos.</small>',
                    confirmButtonColor: '#28a745',
                    confirmButtonText: 'OK'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'admin/listar_agendamentos.php';
                    }
                });
            }

            <?php if (isAdmin()): ?>
                const pacienteSearch = document.getElementById('paciente-search');
                const pacienteHidden = document.getElementById('paciente');
                const searchResults = document.getElementById('search-results');
                const selectedPatient = document.getElementById('selected-patient');
                const patientName = document.getElementById('patient-name');
                const clearPatient = document.getElementById('clear-patient');
                const pacienteError = document.getElementById('paciente-error');

                function buscarPacientes(termo) {
                    if (termo.length < 3) {
                        searchResults.style.display = 'none';
                        return;
                    }

                    fetch('includes/search_pacientes.php?q=' + encodeURIComponent(termo))
                        .then(response => response.json())
                        .then(data => {
                            searchResults.innerHTML = '';
                            if (data.length > 0) {
                                data.forEach(paciente => {
                                    const div = document.createElement('div');
                                    div.className = 'search-result-item';
                                    div.innerHTML = `
                                <strong>${paciente.nome}</strong><br>
                                <small>CPF: ${paciente.cpf} | Email: ${paciente.email}</small>
                            `;
                                    div.addEventListener('click', function() {
                                        selecionarPaciente(paciente.idPaciente, paciente.nome);
                                    });
                                    searchResults.appendChild(div);
                                });
                                searchResults.style.display = 'block';
                            } else {
                                searchResults.innerHTML = '<div class="search-result-item">Nenhum paciente encontrado</div>';
                                searchResults.style.display = 'block';
                            }
                        })
                        .catch(error => {
                            console.error('Erro na busca:', error);
                        });
                }

                function selecionarPaciente(id, nome) {
                    pacienteHidden.value = id;
                    patientName.textContent = nome;
                    selectedPatient.style.display = 'block';
                    pacienteSearch.value = '';
                    searchResults.style.display = 'none';
                    pacienteError.style.display = 'none';
                }

                function limparSelecao() {
                    pacienteHidden.value = '';
                    pacienteSearch.value = '';
                    selectedPatient.style.display = 'none';
                    searchResults.style.display = 'none';
                }

                pacienteSearch.addEventListener('input', function() {
                    buscarPacientes(this.value);
                });

                clearPatient.addEventListener('click', limparSelecao);

                document.addEventListener('click', function(e) {
                    if (!e.target.closest('.search-container')) {
                        searchResults.style.display = 'none';
                    }
                });
            <?php endif; ?>

            const procedimentoSelect = document.getElementById('procedimento');
            const dentistaSelect = document.getElementById('dentista');
            const duracaoInfo = document.getElementById('duracao-info');
            const duracaoText = document.getElementById('duracao-text');

            const dentistaEspecializacoes = {};

            <?php
            $stmt = $pdo->query("SELECT de.idDentistaEsp, e.idEspecializacao 
                         FROM dentistaesp de 
                         JOIN especializacoes e ON de.idEspecializacao = e.idEspecializacao");
            $dentistasEsp = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($dentistasEsp as $de) {
                echo "dentistaEspecializacoes[{$de['idDentistaEsp']}] = {$de['idEspecializacao']};";
            }
            ?>

            const procedimentoEspecializacoes = {};

            <?php
            $stmt = $pdo->query("SELECT idProcedimento, idEspecializacao FROM procedimentos");
            $procedimentosEsp = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($procedimentosEsp as $proc) {
                echo "procedimentoEspecializacoes[{$proc['idProcedimento']}] = {$proc['idEspecializacao']};";
            }
            ?>

            procedimentoSelect.addEventListener('change', function() {
                const idProcedimento = this.value;
                const duracao = this.options[this.selectedIndex]?.getAttribute('data-duracao');

                if (duracao && duracao > 0) {
                    duracaoText.textContent = duracao;
                    duracaoInfo.style.display = 'block';
                } else {
                    duracaoInfo.style.display = 'none';
                }

                if (idProcedimento) {
                    const especializacaoNecessaria = procedimentoEspecializacoes[idProcedimento];

                    for (let option of dentistaSelect.options) {
                        option.disabled = false;
                        option.style.display = '';
                    }

                    for (let option of dentistaSelect.options) {
                        if (option.value && option.value !== '') {
                            const idDentistaEsp = option.value;
                            const especializacaoDentista = dentistaEspecializacoes[idDentistaEsp];

                            if (especializacaoDentista !== especializacaoNecessaria) {
                                option.disabled = true;
                                option.style.display = 'none';
                            }
                        }
                    }

                    if (dentistaSelect.value && dentistaSelect.options[dentistaSelect.selectedIndex].disabled) {
                        dentistaSelect.value = '';

                        Swal.fire({
                            icon: 'info',
                            title: 'Dentista Incompatível',
                            html: 'O dentista anteriormente selecionado não possui a especialização necessária para este procedimento. Por favor, escolha um dentista da lista filtrada.',
                            confirmButtonColor: '#17a2b8',
                            confirmButtonText: 'Entendi'
                        });
                    }
                } else {
                    for (let option of dentistaSelect.options) {
                        option.disabled = false;
                        option.style.display = '';
                    }
                }
            });

            const dataInput = document.getElementById('data');
            if (dataInput) {
                const today = new Date().toISOString().split('T')[0];
                dataInput.setAttribute('min', today);
            }

            dataInput.addEventListener('change', function() {
                const dia = new Date(this.value).getDay();

                if (dia === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Domingo não permitido',
                        text: 'Não é possível agendar consultas aos domingos.',
                        confirmButtonColor: '#ffc107',
                        confirmButtonText: 'OK'
                    });
                    this.value = '';
                } else if (dia === 6) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Sábado não permitido',
                        text: 'Não é possível agendar consultas aos sábados.',
                        confirmButtonColor: '#ffc107',
                        confirmButtonText: 'OK'
                    });
                    this.value = '';
                }
            });

            const horaInput = document.getElementById('hora');
            horaInput.addEventListener('change', function() {
                const horaNum = parseInt(this.value.replace(':', ''));
                if (horaNum < 800 || horaNum > 1800) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Horário Inválido',
                        text: 'Por favor, selecione um horário entre 08:00 e 18:00.',
                        confirmButtonColor: '#ffc107',
                        confirmButtonText: 'OK'
                    });
                    this.value = '';
                }
            });

            const form = document.getElementById('agendamentoForm');

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                <?php if (isAdmin()): ?>
                    if (!pacienteHidden.value) {
                        pacienteError.style.display = 'block';
                        pacienteSearch.focus();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Paciente Não Selecionado',
                            text: 'Por favor, selecione um paciente da lista.',
                            confirmButtonColor: '#ffc107',
                            confirmButtonText: 'OK'
                        });
                        return false;
                    }
                <?php endif; ?>

                const procedimento = document.getElementById('procedimento').value;
                const dentista = document.getElementById('dentista').value;
                const data = document.getElementById('data').value;
                const hora = document.getElementById('hora').value;

                if (!procedimento || !dentista || !data || !hora) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Campos Obrigatórios',
                        text: 'Por favor, preencha todos os campos obrigatórios.',
                        confirmButtonColor: '#ffc107',
                        confirmButtonText: 'OK'
                    });
                    return false;
                }

                const selectedProcedimento = document.getElementById('procedimento').options[document.getElementById('procedimento').selectedIndex];
                const duracao = selectedProcedimento.getAttribute('data-duracao') || '0';
                const horaFim = calcularHoraFim(hora, duracao);

                Swal.fire({
                    title: 'Confirmar Agendamento?',
                    html: `
                <div style="text-align: left; margin: 1rem 0;">
                    <p><strong>Confirme os dados do agendamento:</strong></p>
                    <?php if (isAdmin()): ?>
                    <p><strong>Paciente:</strong> ${patientName.textContent}</p>
                    <?php endif; ?>
                    <p><strong>Data:</strong> ${formatarData(data)}</p>
                    <p><strong>Horário:</strong> ${hora} - ${horaFim} (${duracao} min)</p>
                    <p><strong>Dentista:</strong> ${document.getElementById('dentista').options[document.getElementById('dentista').selectedIndex].text}</p>
                    <p><strong>Procedimento:</strong> ${selectedProcedimento.text.split(' - R$')[0]}</p>
                </div>
            `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#dc3545',
                    confirmButtonText: 'Sim, Confirmar Agendamento',
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });

            function formatarData(data) {
                const partes = data.split('-');
                return `${partes[2]}/${partes[1]}/${partes[0]}`;
            }

            function calcularHoraFim(horaInicio, duracaoMinutos) {
                const [horas, minutos] = horaInicio.split(':').map(Number);
                const totalMinutos = horas * 60 + minutos + parseInt(duracaoMinutos);
                const horasFim = Math.floor(totalMinutos / 60);
                const minutosFim = totalMinutos % 60;
                return `${horasFim.toString().padStart(2, '0')}:${minutosFim.toString().padStart(2, '0')}`;
            }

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
            border-radius: 10px;
        }

        .alert {
            display: none;
        }
    `;
            document.head.appendChild(style);
        });
    </script>

    <?php include_once 'includes/footer.php'; ?>
</body>

</html>