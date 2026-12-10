-- Cria o banco do sistema, as tabelas e os dados iniciais.
CREATE DATABASE IF NOT EXISTS sga_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sga_db;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cargos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL UNIQUE,
  perfil ENUM('Administrador','Recepcionista','Enfermeiro','Medico') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS riscos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  descricao VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS estado_civil (
  id INT AUTO_INCREMENT PRIMARY KEY,
  descricao VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS estados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(60) NOT NULL UNIQUE,
  sigla CHAR(2) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cidades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  estado_id INT NOT NULL,
  UNIQUE KEY uq_cidade_estado (nome, estado_id),
  FOREIGN KEY (estado_id) REFERENCES estados(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS funcionarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(80) NOT NULL,
  sobrenome VARCHAR(100) NOT NULL,
  data_nascimento DATE NOT NULL,
  genero VARCHAR(20) NOT NULL,
  cpf CHAR(11) NOT NULL UNIQUE,
  cargo_id INT NOT NULL,
  numero_conselho VARCHAR(30) NOT NULL,
  cns CHAR(15) NOT NULL UNIQUE,
  celular VARCHAR(15) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  status ENUM('Ativo','Inativo') NOT NULL DEFAULT 'Ativo',
  data_cadastro DATE NOT NULL,
  FOREIGN KEY (cargo_id) REFERENCES cargos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pacientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  cns CHAR(15) NOT NULL UNIQUE,
  data_nascimento DATE NOT NULL,
  genero VARCHAR(20) NOT NULL,
  cpf CHAR(11) NOT NULL UNIQUE,
  endereco VARCHAR(200) NOT NULL,
  estado_civil_id INT NOT NULL,
  telefone VARCHAR(15) NOT NULL,
  email VARCHAR(100) NOT NULL,
  naturalidade_id INT NOT NULL,
  nome_mae VARCHAR(100) NOT NULL,
  escolaridade VARCHAR(50) NULL,
  nome_responsavel VARCHAR(100) NULL,
  FOREIGN KEY (estado_civil_id) REFERENCES estado_civil(id),
  FOREIGN KEY (naturalidade_id) REFERENCES cidades(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS atendimentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  paciente_id INT NOT NULL,
  data_abertura DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status ENUM('Aguardando triagem','Aguardando consulta','Finalizado') NOT NULL DEFAULT 'Aguardando triagem',
  FOREIGN KEY (paciente_id) REFERENCES pacientes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS triagens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  atendimento_id INT NOT NULL UNIQUE,
  enfermeiro_id INT NOT NULL,
  risco_id INT NOT NULL,
  temperatura DECIMAL(4,1) NOT NULL,
  pressao_arterial VARCHAR(10) NOT NULL,
  freq_cardiaca INT NOT NULL,
  freq_respiratoria INT NOT NULL,
  glicemia INT NOT NULL,
  peso DECIMAL(5,2) NOT NULL,
  altura DECIMAL(3,2) NOT NULL,
  imc DECIMAL(5,2) NOT NULL,
  alergias VARCHAR(255) NOT NULL,
  comorbidades VARCHAR(255) NOT NULL,
  observacoes VARCHAR(500) NOT NULL,
  data_triagem DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id),
  FOREIGN KEY (enfermeiro_id) REFERENCES funcionarios(id),
  FOREIGN KEY (risco_id) REFERENCES riscos(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  atendimento_id INT NOT NULL UNIQUE,
  medico_id INT NOT NULL,
  queixa_principal VARCHAR(255) NOT NULL,
  relato_anamnese TEXT NOT NULL,
  cid VARCHAR(10) NOT NULL,
  diagnostico VARCHAR(255) NOT NULL,
  relato_diagnostico TEXT NOT NULL,
  medicamento_tratamento TEXT NOT NULL,
  data_atendimento DATE NOT NULL,
  horario_final TIME NOT NULL,
  FOREIGN KEY (atendimento_id) REFERENCES atendimentos(id),
  FOREIGN KEY (medico_id) REFERENCES funcionarios(id)
) ENGINE=InnoDB;

INSERT IGNORE INTO cargos (nome, perfil) VALUES
  ('Administrador','Administrador'),('Recepcionista','Recepcionista'),
  ('Enfermeiro(a)','Enfermeiro'),('Médico(a)','Medico');

INSERT IGNORE INTO riscos (descricao) VALUES ('Emergência'),('Urgente'),('Pouco urgente');

INSERT IGNORE INTO estado_civil (descricao) VALUES
  ('Solteiro(a)'),('Casado(a)'),('União estável'),('Divorciado(a)'),('Viúvo(a)');

INSERT IGNORE INTO estados (nome, sigla) VALUES
  ('Acre','AC'),('Alagoas','AL'),('Amapá','AP'),('Amazonas','AM'),('Bahia','BA'),('Ceará','CE'),
  ('Distrito Federal','DF'),('Espírito Santo','ES'),('Goiás','GO'),('Maranhão','MA'),
  ('Mato Grosso','MT'),('Mato Grosso do Sul','MS'),('Minas Gerais','MG'),('Pará','PA'),
  ('Paraíba','PB'),('Paraná','PR'),('Pernambuco','PE'),('Piauí','PI'),('Rio de Janeiro','RJ'),
  ('Rio Grande do Norte','RN'),('Rio Grande do Sul','RS'),('Rondônia','RO'),('Roraima','RR'),
  ('Santa Catarina','SC'),('São Paulo','SP'),('Sergipe','SE'),('Tocantins','TO');

INSERT IGNORE INTO cidades (nome, estado_id)
SELECT c.nome, e.id FROM estados e
  JOIN (SELECT 'Fortaleza' AS nome UNION ALL SELECT 'Caucaia' UNION ALL SELECT 'Maracanaú'
        UNION ALL SELECT 'Juazeiro do Norte' UNION ALL SELECT 'Sobral') c
 WHERE e.sigla = 'CE';

INSERT IGNORE INTO funcionarios
  (nome, sobrenome, data_nascimento, genero, cpf, cargo_id, numero_conselho, cns, celular, email, senha, status, data_cadastro)
SELECT 'Administrador','SGA','1990-01-01','Outro','00000000000', c.id,'N/A','000000000000000','00000000000',
       'admin@sga.com','$2y$12$ppeT4cxfxZBj.R6Wz6kHWORSwrC24SadnreM2YsIxiyUU1nVsVzje','Ativo',CURDATE()
  FROM cargos c WHERE c.nome = 'Administrador';
