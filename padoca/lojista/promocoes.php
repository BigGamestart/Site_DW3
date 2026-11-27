<?php
require __DIR__ . '/../includes/lojista.php';
$L = exigir_lojista();
$lid = (int)$L['id'];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    elseif ($acao === 'anuncio') {
        $t = trim($_POST['titulo'] ?? ''); $s = trim($_POST['subtitulo'] ?? '');
        if (mb_strlen($t) < 5 || mb_strlen($t) > 120) $err[] = 'O título do anúncio deve ter de 5 a 120 caracteres.';
        if (mb_strlen($s) < 5 || mb_strlen($s) > 200) $err[] = 'O texto de apoio deve ter de 5 a 200 caracteres.';
        $q = db()->prepare('SELECT COUNT(*) FROM anuncios WHERE loja_id = ? AND ativo = 1'); $q->execute([$lid]);
        if ($q->fetchColumn() >= 3) $err[] = 'Você já tem 3 anúncios ativos. Desative um antes de criar outro.';
        $erroImg = null; $img = salvar_upload('imagem', 'anuncios', $erroImg);
        if ($erroImg) $err[] = $erroImg;
        if (!$err) {
            db()->prepare('INSERT INTO anuncios (loja_id, titulo, subtitulo, imagem, ordem, ativo) VALUES (?,?,?,?,10,1)')->execute([$lid, $t, $s, $img]);
            flash('Anúncio publicado na página inicial dos clientes.'); header('Location: promocoes.php'); exit;
        }
    } elseif ($acao === 'del_anuncio') {
        $q = db()->prepare('SELECT imagem FROM anuncios WHERE id = ? AND loja_id = ?'); $q->execute([(int)$_POST['id'], $lid]);
        if ($row = $q->fetch()) { db()->prepare('DELETE FROM anuncios WHERE id = ? AND loja_id = ?')->execute([(int)$_POST['id'], $lid]); apagar_upload($row['imagem']); flash('Anúncio excluído.'); }
        header('Location: promocoes.php'); exit;
    } elseif ($acao === 'cupom') {
        $cod = strtoupper(trim($_POST['codigo'] ?? '')); $tipo = $_POST['tipo'] ?? ''; $valor = (float)($_POST['valor'] ?? 0); $min = (float)($_POST['minimo'] ?? 0);
        if (!preg_match('/^[A-Z0-9]{3,20}$/', $cod)) $err[] = 'O código deve ter de 3 a 20 letras ou números, sem espaços.';
        if (!in_array($tipo, ['percentual', 'frete'], true)) $err[] = 'Escolha o tipo do cupom.';
        if ($tipo === 'percentual' && ($valor < 1 || $valor > 100)) $err[] = 'O desconto deve ficar entre 1% e 100%.';
        if ($tipo === 'frete') $valor = 0;
        if ($min < 0 || $min > 1000) $err[] = 'Confira o valor mínimo do pedido.';
        if (!$err) {
            $q = db()->prepare('SELECT 1 FROM cupons WHERE codigo = ?'); $q->execute([$cod]);
            if ($q->fetch()) $err[] = 'Já existe um cupom com esse código. Escolha outro.';
        }
        if (!$err) {
            db()->prepare('INSERT INTO cupons (codigo, tipo, valor, loja_id, minimo) VALUES (?,?,?,?,?)')->execute([$cod, $tipo, $valor, $lid, $min]);
            flash('Cupom ' . $cod . ' criado. Seus clientes já podem usar no pagamento.'); header('Location: promocoes.php'); exit;
        }
    } elseif ($acao === 'del_cupom') {
        db()->prepare('DELETE FROM cupons WHERE codigo = ? AND loja_id = ?')->execute([(string)($_POST['codigo'] ?? ''), $lid]);
        flash('Cupom excluído.'); header('Location: promocoes.php'); exit;
    }
}
$q = db()->prepare('SELECT * FROM anuncios WHERE loja_id = ? ORDER BY id DESC'); $q->execute([$lid]); $anuncios = $q->fetchAll();
$q = db()->prepare('SELECT * FROM cupons WHERE loja_id = ? ORDER BY criado_em DESC'); $q->execute([$lid]);
$cupons = $q->fetchAll();

loj_header('Promoções', 'promocoes', $L);
?>
<h1 class="title">Promoções</h1>
<?php mostrar_erros($err); ?>

