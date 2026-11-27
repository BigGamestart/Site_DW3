<?php
require __DIR__ . '/includes/app.php';
$u = exigir_cliente();
$id = (int)($_GET['id'] ?? 0);
$q = db()->prepare('SELECT p.*, l.nome AS loja_nome, l.emoji AS loja_emoji, l.bairro AS loja_bairro FROM pedidos p JOIN lojas l ON l.id = p.loja_id WHERE p.id = ? AND p.cliente_id = ?');
$q->execute([$id, $u['id']]);
$p = $q->fetch();
if (!$p) { header('Location: pedidos.php'); exit; }
$q = db()->prepare('SELECT * FROM pedido_itens WHERE pedido_id = ?');
$q->execute([$id]);
$itens = $q->fetchAll();
$ent = null;
if ($p['entregador_id']) {
    $qe = db()->prepare('SELECT u.nome, u.telefone, e.veiculo, e.placa FROM usuarios u JOIN entregadores e ON e.usuario_id = u.id WHERE u.id = ?');
    $qe->execute([$p['entregador_id']]);
    $ent = $qe->fetch();
}

$etapas = $p['modo'] === 'entrega'
    ? ['recebido' => 'Pedido recebido', 'preparando' => 'Em preparo', 'a_caminho' => 'Saiu para entrega', 'entregue' => 'Entregue']
    : ['recebido' => 'Pedido recebido', 'preparando' => 'Em preparo', 'a_caminho' => 'Pronto para retirar', 'entregue' => 'Retirado'];
$atual = array_search($p['status'], array_keys($etapas), true);
$codigoPix = 'PADOCA' . str_pad((string)$p['id'], 6, '0', STR_PAD_LEFT) . strtoupper(substr(hash('sha256', $p['id'] . $p['criado_em']), 0, 24));

app_header('Pedido #' . $p['id'], 'pedido');
?>
<div class="wrap narrow">
  <a class="voltar" href="pedidos.php">&larr; Meus pedidos</a>
  <?php if (isset($_GET['novo'])): ?>
    <div class="alert alert-ok"><b>Pedido enviado!</b> A <?= e($p['loja_nome']) ?> já recebeu e vai começar a preparar.</div>
  <?php endif; ?>
  <h1 class="sec-title">Pedido #<?= (int)$p['id'] ?> <span class="pill <?= $p['status'] === 'cancelado' ? 'off' : 'ok' ?>"><?= e(STATUS[$p['status']]) ?></span></h1>
  <?php if ($p['status'] === 'cancelado' && $p['cancelado_motivo']): ?><div class="alert alert-err">Motivo do cancelamento: <?= e($p['cancelado_motivo']) ?></div><?php endif; ?>

  <?php if ($p['status'] !== 'cancelado'): ?>
  <ol class="timeline">
    <?php $i = 0; foreach ($etapas as $k => $l): ?>
      <li class="<?= $i < $atual ? 'done' : ($i === $atual ? 'now' : '') ?>"><span class="dot"></span><b><?= e($l) ?></b></li>
    <?php $i++; endforeach; ?>
  </ol>
  <?php endif; ?>

  <?php if ($ent && !in_array($p['status'], ['entregue', 'cancelado'], true)): ?>
  <section class="co-box">
    <h2>Seu entregador</h2>
    <p><b><?= e($ent['nome']) ?></b>, de <?= e(['moto' => 'moto', 'bicicleta' => 'bicicleta', 'carro' => 'carro'][$ent['veiculo']]) ?><?= $ent['placa'] ? ' (placa ' . e($ent['placa']) . ')' : '' ?></p>
    <?php if ($p['modo'] === 'entrega'): ?>
      <p class="sub" style="margin-top:8px">Código de entrega: informe ao entregador quando ele chegar.</p>
      <div class="pixbox"><code style="font-size:1.6rem;letter-spacing:.35em;text-align:center"><?= e(pin_entrega($p)) ?></code></div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($p['pagamento'] === 'pix' && $p['status'] !== 'cancelado'): ?>
  <section class="co-box">
    <h2>Pagamento por Pix</h2>
    <p class="sub">Copie o código abaixo e cole no app do seu banco. (Código de demonstração: a integração com o provedor de Pix entra numa próxima etapa.)</p>
    <div class="pixbox"><code id="pix-code"><?= e($codigoPix) ?></code><button type="button" class="btn btn-ghost" data-copy="#pix-code">Copiar código</button></div>
  </section>
  <?php endif; ?>

  <section class="co-box">
    <h2><?= e($p['loja_nome']) ?></h2>
    <ul class="co-itens">
      <?php foreach ($itens as $it): ?>
        <li><span class="thumb-ph"></span><span><b><?= (int)$it['qtd'] ?>× <?= e($it['nome']) ?></b><?php if ($it['obs']): ?><small><?= e($it['obs']) ?></small><?php endif; ?></span><span><?= brl($it['qtd'] * $it['preco']) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <dl class="totais">
      <div><dt>Subtotal</dt><dd><?= brl($p['subtotal']) ?></dd></div>
      <div><dt>Taxa de entrega</dt><dd><?= brl($p['taxa_entrega']) ?></dd></div>
      <?php if ($p['desconto'] > 0): ?><div class="desc"><dt>Desconto <?= e($p['cupom']) ?></dt><dd>&minus; <?= brl($p['desconto']) ?></dd></div><?php endif; ?>
      <div class="total"><dt>Total</dt><dd><?= brl($p['total']) ?></dd></div>
    </dl>
  </section>

  <section class="co-box">
    <h2>Conversar com <?= e($p['loja_nome']) ?></h2>
    <div class="chat" data-loja="<?= (int)$p['loja_id'] ?>" data-api="api/chat.php"></div>
  </section>

  <section class="co-box info2">
    <div><h3><?= $p['modo'] === 'entrega' ? 'Entrega em' : 'Retirada em' ?></h3>
      <p><?php if ($p['modo'] === 'entrega'): ?><?= e($p['endereco']) ?>, <?= e($p['numero']) ?><?= $p['complemento'] ? ' (' . e($p['complemento']) . ')' : '' ?><br><?= e($p['bairro']) ?>, <?= e($p['cidade']) ?>/<?= e($p['uf']) ?><?php else: ?><?= e($p['loja_nome']) ?>, <?= e($p['loja_bairro']) ?><?php endif; ?></p></div>
    <div><h3>Pagamento</h3><p><?= e(PAGAMENTOS[$p['pagamento']]) ?><?= $p['troco_para'] ? '<br>Troco para ' . brl($p['troco_para']) : '' ?></p></div>
    <?php if ($p['observacao']): ?><div><h3>Observações</h3><p><?= e($p['observacao']) ?></p></div><?php endif; ?>
  </section>
</div>
<?php app_footer();
