-- Backup automático do SGA (NF003) - 11/12/2026 18:58:45
-- Para restaurar: phpMyAdmin > banco sga_db > Importar > este arquivo

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Tabela atendimentos
DROP TABLE IF EXISTS `atendimentos`;
CREATE TABLE `atendimentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `paciente_id` int(11) NOT NULL,
  `data_abertura` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('Aguardando triagem','Aguardando consulta','Finalizado') NOT NULL DEFAULT 'Aguardando triagem',
  PRIMARY KEY (`id`),
  KEY `paciente_id` (`paciente_id`),
  CONSTRAINT `atendimentos_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela cargos
DROP TABLE IF EXISTS `cargos`;
CREATE TABLE `cargos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(80) NOT NULL,
  `perfil` enum('Administrador','Recepcionista','Enfermeiro','Medico') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `cargos` (`id`, `nome`, `perfil`) VALUES
('1', 'Administrador', 'Administrador'),
('2', 'Recepcionista', 'Recepcionista'),
('3', 'Enfermeiro(a)', 'Enfermeiro'),
('4', 'Médico(a)', 'Medico');

-- Tabela cidades
DROP TABLE IF EXISTS `cidades`;
CREATE TABLE `cidades` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `estado_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cidade_estado` (`nome`,`estado_id`),
  KEY `estado_id` (`estado_id`),
  CONSTRAINT `cidades_ibfk_1` FOREIGN KEY (`estado_id`) REFERENCES `estados` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `cidades` (`id`, `nome`, `estado_id`) VALUES
('2', 'Farias Brito', '6'),
('3', 'Guarulhos', '25'),
('4', 'Itapipoca', '6'),
('1', 'Várzea Alegre', '6');

-- Tabela consultas
DROP TABLE IF EXISTS `consultas`;
CREATE TABLE `consultas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `atendimento_id` int(11) NOT NULL,
  `medico_id` int(11) NOT NULL,
  `queixa_principal` varchar(255) NOT NULL,
  `relato_anamnese` text NOT NULL,
  `cid` varchar(10) NOT NULL,
  `diagnostico` varchar(255) NOT NULL,
  `relato_diagnostico` text NOT NULL,
  `medicamento_tratamento` text NOT NULL,
  `data_atendimento` date NOT NULL,
  `horario_final` time NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `atendimento_id` (`atendimento_id`),
  KEY `medico_id` (`medico_id`),
  CONSTRAINT `consultas_ibfk_1` FOREIGN KEY (`atendimento_id`) REFERENCES `atendimentos` (`id`),
  CONSTRAINT `consultas_ibfk_2` FOREIGN KEY (`medico_id`) REFERENCES `funcionarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela estado_civil
DROP TABLE IF EXISTS `estado_civil`;
CREATE TABLE `estado_civil` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `descricao` varchar(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `descricao` (`descricao`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `estado_civil` (`id`, `descricao`) VALUES
('2', 'Casado(a)'),
('4', 'Divorciado(a)'),
('1', 'Solteiro(a)'),
('3', 'União estável'),
('5', 'Viúvo(a)');

-- Tabela estados
DROP TABLE IF EXISTS `estados`;
CREATE TABLE `estados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(60) NOT NULL,
  `sigla` char(2) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`),
  UNIQUE KEY `sigla` (`sigla`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `estados` (`id`, `nome`, `sigla`) VALUES
('1', 'Acre', 'AC'),
('2', 'Alagoas', 'AL'),
('3', 'Amapá', 'AP'),
('4', 'Amazonas', 'AM'),
('5', 'Bahia', 'BA'),
('6', 'Ceará', 'CE'),
('7', 'Distrito Federal', 'DF'),
('8', 'Espírito Santo', 'ES'),
('9', 'Goiás', 'GO'),
('10', 'Maranhão', 'MA'),
('11', 'Mato Grosso', 'MT'),
('12', 'Mato Grosso do Sul', 'MS'),
('13', 'Minas Gerais', 'MG'),
('14', 'Pará', 'PA'),
('15', 'Paraíba', 'PB'),
('16', 'Paraná', 'PR'),
('17', 'Pernambuco', 'PE'),
('18', 'Piauí', 'PI'),
('19', 'Rio de Janeiro', 'RJ'),
('20', 'Rio Grande do Norte', 'RN'),
('21', 'Rio Grande do Sul', 'RS'),
('22', 'Rondônia', 'RO'),
('23', 'Roraima', 'RR'),
('24', 'Santa Catarina', 'SC'),
('25', 'São Paulo', 'SP'),
('26', 'Sergipe', 'SE'),
('27', 'Tocantins', 'TO');

-- Tabela funcionarios
DROP TABLE IF EXISTS `funcionarios`;
CREATE TABLE `funcionarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(80) NOT NULL,
  `sobrenome` varchar(100) NOT NULL,
  `data_nascimento` date NOT NULL,
  `genero` varchar(20) NOT NULL,
  `cpf` char(11) NOT NULL,
  `cargo_id` int(11) NOT NULL,
  `numero_conselho` varchar(30) NOT NULL,
  `cns` char(15) NOT NULL,
  `celular` varchar(15) NOT NULL,
  `email` varchar(150) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `status` enum('Ativo','Inativo') NOT NULL DEFAULT 'Ativo',
  `data_cadastro` date NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cpf` (`cpf`),
  UNIQUE KEY `cns` (`cns`),
  UNIQUE KEY `email` (`email`),
  KEY `cargo_id` (`cargo_id`),
  CONSTRAINT `funcionarios_ibfk_1` FOREIGN KEY (`cargo_id`) REFERENCES `cargos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `funcionarios` (`id`, `nome`, `sobrenome`, `data_nascimento`, `genero`, `cpf`, `cargo_id`, `numero_conselho`, `cns`, `celular`, `email`, `senha`, `status`, `data_cadastro`) VALUES
