<?php
require_once __DIR__ . '/app.php';

const LICONS = [
    'inicio'    => '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>',
    'pedidos'   => '<path d="M6 7h12l-1 13H7L6 7zM9 7a3 3 0 0 1 6 0"/>',
    'produtos'  => '<path d="M3 8l9-5 9 5v8l-9 5-9-5V8zM3 8l9 5 9-5M12 13v8"/>',
    'vendas'    => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    'mensagens' => '<path d="M4 5h16v11H9l-5 4V5z"/>',
    'promocoes' => '<path d="M3 12V3h9l9 9-9 9-9-9zM7.5 7.5h.01"/>',
    'config'    => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9L7 7M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1"/>',
];
function lic(string $k): string { return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . LICONS[$k] . '</svg>'; }

/** Carrega o lojista logado junto com a loja dele (id = id da loja, uid = id do usuário). */
function loj_carregar(int $uid): ?array {
    $q = db()->prepare('SELECT u.id AS uid, u.nome AS dono_nome, u.email, u.telefone AS dono_tel, l.* FROM usuarios u JOIN lojas l ON l.dono_id = u.id WHERE u.id = ?');
    $q->execute([$uid]);
    return $q->fetch() ?: null;
}
function exigir_lojista(): array {
    if (empty($_SESSION['user'])) { header('Location: ../login.php'); exit; }
    if ($_SESSION['user']['tipo'] !== 'lojista') { header('Location: ../' . destino($_SESSION['user']['tipo'])); exit; }
    $L = loj_carregar((int)$_SESSION['user']['id']);
    if (!$L) { header('Location: ../logout.php'); exit; }
    return $L;
}

function img_src(?string $u): ?string { return !$u ? null : (preg_match('~^https?://~', $u) ? $u : '../' . $u); }
function lfoto(?string $u, string $emoji, string $alt, string $cls = ''): string { return foto(img_src($u), $emoji, $alt, $cls); }

/** Recebe uma imagem enviada pelo formulário. Retorna o caminho salvo, ou null (e preenche $erro se deu problema). */
function salvar_upload(string $campo, string $pasta, ?string &$erro): ?string {
    if (empty($_FILES[$campo]) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$campo];
    if ($f['error'] !== UPLOAD_ERR_OK) { $erro = 'Não foi possível enviar a imagem.'; return null; }
    if ($f['size'] > 3 * 1024 * 1024) { $erro = 'A imagem deve ter no máximo 3 MB.'; return null; }
    $info = @getimagesize($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if (!$ext) { $erro = 'Envie uma imagem JPG, PNG ou WebP.'; return null; }
    $dir = __DIR__ . '/../assets/uploads/' . $pasta;
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $nome = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!@move_uploaded_file($f['tmp_name'], "$dir/$nome")) { $erro = 'Falha ao salvar a imagem. Verifique a permissão da pasta assets/uploads.'; return null; }
    return "assets/uploads/$pasta/$nome";
}
function apagar_upload(?string $u): void {
    if ($u && strpos($u, 'assets/uploads/') === 0 && strpos($u, '..') === false) @unlink(__DIR__ . '/../' . $u);
}

function loj_contagens(int $lojaId): array {
    $q = db()->prepare("SELECT COALESCE(SUM(status='recebido'),0) AS novos FROM pedidos WHERE loja_id = ?");
    $q->execute([$lojaId]);
    $novos = (int)$q->fetchColumn();
    $m = db()->prepare("SELECT COUNT(*) FROM mensagens WHERE loja_id = ? AND autor = 'cliente' AND lida = 0");
    $m->execute([$lojaId]);
    return ['novos' => $novos, 'msgs' => (int)$m->fetchColumn()];
}

const LOJ_TIPOS = ['padaria' => 'Padaria', 'cafeteria' => 'Cafeteria', 'confeitaria' => 'Confeitaria', 'doceria' => 'Doceria'];

function loj_header(string $titulo, string $ativo, array $L): void {
    $c = loj_contagens((int)$L['id']);
    $nav = ['inicio' => ['index.php', 'Início', 0], 'pedidos' => ['pedidos.php', 'Pedidos', $c['novos']], 'produtos' => ['produtos.php', 'Produtos', 0],
            'vendas' => ['vendas.php', 'Vendas', 0], 'mensagens' => ['mensagens.php', 'Chat', $c['msgs']], 'promocoes' => ['promocoes.php', 'Promoções', 0],
            'config' => ['configuracoes.php', 'Ajustes', 0]];
    $flash = flash(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($titulo) ?> · Lojista · Pão &amp; Grão</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/entregador.css">
<link rel="stylesheet" href="../assets/css/lojista.css">
<link rel="stylesheet" href="../assets/css/chat.css">
</head>
<body data-aberta="<?= (int)$L['aberta'] ?>">
<header class="topbar">
  <a class="logo" href="index.php"><span class="logo-mark">P</span><span class="logo-txt">Pão &amp; Grão <small>Lojista</small></span></a>
  <div class="top-right">
    <span class="loja-nome"><?= e($L['emoji']) ?> <?= e($L['nome']) ?></span>
    <span class="status-txt" id="status-txt"><?= $L['aberta'] ? 'Loja aberta' : 'Loja fechada' ?></span>
    <button type="button" class="switch" id="sw-aberta" role="switch" aria-checked="<?= $L['aberta'] ? 'true' : 'false' ?>" aria-label="Abrir ou fechar a loja"><i></i></button>
    <details class="user"><summary><?= e(explode(' ', trim($L['dono_nome']))[0]) ?></summary>
      <div class="menu"><a href="configuracoes.php">Ajustes</a><a href="../loja.php?id=<?= (int)$L['id'] ?>" target="_blank" rel="noopener">Ver minha loja</a><a href="../logout.php">Sair</a></div></details>
  </div>
</header>
<div class="shell">
  <nav class="side" aria-label="Menu">
    <?php foreach ($nav as $k => [$href, $lbl, $n]): ?>
      <a href="<?= $href ?>" class="<?= $ativo === $k ? 'on' : '' ?>"><?= lic($k) ?><span><?= $lbl ?></span><?= $n ? '<em class="nb">' . $n . '</em>' : '' ?></a>
    <?php endforeach; ?>
  </nav>
  <main class="content">
  <?php if ($flash): ?><div class="alert alert-<?= $flash[0] === 'ok' ? 'ok' : 'err' ?>" role="status"><?= e($flash[1]) ?></div><?php endif; ?>
<?php
    $GLOBALS['__lnav'] = [$nav, $ativo];
}

function loj_footer(): void { [$nav, $ativo] = $GLOBALS['__lnav']; ?>
  </main>
</div>
<nav class="tabbar" aria-label="Menu">
  <?php foreach ($nav as $k => [$href, $lbl, $n]): ?>
    <a href="<?= $href ?>" class="<?= $ativo === $k ? 'on' : '' ?>"><?= lic($k) ?><span><?= $lbl ?></span><?= $n ? '<em class="nb">' . $n . '</em>' : '' ?></a>
  <?php endforeach; ?>
</nav>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="../assets/js/chat.js"></script>
<script src="../assets/js/lojista.js"></script>
</body>
</html>
<?php }
