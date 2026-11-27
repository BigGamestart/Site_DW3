CREATE DATABASE IF NOT EXISTS padoca_delivery CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE padoca_delivery;

CREATE TABLE usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('cliente','entregador') NOT NULL,
  nome VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  telefone VARCHAR(15) NOT NULL,
  cpf CHAR(11) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE clientes (
  usuario_id INT UNSIGNED PRIMARY KEY,
  cep CHAR(8) NOT NULL,
  endereco VARCHAR(160) NOT NULL,
  numero VARCHAR(10) NOT NULL,
  complemento VARCHAR(60) NULL,
  bairro VARCHAR(80) NOT NULL,
  cidade VARCHAR(80) NOT NULL,
  uf CHAR(2) NOT NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE entregadores (
  usuario_id INT UNSIGNED PRIMARY KEY,
  cnh VARCHAR(11) NULL,
  veiculo ENUM('bicicleta','moto','carro') NOT NULL,
  placa VARCHAR(8) NULL,
  cidade VARCHAR(80) NOT NULL,
  status ENUM('pendente','aprovado','bloqueado') NOT NULL DEFAULT 'pendente',
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recuperacao_senha (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expira_em DATETIME NOT NULL,
  usado TINYINT(1) NOT NULL DEFAULT 0,
  INDEX (token_hash),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;