<section class="card">
  <h2>Anúncios na página inicial</h2>
  <p class="sub">Aparecem no carrossel de destaques que os clientes veem ao entrar. Até 3 ativos ao mesmo tempo.</p>
  <?php foreach ($anuncios as $a): ?>
    <div class="prow">
      <?= lfoto($a['imagem'], '📣', $a['titulo'], 'thumb') ?>
      <div class="t-main"><b><?= e($a['titulo']) ?></b><small><?= e($a['subtitulo']) ?></small></div>
      <label class="mini-sw"><input type="checkbox" data-anuncio="<?= (int)$a['id'] ?>" <?= $a['ativo'] ? 'checked' : '' ?>><span><?= $a['ativo'] ? 'Ativo' : 'Pausado' ?></span></label>
      <form method="post" data-confirm="Excluir este anúncio?"><?= csrf_field() ?><input type="hidden" name="acao" value="del_anuncio"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-ghost btn-sm danger-btn">Excluir</button></form>
    </div>
  <?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" class="sub-form" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="anuncio">
    <h3>Novo anúncio</h3>
    <div class="field"><label for="titulo">Título</label><input id="titulo" name="titulo" maxlength="120" placeholder="Ex.: Combo café + croissant por R$ 19,90" value="<?= old('titulo') ?>"></div>
    <div class="field"><label for="subtitulo">Texto de apoio</label><input id="subtitulo" name="subtitulo" maxlength="200" placeholder="Ex.: Comece a manhã com a gente" value="<?= old('subtitulo') ?>"></div>
    <div class="field"><label for="imagem">Imagem de fundo <span class="opt">(opcional, formato largo funciona melhor)</span></label><input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp"></div>
    <button class="btn btn-fit" type="submit">Publicar anúncio</button>
  </form>
</section>

<section class="card">
  <h2>Cupons da sua loja</h2>
  <p class="sub">Só valem para pedidos feitos na sua loja. Passe o código para os clientes ou divulgue nas redes.</p>
  <?php foreach ($cupons as $c): ?>
    <div class="prow">
      <span class="cupom-tag"><?= e($c['codigo']) ?></span>
      <div class="t-main"><b><?= $c['tipo'] === 'percentual' ? rtrim(rtrim(number_format($c['valor'], 2, ',', ''), '0'), ',') . '% de desconto' : 'Frete grátis' ?></b><small><?= $c['minimo'] > 0 ? 'Pedido a partir de ' . brl($c['minimo']) : 'Sem valor mínimo' ?></small></div>
      <label class="mini-sw"><input type="checkbox" data-cupom="<?= e($c['codigo']) ?>" <?= $c['ativo'] ? 'checked' : '' ?>><span><?= $c['ativo'] ? 'Ativo' : 'Pausado' ?></span></label>
      <form method="post" data-confirm="Excluir o cupom <?= e($c['codigo']) ?>?"><?= csrf_field() ?><input type="hidden" name="acao" value="del_cupom"><input type="hidden" name="codigo" value="<?= e($c['codigo']) ?>"><button class="btn btn-ghost btn-sm danger-btn">Excluir</button></form>
    </div>
  <?php endforeach; ?>
  <form method="post" class="sub-form" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="cupom">
    <h3>Novo cupom</h3>
    <div class="row">
      <div class="field"><label for="codigo">Código</label><input id="codigo" name="codigo" maxlength="20" style="text-transform:uppercase" placeholder="BEMVINDO10" value="<?= old('codigo') ?>"></div>
      <div class="field"><label for="tipo">Tipo</label><select id="tipo" name="tipo"><option value="percentual">Desconto em %</option><option value="frete" <?= ($_POST['tipo'] ?? '') === 'frete' ? 'selected' : '' ?>>Frete grátis</option></select></div>
    </div>
    <div class="row">
      <div class="field"><label for="valor">Desconto (%)</label><input type="number" id="valor" name="valor" min="1" max="100" step="1" value="<?= e($_POST['valor'] ?? '10') ?>"></div>
      <div class="field"><label for="minimo">Pedido mínimo (R$)</label><input type="number" id="minimo" name="minimo" min="0" step="0.01" value="<?= e($_POST['minimo'] ?? '0') ?>"></div>
    </div>
    <button class="btn btn-fit" type="submit">Criar cupom</button>
  </form>
</section>
<?php loj_footer();
