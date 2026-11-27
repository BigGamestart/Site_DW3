<?php
require __DIR__ . '/../includes/entregador.php';
$ent = exigir_entregador();
$disp = ent_disponiveis($ent);
$nAtivos = count(ent_ativos((int)$ent['id']));
ent_header('Pedidos', 'pedidos', $ent);
?>
<div class="head-row">
  <h1 class="title">Entregas disponíveis</h1>
  <span class="sub">Raio de <?= (int)$ent['raio_km'] ?> km, atualiza sozinho</span>
</div>
<?php if ($nAtivos >= MAX_ATIVOS): ?>
  <div class="alert alert-warn">Você já tem <?= $nAtivos ?> entregas em andamento. <a href="rota.php">Ver rota</a></div>
<?php endif; ?>

<div id="lista" data-n="<?= count($disp) ?>">
<?php if ($ent['status'] !== 'aprovado'): ?>
  <div class="vazio"><b>Cadastro em análise</b><p>As entregas aparecem aqui depois da aprovação.</p></div>
<?php elseif (!$ent['online']): ?>
  <div class="vazio"><b>Você está offline</b><p>Fique online para ver as entregas perto de você.</p><button type="button" class="btn" data-online="1">Ficar online</button></div>
<?php elseif (!$disp): ?>
  <div class="vazio"><b>Nenhuma entrega por enquanto</b><p>Fique de olho: avisamos com um som quando chegar uma nova.</p>
    <?php if (APP_DEBUG): ?><button type="button" class="btn btn-ghost" data-teste="1">Gerar 3 pedidos de teste</button><?php endif; ?></div>
<?php else: foreach ($disp as $p): ?>
  <article class="oferta">
    <header>
      <span class="avatar"><?= e($p['emoji']) ?></span>
      <div class="of-tit"><b><?= e($p['loja_nome']) ?></b><small><?= (int)$p['qtd_itens'] ?> <?= $p['qtd_itens'] == 1 ? 'item' : 'itens' ?>, pedido de <?= brl($p['total']) ?></small></div>
      <div class="ganho"><small>Você ganha</small><b><?= brl($p['ganho']) ?></b></div>
    </header>
    <ol class="trajeto">
      <li><b>Coletar</b><span><?= e($p['loja_endereco']) ?>, <?= e($p['loja_bairro']) ?></span></li>
      <li><b>Entregar</b><span><?= e($p['bairro']) ?>, <?= e($p['cidade']) ?></span></li>
    </ol>
    <ul class="meta">
      <li><?= km_fmt($p['km']) ?> (estimada)</li>
      <li class="<?= $p['pagamento'] === 'pix' ? '' : 'cobrar' ?>"><?= e(pag_aviso($p)) ?></li>
      <li><?= $p['status'] === 'preparando' ? 'Em preparo' : 'Acabou de chegar' ?></li>
    </ul>
    <button type="button" class="btn" data-aceitar="<?= (int)$p['id'] ?>" <?= $nAtivos >= MAX_ATIVOS ? 'disabled' : '' ?>>Aceitar entrega</button>
  </article>
<?php endforeach; endif; ?>
</div>
<?php ent_footer();
