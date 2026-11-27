<?php
require __DIR__ . '/../includes/lojista.php';
$L = exigir_lojista();
$lid = (int)$L['id'];
$id = (int)($_GET['id'] ?? 0);
$p = null;
if ($id) {
    $q = db()->prepare('SELECT * FROM produtos WHERE id = ? AND loja_id = ?'); $q->execute([$id, $lid]);
    $p = $q->fetch();
    if (!$p) { header('Location: produtos.php'); exit; }
}
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    else {
        $nome = trim($_POST['nome'] ?? ''); $desc = trim($_POST['descricao'] ?? ''); $cat = trim($_POST['categoria'] ?? '');
        $preco = round((float)($_POST['preco'] ?? 0), 2); $emoji = trim($_POST['emoji'] ?? '') ?: '🥐';
        if (mb_strlen($nome) < 2 || mb_strlen($nome) > 120) $err[] = 'Informe o nome do produto.';
        if (mb_strlen($desc) > 220) $err[] = 'A descrição pode ter até 220 caracteres.';
        if ($cat === '' || mb_strlen($cat) > 60) $err[] = 'Informe a categoria (ex.: Pães, Bolos, Cafés).';
        if ($preco <= 0 || $preco > 9999) $err[] = 'Informe um preço válido.';
        $imagem = $p['imagem'] ?? null; $novo = null; $erroImg = null;
        $novo = salvar_upload('foto', 'produtos', $erroImg);
        if ($erroImg) $err[] = $erroImg;
        if (!$err) {
            if ($novo) { apagar_upload($imagem); $imagem = $novo; }
            elseif (!empty($_POST['remover_foto'])) { apagar_upload($imagem); $imagem = null; }
            $dados = [$cat, $nome, $desc, $preco, mb_substr($emoji, 0, 8), $imagem, empty($_POST['destaque']) ? 0 : 1, empty($_POST['disponivel']) ? 0 : 1];
            if ($p) {
                db()->prepare('UPDATE produtos SET categoria=?, nome=?, descricao=?, preco=?, emoji=?, imagem=?, destaque=?, disponivel=? WHERE id=? AND loja_id=?')->execute(array_merge($dados, [$id, $lid]));
                flash('Produto atualizado.');
            } else {
                db()->prepare('INSERT INTO produtos (categoria,nome,descricao,preco,emoji,imagem,destaque,disponivel,loja_id) VALUES (?,?,?,?,?,?,?,?,?)')->execute(array_merge($dados, [$lid]));
                flash('Produto cadastrado.');
            }
            header('Location: produtos.php'); exit;
        }
    }
}
$cats = db()->prepare('SELECT DISTINCT categoria FROM produtos WHERE loja_id = ? ORDER BY categoria'); $cats->execute([$lid]);
function pv(string $k, ?array $p, $def = ''): string { return e($_POST[$k] ?? $p[$k] ?? $def); }
$post = $_SERVER['REQUEST_METHOD'] === 'POST';

loj_header($p ? 'Editar produto' : 'Novo produto', 'produtos', $L);
?>
<a class="voltar" href="produtos.php">&larr; Voltar ao cardápio</a>
<h1 class="title"><?= $p ? 'Editar produto' : 'Novo produto' ?></h1>
<?php mostrar_erros($err); ?>
<form method="post" enctype="multipart/form-data" class="card" novalidate>
  <?= csrf_field() ?>
  <div class="field"><label for="nome">Nome do produto</label><input id="nome" name="nome" maxlength="120" value="<?= pv('nome', $p) ?>" required></div>
  <div class="field"><label for="descricao">Descrição <span class="opt">(opcional)</span></label><input id="descricao" name="descricao" maxlength="220" value="<?= pv('descricao', $p) ?>" placeholder="Ex.: Massa folhada com manteiga francesa"></div>
  <div class="row">
    <div class="field"><label for="preco">Preço (R$)</label><input type="number" id="preco" name="preco" step="0.01" min="0.01" value="<?= pv('preco', $p) ?>" required></div>
    <div class="field"><label for="categoria">Categoria</label><input id="categoria" name="categoria" list="cats" maxlength="60" value="<?= pv('categoria', $p) ?>" required>
      <datalist id="cats"><?php foreach ($cats->fetchAll(PDO::FETCH_COLUMN) as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist></div>
    <div class="field field-sm"><label for="emoji">Emoji</label><input id="emoji" name="emoji" maxlength="4" value="<?= pv('emoji', $p, '🥐') ?>"></div>
  </div>
  <div class="field">
    <label for="foto">Foto do produto <span class="opt">(JPG, PNG ou WebP, até 3 MB)</span></label>
    <div class="upload">
      <div class="prev" id="preview"><?= lfoto($p['imagem'] ?? null, $p['emoji'] ?? '🥐', 'Foto atual', 'thumb-lg') ?></div>
      <div><input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" data-preview="#preview">
        <?php if (!empty($p['imagem'])): ?><label class="check"><input type="checkbox" name="remover_foto" value="1"> Remover a foto atual</label><?php endif; ?></div>
    </div>
  </div>
  <label class="check"><input type="checkbox" name="destaque" value="1" <?= ($post ? !empty($_POST['destaque']) : ($p['destaque'] ?? 0)) ? 'checked' : '' ?>> Mostrar em "Queridinhos da semana" na página inicial</label>
  <label class="check"><input type="checkbox" name="disponivel" value="1" <?= ($post ? !empty($_POST['disponivel']) : ($p['disponivel'] ?? 1)) ? 'checked' : '' ?>> Disponível para venda</label>
  <button class="btn btn-fit" type="submit"><?= $p ? 'Salvar alterações' : 'Cadastrar produto' ?></button>
</form>
<?php loj_footer();
