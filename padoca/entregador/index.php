<?php
require __DIR__ . '/../includes/entregador.php';
$ent = exigir_entregador();
$uid = (int)$ent['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'aprovar_dev' && APP_DEBUG && csrf_ok()) {
    db()->prepare("UPDATE entregadores SET status = 'aprovado' WHERE usuario_id = ?")->execute([$uid]);
    flash('Conta aprovada para testes. Agora é só ficar online.');
    header('Location: index.php'); exit;
}

$hoje = ent_resumo($uid, date('Y-m-d 00:00:00'));
$semana = ent_resumo($uid, date('Y-m-d 00:00:00', strtotime('-6 days')));
$saldo = ent_saldo($uid);
$ativos = ent_ativos($uid);
$disp = ent_disponiveis($ent);

$dias = [];
for ($i = 6; $i >= 0; $i--) $dias[date('Y-m-d', strtotime("-$i days"))] = 0.0;
$q = db()->prepare("SELECT DATE(entregue_em) AS d, SUM(ganho_entregador) AS g FROM pedidos WHERE entregador_id = ? AND status = 'entregue' AND entregue_em >= ? GROUP BY d");
$q->execute([$uid, array_key_first($dias) . ' 00:00:00']);
foreach ($q->fetchAll() as $r) if (isset($dias[$r['d']])) $dias[$r['d']] = (float)$r['g'];
$max = max(1, max($dias));
$sem = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
$meta = max(1, (float)$ent['meta_diaria']);
$pct = min(100, round($hoje['g'] / $meta * 100));
$h = (int)date('G');
$saud = $h < 12 ? 'Bom dia' : ($h < 18 ? 'Boa tarde' : 'Boa noite');

ent_header('Início', 'inicio', $ent);
?>
<h1 class="title"><?= $saud ?>, <?= e(explode(' ', trim($ent['nome']))[0]) ?></h1>

<section class="card status-card <?= $ent['online'] ? 'is-on' : '' ?>">
  <div>
    <h2 id="sc-titulo"><?= $ent['online'] ? 'Você está online' : 'Você está offline' ?></h2>
    <p class="sub" id="sc-sub"><?= $ent['online']
        ? ($disp ? count($disp) . (count($disp) === 1 ? ' entrega disponível' : ' entregas disponíveis') . ' perto de você.' : 'Aguardando novas entregas, avisamos assim que chegar uma.')
        : 'Fique online para ver e aceitar entregas.' ?></p>
  </div>
  <?php if ($ent['online'] && $disp): ?><a class="btn" href="pedidos.php">Ver entregas</a>
  <?php elseif (!$ent['online']): ?><button type="button" class="btn" data-online="1">Ficar online</button><?php endif; ?>
</section>

<section class="kpis">
  <div class="kpi"><small>Ganhos hoje</small><b><?= brl($hoje['g']) ?></b><span><?= (int)$hoje['n'] ?> <?= $hoje['n'] == 1 ? 'entrega' : 'entregas' ?></span></div>
  <div class="kpi"><small>Saldo para sacar</small><b><?= brl($saldo) ?></b><a href="ganhos.php">Sacar</a></div>
  <div class="kpi"><small>Últimos 7 dias</small><b><?= brl($semana['g']) ?></b><span><?= (int)$semana['n'] ?> entregas</span></div>
  <div class="kpi"><small>Distância hoje</small><b><?= km_fmt($hoje['km']) ?></b><span>estimada</span></div>
</section>

<div class="grid2">
  <section class="card">
    <h2>Meta de hoje</h2>
    <p class="sub"><?= brl($hoje['g']) ?> de <?= brl($meta) ?></p>
    <div class="progress" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><i style="width:<?= $pct ?>%"></i></div>
    <p class="sub"><?= $pct >= 100 ? 'Meta batida, parabéns!' : 'Faltam ' . brl($meta - $hoje['g']) . '. Você ajusta a meta em Ajustes.' ?></p>

    <h2 style="margin-top:22px">Ganhos da semana</h2>
    <div class="chart" role="img" aria-label="Ganhos por dia nos últimos 7 dias">
      <?php foreach ($dias as $d => $g): ?>
        <div class="bar"><small><?= $g > 0 ? brl($g) : '' ?></small><i style="height:<?= max(3, round($g / $max * 100)) ?>%"></i><span><?= $sem[(int)date('w', strtotime($d))] ?></span></div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card">
    <h2>Em andamento</h2>
    <?php if (!$ativos): ?>
      <p class="sub">Nenhuma entrega em andamento no momento.</p>
    <?php else: foreach ($ativos as $p): ?>
      <a class="mini-row" href="rota.php">
        <span class="avatar"><?= e($p['emoji']) ?></span>
        <span><b><?= e($p['loja_nome']) ?></b><small><?= $p['status'] === 'a_caminho' ? 'Entregar em ' . e($p['bairro']) : 'Coletar na loja' ?></small></span>
        <span class="preco"><?= brl($p['ganho_entregador']) ?></span>
      </a>
    <?php endforeach; endif; ?>

    <h2 style="margin-top:22px">Disponíveis agora</h2>
    <?php if (!$ent['online']): ?><p class="sub">Fique online para ver as entregas.</p>
    <?php elseif (!$disp): ?><p class="sub">Nenhuma entrega por perto agora.</p>
    <?php else: foreach (array_slice($disp, 0, 3) as $p): ?>
      <a class="mini-row" href="pedidos.php">
        <span class="avatar"><?= e($p['emoji']) ?></span>
        <span><b><?= e($p['loja_nome']) ?></b><small>Para <?= e($p['bairro']) ?>, <?= km_fmt($p['km']) ?></small></span>
        <span class="preco"><?= brl($p['ganho']) ?></span>
      </a>
    <?php endforeach; endif; ?>
  </section>
</div>
<?php ent_footer();
