<?php
require __DIR__ . '/includes/app.php';
$u = exigir_cliente();
$q = db()->prepare('SELECT p.*, l.nome AS loja_nome, l.emoji, (SELECT SUM(qtd) FROM pedido_itens WHERE pedido_id = p.id) AS qtd_itens
                    FROM pedidos p JOIN lojas l ON l.id = p.loja_id WHERE p.cliente_id = ? ORDER BY p.id DESC');
$q->execute([$u['id']]);
$lista = $q->fetchAll();
app_header('Meus pedidos', 'pedidos');
?>
<div class="wrap narrow">
  <h1 class="sec-title">Meus pedidos</h1>
  <?php if (!$lista): ?>
    <div class="vazio"><b>Você ainda não fez nenhum pedido.</b><p>Que tal começar com um café e um pão quentinho?</p><a class="btn" href="home.php">Ver lojas</a></div>
  <?php else: foreach ($lista as $p): ?>
    <a class="pedido-row" href="pedido.php?id=<?= (int)$p['id'] ?>">
      <span class="avatar"><?= e($p['emoji']) ?></span>
      <span class="pr-main"><b><?= e($p['loja_nome']) ?></b><small>Pedido #<?= (int)$p['id'] ?>, <?= date('d/m/Y H:i', strtotime($p['criado_em'])) ?>, <?= (int)$p['qtd_itens'] ?> <?= $p['qtd_itens'] == 1 ? 'item' : 'itens' ?></small></span>
      <span class="pr-end"><b><?= brl($p['total']) ?></b><span class="pill <?= $p['status'] === 'cancelado' ? 'off' : ($p['status'] === 'entregue' ? 'done' : 'ok') ?>"><?= e(STATUS[$p['status']]) ?></span></span>
    </a>
  <?php endforeach; endif; ?>
</div>
<?php app_footer();
