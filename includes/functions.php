<?php
include_once 'db.php';

function getUserByCPF($cpf) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE cpf = ?");
        $stmt->execute([$cpf]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar usuário por CPF: " . $e->getMessage());
        return false;
    }
}

function getPacienteByCPF($cpf) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM pacientes WHERE cpf = ?");
        $stmt->execute([$cpf]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar paciente por CPF: " . $e->getMessage());
        return false;
    }
}

function getDentistaByCPF($cpf) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM dentistas WHERE cpf = ?");
        $stmt->execute([$cpf]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar dentista por CPF: " . $e->getMessage());
        return false;
    }
}

function checkAuth() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['tipo'])) {
        return false;
    }
    
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT idUsuario FROM usuarios WHERE idUsuario = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch() !== false;
    } catch (PDOException $e) {
        error_log("Erro ao verificar autenticação: " . $e->getMessage());
        return false;
    }
}

function getPacienteById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, u.idUsuario
            FROM pacientes p
            JOIN usuarios u ON p.cpf = u.cpf
            WHERE p.idPaciente = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar paciente por ID: " . $e->getMessage());
        return false;
    }
}

function getDentistaById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT d.*, u.idUsuario
            FROM dentistas d
            JOIN usuarios u ON d.cpf = u.cpf  
            WHERE d.idDentista = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar dentista por ID: " . $e->getMessage());
        return false;
    }
}

function getAllProcedimentos() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM procedimentos WHERE ativo = 'Sim'");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar procedimentos: " . $e->getMessage());
        return [];
    }
}

function getAllDentistas() {
    global $pdo;    
    try {
        $stmt = $pdo->query("SELECT d.*, GROUP_CONCAT(e.nome SEPARATOR ', ') as especialidades 
                             FROM dentistas d 
                             LEFT JOIN dentistaesp de ON d.idDentista = de.idDentista 
                             LEFT JOIN especializacoes e ON de.idEspecializacao = e.idEspecializacao 
                             GROUP BY d.idDentista 
                             ORDER BY d.nome");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar dentistas: " . $e->getMessage());
        return [];
    }
}

function getAllEspecializacoes() {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM especializacoes ORDER BY nome");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar especializações: " . $e->getMessage());
        return [];
    }
}

