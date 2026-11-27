<?php
require __DIR__ . '/includes/app.php';
$u = exigir_cliente();
$anuncios = db()->query('SELECT a.*, l.aberta FROM anuncios a JOIN lojas l ON l.id = a.loja_id WHERE a.ativo = 1 ORDER BY a.ordem')->fetchAll();
$lojas = db()->query('SELECT * FROM lojas WHERE EXISTS (SELECT 1 FROM produtos WHERE loja_id = lojas.id AND disponivel = 1) ORDER BY aberta DESC, nota DESC')->fetchAll();
$destaques = db()->query('SELECT p.*, l.nome AS loja_nome FROM produtos p JOIN lojas l ON l.id = p.loja_id WHERE p.destaque = 1 AND p.disponivel = 1 AND l.aberta = 1 ORDER BY p.id')->fetchAll();
$primeiro = explode(' ', trim($u['nome']))[0];

app_header('Início', 'home');
?>
<div class="wrap">
  <?php if (isset($_GET['bemvindo'])): ?>
    <div class="alert alert-ok">Conta criada! Seja bem-vindo(a), <?= e($primeiro) ?>. Escolha uma loja e faça seu primeiro pedido.</div>
  <?php endif; ?>

  <?php if ($anuncios): ?>
  <section class="hero" aria-label="Destaques" id="hero">
    <div class="hero-track">
      <?php foreach ($anuncios as $a): ?>
        <article class="slide" style="--img:url('<?= e($a['imagem']) ?>')">
          <div class="slide-txt">
            <h2><?= e($a['titulo']) ?></h2>
            <p><?= e($a['subtitulo']) ?></p>
            <a class="btn btn-light" href="loja.php?id=<?= (int)$a['loja_id'] ?>">Pedir agora</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="dots" role="tablist"><?php foreach ($anuncios as $i => $a): ?><button type="button" aria-label="Anúncio <?= $i + 1 ?>" class="<?= $i ? '' : 'on' ?>"></button><?php endforeach; ?></div>
  </section>
  <?php endif; ?>

  <section class="sec">
    <h1 class="sec-title">O que vai ser hoje, <?= e($primeiro) ?>?</h1>
    <div class="toolbar">
      <div class="chips" id="chips">
        <button type="button" class="chip on" data-tipo="">Todas</button>
        <?php foreach (['padaria' => 'Padarias', 'cafeteria' => 'Cafeterias', 'confeitaria' => 'Confeitarias', 'doceria' => 'Docerias'] as $k => $l): ?>
          <button type="button" class="chip" data-tipo="<?= $k ?>"><?= $l ?></button>
        <?php endforeach; ?>
      </div>
      <div class="filters">
        <input type="search" id="busca" placeholder="Buscar loja ou bairro" aria-label="Buscar loja ou bairro">
        <label class="check"><input type="checkbox" id="so-abertas"> Só abertas</label>
      </div>
    </div>
  </section>

  <?php if ($destaques): ?>
  <section class="sec">
    <h2 class="sec-sub">Queridinhos da semana</h2>
    <div class="rail">
      <?php foreach ($destaques as $p): ?>
        <a class="mini" href="loja.php?id=<?= (int)$p['loja_id'] ?>#produto-<?= (int)$p['id'] ?>">
          <?= foto($p['imagem'], $p['emoji'], $p['nome'], 'sq') ?>
          <b><?= e($p['nome']) ?></b>
          <small><?= e($p['loja_nome']) ?></small>
          <span class="preco"><?= brl($p['preco']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="sec">
    <h2 class="sec-sub">Lojas perto de você <span class="count" id="count"></span></h2>
    <div class="lojas" id="lojas">
      <?php foreach ($lojas as $l): ?>
        <a class="loja-card <?= $l['aberta'] ? '' : 'fechada' ?>" href="loja.php?id=<?= (int)$l['id'] ?>"
           data-tipo="<?= e($l['tipo']) ?>" data-aberta="<?= (int)$l['aberta'] ?>"
           data-texto="<?= e(mb_strtolower($l['nome'] . ' ' . $l['descricao'] . ' ' . TIPOS[$l['tipo']] . ' ' . $l['bairro'])) ?>">
          <div class="loja-img"><?= foto($l['imagem'], $l['emoji'], $l['nome'], 'wide') ?>
            <span class="pill <?= $l['aberta'] ? 'ok' : 'off' ?>"><?= $l['aberta'] ? 'Aberta' : 'Fechada' ?></span></div>
          <div class="loja-corpo">
            <span class="avatar"><?= e($l['emoji']) ?></span>
            <div>
              <h3><?= e($l['nome']) ?></h3>
              <p class="sub"><?= e(TIPOS[$l['tipo']]) ?> em <?= e($l['bairro']) ?></p>
              <ul class="meta">
                <li class="star"><?= $l['avaliacoes'] > 0 ? '★ ' . number_format($l['nota'], 1, ',', '') : 'Novo' ?></li>
                <li><?= (int)$l['tempo_min'] ?>–<?= (int)$l['tempo_max'] ?> min</li>
                <li>Entrega <?= brl($l['taxa_entrega']) ?></li>
              </ul>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="vazio" id="vazio" hidden><b>Nenhuma loja encontrada.</b><p>Tente outro nome ou limpe os filtros.</p></div>
  </section>
</div>
<?php app_footer();
