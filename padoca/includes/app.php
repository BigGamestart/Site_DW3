<?php
require_once __DIR__ . '/config.php';

const TIPOS = ['padaria' => 'Padaria', 'cafeteria' => 'Cafeteria', 'confeitaria' => 'Confeitaria', 'doceria' => 'Doceria'];
const STATUS = ['recebido' => 'Pedido recebido', 'preparando' => 'Em preparo', 'a_caminho' => 'Saiu para entrega', 'entregue' => 'Entregue', 'cancelado' => 'Cancelado'];
const PAGAMENTOS = ['pix' => 'Pix', 'cartao_entrega' => 'Cartão na entrega', 'dinheiro' => 'Dinheiro'];

function exigir_cliente(): array {
    if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
    if ($_SESSION['user']['tipo'] !== 'cliente') { header('Location: painel.php'); exit; }
    return $_SESSION['user'];
}
function csrf_token(): string { csrf_field(); return $_SESSION['csrf']; }
function brl($v): string { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }

/** Foto com emoji de reserva: se a imagem não existir ou falhar, o emoji aparece. */
function foto(?string $url, string $emoji, string $alt, string $cls = ''): string {
    $img = $url ? '<img src="' . e($url) . '" alt="' . e($alt) . '" loading="lazy" onerror="this.remove()">' : '';
    return '<span class="foto ' . e($cls) . '" data-emoji="' . e($emoji) . '">' . $img . '</span>';
}

function endereco_cliente(int $uid): array {
    $q = db()->prepare('SELECT * FROM clientes WHERE usuario_id = ?');
    $q->execute([$uid]);
    return $q->fetch() ?: [];
}