function getAgendamentosByUser($userId, $tipo) {
    global $pdo;

    try {
        if ($tipo === 'Paciente') {
            $stmt = $pdo->prepare("
                SELECT 
                    a.*, 
                    p.nome AS nomePaciente, 
                    proc.nome AS nomeProcedimento, 
                    d.nome AS nomeDentista
                FROM agendamentos a
                JOIN pacientes p ON a.idPaciente = p.idPaciente
                JOIN procedimentos proc ON a.idProcedimento = proc.idProcedimento
                JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp
                JOIN dentistas d ON de.idDentista = d.idDentista
                WHERE a.idPaciente = ?
                ORDER BY a.data, a.hora
            ");
            $stmt->execute([$userId]);
        } elseif ($tipo === 'Dentista') {
            $stmt = $pdo->prepare("
                SELECT 
                    a.*, 
                    p.nome AS nomePaciente, 
                    proc.nome AS nomeProcedimento, 
                    d.nome AS nomeDentista
                FROM agendamentos a
                JOIN pacientes p ON a.idPaciente = p.idPaciente
                JOIN procedimentos proc ON a.idProcedimento = proc.idProcedimento
                JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp
                JOIN dentistas d ON de.idDentista = d.idDentista
                WHERE d.idDentista = ?
                ORDER BY a.data, a.hora
            ");
            $stmt->execute([$userId]);
        } else {
            $stmt = $pdo->query("
                SELECT 
                    a.*, 
                    p.nome AS nomePaciente, 
                    proc.nome AS nomeProcedimento, 
                    d.nome AS nomeDentista
                FROM agendamentos a
                JOIN pacientes p ON a.idPaciente = p.idPaciente
                JOIN procedimentos proc ON a.idProcedimento = proc.idProcedimento
                JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp
                JOIN dentistas d ON de.idDentista = d.idDentista
                ORDER BY a.data, a.hora
            ");
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar agendamentos: " . $e->getMessage());
        return [];
    }
}

function getAdminByCPF($cpf) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE cpf = ? AND tipo = 'Adm'");
        $stmt->execute([$cpf]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar admin por CPF: " . $e->getMessage());
        return false;
    }
}

function validarCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    
    if (strlen($cpf) != 11) {
        return false;
    }
    
    if (preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($c = 0; $c < $t; $c++) {
            $soma += $cpf[$c] * (($t + 1) - $c);
        }
        $resto = $soma % 11;
        $digito = ($resto < 2) ? 0 : 11 - $resto;
        
        if ($cpf[$c] != $digito) {
            return false;
        }
    }
    
    return true;
}

function getAgendamentosComFiltros($filtro_data = '', $filtro_status = '') {
    global $pdo;
    
    error_log("=== INICIANDO getAgendamentosComFiltros ===");
    error_log("Filtro Data: '{$filtro_data}'");
    error_log("Filtro Status: '{$filtro_status}'");
    
    $sql = "SELECT a.*, p.nome as nomePaciente, d.nome as nomeDentista, pr.nome as nomeProcedimento 
            FROM agendamentos a 
            LEFT JOIN pacientes p ON a.idPaciente = p.idPaciente 
            LEFT JOIN dentistas d ON a.idDentista = d.idDentista 
            LEFT JOIN procedimentos pr ON a.idProcedimento = pr.idProcedimento 
            WHERE 1=1";
    
    $params = [];
    
    if (!empty($filtro_data)) {
        $sql .= " AND a.data = ?";
        $params[] = $filtro_data;
    }
    
    if (!empty($filtro_status)) {
        $sql .= " AND a.status = ?";
        $params[] = $filtro_status;
    }
    
    $sql .= " ORDER BY a.data DESC, a.hora DESC";
    
    error_log("SQL Final: {$sql}");
    error_log("Parâmetros: " . implode(', ', $params));
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        error_log("Resultados da consulta com JOIN: " . count($resultados));
        
        if (!empty($resultados)) {
            foreach ($resultados as $index => $row) {
                error_log("Resultado {$index}:");
                error_log("  - ID: {$row['idAgendamento']}");
                error_log("  - Paciente: '{$row['nomePaciente']}'");
                error_log("  - Dentista: '{$row['nomeDentista']}'");
                error_log("  - Procedimento: '{$row['nomeProcedimento']}'");
                error_log("  - Status: '{$row['status']}'");
            }
        }
        
        return $resultados;
    } catch (PDOException $e) {
        error_log("Erro ao buscar agendamentos com filtros: " . $e->getMessage());
        return [];
    }
}

function getAgendamentosFallback($filtro_data = '', $filtro_status = '', $filtro_pesquisa = '') {
    global $pdo;
    
    error_log("=== USANDO FALLBACK ===");
    error_log("Filtro Data: '{$filtro_data}'");
    error_log("Filtro Status: '{$filtro_status}'");
    error_log("Filtro Pesquisa: '{$filtro_pesquisa}'");
    
    $sql = "SELECT a.* FROM agendamentos a WHERE 1=1";
    
    $params = [];
    
    if (!empty($filtro_data)) {
        $sql .= " AND a.data = ?";
        $params[] = $filtro_data;
    }
    
    if (!empty($filtro_status)) {
        $sql .= " AND a.status = ?";
        $params[] = $filtro_status;
    }
    
    if (!empty($filtro_pesquisa)) {
        $paciente_sql = "SELECT idPaciente FROM pacientes WHERE nome LIKE ?";
        $paciente_stmt = $pdo->prepare($paciente_sql);
        $paciente_stmt->execute(['%' . $filtro_pesquisa . '%']);
        $pacientes_ids = $paciente_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        error_log("Pacientes encontrados na pesquisa: " . count($pacientes_ids));
        
        if (!empty($pacientes_ids)) {
            $placeholders = str_repeat('?,', count($pacientes_ids) - 1) . '?';
            $sql .= " AND a.idPaciente IN ($placeholders)";
            $params = array_merge($params, $pacientes_ids);
        } else {
            error_log("Nenhum paciente encontrado com a pesquisa: '{$filtro_pesquisa}'");
            return [];
        }
    }
    
    $sql .= " ORDER BY a.data DESC, a.hora DESC";
    
    error_log("SQL Fallback: {$sql}");
    error_log("Parâmetros Fallback: " . implode(', ', $params));
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $agendamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        error_log("Agendamentos encontrados no fallback: " . count($agendamentos));
        
        foreach ($agendamentos as &$agendamento) {
            error_log("Processando agendamento ID {$agendamento['idAgendamento']}:");
            error_log("  - idPaciente: " . ($agendamento['idPaciente'] ?? 'NULL'));
            error_log("  - idDentista: " . ($agendamento['idDentista'] ?? 'NULL'));
            error_log("  - idProcedimento: " . ($agendamento['idProcedimento'] ?? 'NULL'));
            
            if (!empty($agendamento['idPaciente'])) {
                $paciente_sql = "SELECT nome FROM pacientes WHERE idPaciente = ?";
                $paciente_stmt = $pdo->prepare($paciente_sql);
                $paciente_stmt->execute([$agendamento['idPaciente']]);
                $paciente = $paciente_stmt->fetch(PDO::FETCH_ASSOC);
                $agendamento['nomePaciente'] = $paciente ? $paciente['nome'] : 'N/A (ID: ' . $agendamento['idPaciente'] . ')';
                error_log("  - Paciente encontrado: " . ($paciente ? 'SIM' : 'NÃO'));
            } else {
                $agendamento['nomePaciente'] = 'N/A (ID vazio)';
                error_log("  - Paciente: ID vazio");
            }
            
            if (!empty($agendamento['idDentista'])) {
                $dentista_sql = "SELECT nome FROM dentistas WHERE idDentista = ?";
                $dentista_stmt = $pdo->prepare($dentista_sql);
                $dentista_stmt->execute([$agendamento['idDentista']]);
                $dentista = $dentista_stmt->fetch(PDO::FETCH_ASSOC);
                $agendamento['nomeDentista'] = $dentista ? $dentista['nome'] : 'N/A (ID: ' . $agendamento['idDentista'] . ')';
                error_log("  - Dentista encontrado: " . ($dentista ? 'SIM' : 'NÃO'));
            } else {
                $agendamento['nomeDentista'] = 'N/A (ID vazio)';
                error_log("  - Dentista: ID vazio");
            }
            
            if (!empty($agendamento['idProcedimento'])) {
                $procedimento_sql = "SELECT nome FROM procedimentos WHERE idProcedimento = ?";
                $procedimento_stmt = $pdo->prepare($procedimento_sql);
                $procedimento_stmt->execute([$agendamento['idProcedimento']]);
                $procedimento = $procedimento_stmt->fetch(PDO::FETCH_ASSOC);
                $agendamento['nomeProcedimento'] = $procedimento ? $procedimento['nome'] : 'N/A (ID: ' . $agendamento['idProcedimento'] . ')';
                error_log("  - Procedimento encontrado: " . ($procedimento ? 'SIM' : 'NÃO'));
            } else {
                $agendamento['nomeProcedimento'] = 'N/A (ID vazio)';
                error_log("  - Procedimento: ID vazio");
            }
        }
        
        return $agendamentos;
        
    } catch (PDOException $e) {
        error_log("Erro no fallback: " . $e->getMessage());
        return [];
    }
}

