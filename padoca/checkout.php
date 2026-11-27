<?php
require __DIR__ . '/includes/app.php';
$u = exigir_cliente();
$end = endereco_cliente($u['id']);
$err = [];
$erroCupom = '';
$acao = $_POST['acao'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $acao === 'cupom') {
    if (csrf_ok()) {
        $cod = strtoupper(trim($_POST['cupom'] ?? ''));
        if ($cod === '') unset($_SESSION['cupom']);
        else {
            $q = db()->prepare('SELECT 1 FROM cupons WHERE codigo = ? AND ativo = 1 AND (loja_id IS NULL OR loja_id = ?)');
            $q->execute([$cod, (int)($_SESSION['cart']['loja'] ?? 0)]);
            if ($q->fetch()) $_SESSION['cupom'] = $cod; else $erroCupom = 'Cupom inválido ou expirado.';
        }
    }
    $acao = '';
}

$modo = ($_POST['modo'] ?? 'entrega') === 'retirada' ? 'retirada' : 'entrega';
$r = resumo_carrinho($modo === 'retirada');
if (!$r['itens']) { header('Location: home.php'); exit; }
$loja = $r['loja'];
if (!empty($r['cupom_min']) && !$erroCupom) $erroCupom = 'Este cupom vale para pedidos a partir de ' . brl($r['cupom_min']) . '.';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $acao === 'finalizar') {
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    else {
        $pag = $_POST['pagamento'] ?? '';
        $f = [];
        foreach (['cep', 'endereco', 'numero', 'complemento', 'bairro', 'cidade', 'uf'] as $k) $f[$k] = trim($_POST[$k] ?? '');
        $f['cep'] = digits($f['cep']);
        $f['uf'] = strtoupper($f['uf']);

        if (!$loja['aberta']) $err[] = 'Esta loja acabou de fechar. Tente novamente mais tarde.';
        if (!$r['minimo_ok']) $err[] = 'O pedido mínimo desta loja é ' . brl($loja['pedido_minimo']) . '.';
        if ($modo === 'entrega') {
            if (strlen($f['cep']) !== 8) $err[] = 'CEP inválido.';
            foreach (['endereco' => 'a rua', 'numero' => 'o número', 'bairro' => 'o bairro', 'cidade' => 'a cidade'] as $k => $l)
                if ($f[$k] === '') $err[] = "Informe $l.";
            if (!preg_match('/^[A-Z]{2}$/', $f['uf'])) $err[] = 'Informe a UF (ex.: GO).';
        }
        if (!isset(PAGAMENTOS[$pag])) $err[] = 'Escolha a forma de pagamento.';
        $troco = null;
        if ($pag === 'dinheiro' && trim($_POST['troco'] ?? '') !== '') {
            $troco = (float)str_replace(['.', ','], ['', '.'], preg_replace('/[^\d,.]/', '', $_POST['troco']));
            if ($troco < $r['total']) $err[] = 'O valor para troco deve ser maior ou igual ao total do pedido.';
        }

        if (!$err) {
            try {
                db()->beginTransaction();
                $q = db()->prepare('INSERT INTO pedidos (cliente_id,loja_id,modo,subtotal,taxa_entrega,desconto,cupom,total,pagamento,troco_para,observacao,cep,endereco,numero,complemento,bairro,cidade,uf)
                                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $ent = $modo === 'entrega';
                $q->execute([$u['id'], $loja['id'], $modo, $r['subtotal'], $r['taxa'], $r['desconto'], $r['cupom']['codigo'] ?? null, $r['total'], $pag, $troco,
                    mb_substr(trim($_POST['observacao'] ?? ''), 0, 200) ?: null,
                    $ent ? $f['cep'] : null, $ent ? $f['endereco'] : null, $ent ? $f['numero'] : null, $ent ? ($f['complemento'] ?: null) : null,
                    $ent ? $f['bairro'] : null, $ent ? $f['cidade'] : null, $ent ? $f['uf'] : null]);
                $pid = (int)db()->lastInsertId();
                $qi = db()->prepare('INSERT INTO pedido_itens (pedido_id,produto_id,nome,preco,qtd,obs) VALUES (?,?,?,?,?,?)');
                foreach ($r['itens'] as $it) $qi->execute([$pid, $it['id'], $it['nome'], $it['preco'], $it['qtd'], $it['obs'] ?: null]);
                db()->commit();
                unset($_SESSION['cart'], $_SESSION['cupom']);
                header('Location: pedido.php?id=' . $pid . '&novo=1'); exit;
            } catch (Throwable $t) {
                if (db()->inTransaction()) db()->rollBack();
                $err[] = 'Não foi possível finalizar o pedido agora. Tente novamente.';
            }
        }
    }
}

function v(string $k, array $end): string { return e($_POST[$k] ?? $end[$k] ?? ''); }
$pagSel = $_POST['pagamento'] ?? 'pix';
app_header('Finalizar pedido', 'checkout');
?>
<div class="wrap">
  <a class="voltar" href="loja.php?id=<?= (int)$loja['id'] ?>">&larr; Voltar ao cardápio</a>
  <h1 class="sec-title">Finalizar pedido</h1>
  <?php mostrar_erros($err); ?>

  <div class="checkout">
    <form method="post" id="form-pedido" class="co-main" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="acao" value="finalizar">

      <section class="co-box">
        <h2>1. Como você quer receber?</h2>
        <div class="seg">
          <label><input type="radio" name="modo" value="entrega" <?= $modo === 'entrega' ? 'checked' : '' ?>><span><b>Entrega</b><small><?= (int)$loja['tempo_min'] ?>–<?= (int)$loja['tempo_max'] ?> min</small></span></label>
          <label><input type="radio" name="modo" value="retirada" <?= $modo === 'retirada' ? 'checked' : '' ?>><span><b>Retirar na loja</b><small>Sem taxa, <?= e($loja['bairro']) ?></small></span></label>
        </div>
        <div id="bloco-endereco">
          <div class="row">
            <div class="field"><label for="cep">CEP</label><input id="cep" name="cep" data-mask="cep" inputmode="numeric" value="<?= v('cep', $end) ?>"></div>
            <div class="field"><label for="numero">Número</label><input id="numero" name="numero" value="<?= v('numero', $end) ?>"></div>
          </div>
          <div class="field"><label for="endereco">Rua</label><input id="endereco" name="endereco" value="<?= v('endereco', $end) ?>"></div>
          <div class="field"><label for="complemento">Complemento <span class="opt">(opcional)</span></label><input id="complemento" name="complemento" value="<?= v('complemento', $end) ?>"></div>
          <div class="row">
            <div class="field"><label for="bairro">Bairro</label><input id="bairro" name="bairro" value="<?= v('bairro', $end) ?>"></div>
            <div class="field"><label for="cidade">Cidade</label><input id="cidade" name="cidade" value="<?= v('cidade', $end) ?>"></div>
            <div class="field field-uf"><label for="uf">UF</label><input id="uf" name="uf" maxlength="2" value="<?= v('uf', $end) ?>"></div>
          </div>
        </div>
      </section>

      <section class="co-box">
        <h2>2. Como você quer pagar?</h2>
        <p class="sub">O pagamento é feito na entrega ou por Pix após confirmar.</p>
        <div class="seg seg-3">
          <?php foreach (PAGAMENTOS as $k => $l): ?>
            <label><input type="radio" name="pagamento" value="<?= $k ?>" <?= $pagSel === $k ? 'checked' : '' ?>><span><b><?= e($l) ?></b></span></label>
          <?php endforeach; ?>
        </div>
        <div class="field" id="bloco-troco" hidden>
          <label for="troco">Troco para quanto? <span class="opt">(opcional)</span></label>
          <input id="troco" name="troco" inputmode="decimal" placeholder="Ex.: 50,00" value="<?= old('troco') ?>">
        </div>
      </section>

      <section class="co-box">
        <h2>3. Observações</h2>
        <div class="field"><label for="observacao" class="sr">Observações do pedido</label>
          <textarea id="observacao" name="observacao" rows="2" maxlength="200" placeholder="Ex.: tocar a campainha, deixar na portaria"><?= old('observacao') ?></textarea></div>
      </section>
    </form>

    <aside class="co-side" data-subtotal="<?= $r['subtotal'] ?>" data-taxa="<?= (float)$loja['taxa_entrega'] ?>" data-desc="<?= $r['desconto'] ?>" data-cupom="<?= e($r['cupom']['tipo'] ?? '') ?>">
      <div class="co-box">
        <h2>Seu pedido em <?= e($loja['nome']) ?></h2>
        <ul class="co-itens">
          <?php foreach ($r['itens'] as $it): ?>
            <li><?= foto($it['imagem'], $it['emoji'], $it['nome'], 'thumb') ?>
              <span><b><?= (int)$it['qtd'] ?>× <?= e($it['nome']) ?></b><?php if ($it['obs']): ?><small><?= e($it['obs']) ?></small><?php endif; ?></span>
              <span><?= brl($it['subtotal']) ?></span></li>
          <?php endforeach; ?>
        </ul>
        <button type="button" class="linkbtn" id="editar-carrinho">Editar itens</button>

        <form method="post" class="cupom">
          <?= csrf_field() ?><input type="hidden" name="acao" value="cupom">
          <label for="cupom" class="sr">Cupom de desconto</label>
          <input id="cupom" name="cupom" placeholder="Cupom de desconto" value="<?= e($_SESSION['cupom'] ?? '') ?>">
          <button class="btn btn-ghost" type="submit"><?= !empty($_SESSION['cupom']) ? 'Trocar' : 'Aplicar' ?></button>
        </form>
        <?php if ($erroCupom): ?><p class="erro-txt"><?= e($erroCupom) ?></p><?php elseif ($r['cupom']): ?><p class="ok-txt">Cupom <?= e($r['cupom']['codigo']) ?> aplicado.</p><?php endif; ?>

        <dl class="totais">
          <div><dt>Subtotal</dt><dd id="r-sub"><?= brl($r['subtotal']) ?></dd></div>
          <div><dt>Taxa de entrega</dt><dd id="r-taxa"><?= brl($r['taxa']) ?></dd></div>
          <div class="desc" <?= $r['desconto'] > 0 ? '' : 'hidden' ?> id="linha-desc"><dt>Desconto</dt><dd id="r-desc">&minus; <?= brl($r['desconto']) ?></dd></div>
          <div class="total"><dt>Total</dt><dd id="r-total"><?= brl($r['total']) ?></dd></div>
        </dl>
        <?php if (!$r['minimo_ok']): ?><p class="erro-txt">Faltam <?= brl($loja['pedido_minimo'] - $r['subtotal']) ?> para o pedido mínimo.</p><?php endif; ?>
        <button class="btn" type="submit" form="form-pedido" <?= ($r['minimo_ok'] && $loja['aberta']) ? '' : 'disabled' ?>>Confirmar pedido</button>
      </div>
    </aside>
  </div>
</div>
<?php app_footer();