/** Calcula o carrinho SEMPRE a partir do banco (nunca confia em preço vindo do navegador). */
function resumo_carrinho(bool $retirada = false): array {
    $r = ['loja' => null, 'itens' => [], 'qtd' => 0, 'subtotal' => 0.0, 'taxa' => 0.0, 'desconto' => 0.0, 'total' => 0.0, 'cupom' => null, 'minimo_ok' => true];
    $c = $_SESSION['cart'] ?? null;
    if (!$c || empty($c['itens'])) return $r;

    $q = db()->prepare('SELECT * FROM lojas WHERE id = ?');
    $q->execute([$c['loja']]);
    $loja = $q->fetch();
    if (!$loja) { unset($_SESSION['cart']); return $r; }

    $ids = array_keys($c['itens']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $q = db()->prepare("SELECT * FROM produtos WHERE loja_id = ? AND disponivel = 1 AND id IN ($in)");
    $q->execute(array_merge([$loja['id']], $ids));
    $prods = [];
    foreach ($q->fetchAll() as $p) $prods[$p['id']] = $p;

    foreach ($c['itens'] as $pid => $it) {
        if (!isset($prods[$pid])) { unset($_SESSION['cart']['itens'][$pid]); continue; }
        $p = $prods[$pid];
        $qtd = max(1, min(99, (int)$it['qtd']));
        $sub = round($qtd * (float)$p['preco'], 2);
        $r['itens'][] = ['id' => (int)$pid, 'nome' => $p['nome'], 'preco' => (float)$p['preco'], 'qtd' => $qtd,
                         'obs' => $it['obs'] ?? '', 'subtotal' => $sub, 'imagem' => $p['imagem'], 'emoji' => $p['emoji']];
        $r['qtd'] += $qtd;
        $r['subtotal'] += $sub;
    }
    if (!$r['itens']) { unset($_SESSION['cart']); return $r; }

    $r['loja'] = $loja;
    $r['taxa'] = $retirada ? 0.0 : (float)$loja['taxa_entrega'];
    if (!empty($_SESSION['cupom'])) {
        $q = db()->prepare('SELECT * FROM cupons WHERE codigo = ? AND ativo = 1 AND (loja_id IS NULL OR loja_id = ?)');
        $q->execute([$_SESSION['cupom'], $loja['id']]);
        $cp = $q->fetch();
        if ($cp && $r['subtotal'] < (float)$cp['minimo']) { $r['cupom_min'] = (float)$cp['minimo']; $cp = null; }
        if ($cp) {
            $r['cupom'] = $cp;
            $r['desconto'] = $cp['tipo'] === 'percentual' ? round($r['subtotal'] * $cp['valor'] / 100, 2) : $r['taxa'];
        }
    }
    $r['total'] = max(0, round($r['subtotal'] + $r['taxa'] - $r['desconto'], 2));
    $r['minimo_ok'] = $r['subtotal'] >= (float)$loja['pedido_minimo'];
    return $r;
}

function carrinho_json(): array {
    $r = resumo_carrinho();
    return [
        'loja' => $r['loja'] ? ['id' => (int)$r['loja']['id'], 'nome' => $r['loja']['nome'], 'minimo' => (float)$r['loja']['pedido_minimo']] : null,
        'itens' => $r['itens'], 'qtd' => $r['qtd'], 'subtotal' => round($r['subtotal'], 2),
        'taxa' => $r['taxa'], 'total' => $r['total'], 'minimo_ok' => $r['minimo_ok'],
    ];
}

const IC_PIN = '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>';
const IC_CART = '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2.5l2 10h9.5l2-7H7M9.5 19.5h.01M16.5 19.5h.01"/></svg>';

function app_header(string $titulo, string $page = ''): void {
    $u = $_SESSION['user'];
    $end = endereco_cliente($u['id']);
    $enderecoTxt = $end ? $end['endereco'] . ', ' . $end['numero'] : 'Sem endereço';
    $primeiro = explode(' ', trim($u['nome']))[0]; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($titulo) ?> · Pão &amp; Grão</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css">
<link rel="stylesheet" href="assets/css/chat.css">
</head>
<body data-page="<?= e($page) ?>">
<header class="topbar">
  <div class="wrap topbar-in">
    <a class="logo" href="home.php"><span class="logo-mark">P</span><span class="logo-txt">Pão &amp; Grão</span></a>
    <div class="addr"><?= IC_PIN ?><span><small>Entregar em</small><b><?= e($enderecoTxt) ?></b></span></div>
    <nav class="top-actions">
      <a class="toplink" href="pedidos.php">Meus pedidos</a>
      <button type="button" class="cart-btn" id="btn-cart" aria-label="Abrir carrinho"><?= IC_CART ?><span class="badge" id="cart-badge" hidden>0</span></button>
      <details class="user"><summary><?= e($primeiro) ?></summary>
        <div class="menu"><a href="pedidos.php">Meus pedidos</a><a href="logout.php">Sair</a></div></details>
    </nav>
  </div>
</header>
<main>
<?php }

function app_footer(): void { ?>
</main>
<div class="overlay" id="overlay" hidden></div>
<aside class="drawer" id="drawer" aria-label="Carrinho" aria-hidden="true">
  <div class="drawer-top"><h2>Seu carrinho</h2><button type="button" class="x" id="close-cart" aria-label="Fechar carrinho">&times;</button></div>
  <div class="drawer-loja" id="drawer-loja"></div>
  <div class="drawer-body" id="drawer-body"></div>
  <div class="drawer-foot" id="drawer-foot"></div>
</aside>
<button type="button" class="cartbar" id="cartbar" hidden><span id="cartbar-q"></span><b>Ver carrinho</b><span id="cartbar-t"></span></button>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="assets/js/app.js"></script>
<script src="assets/js/chat.js"></script>
</body>
</html>
<?php }

/** Código de 4 dígitos que o cliente informa ao entregador para confirmar a entrega. */
function pin_entrega(array $p): string {
    return str_pad((string)(crc32($p['id'] . '|' . $p['criado_em']) % 10000), 4, '0', STR_PAD_LEFT);
}
