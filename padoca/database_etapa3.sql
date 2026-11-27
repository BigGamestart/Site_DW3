USE padoca_delivery;

-- Dados do entregador: status online, recebimento (Pix) e preferências
ALTER TABLE entregadores
  ADD online TINYINT(1) NOT NULL DEFAULT 0,
  ADD pix_tipo ENUM('cpf','telefone','email','aleatoria') NULL,
  ADD pix_chave VARCHAR(100) NULL,
  ADD raio_km TINYINT UNSIGNED NOT NULL DEFAULT 8,
  ADD som_alerta TINYINT(1) NOT NULL DEFAULT 1,
  ADD meta_diaria DECIMAL(7,2) NOT NULL DEFAULT 100.00;

-- Endereço da loja (usado na rota de coleta)
ALTER TABLE lojas ADD endereco VARCHAR(160) NOT NULL DEFAULT '';
UPDATE lojas SET endereco = 'Rua 9, 410'                 WHERE id = 1;
UPDATE lojas SET endereco = 'Avenida T-4, 1250'          WHERE id = 2;
UPDATE lojas SET endereco = 'Alameda das Rosas, 95'      WHERE id = 3;
UPDATE lojas SET endereco = 'Rua 1137, 220'              WHERE id = 4;
UPDATE lojas SET endereco = 'Avenida Universitária, 880' WHERE id = 5;
UPDATE lojas SET endereco = 'Rua 90, 305'                WHERE id = 6;

-- Quem entrega cada pedido, tempos e quanto o entregador ganha
ALTER TABLE pedidos
  ADD entregador_id INT UNSIGNED NULL,
  ADD aceito_em DATETIME NULL,
  ADD coletado_em DATETIME NULL,
  ADD entregue_em DATETIME NULL,
  ADD ganho_entregador DECIMAL(8,2) NULL,
  ADD distancia_km DECIMAL(4,1) NULL,
  ADD INDEX idx_entregador (entregador_id, status),
  ADD FOREIGN KEY (entregador_id) REFERENCES usuarios(id);

-- Saques (repasses) do entregador
CREATE TABLE saques (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entregador_id INT UNSIGNED NOT NULL,
  valor DECIMAL(8,2) NOT NULL,
  pix_tipo VARCHAR(20) NULL,
  pix_chave VARCHAR(100) NOT NULL,
  status ENUM('solicitado','pago') NOT NULL DEFAULT 'solicitado',
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (entregador_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Para aprovar um entregador manualmente (até existir o painel administrativo):
-- UPDATE entregadores SET status = 'aprovado' WHERE usuario_id = (SELECT id FROM usuarios WHERE email = 'email@do.entregador');
