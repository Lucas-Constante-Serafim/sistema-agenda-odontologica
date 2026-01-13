-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 24/11/2025 às 23:09
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `bdortholuxe`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `agendamentos`
--

CREATE TABLE `agendamentos` (
  `idAgendamento` int(11) NOT NULL,
  `idPaciente` int(11) NOT NULL,
  `idProcedimento` int(11) NOT NULL,
  `idDentistaEsp` int(11) NOT NULL,
  `data` date NOT NULL,
  `hora` time NOT NULL,
  `observacoes` text DEFAULT NULL,
  `status` enum('Pendente','Confirmado','Cancelado','Finalizado') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `dentistaesp`
--

CREATE TABLE `dentistaesp` (
  `idDentistaEsp` int(11) NOT NULL,
  `idDentista` int(11) NOT NULL,
  `idEspecializacao` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `dentistas`
--

CREATE TABLE `dentistas` (
  `idDentista` int(11) NOT NULL,
  `nome` varchar(55) NOT NULL,
  `cpf` varchar(11) NOT NULL,
  `dataNascimento` date NOT NULL,
  `fotoPerfil` blob DEFAULT NULL,
  `cro` char(5) DEFAULT NULL,
  `uf` char(2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `especializacoes`
--

CREATE TABLE `especializacoes` (
  `idEspecializacao` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `descricao` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `especializacoes`
--

INSERT INTO `especializacoes` (`idEspecializacao`, `nome`, `descricao`) VALUES
(1, 'Dentística', 'Dentística:\nEspecialista em restaurações estéticas e funcionais, responsável por devolver a beleza e a saúde dos dentes por meio de tratamentos que preservam a estrutura dentária.'),
(2, 'Cirurgia Bucomaxilofacial', 'Cirurgia Bucomaxilofacial:\nProfissional habilitado em procedimentos cirúrgicos complexos, atuando em casos que envolvem ossos da face, extrações de dentes e correções funcionais.'),
(3, 'Endodontia', 'Endodontia:\nEspecialista no tratamento de canal, focado em salvar dentes comprometidos por cáries profundas ou infecções, garantindo saúde e preservação da raiz dentária.'),
(4, 'Implantodontia', 'Implantodontia:\nProfissional dedicado à colocação de implantes dentários, oferecendo soluções modernas e seguras para reposição de dentes perdidos com naturalidade e conforto.'),
(5, 'Prótese Dentária', 'Prótese Dentária:\nEspecialista em devolver a função mastigatória e a estética do sorriso por meio de próteses fixas, removíveis ou sobre implantes, sempre priorizando o bem-estar do paciente.'),
(6, 'Ortodontia', 'Ortodontia:\nProfissional focado no alinhamento dos dentes e na correção da mordida, proporcionando estética, saúde bucal e qualidade de vida com tratamentos ortodônticos modernos.');

-- --------------------------------------------------------

--
-- Estrutura para tabela `notificacoes`
--

CREATE TABLE `notificacoes` (
  `idNotificacao` int(11) NOT NULL,
  `idUsuario` int(11) NOT NULL,
  `tipo` enum('agendamento_status','novo_agendamento','sistema') NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `mensagem` text NOT NULL,
  `idAgendamento` int(11) DEFAULT NULL,
  `lida` enum('Sim','Não') DEFAULT 'Não',
  `data_criacao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `pacientes`
--

CREATE TABLE `pacientes` (
  `idPaciente` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `dataNascimento` date NOT NULL,
  `cpf` varchar(14) NOT NULL,
  `telefone` varchar(20) NOT NULL,
  `endereco` varchar(200) NOT NULL,
  `fotoPerfil` blob DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `procedimentos`
--

CREATE TABLE `procedimentos` (
  `idProcedimento` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `descricao` text NOT NULL,
  `duracao` int(11) NOT NULL COMMENT 'Duração média em minutos',
  `preco` decimal(10,2) DEFAULT NULL,
  `complexidade` enum('Baixa','Média','Alta') NOT NULL,
  `anestesia` enum('Sim','Não') DEFAULT NULL,
  `ativo` enum('Sim','Não') NOT NULL DEFAULT 'Sim',
  `idEspecializacao` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `procedimentos`
--

INSERT INTO `procedimentos` (`idProcedimento`, `nome`, `descricao`, `duracao`, `preco`, `complexidade`, `anestesia`, `ativo`, `idEspecializacao`) VALUES
(1, 'Profilaxia', 'Limpeza e polimento dos dentes para remover placa e tártaro.', 45, 150.00, 'Baixa', 'Não', 'Sim', 1),
(2, 'Clareamento Dental', 'Procedimento para clarear os dentes e melhorar a estética.', 60, 500.00, 'Média', 'Não', 'Sim', 1),
(3, 'Restaurações', 'Restauração de dentes com cáries ou fraturas.', 50, 350.00, 'Média', 'Sim', 'Sim', 1),
(4, 'Cirurgias', 'Procedimentos cirúrgicos odontológicos diversos.', 120, 1200.00, 'Alta', 'Sim', 'Sim', 2),
(5, 'Tratamento de Canal', 'Tratamento para eliminar infecção da polpa dental.', 90, 800.00, 'Alta', 'Sim', 'Sim', 3),
(6, 'Endodontia Microscópica', 'Tratamento endodôntico com auxílio de microscópio para maior precisão.', 120, 1500.00, 'Alta', 'Sim', 'Sim', 3),
(7, 'Implantes', 'Colocação de implantes dentários para substituição de dentes.', 180, 3500.00, 'Alta', 'Sim', 'Sim', 4),
(8, 'Próteses Dentárias', 'Confecção e ajuste de próteses dentárias.', 90, 2000.00, 'Média', 'Não', 'Sim', 5),
(9, 'Lentes de Contato', 'Lentes de contato dental para melhorar a aparência dos dentes.', 90, 2500.00, 'Alta', 'Não', 'Sim', 1),
(10, 'Aparelhos Ortodônticos', 'Colocação e manutenção de aparelhos ortodônticos.', 60, 1800.00, 'Média', 'Não', 'Sim', 6),
(11, 'Alinhadores Ortodônticos', 'Uso de alinhadores transparentes para correção ortodôntica.', 60, 3000.00, 'Alta', 'Não', 'Sim', 6);

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuarios`
--

CREATE TABLE `usuarios` (
  `idUsuario` int(11) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `tipo` enum('Adm','Dentista','Paciente') NOT NULL DEFAULT 'Paciente',
  `cpf` varchar(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `usuarios`
--

INSERT INTO `usuarios` (`idUsuario`, `senha`, `tipo`, `cpf`) VALUES
(1, '$2y$10$EK4ChTmXUxEL5IEf/CzI7uqZHBLS4UT7noTpbUkWRQCQFY/MeFcNu', 'Adm', '12567573909');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `agendamentos`
--
ALTER TABLE `agendamentos`
  ADD PRIMARY KEY (`idAgendamento`),
  ADD KEY `fk_agendamento_procedimento` (`idProcedimento`),
  ADD KEY `fk_agendamento_dentistaesp` (`idDentistaEsp`),
  ADD KEY `fk_agendamento_paciente` (`idPaciente`);

--
-- Índices de tabela `dentistaesp`
--
ALTER TABLE `dentistaesp`
  ADD PRIMARY KEY (`idDentistaEsp`),
  ADD UNIQUE KEY `unique_dentista_especializacao` (`idDentista`,`idEspecializacao`),
  ADD KEY `idDentista` (`idDentista`),
  ADD KEY `idEspecializacao` (`idEspecializacao`);

--
-- Índices de tabela `dentistas`
--
ALTER TABLE `dentistas`
  ADD PRIMARY KEY (`idDentista`);

--
-- Índices de tabela `especializacoes`
--
ALTER TABLE `especializacoes`
  ADD PRIMARY KEY (`idEspecializacao`);

--
-- Índices de tabela `notificacoes`
--
ALTER TABLE `notificacoes`
  ADD PRIMARY KEY (`idNotificacao`),
  ADD KEY `idUsuario` (`idUsuario`),
  ADD KEY `notificacoes_ibfk_2` (`idAgendamento`);

--
-- Índices de tabela `pacientes`
--
ALTER TABLE `pacientes`
  ADD PRIMARY KEY (`idPaciente`);

--
-- Índices de tabela `procedimentos`
--
ALTER TABLE `procedimentos`
  ADD PRIMARY KEY (`idProcedimento`);

--
-- Índices de tabela `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`idUsuario`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `agendamentos`
--
ALTER TABLE `agendamentos`
  MODIFY `idAgendamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de tabela `dentistaesp`
--
ALTER TABLE `dentistaesp`
  MODIFY `idDentistaEsp` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT de tabela `dentistas`
--
ALTER TABLE `dentistas`
  MODIFY `idDentista` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT de tabela `especializacoes`
--
ALTER TABLE `especializacoes`
  MODIFY `idEspecializacao` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `notificacoes`
--
ALTER TABLE `notificacoes`
  MODIFY `idNotificacao` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT de tabela `pacientes`
--
ALTER TABLE `pacientes`
  MODIFY `idPaciente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de tabela `procedimentos`
--
ALTER TABLE `procedimentos`
  MODIFY `idProcedimento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de tabela `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `idUsuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `agendamentos`
--
ALTER TABLE `agendamentos`
  ADD CONSTRAINT `fk_agendamento_dentistaesp` FOREIGN KEY (`idDentistaEsp`) REFERENCES `dentistaesp` (`idDentistaEsp`),
  ADD CONSTRAINT `fk_agendamento_paciente` FOREIGN KEY (`idPaciente`) REFERENCES `pacientes` (`idPaciente`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_agendamento_procedimento` FOREIGN KEY (`idProcedimento`) REFERENCES `procedimentos` (`idProcedimento`);

--
-- Restrições para tabelas `dentistaesp`
--
ALTER TABLE `dentistaesp`
  ADD CONSTRAINT `dentistaesp_ibfk_1` FOREIGN KEY (`idDentista`) REFERENCES `dentistas` (`idDentista`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `dentistaesp_ibfk_2` FOREIGN KEY (`idEspecializacao`) REFERENCES `especializacoes` (`idEspecializacao`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Restrições para tabelas `notificacoes`
--
ALTER TABLE `notificacoes`
  ADD CONSTRAINT `notificacoes_ibfk_1` FOREIGN KEY (`idUsuario`) REFERENCES `usuarios` (`idUsuario`),
  ADD CONSTRAINT `notificacoes_ibfk_2` FOREIGN KEY (`idAgendamento`) REFERENCES `agendamentos` (`idAgendamento`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