('1', 'Adalberto', 'Adventures', '1967-07-06', 'Outro', '01821822612', '1', 'N/A', '000000000000000', '00000000000', 'admin@sga.com', '$2y$12$sRayMSwrQt5jcE6ciT3tPeiPUIajygr/PHXkmiaNGMuMgEUSN3.va', 'Ativo', '2026-11-10'),
('3', 'Felipe', 'Sousa', '1990-01-22', 'Masculino', '12345678910', '1', '456', '123456789012345', '00 4002-8922', 'lipe@sga.com', '$2y$12$A5zdJOwFqBNM5bbLaccLAOlSt7/8q66tqiBOY18xwHhRm6M/3v.4C', 'Ativo', '2026-11-10'),
('4', 'Sofia', 'Alcantara', '1990-02-27', 'Feminino', '10987654321', '4', '123', '123456789011231', '22 9820-4000', 'soso@sga.com', '$2y$12$0IEsZvYu5wXC1kKhNJ/y5ut.eKcsw8odIrKi55W2Do3.0Bb/Hflk2', 'Ativo', '2026-11-10'),
('6', 'Vanessa', 'Silva', '2000-12-07', 'Feminino', '65478390876', '4', '66556756756', '123456789101112', '8821879065', 'lipe@gmail.com', '$2y$12$UDeV9ZQmdhkw0TxiD4n7GOZaXO0WM41m0CYrqdJ9TatmMHaaYsR0i', 'Ativo', '2026-11-13'),
('8', 'Francisco Wanderson', 'Silva', '1978-04-06', 'Outro', '98765432109', '3', '212389231', '123456789101113', '4312423', 'i@i.com', '$2y$12$E5SHovzCLyGv4KyimxBdiepR9YzJOaC0Ac5cF6VtoiWkEGkaoqHvy', 'Ativo', '2026-11-13'),
('9', 'Hélica', 'Varela', '2000-05-12', 'Feminino', '12345678900', '2', '06324672364623', '123456789101114', '88123456789', 'Helica@sga.com', '$2y$12$BhQahGS6UeZTue7y8m6me.L82Y5wEf6XhBfN/xaA7/vQiJv4SJsXm', 'Ativo', '2026-11-13'),
('11', 'relampago', 'marquinhos', '2000-09-02', 'Outro', '00000000000', '1', '111111111111111111111111111111', '111111111111111', '222222222222222', 'sherek@sga.com', '$2y$12$E.SJRjDWXqQrbIm7NHwSd.JELtWsNMvDI1Gj9f/2pY2gPQbAadb0O', 'Ativo', '2026-12-02');

