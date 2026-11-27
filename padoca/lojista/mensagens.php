<?php
require __DIR__ . '/../includes/lojista.php';
$L = exigir_lojista();
$lid = (int)$L['id'];
$sel = (int)($_GET['cliente'] ?? 0);

$q = db()->prepare("SELECT u.id, u.nome,
        (SELECT texto FROM mensagens WHERE loja_id = :l1 AND cliente_id = u.id ORDER BY id DESC LIMIT 1) AS ultima,
        (SELECT COUNT(*) FROM mensagens WHERE loja_id = :l2 AND cliente_id = u.id AND autor = 'cliente' AND lida = 0) AS nao_lidas,
        (SELECT MAX(id) FROM mensagens WHERE loja_id = :l3 AND cliente_id = u.id) AS ult_id
    FROM usuarios u WHERE u.tipo = 'cliente' AND (
        EXISTS (SELECT 1 FROM mensagens m WHERE m.loja_id = :l4 AND m.cliente_id = u.id)
        OR EXISTS (SELECT 1 FROM pedidos p WHERE p.loja_id = :l5 AND p.cliente_id = u.id AND p.status IN ('recebido','preparando','a_caminho')))
    ORDER BY COALESCE(ult_id, 0) DESC, u.id DESC LIMIT 60");
$q->execute([':l1' => $lid, ':l2' => $lid, ':l3' => $lid, ':l4' => $lid, ':l5' => $lid]);
$convs = $q->fetchAll();

// Permite abrir conversa com um cliente que tem pedido, mesmo sem mensagens ainda
$atual = null;
foreach ($convs as $c) if ((int)$c['id'] === $sel) $atual = $c;
if ($sel && !$atual) {
    $q = db()->prepare("SELECT u.id, u.nome FROM usuarios u WHERE u.id = ? AND u.tipo = 'cliente' AND EXISTS (SELECT 1 FROM pedidos p WHERE p.loja_id = ? AND p.cliente_id = u.id)");
    $q->execute([$sel, $lid]); $atual = $q->fetch() ?: null;
    if ($atual) array_unshift($convs, $atual + ['ultima' => null, 'nao_lidas' => 0]);
}

loj_header('Chat', 'mensagens', $L);
?>
<h1 class="title">Chat com clientes</h1>
<div class="conv-layout <?= $atual ? 'com-chat' : '' ?>">
  <aside class="card conv-lista">
    <?php if (!$convs): ?><p class="sub">Nenhuma conversa ainda. Quando um cliente escrever para a loja, ela aparece aqui.</p>
    <?php else: foreach ($convs as $c): ?>
      <a class="conv <?= $atual && (int)$atual['id'] === (int)$c['id'] ? 'on' : '' ?>" href="?cliente=<?= (int)$c['id'] ?>">
        <span class="avatar"><?= e(mb_strtoupper(mb_substr($c['nome'], 0, 1))) ?></span>
        <span class="t-main"><b><?= e($c['nome']) ?></b><small><?= $c['ultima'] ? e(mb_strimwidth($c['ultima'], 0, 40, '...')) : 'Sem mensagens' ?></small></span>
        <?= !empty($c['nao_lidas']) ? '<em class="nb">' . (int)$c['nao_lidas'] . '</em>' : '' ?>
      </a>
    <?php endforeach; endif; ?>
  </aside>
  <section class="card conv-chat">
    <?php if (!$atual): ?>
      <div class="vazio"><b>Selecione uma conversa</b><p>Responda dúvidas, avise sobre atrasos e combine detalhes do pedido.</p></div>
    <?php else: ?>
      <div class="head-row"><h2><?= e($atual['nome']) ?></h2><a class="voltar-conv" href="mensagens.php">&larr; Conversas</a></div>
      <div class="chat" data-cliente="<?= (int)$atual['id'] ?>" data-api="../api/chat.php"></div>
    <?php endif; ?>
  </section>
</div>
<?php loj_footer();