function validarEmail($email) {
    if (empty($email)) {
        return false;
    }
    
    $email = trim(strtolower($email));
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    $dominio = explode('@', $email)[1];
    if (!checkdnsrr($dominio, 'MX')) {
        return false;
    }
    
    return true;
}

function validarSenhaForte($senha) {
    if (empty($senha)) {
        return false;
    }
    
    if (strlen($senha) < 8) {
        return false;
    }
    
    if (!preg_match('/[A-Z]/', $senha)) {
        return false;
    }
    
    if (!preg_match('/[a-z]/', $senha)) {
        return false;
    }
    
    if (!preg_match('/[0-9]/', $senha)) {
        return false;
    }
    
    return true;
}

function podeCancelarAgendamento($dataAgendamento, $horaAgendamento) {
    $dataHoraAgendamento = DateTime::createFromFormat('Y-m-d H:i:s', $dataAgendamento . ' ' . $horaAgendamento);
    $agora = new DateTime();
    
    $limiteCancelamento = (clone $agora)->modify('+24 hours');
    
    return $dataHoraAgendamento > $limiteCancelamento;
}

function getAgendamentosByUserWithCancelInfo($userId, $tipoUsuario) {
    global $pdo;
    
    if ($tipoUsuario === 'Paciente') {
        $stmt = $pdo->prepare("SELECT a.*, 
                              p.nome as nome_procedimento,
                              d.nome as nome_dentista,
                              de.idDentistaEsp,
                              TIMESTAMP(a.data, a.hora) as data_hora_agendamento,
                              (TIMESTAMP(a.data, a.hora) > NOW() + INTERVAL 24 HOUR) as pode_cancelar
                              FROM agendamentos a
                              JOIN procedimentos p ON a.idProcedimento = p.idProcedimento
                              JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp
                              JOIN dentistas d ON de.idDentista = d.idDentista
                              WHERE a.idPaciente = ?
                              ORDER BY a.data DESC, a.hora DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    return [];
}

function verificarLimiteAgendamentosPendentes($idPaciente) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_pendentes 
                          FROM agendamentos 
                          WHERE idPaciente = ? AND status = 'Pendente'");
    $stmt->execute([$idPaciente]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['total_pendentes'] >= 2;
}

function getAgendamentosDentistaComFiltros($idDentista, $filtro_status = '', $filtro_data = '', $filtro_pesquisa = '') {
    global $pdo;
    
    $sql = "SELECT a.*, p.nome as nomePaciente, proc.nome as nomeProcedimento 
            FROM agendamentos a 
            JOIN pacientes p ON a.idPaciente = p.idPaciente 
            JOIN procedimentos proc ON a.idProcedimento = proc.idProcedimento 
            JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp 
            WHERE de.idDentista = ?";
    
    $params = [$idDentista];
    
    if (!empty($filtro_status)) {
        $sql .= " AND a.status = ?";
        $params[] = $filtro_status;
    }
    
    if (!empty($filtro_data)) {
        $sql .= " AND a.data = ?";
        $params[] = $filtro_data;
    }
    
    if (!empty($filtro_pesquisa)) {
        $sql .= " AND (p.nome LIKE ? OR proc.nome LIKE ?)";
        $params[] = "%$filtro_pesquisa%";
        $params[] = "%$filtro_pesquisa%";
    }
    
    $sql .= " ORDER BY a.data, a.hora ASC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar agendamentos: " . $e->getMessage());
        return [];
    }
}

