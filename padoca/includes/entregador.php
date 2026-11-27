<?php
require_once __DIR__ . '/app.php';

// ====== REGRAS DE GANHO (ajuste como quiser) ======
const GANHO_BASE = 4.00;   // valor fixo por corrida
const GANHO_KM   = 1.50;   // valor por km
const MAX_ATIVOS = 2;      // entregas simultâneas
const SAQUE_MIN  = 20.00;  // saque mínimo
const VEICULOS   = ['moto' => 'Moto', 'bicicleta' => 'Bicicleta', 'carro' => 'Carro'];
const PIX_TIPOS  = ['cpf' => 'CPF', 'telefone' => 'Telefone', 'email' => 'E-mail', 'aleatoria' => 'Chave aleatória'];

/** Sem mapa/GPS ainda: a distância é uma estimativa estável (mesma loja + mesmo CEP = mesma distância). */
function distancia_estimada(int $lojaId, string $cep): float { return round(1 + (crc32($lojaId . '|' . $cep) % 66) / 10, 1); }
function ganho_corrida(float $km): float { return round(GANHO_BASE + GANHO_KM * $km, 2); }
function km_fmt($km): string { return number_format((float)$km, 1, ',', '') . ' km'; }

function ent_carregar(int $uid): ?array {
    $q = db()->prepare('SELECT u.id, u.nome, u.email, u.telefone, u.cpf, e.* FROM usuarios u JOIN entregadores e ON e.usuario_id = u.id WHERE u.id = ?');
    $q->execute([$uid]);
    return $q->fetch() ?: null;
}
function exigir_entregador(): array {
    if (empty($_SESSION['user'])) { header('Location: ../login.php'); exit; }
    if ($_SESSION['user']['tipo'] !== 'entregador') { header('Location: ../home.php'); exit; }
    $e = ent_carregar((int)$_SESSION['user']['id']);
    if (!$e) { header('Location: ../logout.php'); exit; }
    return $e;
}

