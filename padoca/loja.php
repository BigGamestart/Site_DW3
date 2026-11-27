<?php
require __DIR__ . '/includes/app.php';
exigir_cliente();
$id = (int)($_GET['id'] ?? 0);
$q = db()->prepare('SELECT * FROM lojas WHERE id = ?');
$q->execute([$id]);
$loja = $q->fetch();
if (!$loja) { header('Location: home.php'); exit; }

$q = db()->prepare('SELECT * FROM produtos WHERE loja_id = ? AND disponivel = 1 ORDER BY id');
$q->execute([$id]);
$grupos = [];
$json = [];
foreach ($q->fetchAll() as $p) {
    $grupos[$p['categoria']][] = $p;
    $json[$p['id']] = ['id' => (int)$p['id'], 'nome' => $p['nome'], 'descricao' => $p['descricao'], 'preco' => (float)$p['preco'], 'imagem' => $p['imagem'], 'emoji' => $p['emoji']];
}
app_header($loja['nome'], 'loja');
?>
<div class="wrap">
  <a class="voltar" href="home.php">&larr; Todas as lojas</a>
  <section class="loja-head">
    <div class="loja-capa"><?= foto($loja['imagem'], $loja['emoji'], $loja['nome'], 'wide') ?></div>
    <div class="loja-info">
      <span class="avatar avatar-lg"><?= e($loja['emoji']) ?></span>
      <div class="loja-tit">
        <h1><?= e($loja['nome']) ?></h1>
        <p><?= e($loja['descricao']) ?></p>
        <ul class="meta">
          <li class="star"><?= $loja['avaliacoes'] > 0 ? '★ ' . number_format($loja['nota'], 1, ',', '') . ' (' . (int)$loja['avaliacoes'] . ' avaliações)' : 'Loja nova' ?></li>
          <li><?= (int)$loja['tempo_min'] ?>–<?= (int)$loja['tempo_max'] ?> min</li>
          <li>Entrega <?= brl($loja['taxa_entrega']) ?></li>
          <li>Pedido mínimo <?= brl($loja['pedido_minimo']) ?></li>
          <li><?= e($loja['bairro']) ?>, <?= e($loja['horario']) ?></li>
        </ul>
      </div>
      <span class="pill <?= $loja['aberta'] ? 'ok' : 'off' ?>"><?= $loja['aberta'] ? 'Aberta agora' : 'Fechada no momento' ?></span>
      <button type="button" class="btn btn-ghost chat-open" id="chat-open">Conversar com a loja</button>
    </div>
  </section>

  <?php if (!$loja['aberta']): ?><div class="alert alert-err">Esta loja está fechada agora. Você pode ver o cardápio, mas não dá para fazer pedidos.</div><?php endif; ?>

  <?php if (!$grupos): ?>
    <div class="vazio"><b>Cardápio em montagem.</b><p>Volte em breve para ver os produtos desta loja.</p></div>
  <?php else: ?>
  <nav class="tabs" aria-label="Categorias">
    <?php $i = 0; foreach ($grupos as $cat => $_): ?><a href="#cat-<?= $i++ ?>"><?= e($cat) ?></a><?php endforeach; ?>
  </nav>
  <?php $i = 0; foreach ($grupos as $cat => $lista): ?>
  <section class="sec" id="cat-<?= $i++ ?>">
    <h2 class="sec-sub"><?= e($cat) ?></h2>
    <div class="prod-grid">
      <?php foreach ($lista as $p): ?>
        <button type="button" class="prod" id="produto-<?= (int)$p['id'] ?>" data-id="<?= (int)$p['id'] ?>" <?= $loja['aberta'] ? '' : 'disabled' ?>>
          <span class="prod-txt">
            <b><?= e($p['nome']) ?></b>
            <small><?= e($p['descricao']) ?></small>
            <span class="preco"><?= brl($p['preco']) ?></span>
          </span>
          <?= foto($p['imagem'], $p['emoji'], $p['nome'], 'sq') ?>
        </button>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endforeach; endif; ?>
</div>

<div class="modal" id="modal" hidden>
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="m-nome">
    <button type="button" class="x modal-x" id="modal-close" aria-label="Fechar">&times;</button>
    <div class="modal-img" id="m-img"></div>
    <div class="modal-body">
      <h3 id="m-nome"></h3>
      <p id="m-desc" class="sub"></p>
      <b class="preco" id="m-preco"></b>
      <label for="m-obs">Alguma observação? <span class="opt">(opcional)</span></label>
      <textarea id="m-obs" maxlength="140" rows="2" placeholder="Ex.: sem açúcar, fatiar o pão ao meio"></textarea>
    </div>
    <div class="modal-foot">
      <div class="stepper"><button type="button" id="m-menos" aria-label="Diminuir">&minus;</button><output id="m-qtd">1</output><button type="button" id="m-mais" aria-label="Aumentar">+</button></div>
      <button type="button" class="btn" id="m-add">Adicionar <span id="m-total"></span></button>
    </div>
  </div>
</div>
<div class="chat-pop" id="chat-pop" hidden>
  <div class="chat-pop-top"><b>Chat com <?= e($loja['nome']) ?></b><button type="button" class="x" id="chat-x" aria-label="Fechar chat">&times;</button></div>
  <div class="chat" data-loja="<?= (int)$loja['id'] ?>" data-api="api/chat.php"></div>
</div>
<script type="application/json" id="produtos-data"><?= json_encode($json, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php app_footer();
