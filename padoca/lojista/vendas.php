<?php
require __DIR__ . '/../includes/lojista.php';
$L = exigir_lojista();
$lid = (int)$L['id'];

$periodos = ['hoje' => 'Hoje', '7' => '7 dias', '30' => '30 dias', 'mes' => 'Este mês'];
$per = isset($periodos[$_GET['p'] ?? '']) ? $_GET['p'] : '7';
$desde = ['hoje' => date('Y-m-d'), '7' => date('Y-m-d', strtotime('-6 days')), '30' => date('Y-m-d', strtotime('-29 days')), 'mes' => date('Y-m-01')][$per] . ' 00:00:00';

if (isset($_GET['csv'])) {
    $q = db()->prepare("SELECT p.id, p.criado_em, u.nome AS cliente, p.modo, p.pagamento, p.status, p.subtotal, p.taxa_entrega, p.desconto, p.total
                        FROM pedidos p JOIN usuarios u ON u.id = p.cliente_id WHERE p.loja_id = ? AND p.criado_em >= ? ORDER BY p.id DESC");
    $q->execute([$lid, $desde]);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="vendas-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF"); // para o Excel abrir com acentos
    fputcsv($o, ['Pedido', 'Data', 'Cliente', 'Modo', 'Pagamento', 'Status', 'Subtotal', 'Taxa de entrega', 'Desconto', 'Total'], ';');
    foreach ($q->fetchAll() as $r)
        fputcsv($o, [$r['id'], $r['criado_em'], $r['cliente'], $r['modo'], PAGAMENTOS[$r['pagamento']], STATUS[$r['status']],
                     number_format($r['subtotal'], 2, ',', ''), number_format($r['taxa_entrega'], 2, ',', ''), number_format($r['desconto'], 2, ',', ''), number_format($r['total'], 2, ',', '')], ';');
    exit;
}

$q = db()->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(subtotal),0) AS v, COALESCE(SUM(desconto),0) AS d FROM pedidos WHERE loja_id = ? AND status <> 'cancelado' AND criado_em >= ?");
$q->execute([$lid, $desde]); $r = $q->fetch();
$q = db()->prepare("SELECT COUNT(*) FROM pedidos WHERE loja_id = ? AND status = 'cancelado' AND criado_em >= ?");
$q->execute([$lid, $desde]); $canc = (int)$q->fetchColumn();
$totalPed = $r['n'] + $canc;
$ticket = $r['n'] ? $r['v'] / $r['n'] : 0;

$q = db()->prepare("SELECT pagamento, COUNT(*) AS n, SUM(subtotal) AS v FROM pedidos WHERE loja_id = ? AND status <> 'cancelado' AND criado_em >= ? GROUP BY pagamento ORDER BY v DESC");
$q->execute([$lid, $desde]); $porPag = $q->fetchAll();
$q = db()->prepare("SELECT modo, COUNT(*) AS n, SUM(subtotal) AS v FROM pedidos WHERE loja_id = ? AND status <> 'cancelado' AND criado_em >= ? GROUP BY modo");
$q->execute([$lid, $desde]); $porModo = $q->fetchAll();
$q = db()->prepare("SELECT i.nome, SUM(i.qtd) AS q, SUM(i.qtd * i.preco) AS v FROM pedido_itens i JOIN pedidos p ON p.id = i.pedido_id
                    WHERE p.loja_id = ? AND p.status <> 'cancelado' AND p.criado_em >= ? GROUP BY i.nome ORDER BY v DESC LIMIT 10");
$q->execute([$lid, $desde]); $top = $q->fetchAll();

$dias = [];
if ($per !== 'hoje') for ($d = strtotime($desde); $d <= strtotime(date('Y-m-d')); $d += 86400) $dias[date('Y-m-d', $d)] = 0.0;
$q = db()->prepare("SELECT DATE(criado_em) AS d, SUM(subtotal) AS v FROM pedidos WHERE loja_id = ? AND status <> 'cancelado' AND criado_em >= ? GROUP BY d");
$q->execute([$lid, $desde]);
foreach ($q->fetchAll() as $x) if (isset($dias[$x['d']])) $dias[$x['d']] = (float)$x['v'];
$max = $dias ? max(1, max($dias)) : 1;
$sem = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];

loj_header('Vendas', 'vendas', $L);
?>
<div class="head-row">
  <h1 class="title">Vendas</h1>
  <a class="btn btn-ghost btn-fit" href="?p=<?= e($per) ?>&csv=1">Baixar planilha (CSV)</a>
</div>
<div class="chips tabs-st"><?php foreach ($periodos as $k => $l): ?><a class="chip <?= $per === $k ? 'on' : '' ?>" href="?p=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div>

<section class="kpis">
  <div class="kpi"><small>Faturamento</small><b><?= brl($r['v']) ?></b><span>produtos vendidos</span></div>
  <div class="kpi"><small>Pedidos</small><b><?= (int)$r['n'] ?></b><span><?= $canc ?> cancelado<?= $canc == 1 ? '' : 's' ?><?= $totalPed ? ' (' . round($canc / $totalPed * 100) . '%)' : '' ?></span></div>
  <div class="kpi"><small>Ticket médio</small><b><?= brl($ticket) ?></b><span>por pedido</span></div>
  <div class="kpi"><small>Descontos dados</small><b><?= brl($r['d']) ?></b><span>cupons usados</span></div>
</section>

<?php if ($dias): ?>
<section class="card">
  <h2>Faturamento por dia</h2>
  <div class="chart <?= count($dias) > 10 ? 'dense' : '' ?>" role="img" aria-label="Faturamento por dia">
    <?php foreach ($dias as $d => $g): ?>
      <div class="bar"><small><?= $g > 0 && count($dias) <= 10 ? brl($g) : '' ?></small><i style="height:<?= max(3, round($g / $max * 100)) ?>%"></i><span><?= count($dias) <= 10 ? $sem[(int)date('w', strtotime($d))] : date('d', strtotime($d)) ?></span></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<div class="grid2">
  <section class="card">
    <h2>Produtos que mais faturam</h2>
    <?php if (!$top): ?><p class="sub">Sem vendas neste período.</p><?php else: foreach ($top as $i => $t): ?>
      <div class="linha"><span class="rank"><?= $i + 1 ?></span><span class="t-main"><b><?= e($t['nome']) ?></b><small><?= (int)$t['q'] ?> vendidos</small></span><b class="preco"><?= brl($t['v']) ?></b></div>
    <?php endforeach; endif; ?>
  </section>
  <section class="card">
    <h2>Como os clientes pagam</h2>
    <?php if (!$porPag): ?><p class="sub">Sem vendas neste período.</p><?php else: foreach ($porPag as $x): ?>
      <div class="linha"><span class="t-main"><b><?= e(PAGAMENTOS[$x['pagamento']]) ?></b><small><?= (int)$x['n'] ?> pedidos</small></span><b><?= brl($x['v']) ?></b></div>
    <?php endforeach; endif; ?>
    <h2 style="margin-top:20px">Entrega ou retirada</h2>
    <?php foreach ($porModo as $x): ?>
      <div class="linha"><span class="t-main"><b><?= $x['modo'] === 'entrega' ? 'Entrega' : 'Retirada na loja' ?></b><small><?= (int)$x['n'] ?> pedidos</small></span><b><?= brl($x['v']) ?></b></div>
    <?php endforeach; ?>
  </section>
</div>
<?php loj_footer();
