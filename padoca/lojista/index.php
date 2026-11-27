<?php
require __DIR__ . '/../includes/lojista.php';
$L = exigir_lojista();
$lid = (int)$L['id'];

function soma(int $lid, string $desde): array {
    $q = db()->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(subtotal),0) AS v FROM pedidos WHERE loja_id = ? AND status <> 'cancelado' AND criado_em >= ?");
    $q->execute([$lid, $desde]);
    return $q->fetch();
}
$hoje = soma($lid, date('Y-m-d 00:00:00'));
$mes = soma($lid, date('Y-m-01 00:00:00'));
$ticket = $hoje['n'] ? $hoje['v'] / $hoje['n'] : 0;

$q = db()->prepare("SELECT COUNT(*) FROM pedidos WHERE loja_id = ? AND status = 'recebido'"); $q->execute([$lid]); $novos = (int)$q->fetchColumn();
$q = db()->prepare("SELECT COUNT(*) FROM pedidos WHERE loja_id = ? AND status = 'preparando'"); $q->execute([$lid]); $preparo = (int)$q->fetchColumn();
$c = loj_contagens($lid);

$dias = [];
for ($i = 6; $i >= 0; $i--) $dias[date('Y-m-d', strtotime("-$i days"))] = 0.0;
$q = db()->prepare("SELECT DATE(criado_em) AS d, SUM(subtotal) AS v FROM pedidos WHERE loja_id = ? AND status <> 'cancelado' AND criado_em >= ? GROUP BY d");
$q->execute([$lid, array_key_first($dias) . ' 00:00:00']);
foreach ($q->fetchAll() as $r) if (isset($dias[$r['d']])) $dias[$r['d']] = (float)$r['v'];
$max = max(1, max($dias));
$sem = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];

$q = db()->prepare("SELECT i.nome, SUM(i.qtd) AS q, SUM(i.qtd * i.preco) AS v FROM pedido_itens i JOIN pedidos p ON p.id = i.pedido_id
                    WHERE p.loja_id = ? AND p.status <> 'cancelado' AND p.criado_em >= ? GROUP BY i.nome ORDER BY q DESC LIMIT 5");
$q->execute([$lid, date('Y-m-d', strtotime('-29 days')) . ' 00:00:00']);
$top = $q->fetchAll();

$q = db()->prepare('SELECT COUNT(*) FROM produtos WHERE loja_id = ?'); $q->execute([$lid]); $nProd = (int)$q->fetchColumn();
$q = db()->prepare('SELECT COUNT(*) FROM produtos WHERE loja_id = ? AND disponivel = 1'); $q->execute([$lid]); $nProdOn = (int)$q->fetchColumn();
$q = db()->prepare('SELECT COUNT(*) FROM pedidos WHERE loja_id = ?'); $q->execute([$lid]); $nPed = (int)$q->fetchColumn();
$passos = [
    ['Conta e loja criadas', true, null],
    ['Adicionar produtos ao cardápio', $nProd > 0, 'produto.php'],
    ['Colocar uma foto de capa na loja', !empty($L['imagem']), 'configuracoes.php'],
    ['Abrir a loja para receber pedidos', (bool)$L['aberta'], null],
];
$feitos = count(array_filter(array_column($passos, 1)));
$h = (int)date('G'); $saud = $h < 12 ? 'Bom dia' : ($h < 18 ? 'Boa tarde' : 'Boa noite');

loj_header('Início', 'inicio', $L);
?>
<h1 class="title"><?= $saud ?>, <?= e(explode(' ', trim($L['dono_nome']))[0]) ?></h1>
<?php if (isset($_GET['bemvindo'])): ?><div class="alert alert-ok">Loja cadastrada! Siga os passos abaixo para começar a vender.</div><?php endif; ?>

<?php if ($feitos < count($passos)): ?>
<section class="card">
  <h2>Primeiros passos <span class="sub">(<?= $feitos ?> de <?= count($passos) ?>)</span></h2>
  <div class="progress"><i style="width:<?= round($feitos / count($passos) * 100) ?>%"></i></div>
  <ul class="checks">
    <?php foreach ($passos as [$t, $ok, $href]): ?>
      <li class="<?= $ok ? 'ok' : '' ?>"><span class="box"><?= $ok ? '✓' : '' ?></span><?= $href && !$ok ? '<a href="' . $href . '">' . e($t) . '</a>' : e($t) ?></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php if ($novos): ?>
<a class="alert alert-warn alerta-link" href="pedidos.php"><b><?= $novos ?> <?= $novos == 1 ? 'pedido novo' : 'pedidos novos' ?></b> aguardando você aceitar. Abrir pedidos &rarr;</a>
<?php endif; ?>

<section class="kpis">
  <div class="kpi"><small>Vendas hoje</small><b><?= brl($hoje['v']) ?></b><span><?= (int)$hoje['n'] ?> <?= $hoje['n'] == 1 ? 'pedido' : 'pedidos' ?></span></div>
  <div class="kpi"><small>Ticket médio hoje</small><b><?= brl($ticket) ?></b><span>por pedido</span></div>
  <div class="kpi"><small>Vendas no mês</small><b><?= brl($mes['v']) ?></b><span><?= (int)$mes['n'] ?> pedidos</span></div>
  <div class="kpi"><small>Em andamento</small><b><?= $novos + $preparo ?></b><span><?= $novos ?> novos, <?= $preparo ?> em preparo</span></div>
</section>

<div class="grid2">
  <section class="card">
    <h2>Vendas dos últimos 7 dias</h2>
    <div class="chart" role="img" aria-label="Vendas por dia">
      <?php foreach ($dias as $d => $g): ?>
        <div class="bar"><small><?= $g > 0 ? brl($g) : '' ?></small><i style="height:<?= max(3, round($g / $max * 100)) ?>%"></i><span><?= $sem[(int)date('w', strtotime($d))] ?></span></div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="card">
    <h2>Mais vendidos <span class="sub">(30 dias)</span></h2>
    <?php if (!$top): ?><p class="sub">Assim que os pedidos chegarem, os campeões de venda aparecem aqui.</p>
    <?php else: foreach ($top as $i => $t): ?>
      <div class="linha"><span class="rank"><?= $i + 1 ?></span><span class="t-main"><b><?= e($t['nome']) ?></b><small><?= (int)$t['q'] ?> vendidos</small></span><b class="preco"><?= brl($t['v']) ?></b></div>
    <?php endforeach; endif; ?>
    <?php if ($c['msgs']): ?><a class="btn btn-ghost" style="margin-top:14px" href="mensagens.php"><?= $c['msgs'] ?> <?= $c['msgs'] == 1 ? 'mensagem' : 'mensagens' ?> sem resposta</a><?php endif; ?>
  </section>
</div>
<?php loj_footer();
