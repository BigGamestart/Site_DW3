<?php
require __DIR__ . '/../includes/app.php';
header('Content-Type: application/json; charset=utf-8');

function fim(array $d, int $code = 200): void { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

if (empty($_SESSION['user']) || $_SESSION['user']['tipo'] !== 'cliente') fim(['erro' => 'Entre na sua conta.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fim(['erro' => 'Método inválido.'], 405);
$in = json_decode(file_get_contents('php://input'), true) ?: [];
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($in['csrf'] ?? ''))) fim(['erro' => 'Sessão expirada. Recarregue a página.'], 419);

$acao = $in['acao'] ?? 'ver';
$pid = (int)($in['produto_id'] ?? 0);
$cart = $_SESSION['cart'] ?? ['loja' => 0, 'itens' => []];

if ($acao === 'add') {
    $q = db()->prepare('SELECT p.id, p.loja_id, l.aberta FROM produtos p JOIN lojas l ON l.id = p.loja_id WHERE p.id = ? AND p.disponivel = 1');
    $q->execute([$pid]);
    $p = $q->fetch();
    if (!$p) fim(['erro' => 'Produto indisponível.'], 404);
    if (!$p['aberta']) fim(['erro' => 'Esta loja está fechada agora.'], 422);

    // O carrinho só aceita itens de uma loja por vez
    if ($cart['itens'] && (int)$cart['loja'] !== (int)$p['loja_id']) {
        if (empty($in['limpar'])) {
            $n = db()->prepare('SELECT nome FROM lojas WHERE id = ?');
            $n->execute([$cart['loja']]);
            fim(['conflito' => true, 'loja_atual' => $n->fetchColumn()], 409);
        }
        $cart = ['loja' => 0, 'itens' => []];
    }
    $cart['loja'] = (int)$p['loja_id'];
    $qtd = max(1, min(99, (int)($in['qtd'] ?? 1)));
    $atual = $cart['itens'][$pid]['qtd'] ?? 0;
    $obs = mb_substr(trim((string)($in['obs'] ?? ($cart['itens'][$pid]['obs'] ?? ''))), 0, 140);
    $cart['itens'][$pid] = ['qtd' => min(99, $atual + $qtd), 'obs' => $obs];
} elseif ($acao === 'set') {
    if (isset($cart['itens'][$pid])) {
        $qtd = (int)($in['qtd'] ?? 0);
        if ($qtd <= 0) unset($cart['itens'][$pid]); else $cart['itens'][$pid]['qtd'] = min(99, $qtd);
    }
} elseif ($acao === 'remove') {
    unset($cart['itens'][$pid]);
} elseif ($acao === 'limpar') {
    $cart = ['loja' => 0, 'itens' => []];
}
if (!$cart['itens']) $cart = ['loja' => 0, 'itens' => []];
$_SESSION['cart'] = $cart;
fim(carrinho_json());