function criarNotificacao($idUsuario, $tipo, $titulo, $mensagem, $idAgendamento = null) {
    global $pdo;
    try {
        error_log("🔔 TENTANDO CRIAR NOTIFICAÇÃO:");
        error_log("   - Usuário: {$idUsuario}");
        error_log("   - Tipo: {$tipo}");
        error_log("   - Título: {$titulo}");
        error_log("   - Mensagem: {$mensagem}");
        error_log("   - Agendamento: {$idAgendamento}");
        
        $stmt = $pdo->prepare("INSERT INTO notificacoes (idUsuario, tipo, titulo, mensagem, idAgendamento) VALUES (?, ?, ?, ?, ?)");
        $result = $stmt->execute([$idUsuario, $tipo, $titulo, $mensagem, $idAgendamento]);
        
        if ($result) {
            $idNotificacao = $pdo->lastInsertId();
            error_log("✅ NOTIFICAÇÃO CRIADA COM SUCESSO - ID: {$idNotificacao}");
            return true;
        } else {
            error_log("❌ ERRO AO EXECUTAR INSERT DA NOTIFICAÇÃO");
            return false;
        }
    } catch (PDOException $e) {
        error_log("❌ ERRO SQL AO CRIAR NOTIFICAÇÃO: " . $e->getMessage());
        return false;
    }
}

function getNotificacoesNaoLidas($idUsuario) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM notificacoes WHERE idUsuario = ? AND lida = 'Não' ORDER BY data_criacao DESC LIMIT 10");
        $stmt->execute([$idUsuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar notificações: " . $e->getMessage());
        return [];
    }
}

function getTotalNotificacoesNaoLidas($idUsuario) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM notificacoes WHERE idUsuario = ? AND lida = 'Não'");
        $stmt->execute([$idUsuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    } catch (PDOException $e) {
        error_log("Erro ao contar notificações: " . $e->getMessage());
        return 0;
    }
}

function marcarNotificacaoComoLida($idNotificacao) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE notificacoes SET lida = 'Sim' WHERE idNotificacao = ?");
        $stmt->execute([$idNotificacao]);
        return true;
    } catch (PDOException $e) {
        error_log("Erro ao marcar notificação como lida: " . $e->getMessage());
        return false;
    }
}

