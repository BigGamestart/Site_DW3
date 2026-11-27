<?php
require __DIR__ . '/../includes/lojista.php';
$L = exigir_lojista();
$lid = (int)$L['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir' && csrf_ok()) {
    $s = db()->prepare('SELECT imagem FROM produtos WHERE id = ? AND loja_id = ?'); $s->execute([(int)$_POST['id'], $lid]);
    if ($row = $s->fetch()) {
        db()->prepare('DELETE FROM produtos WHERE id = ? AND loja_id = ?')->execute([(int)$_POST['id'], $lid]);
        apagar_upload($row['imagem']);
        flash('Produto excluído.');
    }
    header('Location: produtos.php'); exit;
}

$q = db()->prepare('SELECT * FROM produtos WHERE loja_id = ? ORDER BY id');
$q->execute([$lid]);
$grupos = [];
foreach ($q->fetchAll() as $p) $grupos[$p['categoria']][] = $p;

loj_header('Produtos', 'produtos', $L);
?>
<div class="head-row">
  <h1 class="title">Cardápio</h1>
  <a class="btn btn-fit" href="produto.php">+ Novo produto</a>
</div>
<?php if (!$grupos): ?>
  <div class="vazio"><b>Seu cardápio está vazio</b><p>Cadastre o primeiro produto para a loja aparecer para os clientes.</p><a class="btn btn-fit" href="produto.php">Cadastrar produto</a></div>
<?php else: ?>
  <input type="search" id="filtro" class="busca" placeholder="Buscar produto" aria-label="Buscar produto">
  <?php foreach ($grupos as $cat => $lista): ?>
  <section class="card grupo">
    <h2><?= e($cat) ?> <span class="sub">(<?= count($lista) ?>)</span></h2>
    <?php foreach ($lista as $p): ?>
      <div class="prow" data-nome="<?= e(mb_strtolower($p['nome'])) ?>">
        <?= lfoto($p['imagem'], $p['emoji'], $p['nome'], 'thumb') ?>
        <div class="t-main"><b><?= e($p['nome']) ?> <?= $p['destaque'] ? '<span class="pill ok">Destaque</span>' : '' ?></b><small><?= brl($p['preco']) ?></small></div>
        <label class="mini-sw" title="Disponível para venda"><input type="checkbox" data-disp="<?= (int)$p['id'] ?>" <?= $p['disponivel'] ? 'checked' : '' ?>><span><?= $p['disponivel'] ? 'Disponível' : 'Esgotado' ?></span></label>
        <a class="btn btn-ghost btn-sm" href="produto.php?id=<?= (int)$p['id'] ?>">Editar</a>
        <form method="post" data-confirm="Excluir &quot;<?= e($p['nome']) ?>&quot;? Isso não pode ser desfeito.">
          <?= csrf_field() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="btn btn-ghost btn-sm danger-btn" type="submit">Excluir</button></form>
      </div>
    <?php endforeach; ?>
  </section>
  <?php endforeach; ?>
<?php endif;
loj_footer();
