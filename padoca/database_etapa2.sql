USE padoca_delivery;

CREATE TABLE lojas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  tipo ENUM('padaria','cafeteria','confeitaria','doceria') NOT NULL,
  descricao VARCHAR(200) NOT NULL,
  emoji VARCHAR(8) NOT NULL DEFAULT '🥖',
  imagem VARCHAR(255) NULL,
  bairro VARCHAR(80) NOT NULL,
  cidade VARCHAR(80) NOT NULL DEFAULT 'Goiânia',
  taxa_entrega DECIMAL(6,2) NOT NULL DEFAULT 0,
  pedido_minimo DECIMAL(6,2) NOT NULL DEFAULT 0,
  tempo_min SMALLINT NOT NULL,
  tempo_max SMALLINT NOT NULL,
  nota DECIMAL(2,1) NOT NULL DEFAULT 4.5,
  avaliacoes INT NOT NULL DEFAULT 0,
  horario VARCHAR(40) NOT NULL DEFAULT '06:00 às 20:00',
  aberta TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE produtos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  loja_id INT UNSIGNED NOT NULL,
  categoria VARCHAR(60) NOT NULL,
  nome VARCHAR(120) NOT NULL,
  descricao VARCHAR(220) NOT NULL DEFAULT '',
  preco DECIMAL(8,2) NOT NULL,
  emoji VARCHAR(8) NOT NULL DEFAULT '🥐',
  imagem VARCHAR(255) NULL,
  destaque TINYINT(1) NOT NULL DEFAULT 0,
  disponivel TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (loja_id) REFERENCES lojas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE anuncios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  loja_id INT UNSIGNED NOT NULL,
  titulo VARCHAR(120) NOT NULL,
  subtitulo VARCHAR(200) NOT NULL,
  imagem VARCHAR(255) NULL,
  ordem TINYINT NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (loja_id) REFERENCES lojas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cupons (
  codigo VARCHAR(30) PRIMARY KEY,
  tipo ENUM('percentual','frete') NOT NULL,
  valor DECIMAL(5,2) NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pedidos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT UNSIGNED NOT NULL,
  loja_id INT UNSIGNED NOT NULL,
  status ENUM('recebido','preparando','a_caminho','entregue','cancelado') NOT NULL DEFAULT 'recebido',
  modo ENUM('entrega','retirada') NOT NULL DEFAULT 'entrega',
  subtotal DECIMAL(8,2) NOT NULL,
  taxa_entrega DECIMAL(6,2) NOT NULL,
  desconto DECIMAL(8,2) NOT NULL DEFAULT 0,
  cupom VARCHAR(30) NULL,
  total DECIMAL(8,2) NOT NULL,
  pagamento ENUM('pix','cartao_entrega','dinheiro') NOT NULL,
  troco_para DECIMAL(8,2) NULL,
  observacao VARCHAR(200) NULL,
  cep CHAR(8) NULL, endereco VARCHAR(160) NULL, numero VARCHAR(10) NULL, complemento VARCHAR(60) NULL,
  bairro VARCHAR(80) NULL, cidade VARCHAR(80) NULL, uf CHAR(2) NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES usuarios(id),
  FOREIGN KEY (loja_id) REFERENCES lojas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pedido_itens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT UNSIGNED NOT NULL,
  produto_id INT UNSIGNED NULL,
  nome VARCHAR(120) NOT NULL,
  preco DECIMAL(8,2) NOT NULL,
  qtd SMALLINT NOT NULL,
  obs VARCHAR(140) NULL,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== DADOS DE EXEMPLO =====
-- Fotos: Unsplash (licença livre). Onde está NULL aparece o emoji no lugar da foto.
INSERT INTO lojas (id,nome,tipo,descricao,emoji,imagem,bairro,taxa_entrega,pedido_minimo,tempo_min,tempo_max,nota,avaliacoes,horario,aberta) VALUES
(1,'Padaria Pão Quente','padaria','Pão francês de hora em hora, bolos caseiros e salgados assados.','🥖','https://unsplash.com/photos/b5kN9ClBRNU/download?force=true&w=900','Setor Bueno',4.90,15,25,40,4.8,312,'05:30 às 20:00',1),
(2,'Café do Beco','cafeteria','Cafés especiais, cappuccinos cremosos e brunch o dia todo.','☕','https://unsplash.com/photos/dfwVq6ZYPGU/download?force=true&w=900','Setor Marista',5.90,20,20,35,4.9,521,'07:00 às 21:00',1),
(3,'Confeitaria Doce Manhã','confeitaria','Bolos, tortas e docinhos feitos todo dia com ingredientes frescos.','🍰','https://unsplash.com/photos/2i9Jl3DdRYM/download?force=true&w=900','Jardim Goiás',6.90,25,35,50,4.7,188,'08:00 às 19:00',1),
(4,'Forno & Lenha','padaria','Pães artesanais de fermentação natural assados em forno a lenha.','🍞','https://unsplash.com/photos/N9WXT5QGug8/download?force=true&w=900','Setor Oeste',5.50,30,30,45,4.8,240,'06:00 às 19:00',1),
(5,'Grão Torrado Café','cafeteria','Torra própria, cafés filtrados e lanches rápidos para o dia.','☕',NULL,'Setor Universitário',3.90,12,15,30,4.6,97,'07:00 às 18:00',1),
(6,'Doceria Colher de Pau','doceria','Brigadeiros gourmet, brownies e sobremesas de pote.','🍩',NULL,'Setor Sul',4.50,18,25,40,4.5,143,'13:00 às 21:00',0);

INSERT INTO produtos (loja_id,categoria,nome,descricao,preco,emoji,imagem,destaque) VALUES
(1,'Pães','Pão francês (10 unidades)','Crocante por fora, macio por dentro, saindo do forno de hora em hora.',9.00,'🥖',NULL,1),
(1,'Pães','Pão de queijo (6 unidades)','Receita mineira, bem dourado e puxa-puxa.',14.00,'🧀',NULL,0),
(1,'Salgados','Coxinha de frango','Massa leve com recheio cremoso de frango desfiado.',8.50,'🍗',NULL,0),
(1,'Salgados','Misto quente','Pão de forma na chapa com queijo e presunto.',12.00,'🥪',NULL,0),
(1,'Bolos','Bolo de fubá (fatia)','Bolo caseiro, ótimo com café.',7.50,'🍰',NULL,0),
(1,'Bebidas','Café coado 300 ml','Café fresco, passado na hora.',6.00,'☕',NULL,0),
(1,'Bebidas','Suco de laranja 400 ml','Feito na hora, sem açúcar.',10.00,'🍊',NULL,0),
(2,'Cafés','Espresso','Dose dupla de grãos especiais.',6.50,'☕',NULL,0),
(2,'Cafés','Cappuccino cremoso','Espresso, leite vaporizado e cacau.',12.00,'☕',NULL,1),
(2,'Cafés','Latte gelado','Espresso com leite e gelo, refrescante.',14.00,'🥤',NULL,0),
(2,'Brunch','Croissant de manteiga','Massa folhada com manteiga francesa, assado todas as manhãs.',11.50,'🥐','https://unsplash.com/photos/FHEH2jQgLVk/download?force=true&w=600',1),
(2,'Brunch','Croissant de amêndoas','Recheio de creme de amêndoas e lâminas tostadas.',15.50,'🥐','https://unsplash.com/photos/eH9_kZ92LWQ/download?force=true&w=600',0),
(2,'Brunch','Croissant com geleia e mel','Servido com geleia da casa e um fio de mel.',14.00,'🍯','https://unsplash.com/photos/K_Fey0KMSqk/download?force=true&w=600',0),
(2,'Brunch','Torrada com ovos e abacate','Pão de fermentação natural, ovos mexidos e abacate.',24.00,'🥑',NULL,0),
(2,'Combos','Combo café + croissant','Cappuccino cremoso e um croissant de manteiga.',19.90,'🥐','https://unsplash.com/photos/CiVGoF0tCks/download?force=true&w=600',1),
(3,'Bolos e tortas','Bolo de cenoura com chocolate (fatia)','Cobertura generosa de brigadeiro.',12.00,'🍰',NULL,0),
(3,'Bolos e tortas','Torta de limão (fatia)','Base crocante, creme de limão e merengue.',14.00,'🍋',NULL,0),
(3,'Bolos e tortas','Red velvet (fatia)','Massa aveludada com cream cheese.',16.00,'🍰',NULL,1),
(3,'Docinhos','Caixa com 12 doces sortidos','Brigadeiros, beijinhos, cajuzinhos e tartelettes.',38.00,'🍬','https://unsplash.com/photos/2i9Jl3DdRYM/download?force=true&w=600',1),
(3,'Docinhos','Brigadeiro gourmet','Chocolate belga com granulado crocante.',4.50,'🍫',NULL,0),
(3,'Bebidas','Chocolate quente cremoso','Com chantilly e raspas de chocolate.',13.00,'☕',NULL,0),
(4,'Pães artesanais','Pão de fermentação natural (500 g)','Casca crocante e miolo úmido, 24h de fermentação.',22.00,'🍞',NULL,1),
(4,'Pães artesanais','Baguete tradicional','Assada no forno a lenha.',9.50,'🥖',NULL,0),
(4,'Pães artesanais','Ciabatta','Alveolada e leve, perfeita para sanduíches.',12.00,'🥖',NULL,0),
(4,'Pães artesanais','Focaccia de alecrim','Azeite extravirgem e flor de sal.',18.00,'🫓',NULL,0),
(4,'Folhados','Croissant tradicional','Folhado amanteigado, assado na hora.',10.00,'🥐','https://unsplash.com/photos/CiVGoF0tCks/download?force=true&w=600',0),
(4,'Bebidas','Café coado','Grãos selecionados, passado na hora.',5.50,'☕',NULL,0),
(5,'Cafés','Espresso','Torra própria, notas de chocolate.',5.50,'☕',NULL,0),
(5,'Cafés','Café coado V60 ','Método filtrado, mais leve e aromático.',11.00,'☕',NULL,0),
(5,'Cafés','Cappuccino','Equilibrado e cremoso.',10.50,'☕',NULL,1),
(5,'Cafés','Cold brew','Extraído a frio por 18 horas.',13.00,'🥤',NULL,0),
(5,'Lanches','Sanduíche natural','Frango, cenoura e requeijão no pão integral.',16.00,'🥪',NULL,0),
(5,'Lanches','Pão na chapa','Com manteiga, clássico de padaria.',7.50,'🍞',NULL,0),
(5,'Lanches','Pão de queijo (6 unidades)','Quentinho, direto do forno.',13.00,'🧀',NULL,0),
(5,'Lanches','Bolo caseiro (fatia)','Sabor do dia, pergunte nas observações.',8.00,'🍰',NULL,0),
(6,'Doces','Brigadeiro gourmet','Chocolate 50% cacau.',4.00,'🍫',NULL,1),
(6,'Doces','Brownie','Úmido por dentro, casquinha crocante.',9.50,'🍫',NULL,0),
(6,'Doces','Pote da felicidade','Camadas de bolo, creme e frutas.',16.00,'🍨',NULL,0),
(6,'Doces','Cookie de chocolate','Pedaços generosos de chocolate.',8.00,'🍪',NULL,0);

INSERT INTO anuncios (loja_id,titulo,subtitulo,imagem,ordem) VALUES
(1,'Pão quentinho saindo agora','Pão francês e pão de queijo toda hora, direto do forno.','https://unsplash.com/photos/b5kN9ClBRNU/download?force=true&w=1400',1),
(2,'Combo café + croissant por R$ 19,90','Comece a manhã no Café do Beco.','https://unsplash.com/photos/K_Fey0KMSqk/download?force=true&w=1400',2),
(3,'Caixa de doces para dividir','12 doces sortidos, fresquinhos, da Doce Manhã.','https://unsplash.com/photos/2i9Jl3DdRYM/download?force=true&w=1400',3);

INSERT INTO cupons (codigo,tipo,valor) VALUES ('PADOCA10','percentual',10),('FRETEGRATIS','frete',0);