function ent_resumo(int $uid, string $desde): array {
    $q = db()->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(ganho_entregador),0) AS g, COALESCE(SUM(distancia_km),0) AS km
                        FROM pedidos WHERE entregador_id = ? AND status = 'entregue' AND entregue_em >= ?");
    $q->execute([$uid, $desde]);
    return $q->fetch();
}
function ent_saldo(int $uid): float {
    $q = db()->prepare("SELECT COALESCE(SUM(ganho_entregador),0) FROM pedidos WHERE entregador_id = ? AND status = 'entregue'");
    $q->execute([$uid]);
    $ganho = (float)$q->fetchColumn();
    $s = db()->prepare("SELECT COALESCE(SUM(valor),0) FROM saques WHERE entregador_id = ?");
    $s->execute([$uid]);
    return round($ganho - (float)$s->fetchColumn(), 2);
}
/** Entregas aceitas e ainda não finalizadas */
function ent_ativos(int $uid): array {
    $q = db()->prepare("SELECT p.*, l.nome AS loja_nome, l.emoji, l.endereco AS loja_endereco, l.bairro AS loja_bairro, l.cidade AS loja_cidade,
                        u.nome AS cliente_nome, u.telefone AS cliente_tel,
                        (SELECT COALESCE(SUM(qtd),0) FROM pedido_itens WHERE pedido_id = p.id) AS qtd_itens
                        FROM pedidos p JOIN lojas l ON l.id = p.loja_id JOIN usuarios u ON u.id = p.cliente_id
                        WHERE p.entregador_id = ? AND p.status IN ('recebido','preparando','a_caminho') ORDER BY p.aceito_em");
    $q->execute([$uid]);
    return $q->fetchAll();
}
/** Pedidos de entrega livres, dentro do raio escolhido pelo entregador */
function ent_disponiveis(array $ent): array {
    if (!$ent['online'] || $ent['status'] !== 'aprovado') return [];
    $rows = db()->query("SELECT p.id, p.loja_id, p.total, p.pagamento, p.troco_para, p.bairro, p.cidade, p.cep, p.criado_em, p.status,
                         l.nome AS loja_nome, l.emoji, l.bairro AS loja_bairro, l.endereco AS loja_endereco,
                         (SELECT COALESCE(SUM(qtd),0) FROM pedido_itens WHERE pedido_id = p.id) AS qtd_itens
                         FROM pedidos p JOIN lojas l ON l.id = p.loja_id
                         WHERE p.modo = 'entrega' AND p.entregador_id IS NULL AND p.status IN ('recebido','preparando')
                         ORDER BY p.id DESC LIMIT 40")->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $km = distancia_estimada((int)$r['loja_id'], (string)$r['cep']);
        if ($km > (float)$ent['raio_km']) continue;
        $r['km'] = $km; $r['ganho'] = ganho_corrida($km);
        $out[] = $r;
    }
    return $out;
}

function end_cliente(array $p): string { return $p['endereco'] . ', ' . $p['numero'] . ' - ' . $p['bairro'] . ', ' . $p['cidade'] . ' - ' . $p['uf']; }
function end_loja(array $p): string { return $p['loja_endereco'] . ' - ' . $p['loja_bairro'] . ', ' . ($p['loja_cidade'] ?? 'Goiânia'); }
function maps_url(array $ends, string $veiculo): string {
    $dest = array_pop($ends);
    $u = 'https://www.google.com/maps/dir/?api=1&travelmode=' . ($veiculo === 'bicicleta' ? 'bicycling' : 'driving') . '&destination=' . rawurlencode($dest);
    return $ends ? $u . '&waypoints=' . rawurlencode(implode('|', $ends)) : $u;
}
function waze_url(string $end): string { return 'https://waze.com/ul?q=' . rawurlencode($end) . '&navigate=yes'; }
function pag_aviso(array $p): string {
    if ($p['pagamento'] === 'pix') return 'Pago online, não cobrar';
    if ($p['pagamento'] === 'dinheiro') return 'Receber ' . brl($p['total']) . ' em dinheiro' . (!empty($p['troco_para']) ? ' (troco para ' . brl($p['troco_para']) . ')' : '');
    return 'Receber ' . brl($p['total']) . ' na maquininha';
}

const ICONS = [
    'inicio'  => '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>',
    'pedidos' => '<path d="M6 7h12l-1 13H7L6 7zM9 7a3 3 0 0 1 6 0"/>',
    'rota'    => '<circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="6" r="2.5"/><path d="M8.5 18H15a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h6.5"/>',
    'ganhos'  => '<path d="M3 7h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7zM3 7l12-3v3M16 13.5h.01"/>',
    'config'  => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9L7 7M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1"/>',
];
function ic(string $k): string { return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . ICONS[$k] . '</svg>'; }

function ent_header(string $titulo, string $ativo, array $ent): void {
    $disp = count(ent_disponiveis($ent));
    $nat = count(ent_ativos((int)$ent['id']));
    $primeiro = explode(' ', trim($ent['nome']))[0];
    $nav = ['inicio' => ['index.php', 'Início', 0], 'pedidos' => ['pedidos.php', 'Pedidos', $disp], 'rota' => ['rota.php', 'Rota', $nat],
            'ganhos' => ['ganhos.php', 'Ganhos', 0], 'config' => ['configuracoes.php', 'Ajustes', 0]];
    $flash = flash(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($titulo) ?> · Entregador · Pão &amp; Grão</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/entregador.css">
</head>
<body data-online="<?= (int)$ent['online'] ?>" data-som="<?= (int)$ent['som_alerta'] ?>" data-aprovado="<?= $ent['status'] === 'aprovado' ? 1 : 0 ?>">
<header class="topbar">
  <a class="logo" href="index.php"><span class="logo-mark">P</span><span class="logo-txt">Pão &amp; Grão <small>Entregador</small></span></a>
  <div class="top-right">
    <span class="status-txt" id="status-txt"><?= $ent['online'] ? 'Online' : 'Offline' ?></span>
    <button type="button" class="switch" id="sw-online" role="switch" aria-checked="<?= $ent['online'] ? 'true' : 'false' ?>" aria-label="Ficar online para receber entregas"><i></i></button>
    <details class="user"><summary><?= e($primeiro) ?></summary>
      <div class="menu"><a href="configuracoes.php">Ajustes</a><a href="../logout.php">Sair</a></div></details>
  </div>
</header>
<div class="shell">
  <nav class="side" aria-label="Menu">
    <?php foreach ($nav as $k => [$href, $lbl, $n]): ?>
      <a href="<?= $href ?>" class="<?= $ativo === $k ? 'on' : '' ?>"><?= ic($k) ?><span><?= $lbl ?></span><?= $n ? '<em class="nb">' . $n . '</em>' : '' ?></a>
    <?php endforeach; ?>
  </nav>
  <main class="content">
  <?php if ($flash): ?><div class="alert alert-<?= $flash[0] === 'ok' ? 'ok' : 'err' ?>" role="status"><?= e($flash[1]) ?></div><?php endif; ?>
  <?php if ($ent['status'] === 'pendente'): ?>
    <div class="alert alert-warn"><b>Cadastro em análise.</b> Assim que for aprovado você poderá ficar online e aceitar entregas.
      <?php if (APP_DEBUG): ?><form method="post" action="index.php" class="inline"><?= csrf_field() ?><input type="hidden" name="acao" value="aprovar_dev"><button class="linkbtn">Aprovar minha conta (modo desenvolvimento)</button></form><?php endif; ?></div>
  <?php elseif ($ent['status'] === 'bloqueado'): ?>
    <div class="alert alert-err"><b>Conta bloqueada.</b> Entre em contato com o suporte.</div>
  <?php endif; ?>
<?php
    $GLOBALS['__nav'] = [$nav, $ativo];
}

function ent_footer(): void { [$nav, $ativo] = $GLOBALS['__nav']; ?>
  </main>
</div>
<nav class="tabbar" aria-label="Menu">
  <?php foreach ($nav as $k => [$href, $lbl, $n]): ?>
    <a href="<?= $href ?>" class="<?= $ativo === $k ? 'on' : '' ?>"><?= ic($k) ?><span><?= $lbl ?></span><?= $n ? '<em class="nb">' . $n . '</em>' : '' ?></a>
  <?php endforeach; ?>
</nav>
<div class="modal" id="pin-modal" hidden>
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="pin-t">
    <h3 id="pin-t">Confirmar entrega</h3>
    <p class="sub">Peça ao cliente o código de 4 dígitos que aparece no pedido dele.</p>
    <input id="pin-input" inputmode="numeric" maxlength="4" autocomplete="off" placeholder="0000" aria-label="Código de entrega">
    <div class="modal-foot"><button type="button" class="btn btn-ghost" id="pin-cancel">Cancelar</button><button type="button" class="btn" id="pin-ok">Confirmar</button></div>
  </div>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="../assets/js/entregador.js"></script>
</body>
</html>
<?php }
