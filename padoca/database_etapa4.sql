USE padoca_delivery;

-- Novo tipo de conta: lojista (dono da loja)
ALTER TABLE usuarios MODIFY tipo ENUM('cliente','entregador','lojista') NOT NULL;

-- Loja passa a ter dono, CNPJ e endereço completo
ALTER TABLE lojas
  ADD dono_id INT UNSIGNED NULL,
  ADD cnpj CHAR(14) NULL,
  ADD cep CHAR(8) NULL,
  ADD uf CHAR(2) NOT NULL DEFAULT 'GO',
  ADD criado_em TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  ADD UNIQUE KEY uq_dono (dono_id),
  ADD FOREIGN KEY (dono_id) REFERENCES usuarios(id);

-- Pedido: quando ficou pronto e motivo de cancelamento
ALTER TABLE pedidos
  ADD pronto_em DATETIME NULL,
  ADD cancelado_motivo VARCHAR(200) NULL;

-- Cupons por loja (loja_id NULL = cupom geral da plataforma)
ALTER TABLE cupons
  ADD loja_id INT UNSIGNED NULL,
  ADD minimo DECIMAL(8,2) NOT NULL DEFAULT 0,
  ADD FOREIGN KEY (loja_id) REFERENCES lojas(id) ON DELETE CASCADE;

-- Chat entre cliente e loja (uma conversa por cliente + loja)
CREATE TABLE mensagens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  loja_id INT UNSIGNED NOT NULL,
  cliente_id INT UNSIGNED NOT NULL,
  autor ENUM('cliente','loja') NOT NULL,
  texto VARCHAR(500) NOT NULL,
  lida TINYINT(1) NOT NULL DEFAULT 0,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_conversa (loja_id, cliente_id, id),
  FOREIGN KEY (loja_id) REFERENCES lojas(id) ON DELETE CASCADE,
  FOREIGN KEY (cliente_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- As 6 lojas de exemplo não têm dono. Para administrar uma delas com uma conta de lojista:
-- UPDATE lojas SET dono_id = (SELECT id FROM usuarios WHERE email = 'email@do.lojista') WHERE id = 1;
-- (cada lojista só pode ter 1 loja; se ele já criou a dele no cadastro, apague-a antes)