-- Tabela pacientes
DROP TABLE IF EXISTS `pacientes`;
CREATE TABLE `pacientes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `cns` char(15) NOT NULL,
  `data_nascimento` date NOT NULL,
  `genero` varchar(20) NOT NULL,
  `cpf` char(11) NOT NULL,
  `endereco` varchar(200) NOT NULL,
  `estado_civil_id` int(11) NOT NULL,
  `telefone` varchar(15) NOT NULL,
  `email` varchar(100) NOT NULL,
  `naturalidade_id` int(11) NOT NULL,
  `nome_mae` varchar(100) NOT NULL,
  `escolaridade` varchar(50) DEFAULT NULL,
  `nome_responsavel` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cns` (`cns`),
  UNIQUE KEY `cpf` (`cpf`),
  KEY `estado_civil_id` (`estado_civil_id`),
  KEY `naturalidade_id` (`naturalidade_id`),
  CONSTRAINT `pacientes_ibfk_1` FOREIGN KEY (`estado_civil_id`) REFERENCES `estado_civil` (`id`),
  CONSTRAINT `pacientes_ibfk_2` FOREIGN KEY (`naturalidade_id`) REFERENCES `cidades` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela riscos
DROP TABLE IF EXISTS `riscos`;
CREATE TABLE `riscos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `descricao` varchar(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `descricao` (`descricao`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `riscos` (`id`, `descricao`) VALUES
('1', 'Emergência'),
('3', 'Pouco urgente'),
('2', 'Urgente');

-- Tabela tentativas_login
DROP TABLE IF EXISTS `tentativas_login`;
CREATE TABLE `tentativas_login` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(32) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `quando` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_email_quando` (`email`,`quando`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `tentativas_login` (`id`, `email`, `ip`, `quando`) VALUES
('5', 'lipe71845@gmail.com', '::1', '2026-12-07 11:04:55'),
('6', 'lipe71845@gmail.com', '::1', '2026-12-07 11:04:59');

-- Tabela triagens
DROP TABLE IF EXISTS `triagens`;
CREATE TABLE `triagens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `atendimento_id` int(11) NOT NULL,
  `enfermeiro_id` int(11) NOT NULL,
  `risco_id` int(11) NOT NULL,
  `temperatura` decimal(4,1) NOT NULL,
  `pressao_arterial` varchar(10) NOT NULL,
  `freq_cardiaca` int(11) NOT NULL,
  `freq_respiratoria` int(11) NOT NULL,
  `glicemia` int(11) NOT NULL,
  `peso` decimal(5,2) NOT NULL,
  `altura` decimal(3,2) NOT NULL,
  `imc` decimal(5,2) NOT NULL,
  `alergias` varchar(255) NOT NULL,
  `comorbidades` varchar(255) NOT NULL,
  `observacoes` varchar(500) NOT NULL,
  `data_triagem` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `atendimento_id` (`atendimento_id`),
  KEY `enfermeiro_id` (`enfermeiro_id`),
  KEY `risco_id` (`risco_id`),
  CONSTRAINT `triagens_ibfk_1` FOREIGN KEY (`atendimento_id`) REFERENCES `atendimentos` (`id`),
  CONSTRAINT `triagens_ibfk_2` FOREIGN KEY (`enfermeiro_id`) REFERENCES `funcionarios` (`id`),
  CONSTRAINT `triagens_ibfk_3` FOREIGN KEY (`risco_id`) REFERENCES `riscos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
