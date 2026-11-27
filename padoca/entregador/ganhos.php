<?php
require __DIR__ . '/../includes/entregador.php';
$ent = exigir_entregador();
$uid = (int)$ent['id'];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'saque') {
    $valor = round((float)($_POST['valor'] ?? 0), 2);
    $saldo = ent_saldo($uid);
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    elseif (!$ent['pix_chave']) $err[] = 'Cadastre sua chave Pix em Ajustes antes de sacar.';
    elseif ($valor < SAQUE_MIN) $err[] = 'O valor mínimo para saque é ' . brl(SAQUE_MIN) . '.';
    elseif ($valor > $saldo + 0.001) $err[] = 'O valor é maior que o seu saldo disponível.';
    else {
        db()->prepare('INSERT INTO saques (entregador_id, valor, pix_tipo, pix_chave) VALUES (?,?,?,?)')->execute([$uid, $valor, $ent['pix_tipo'], $ent['pix_chave']]);
        flash('Saque de ' . brl($valor) . ' solicitado. O Pix cai em até 1 dia útil.');
        header('Location: ganhos.php'); exit;
    }
}

$periodos = ['hoje' => 'Hoje', 'semana' => '7 dias', 'mes' => 'Este mês'];
$per = isset($periodos[$_GET['p'] ?? '']) ? $_GET['p'] : 'semana';
$desde = ['hoje' => date('Y-m-d'), 'semana' => date('Y-m-d', strtotime('-6 days')), 'mes' => date('Y-m-01')][$per];

$res = ent_resumo($uid, $desde . ' 00:00:00');
$saldo = ent_saldo($uid);

$q = db()->prepare("SELECT p.id, p.entregue_em, p.distancia_km, p.ganho_entregador, p.bairro, l.nome AS loja_nome, l.emoji
                    FROM pedidos p JOIN lojas l ON l.id = p.loja_id
                    WHERE p.entregador_id = ? AND p.status = 'entregue' AND p.entregue_em >= ? ORDER BY p.entregue_em DESC LIMIT 100");
$q->execute([$uid, $desde . ' 00:00:00']);
$lista = $q->fetchAll();

$dias = [];
if ($per !== 'hoje') {
    for ($d = strtotime($desde); $d <= strtotime(date('Y-m-d')); $d += 86400) $dias[date('Y-m-d', $d)] = 0.0;
    foreach ($lista as $r) { $k = substr($r['entregue_em'], 0, 10); if (isset($dias[$k])) $dias[$k] += (float)$r['ganho_entregador']; }
}
$max = $dias ? max(1, max($dias)) : 1;

$s = db()->prepare('SELECT * FROM saques WHERE entregador_id = ? ORDER BY id DESC LIMIT 10');
$s->execute([$uid]);
$saques = $s->fetchAll();
$sem = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];

ent_header('Ganhos', 'ganhos', $ent);
?>
<h1 class="title">Ganhos</h1>
<?php mostrar_erros($err); ?>

<div class="grid2">
  <section class="card saldo-card">
    <small>Saldo disponível</small>
    <b class="saldo"><?= brl($saldo) ?></b>
    <?php if (!$ent['pix_chave']): ?>
      <p class="sub">Cadastre sua chave Pix para poder sacar.</p><a class="btn" href="configuracoes.php#recebimento">Cadastrar chave Pix</a>
    <?php else: ?>
      <form method="post" class="saque">
        <?= csrf_field() ?><input type="hidden" name="acao" value="saque">
        <label for="valor">Quanto quer sacar?</label>
        <div class="row-in">
          <input type="number" id="valor" name="valor" step="0.01" min="<?= SAQUE_MIN ?>" max="<?= max(0, $saldo) ?>" placeholder="0,00" value="<?= e($_POST['valor'] ?? '') ?>">
          <button type="button" class="btn btn-ghost" data-tudo="<?= max(0, $saldo) ?>">Tudo</button>
        </div>
        <small class="hint">Para a chave Pix (<?= e(PIX_TIPOS[$ent['pix_tipo']]) ?>) final <?= e(substr($ent['pix_chave'], -4)) ?>. Mínimo de <?= brl(SAQUE_MIN) ?>.</small>
        <button class="btn" type="submit" <?= $saldo < SAQUE_MIN ? 'disabled' : '' ?>>Solicitar saque</button>
      </form>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="head-row"><h2>Resumo</h2>
      <div class="chips"><?php foreach ($periodos as $k => $l): ?><a class="chip <?= $per === $k ? 'on' : '' ?>" href="?p=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div></div>
    <div class="kpis kpis-3">
      <div class="kpi"><small>Ganhos</small><b><?= brl($res['g']) ?></b></div>
      <div class="kpi"><small>Entregas</small><b><?= (int)$res['n'] ?></b></div>
      <div class="kpi"><small>Média por entrega</small><b><?= $res['n'] ? brl($res['g'] / $res['n']) : brl(0) ?></b></div>
    </div>
    <?php if ($dias): ?>
    <div class="chart <?= count($dias) > 10 ? 'dense' : '' ?>" role="img" aria-label="Ganhos por dia">
      <?php foreach ($dias as $d => $g): ?>
        <div class="bar"><small><?= $g > 0 && count($dias) <= 10 ? brl($g) : '' ?></small><i style="height:<?= max(3, round($g / $max * 100)) ?>%"></i><span><?= count($dias) <= 10 ? $sem[(int)date('w', strtotime($d))] : date('d', strtotime($d)) ?></span></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>
</div>

<section class="card">
  <h2>Entregas do período</h2>
  <?php if (!$lista): ?><p class="sub">Nenhuma entrega finalizada neste período.</p>
  <?php else: ?>
  <div class="tabela">
    <?php foreach ($lista as $r): ?>
      <div class="linha">
        <span class="avatar"><?= e($r['emoji']) ?></span>
        <span class="t-main"><b><?= e($r['loja_nome']) ?> para <?= e($r['bairro']) ?></b><small>Pedido #<?= (int)$r['id'] ?>, <?= date('d/m \à\s H:i', strtotime($r['entregue_em'])) ?>, <?= km_fmt($r['distancia_km']) ?></small></span>
        <b class="preco">+ <?= brl($r['ganho_entregador']) ?></b>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<section class="card">
  <h2>Saques</h2>
  <?php if (!$saques): ?><p class="sub">Você ainda não fez nenhum saque.</p>
  <?php else: ?>
  <div class="tabela">
    <?php foreach ($saques as $x): ?>
      <div class="linha">
        <span class="t-main"><b><?= brl($x['valor']) ?></b><small><?= date('d/m/Y H:i', strtotime($x['criado_em'])) ?>, Pix final <?= e(substr($x['pix_chave'], -4)) ?></small></span>
        <span class="pill <?= $x['status'] === 'pago' ? 'ok' : 'off' ?>"><?= $x['status'] === 'pago' ? 'Pago' : 'Em análise' ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<?php ent_footer();
