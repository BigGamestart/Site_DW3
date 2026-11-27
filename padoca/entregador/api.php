<?php
require __DIR__ . '/../includes/entregador.php';
header('Content-Type: application/json; charset=utf-8');
function fim(array $d, int $code = 200): void { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

if (empty($_SESSION['user']) || $_SESSION['user']['tipo'] !== 'entregador') fim(['erro' => 'Entre na sua conta.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fim(['erro' => 'Método inválido.'], 405);
$in = json_decode(file_get_contents('php://input'), true) ?: [];
if (!hash_equals($_SESSION['csrf'] ?? '', (string)($in['csrf'] ?? ''))) fim(['erro' => 'Sessão expirada. Recarregue a página.'], 419);

$ent = ent_carregar((int)$_SESSION['user']['id']);
if (!$ent) fim(['erro' => 'Conta não encontrada.'], 404);
$uid = (int)$ent['id'];
$acao = $in['acao'] ?? '';
$pid = (int)($in['pedido_id'] ?? 0);

switch ($acao) {
    case 'online':
        if ($ent['status'] !== 'aprovado') fim(['erro' => 'Seu cadastro ainda está em análise.'], 403);
        db()->prepare('UPDATE entregadores SET online = ? WHERE usuario_id = ?')->execute([empty($in['valor']) ? 0 : 1, $uid]);
        fim(['ok' => true, 'online' => !empty($in['valor'])]);

    case 'aceitar':
        if ($ent['status'] !== 'aprovado') fim(['erro' => 'Seu cadastro ainda está em análise.'], 403);
        if (!$ent['online']) fim(['erro' => 'Fique online para aceitar entregas.'], 422);
        if (count(ent_ativos($uid)) >= MAX_ATIVOS) fim(['erro' => 'Você já tem ' . MAX_ATIVOS . ' entregas em andamento. Finalize uma antes de aceitar outra.'], 422);
        $q = db()->prepare("SELECT id, loja_id, cep FROM pedidos WHERE id = ? AND modo = 'entrega' AND entregador_id IS NULL AND status IN ('recebido','preparando')");
        $q->execute([$pid]);
        $p = $q->fetch();
        if (!$p) fim(['erro' => 'Essa entrega não está mais disponível.'], 409);
        $km = distancia_estimada((int)$p['loja_id'], (string)$p['cep']);
        $u = db()->prepare("UPDATE pedidos SET entregador_id = ?, aceito_em = NOW(), distancia_km = ?, ganho_entregador = ?
                            WHERE id = ? AND entregador_id IS NULL AND status IN ('recebido','preparando')");
        $u->execute([$uid, $km, ganho_corrida($km), $pid]);
        if ($u->rowCount() === 0) fim(['erro' => 'Outro entregador aceitou primeiro.'], 409);
        fim(['ok' => true]);

    case 'coletar':
        $u = db()->prepare("UPDATE pedidos SET status = 'a_caminho', coletado_em = NOW() WHERE id = ? AND entregador_id = ? AND status IN ('recebido','preparando')");
        $u->execute([$pid, $uid]);
        if ($u->rowCount() === 0) fim(['erro' => 'Não foi possível confirmar a coleta.'], 422);
        fim(['ok' => true]);

    case 'entregar':
        $q = db()->prepare("SELECT id, criado_em FROM pedidos WHERE id = ? AND entregador_id = ? AND status = 'a_caminho'");
        $q->execute([$pid, $uid]);
        $p = $q->fetch();
        if (!$p) fim(['erro' => 'Pedido não encontrado ou ainda não coletado.'], 422);
        if (!hash_equals(pin_entrega($p), digits((string)($in['pin'] ?? '')))) fim(['erro' => 'Código incorreto. Confira com o cliente.'], 422);
        db()->prepare("UPDATE pedidos SET status = 'entregue', entregue_em = NOW() WHERE id = ?")->execute([$pid]);
        fim(['ok' => true]);

    case 'desistir':
        $u = db()->prepare("UPDATE pedidos SET entregador_id = NULL, aceito_em = NULL, ganho_entregador = NULL, distancia_km = NULL
                            WHERE id = ? AND entregador_id = ? AND status IN ('recebido','preparando')");
        $u->execute([$pid, $uid]);
        if ($u->rowCount() === 0) fim(['erro' => 'Só é possível desistir antes de coletar o pedido.'], 422);
        fim(['ok' => true]);

    case 'gerar_teste': // só em modo desenvolvimento: cria 3 pedidos para você testar
        if (!APP_DEBUG) fim(['erro' => 'Indisponível.'], 403);
        $c = db()->query("SELECT u.id AS uid, c.* FROM usuarios u JOIN clientes c ON c.usuario_id = u.id WHERE u.tipo = 'cliente' ORDER BY u.id LIMIT 1")->fetch();
        if (!$c) fim(['erro' => 'Crie antes uma conta de cliente (cadastro.php) para gerar pedidos de teste.'], 422);
        $lojas = db()->query('SELECT id, taxa_entrega FROM lojas WHERE aberta = 1 ORDER BY RAND() LIMIT 3')->fetchAll();
        try {
            db()->beginTransaction();
            foreach ($lojas as $l) {
                $ps = db()->prepare('SELECT * FROM produtos WHERE loja_id = ? AND disponivel = 1 ORDER BY RAND() LIMIT 2');
                $ps->execute([$l['id']]);
                $prods = $ps->fetchAll();
                if (!$prods) continue;
                $sub = 0; $itens = [];
                foreach ($prods as $pr) { $qt = random_int(1, 2); $sub += $qt * $pr['preco']; $itens[] = [$pr, $qt]; }
                $total = $sub + $l['taxa_entrega'];
                $pag = ['pix', 'dinheiro', 'cartao_entrega'][random_int(0, 2)];
                db()->prepare("INSERT INTO pedidos (cliente_id,loja_id,status,modo,subtotal,taxa_entrega,total,pagamento,cep,endereco,numero,complemento,bairro,cidade,uf)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$c['uid'], $l['id'], random_int(0, 1) ? 'recebido' : 'preparando', 'entrega', $sub, $l['taxa_entrega'], $total, $pag,
                               $c['cep'], $c['endereco'], $c['numero'], $c['complemento'], $c['bairro'], $c['cidade'], $c['uf']]);
                $novo = (int)db()->lastInsertId();
                $qi = db()->prepare('INSERT INTO pedido_itens (pedido_id,produto_id,nome,preco,qtd) VALUES (?,?,?,?,?)');
                foreach ($itens as [$pr, $qt]) $qi->execute([$novo, $pr['id'], $pr['nome'], $pr['preco'], $qt]);
            }
            db()->commit();
        } catch (Throwable $t) {
            if (db()->inTransaction()) db()->rollBack();
            fim(['erro' => 'Não foi possível gerar os pedidos de teste.'], 500);
        }
        fim(['ok' => true]);

    default:
        fim(['erro' => 'Ação inválida.'], 400);
}
