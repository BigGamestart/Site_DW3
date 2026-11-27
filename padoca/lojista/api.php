<?php
require __DIR__ . '/../includes/lojista.php';
header('Content-Type: application/json; charset=utf-8');
function fim(array $d, int $code = 200): void { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

if (empty($_SESSION['user']) || $_SESSION['user']['tipo'] !== 'lojista') fim(['erro' => 'Entre na sua conta.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fim(['erro' => 'Método inválido.'], 405);
$in = json_decode(file_get_contents('php://input'), true) ?: [];
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($in['csrf'] ?? ''))) fim(['erro' => 'Sessão expirada. Recarregue a página.'], 419);
$L = loj_carregar((int)$_SESSION['user']['id']);
if (!$L) fim(['erro' => 'Loja não encontrada.'], 404);
$lid = (int)$L['id'];
$id = (int)($in['id'] ?? 0);
$on = empty($in['valor']) ? 0 : 1;

function mudou(PDOStatement $s, string $msg): void { if ($s->rowCount() === 0) fim(['erro' => $msg], 422); fim(['ok' => true]); }

switch ($in['acao'] ?? '') {
    case 'aberta':
        if ($on) {
            $q = db()->prepare('SELECT COUNT(*) FROM produtos WHERE loja_id = ? AND disponivel = 1'); $q->execute([$lid]);
            if (!$q->fetchColumn()) fim(['erro' => 'Cadastre pelo menos um produto disponível antes de abrir a loja.'], 422);
        }
        db()->prepare('UPDATE lojas SET aberta = ? WHERE id = ?')->execute([$on, $lid]);
        fim(['ok' => true]);

    case 'aceitar':
        $s = db()->prepare("UPDATE pedidos SET status = 'preparando' WHERE id = ? AND loja_id = ? AND status = 'recebido'");
        $s->execute([$id, $lid]); mudou($s, 'Este pedido já foi tratado.');

    case 'pronto':
        // Retirada: já fica "pronto para retirar". Entrega: avisa o entregador e continua aguardando a coleta.
        $s = db()->prepare("UPDATE pedidos SET pronto_em = NOW(), status = IF(modo = 'retirada', 'a_caminho', status)
                            WHERE id = ? AND loja_id = ? AND status = 'preparando' AND pronto_em IS NULL");
        $s->execute([$id, $lid]); mudou($s, 'Não foi possível marcar como pronto.');

    case 'retirado':
        $s = db()->prepare("UPDATE pedidos SET status = 'entregue', entregue_em = NOW() WHERE id = ? AND loja_id = ? AND modo = 'retirada' AND status = 'a_caminho'");
        $s->execute([$id, $lid]); mudou($s, 'Não foi possível concluir a retirada.');

    case 'cancelar':
        $motivo = mb_substr(trim((string)($in['motivo'] ?? '')), 0, 200) ?: 'Cancelado pela loja';
        $s = db()->prepare("UPDATE pedidos SET status = 'cancelado', cancelado_motivo = ? WHERE id = ? AND loja_id = ? AND status IN ('recebido','preparando')");
        $s->execute([$motivo, $id, $lid]); mudou($s, 'Este pedido não pode mais ser cancelado.');

    case 'disponivel':
        $s = db()->prepare('UPDATE produtos SET disponivel = ? WHERE id = ? AND loja_id = ?');
        $s->execute([$on, $id, $lid]); fim(['ok' => true]);

    case 'toggle_anuncio':
        if ($on) {
            $q = db()->prepare('SELECT COUNT(*) FROM anuncios WHERE loja_id = ? AND ativo = 1 AND id <> ?'); $q->execute([$lid, $id]);
            if ($q->fetchColumn() >= 3) fim(['erro' => 'Você já tem 3 anúncios ativos. Desative um antes.'], 422);
        }
        db()->prepare('UPDATE anuncios SET ativo = ? WHERE id = ? AND loja_id = ?')->execute([$on, $id, $lid]);
        fim(['ok' => true]);

    case 'toggle_cupom':
        db()->prepare('UPDATE cupons SET ativo = ? WHERE codigo = ? AND loja_id = ?')->execute([$on, (string)($in['codigo'] ?? ''), $lid]);
        fim(['ok' => true]);

    default:
        fim(['erro' => 'Ação inválida.'], 400);
}
