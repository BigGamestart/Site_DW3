<?php
require __DIR__ . '/../includes/app.php';
header('Content-Type: application/json; charset=utf-8');
function fim(array $d, int $code = 200): void { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

if (empty($_SESSION['user'])) fim(['erro' => 'Entre na sua conta.'], 401);
$u = $_SESSION['user'];
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$in = $post ? (json_decode(file_get_contents('php://input'), true) ?: []) : $_GET;
if ($post && !hash_equals($_SESSION['csrf'] ?? '', (string)($in['csrf'] ?? ''))) fim(['erro' => 'Sessão expirada. Recarregue a página.'], 419);

// Descobre quem é quem na conversa (uma conversa = 1 cliente + 1 loja)
if ($u['tipo'] === 'cliente') {
    $lojaId = (int)($in['loja_id'] ?? 0); $cliId = (int)$u['id']; $eu = 'cliente';
    $q = db()->prepare('SELECT nome FROM lojas WHERE id = ?'); $q->execute([$lojaId]);
    $outro = $q->fetchColumn();
    if (!$outro) fim(['erro' => 'Loja não encontrada.'], 404);
} elseif ($u['tipo'] === 'lojista') {
    $q = db()->prepare('SELECT id FROM lojas WHERE dono_id = ?'); $q->execute([$u['id']]);
    $lojaId = (int)$q->fetchColumn(); $cliId = (int)($in['cliente_id'] ?? 0); $eu = 'loja';
    $q = db()->prepare("SELECT u.nome FROM usuarios u WHERE u.id = ? AND u.tipo = 'cliente' AND (
                        EXISTS (SELECT 1 FROM mensagens m WHERE m.loja_id = ? AND m.cliente_id = u.id) OR EXISTS (SELECT 1 FROM pedidos p WHERE p.loja_id = ? AND p.cliente_id = u.id))");
    $q->execute([$cliId, $lojaId, $lojaId]);
    $outro = $q->fetchColumn();
    if (!$lojaId || !$outro) fim(['erro' => 'Conversa não encontrada.'], 404);
} else fim(['erro' => 'Sem permissão.'], 403);

if ($post) {
    $texto = trim((string)($in['texto'] ?? ''));
    if ($texto === '' || mb_strlen($texto) > 500) fim(['erro' => 'Escreva uma mensagem de até 500 caracteres.'], 422);
    db()->prepare('INSERT INTO mensagens (loja_id, cliente_id, autor, texto) VALUES (?,?,?,?)')->execute([$lojaId, $cliId, $eu, $texto]);
    fim(['ok' => true]);
}

$desde = (int)($in['desde'] ?? 0);
$q = db()->prepare('SELECT id, autor, texto, criado_em FROM mensagens WHERE loja_id = ? AND cliente_id = ? AND id > ? ORDER BY id LIMIT 100');
$q->execute([$lojaId, $cliId, $desde]);
$msgs = [];
foreach ($q->fetchAll() as $m) {
    $t = strtotime($m['criado_em']);
    $msgs[] = ['id' => (int)$m['id'], 'autor' => $m['autor'], 'texto' => $m['texto'], 'hora' => date(date('Y-m-d', $t) === date('Y-m-d') ? 'H:i' : 'd/m H:i', $t)];
}
// Marca como lidas as mensagens da outra pessoa
db()->prepare('UPDATE mensagens SET lida = 1 WHERE loja_id = ? AND cliente_id = ? AND autor = ? AND lida = 0')->execute([$lojaId, $cliId, $eu === 'cliente' ? 'loja' : 'cliente']);
fim(['eu' => $eu, 'nome' => $outro, 'msgs' => $msgs]);