function marcarTodasNotificacoesComoLidas($idUsuario) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE notificacoes SET lida = 'Sim' WHERE idUsuario = ? AND lida = 'Não'");
        $stmt->execute([$idUsuario]);
        return true;
    } catch (PDOException $e) {
        error_log("Erro ao marcar todas notificações como lidas: " . $e->getMessage());
        return false;
    }
}

function criarNotificacaoStatusAgendamento($idAgendamento, $novoStatus) {
    global $pdo;
    
    try {
        error_log("🔔 INICIANDO NOTIFICAÇÃO DE STATUS PARA AGENDAMENTO: {$idAgendamento}");
        
        $stmt = $pdo->prepare("
            SELECT a.*, p.nome as nomePaciente, d.nome as nomeDentista, 
                   proc.nome as nomeProcedimento
            FROM agendamentos a
            JOIN pacientes p ON a.idPaciente = p.idPaciente
            JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp
            JOIN dentistas d ON de.idDentista = d.idDentista
            JOIN procedimentos proc ON a.idProcedimento = proc.idProcedimento
            WHERE a.idAgendamento = ?
        ");
        $stmt->execute([$idAgendamento]);
        $agendamento = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$agendamento) {
            error_log("❌ AGENDAMENTO NÃO ENCONTRADO: {$idAgendamento}");
            return false;
        }
        
        error_log("📋 AGENDAMENTO ENCONTRADO:");
        error_log("   - Paciente: {$agendamento['nomePaciente']}");
        error_log("   - Dentista: {$agendamento['nomeDentista']}");
        
        $stmtPaciente = $pdo->prepare("
            SELECT u.idUsuario 
            FROM usuarios u 
            JOIN pacientes p ON u.cpf = p.cpf 
            WHERE p.idPaciente = ?
        ");
        $stmtPaciente->execute([$agendamento['idPaciente']]);
        $usuarioPaciente = $stmtPaciente->fetch(PDO::FETCH_ASSOC);
        
        $stmtDentista = $pdo->prepare("
            SELECT u.idUsuario 
            FROM usuarios u 
            JOIN dentistas d ON u.cpf = d.cpf 
            JOIN dentistaesp de ON d.idDentista = de.idDentista
            WHERE de.idDentistaEsp = ?
        ");
        $stmtDentista->execute([$agendamento['idDentistaEsp']]);
        $usuarioDentista = $stmtDentista->fetch(PDO::FETCH_ASSOC);
        
        $stmtAdmins = $pdo->query("SELECT idUsuario FROM usuarios WHERE tipo = 'Adm'");
        $admins = $stmtAdmins->fetchAll(PDO::FETCH_ASSOC);
        
        error_log("👥 USUÁRIOS ENCONTRADOS:");
        error_log("   - Paciente ID: " . ($usuarioPaciente['idUsuario'] ?? 'NÃO ENCONTRADO'));
        error_log("   - Dentista ID: " . ($usuarioDentista['idUsuario'] ?? 'NÃO ENCONTRADO'));
        error_log("   - Admins: " . count($admins));
        
        $dataFormatada = date('d/m/Y', strtotime($agendamento['data']));
        $horaFormatada = date('H:i', strtotime($agendamento['hora']));
        
        $mensagemPaciente = "Seu agendamento para {$dataFormatada} às {$horaFormatada} foi alterado para: {$novoStatus}";
        $mensagemDentista = "Agendamento do paciente {$agendamento['nomePaciente']} para {$dataFormatada} às {$horaFormatada} foi alterado para: {$novoStatus}";
        $mensagemAdmin = "Agendamento de {$agendamento['nomePaciente']} com Dr(a). {$agendamento['nomeDentista']} para {$dataFormatada} às {$horaFormatada} foi alterado para: {$novoStatus}";
        
        $titulo = "Status do Agendamento Atualizado";

        $notificacoesCriadas = 0;

        if (!empty($usuarioPaciente['idUsuario'])) {
            $criada = criarNotificacao(
                $usuarioPaciente['idUsuario'],
                'agendamento_status',
                $titulo,
                $mensagemPaciente,
                $idAgendamento
            );
            if ($criada) $notificacoesCriadas++;
        }
        
        if (!empty($usuarioDentista['idUsuario'])) {
            $criada = criarNotificacao(
                $usuarioDentista['idUsuario'],
                'agendamento_status',
                $titulo,
                $mensagemDentista,
                $idAgendamento
            );
            if ($criada) $notificacoesCriadas++;
        }
        
        foreach ($admins as $admin) {
            $criada = criarNotificacao(
                $admin['idUsuario'],
                'agendamento_status',
                $titulo,
                $mensagemAdmin,
                $idAgendamento
            );
            if ($criada) $notificacoesCriadas++;
        }
        
        error_log("✅ NOTIFICAÇÕES CRIADAS: {$notificacoesCriadas}");
        return $notificacoesCriadas > 0;
        
    } catch (PDOException $e) {
        error_log("❌ ERRO AO CRIAR NOTIFICAÇÃO DE STATUS: " . $e->getMessage());
        return false;
    }
}

function criarNotificacaoNovoAgendamento($idAgendamento) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT a.*, p.nome as nomePaciente, d.nome as nomeDentista, 
                   proc.nome as nomeProcedimento, pac.idPaciente, u_pac.idUsuario as idUsuarioPaciente,
                   dent.idDentista, u_dent.idUsuario as idUsuarioDentista
            FROM agendamentos a
            JOIN pacientes p ON a.idPaciente = p.idPaciente
            JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp
            JOIN dentistas d ON de.idDentista = d.idDentista
            JOIN procedimentos proc ON a.idProcedimento = proc.idProcedimento
            JOIN pacientes pac ON a.idPaciente = pac.idPaciente
            JOIN usuarios u_pac ON pac.cpf = u_pac.cpf
            JOIN dentistas dent ON de.idDentista = dent.idDentista
            JOIN usuarios u_dent ON dent.cpf = u_dent.cpf
            WHERE a.idAgendamento = ?
        ");
        $stmt->execute([$idAgendamento]);
        $agendamento = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$agendamento) return false;
        
        $dataFormatada = date('d/m/Y', strtotime($agendamento['data']));
        $horaFormatada = date('H:i', strtotime($agendamento['hora']));
        
        $mensagemPaciente = "Seu agendamento para {$dataFormatada} às {$horaFormatada} foi criado com sucesso! Status: {$agendamento['status']}";
        $mensagemDentista = "Novo agendamento: {$agendamento['nomePaciente']} para {$dataFormatada} às {$horaFormatada}. Procedimento: {$agendamento['nomeProcedimento']}";
        $mensagemAdmin = "Novo agendamento criado: Paciente {$agendamento['nomePaciente']} com Dr(a). {$agendamento['nomeDentista']} para {$dataFormatada} às {$horaFormatada}";
        
        $titulo = "Novo Agendamento";

        if (!empty($agendamento['idUsuarioPaciente'])) {
            criarNotificacao(
                $agendamento['idUsuarioPaciente'],
                'novo_agendamento',
                $titulo,
                $mensagemPaciente,
                $idAgendamento
            );
        }
        
        if (!empty($agendamento['idUsuarioDentista'])) {
            criarNotificacao(
                $agendamento['idUsuarioDentista'],
                'novo_agendamento',
                $titulo,
                $mensagemDentista,
                $idAgendamento
            );
        }
        
        $stmtAdmins = $pdo->query("SELECT idUsuario FROM usuarios WHERE tipo = 'Adm'");
        $admins = $stmtAdmins->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($admins as $admin) {
            criarNotificacao(
                $admin['idUsuario'],
                'novo_agendamento',
                $titulo,
                $mensagemAdmin,
                $idAgendamento
            );
        }
        
        return true;
    } catch (PDOException $e) {
        error_log("Erro ao criar notificação de novo agendamento: " . $e->getMessage());
        return false;
    }
}

