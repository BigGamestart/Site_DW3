<?php
require __DIR__ . '/../includes/lojista.php';
$L = exigir_lojista();
$lid = (int)$L['id'];

$abas = ['novos' => 'Novos', 'preparo' => 'Em preparo', 'prontos' => 'Prontos / saiu', 'historico' => 'Histórico'];
$aba = isset($abas[$_GET['aba'] ?? '']) ? $_GET['aba'] : 'novos';
$where = ['novos' => "p.status = 'recebido'",
          'preparo' => "p.status = 'preparando' AND p.pronto_em IS NULL",
          'prontos' => "(p.status = 'preparando' AND p.pronto_em IS NOT NULL) OR p.status = 'a_caminho'",
          'historico' => "p.status IN ('entregue','cancelado')"][$aba];

$q = db()->prepare("SELECT COALESCE(SUM(status='recebido'),0) AS novos, COALESCE(SUM(status='preparando' AND pronto_em IS NULL),0) AS preparo,
                    COALESCE(SUM((status='preparando' AND pronto_em IS NOT NULL) OR status='a_caminho'),0) AS prontos FROM pedidos WHERE loja_id = ?");
$q->execute([$lid]);
$cont = $q->fetch();

$q = db()->prepare("SELECT p.*, u.nome AS cliente_nome, ue.nome AS entregador_nome FROM pedidos p JOIN usuarios u ON u.id = p.cliente_id
                    LEFT JOIN usuarios ue ON ue.id = p.entregador_id WHERE p.loja_id = ? AND ($where) ORDER BY p.id " . ($aba === 'historico' ? 'DESC LIMIT 40' : 'ASC'));
$q->execute([$lid]);
$pedidos = $q->fetchAll();
$itens = [];
if ($pedidos) {
    $ids = array_column($pedidos, 'id');
    $s = db()->prepare('SELECT * FROM pedido_itens WHERE pedido_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
    $s->execute($ids);
    foreach ($s->fetchAll() as $i) $itens[$i['pedido_id']][] = $i;
}

loj_header('Pedidos', 'pedidos', $L);
?>
<div class="head-row"><h1 class="title">Pedidos</h1><span class="sub">Atualiza sozinho a cada 15 segundos</span></div>
<div class="chips tabs-st">
  <?php foreach ($abas as $k => $l): ?>
    <a class="chip <?= $aba === $k ? 'on' : '' ?>" href="?aba=<?= $k ?>"><?= $l ?><?= isset($cont[$k]) && $cont[$k] > 0 ? ' <em class="nb">' . (int)$cont[$k] . '</em>' : '' ?></a>
  <?php endforeach; ?>
</div>

<div id="lista" data-n="<?= (int)$cont['novos'] ?>" data-aba="<?= $aba ?>">
<?php if (!$pedidos): ?>
  <div class="vazio"><b>Nada por aqui</b><p><?= $aba === 'novos' ? ($L['aberta'] ? 'Quando chegar um pedido novo você é avisado com um som.' : 'Sua loja está fechada. Abra a loja no topo da tela para receber pedidos.') : 'Nenhum pedido nesta aba.' ?></p></div>
<?php else: foreach ($pedidos as $p): $entrega = $p['modo'] === 'entrega'; ?>
  <article class="pedido">
    <header>
      <div><b>Pedido #<?= (int)$p['id'] ?></b> <span class="pill <?= $entrega ? 'ok' : 'off' ?>"><?= $entrega ? 'Entrega' : 'Retirada' ?></span>
        <small><?= date('d/m H:i', strtotime($p['criado_em'])) ?>, <?= e($p['cliente_nome']) ?></small></div>
      <b class="preco"><?= brl($p['total']) ?></b>
    </header>
    <ul class="itens">
      <?php foreach ($itens[$p['id']] ?? [] as $i): ?><li><b><?= (int)$i['qtd'] ?>×</b> <?= e($i['nome']) ?><?php if ($i['obs']): ?><small>Obs.: <?= e($i['obs']) ?></small><?php endif; ?></li><?php endforeach; ?>
    </ul>
    <ul class="meta">
      <li>Pagamento: <?= e(PAGAMENTOS[$p['pagamento']]) ?></li>
      <li>Subtotal <?= brl($p['subtotal']) ?><?= $p['desconto'] > 0 ? ', desconto ' . brl($p['desconto']) : '' ?></li>
      <?php if ($entrega): ?><li>Destino: <?= e($p['bairro']) ?></li><?php endif; ?>
    </ul>
    <?php if ($p['observacao']): ?><p class="obs">Observação do cliente: <?= e($p['observacao']) ?></p><?php endif; ?>
    <?php if ($p['status'] === 'cancelado' && $p['cancelado_motivo']): ?><p class="obs">Motivo do cancelamento: <?= e($p['cancelado_motivo']) ?></p><?php endif; ?>
    <?php if ($entrega && $p['entregador_nome'] && in_array($p['status'], ['preparando', 'a_caminho', 'entregue'], true)): ?>
      <p class="sub">Entregador: <b><?= e($p['entregador_nome']) ?></b> (<?= $p['status'] === 'preparando' ? 'indo até a loja' : ($p['status'] === 'a_caminho' ? 'saiu com o pedido' : 'entregou') ?>)</p>
    <?php elseif ($entrega && in_array($p['status'], ['recebido', 'preparando'], true)): ?>
      <p class="sub">Ainda sem entregador. Assim que um aceitar, ele aparece aqui.</p>
    <?php endif; ?>

    <div class="acoes">
      <?php if ($p['status'] === 'recebido'): ?>
        <button type="button" class="btn" data-acao="aceitar" data-id="<?= (int)$p['id'] ?>">Aceitar pedido</button>
        <button type="button" class="btn btn-ghost" data-cancelar="<?= (int)$p['id'] ?>">Recusar</button>
      <?php elseif ($p['status'] === 'preparando' && !$p['pronto_em']): ?>
        <button type="button" class="btn" data-acao="pronto" data-id="<?= (int)$p['id'] ?>"><?= $entrega ? 'Pedido pronto para coleta' : 'Pronto para retirada' ?></button>
        <button type="button" class="btn btn-ghost" data-cancelar="<?= (int)$p['id'] ?>">Cancelar</button>
      <?php elseif ($p['status'] === 'a_caminho' && !$entrega): ?>
        <button type="button" class="btn" data-acao="retirado" data-id="<?= (int)$p['id'] ?>">Cliente retirou o pedido</button>
      <?php elseif ($p['status'] === 'preparando'): ?>
        <span class="pill ok">Pronto, aguardando o entregador</span>
      <?php endif; ?>
      <a class="btn btn-ghost" href="mensagens.php?cliente=<?= (int)$p['cliente_id'] ?>">Falar com o cliente</a>
    </div>
  </article>
<?php endforeach; endif; ?>
</div>
<?php loj_footer();
