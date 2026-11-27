<?php
require __DIR__ . '/../includes/entregador.php';
$ent = exigir_entregador();
$ativos = ent_ativos((int)$ent['id']);

// Paradas: primeiro as coletas pendentes, depois as entregas
$paradas = [];
foreach ($ativos as $p) if ($p['status'] !== 'a_caminho') $paradas[] = ['tipo' => 'coleta', 'p' => $p, 'end' => end_loja($p)];
foreach ($ativos as $p) $paradas[] = ['tipo' => 'entrega', 'p' => $p, 'end' => end_cliente($p)];
$ganhoTotal = array_sum(array_column($ativos, 'ganho_entregador'));
$kmTotal = array_sum(array_column($ativos, 'distancia_km'));

ent_header('Rota', 'rota', $ent);
?>
<h1 class="title">Sua rota</h1>
<?php if (!$ativos): ?>
  <div class="vazio"><b>Nenhuma entrega em andamento</b><p>Aceite uma entrega para montar sua rota.</p><a class="btn" href="pedidos.php">Ver entregas disponíveis</a></div>
<?php else: ?>
<section class="card rota-resumo">
  <div><small>Paradas</small><b><?= count($paradas) ?></b></div>
  <div><small>Ganho previsto</small><b><?= brl($ganhoTotal) ?></b></div>
  <div><small>Distância</small><b><?= km_fmt($kmTotal) ?></b></div>
  <a class="btn" target="_blank" rel="noopener" href="<?= e(maps_url(array_column($paradas, 'end'), $ent['veiculo'])) ?>">Abrir rota completa no Google Maps</a>
</section>

<ol class="stops">
<?php foreach ($paradas as $i => $s): $p = $s['p'];
    $coleta = $s['tipo'] === 'coleta'; $pronto = $coleta || $p['status'] === 'a_caminho'; ?>
  <li class="stop <?= $pronto ? '' : 'lock' ?>">
    <span class="num"><?= $i + 1 ?></span>
    <div class="stop-body card">
      <div class="stop-top">
        <span class="pill <?= $coleta ? 'ok' : 'off' ?>"><?= $coleta ? 'Coletar' : 'Entregar' ?></span>
        <small>Pedido #<?= (int)$p['id'] ?>, <?= (int)$p['qtd_itens'] ?> <?= $p['qtd_itens'] == 1 ? 'item' : 'itens' ?></small>
        <b class="preco"><?= brl($p['ganho_entregador']) ?></b>
      </div>
      <?php if ($coleta): ?>
        <h3><?= e($p['emoji']) ?> <?= e($p['loja_nome']) ?></h3>
        <p><?= e($s['end']) ?></p>
        <?php if (empty($p['pronto_em'])): ?><p class="sub">A loja ainda está preparando. Confirme a coleta só quando estiver com o pedido.</p><?php else: ?><p class="aviso-pag" style="color:var(--moss-dark)">Pedido pronto, pode coletar.</p><?php endif; ?>
      <?php else: ?>
        <h3><?= e($p['cliente_nome']) ?></h3>
        <p><?= e($s['end']) ?><?= $p['complemento'] ? ' (' . e($p['complemento']) . ')' : '' ?></p>
        <?php if ($p['observacao']): ?><p class="sub">Obs.: <?= e($p['observacao']) ?></p><?php endif; ?>
        <p class="aviso-pag <?= $p['pagamento'] === 'pix' ? '' : 'cobrar' ?>"><?= e(pag_aviso($p)) ?></p>
      <?php endif; ?>

      <div class="stop-acoes">
        <a class="btn btn-ghost" target="_blank" rel="noopener" href="<?= e(maps_url([$s['end']], $ent['veiculo'])) ?>">Maps</a>
        <a class="btn btn-ghost" target="_blank" rel="noopener" href="<?= e(waze_url($s['end'])) ?>">Waze</a>
        <?php if (!$coleta): $tel = digits($p['cliente_tel']); ?>
          <a class="btn btn-ghost" href="tel:+55<?= e($tel) ?>">Ligar</a>
          <a class="btn btn-ghost" target="_blank" rel="noopener" href="https://wa.me/55<?= e($tel) ?>">WhatsApp</a>
        <?php endif; ?>
      </div>

      <?php if ($coleta): ?>
        <button type="button" class="btn" data-coletar="<?= (int)$p['id'] ?>">Confirmei a coleta</button>
        <button type="button" class="linkbtn danger" data-desistir="<?= (int)$p['id'] ?>">Desistir desta entrega</button>
      <?php elseif ($pronto): ?>
        <button type="button" class="btn" data-entregar="<?= (int)$p['id'] ?>">Finalizar entrega</button>
      <?php else: ?>
        <button type="button" class="btn" disabled>Disponível depois da coleta</button>
      <?php endif; ?>
    </div>
  </li>
<?php endforeach; ?>
</ol>
<?php endif;
ent_footer();