function criarNotificacaoReagendamento($idAgendamento, $dataAntiga, $horaAntiga, $novaData, $novaHora) {
    global $pdo;
    
    try {
        error_log("🔔 INICIANDO NOTIFICAÇÃO DE REAGENDAMENTO: {$idAgendamento}");
        
        $stmt = $pdo->prepare("
            SELECT a.*, p.nome as nomePaciente, d.nome as nomeDentista, 
                   proc.nome as nomeProcedimento, pac.idPaciente, u_pac.idUsuario as idUsuarioPaciente,
                   dent.idDentista, u_dent.idUsuario as idUsuarioDentista
            FROM agendamentos a
            JOIN pacientes p ON a.idPaciente = p.idPaciente
            JOIN dentistaesp de ON a.idDentistaEsp = de.idDentistaEsp
            JOIN dentistas d ON de.idDentista = d.idDentista
            JOIN procedimentos proc ON a.idProcedimento = proc.idProcedimento
            JOIN pacientes pac ON a.idPaciente = pac.idPaciente
            JOIN usuarios u_pac ON pac.cpf = u_pac.cpf
            JOIN dentistas dent ON de.idDentista = dent.idDentista
            JOIN usuarios u_dent ON dent.cpf = u_dent.cpf
            WHERE a.idAgendamento = ?
        ");
        $stmt->execute([$idAgendamento]);
        $agendamento = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$agendamento) {
            error_log("❌ AGENDAMENTO NÃO ENCONTRADO: {$idAgendamento}");
            return false;
        }
        
        $stmtAdmins = $pdo->query("SELECT idUsuario FROM usuarios WHERE tipo = 'Adm'");
        $admins = $stmtAdmins->fetchAll(PDO::FETCH_ASSOC);
        
        error_log("👥 USUÁRIOS ENCONTRADOS PARA NOTIFICAÇÃO:");
        error_log("   - Paciente ID: " . ($agendamento['idUsuarioPaciente'] ?? 'NÃO ENCONTRADO'));
        error_log("   - Dentista ID: " . ($agendamento['idUsuarioDentista'] ?? 'NÃO ENCONTRADO'));
        error_log("   - Admins: " . count($admins));
        
        $dataAntigaFormatada = date('d/m/Y', strtotime($dataAntiga));
        $horaAntigaFormatada = date('H:i', strtotime($horaAntiga));
        $novaDataFormatada = date('d/m/Y', strtotime($novaData));
        $novaHoraFormatada = date('H:i', strtotime($novaHora));
        
        $mensagemPaciente = "Seu agendamento foi reagendado de {$dataAntigaFormatada} às {$horaAntigaFormatada} para {$novaDataFormatada} às {$novaHoraFormatada}. Status: Pendente (aguardando confirmação)";
        $mensagemDentista = "Agendamento do paciente {$agendamento['nomePaciente']} foi reagendado de {$dataAntigaFormatada} às {$horaAntigaFormatada} para {$novaDataFormatada} às {$novaHoraFormatada}. Procedimento: {$agendamento['nomeProcedimento']}";
        $mensagemAdmin = "Agendamento de {$agendamento['nomePaciente']} com Dr(a). {$agendamento['nomeDentista']} foi reagendado de {$dataAntigaFormatada} às {$horaAntigaFormatada} para {$novaDataFormatada} às {$novaHoraFormatada}";
        
        $titulo = "Consulta Reagendada";
        $notificacoesCriadas = 0;

        if (!empty($agendamento['idUsuarioPaciente'])) {
            $criada = criarNotificacao(
                $agendamento['idUsuarioPaciente'],
                'agendamento_status',
                $titulo,
                $mensagemPaciente,
                $idAgendamento
            );
            if ($criada) $notificacoesCriadas++;
            error_log("✅ NOTIFICAÇÃO ENVIADA PARA PACIENTE: {$agendamento['idUsuarioPaciente']}");
        }
        
        if (!empty($agendamento['idUsuarioDentista'])) {
            $criada = criarNotificacao(
                $agendamento['idUsuarioDentista'],
                'agendamento_status',
                $titulo,
                $mensagemDentista,
                $idAgendamento
            );
            if ($criada) $notificacoesCriadas++;
            error_log("✅ NOTIFICAÇÃO ENVIADA PARA DENTISTA: {$agendamento['idUsuarioDentista']}");
        }
        
        foreach ($admins as $admin) {
            $criada = criarNotificacao(
                $admin['idUsuario'],
                'agendamento_status',
                $titulo,
                $mensagemAdmin,
                $idAgendamento
            );
            if ($criada) $notificacoesCriadas++;
            error_log("✅ NOTIFICAÇÃO ENVIADA PARA ADMIN: {$admin['idUsuario']}");
        }
        
        error_log("✅ TOTAL DE NOTIFICAÇÕES DE REAGENDAMENTO CRIADAS: {$notificacoesCriadas}");
        return $notificacoesCriadas > 0;
        
    } catch (PDOException $e) {
        error_log("❌ ERRO AO CRIAR NOTIFICAÇÃO DE REAGENDAMENTO: " . $e->getMessage());
        return false;
    }
}
?>