<?php
// ====== CONFIGURAÇÃO ======
const DB_HOST = 'localhost';
const DB_NAME = 'padoca_delivery';
const DB_USER = 'root';
const DB_PASS = '';
const APP_DEBUG = true; // true = mostra o link de recuperação na tela (sem e-mail configurado)

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
date_default_timezone_set('America/Sao_Paulo');

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec("SET time_zone = '-03:00'"); // horário de Brasília
    }
    return $pdo;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function old(string $k): string { return e($_POST[$k] ?? ''); }
function digits(?string $s): string { return preg_replace('/\D/', '', (string)$s); }

function csrf_field(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function csrf_ok(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function cpf_valido(string $cpf): bool {
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) return false;
    for ($t = 9; $t < 11; $t++) {
        $d = 0;
        for ($c = 0; $c < $t; $c++) $d += $cpf[$c] * (($t + 1) - $c);
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$t] != $d) return false;
    }
    return true;
}

function senha_erro(string $s, string $c): ?string {
    if (strlen($s) < 8) return 'A senha precisa ter pelo menos 8 caracteres.';
    if (!preg_match('/[A-Za-z]/', $s) || !preg_match('/\d/', $s)) return 'Use letras e números na senha.';
    if ($s !== $c) return 'As senhas não são iguais.';
    return null;
}

/** Dados comuns do cadastro (cliente e entregador). Retorna [valores, erros]. */
function validar_base(): array {
    $v = [
        'nome' => trim($_POST['nome'] ?? ''),
        'email' => strtolower(trim($_POST['email'] ?? '')),
        'telefone' => digits($_POST['telefone'] ?? ''),
        'cpf' => digits($_POST['cpf'] ?? ''),
    ];
    $err = [];
    if (mb_strlen($v['nome']) < 3) $err[] = 'Informe seu nome completo.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Informe um e-mail válido.';
    if (!preg_match('/^\d{10,11}$/', $v['telefone'])) $err[] = 'Informe o telefone com DDD.';
    if (!cpf_valido($v['cpf'])) $err[] = 'CPF inválido.';
    if ($e = senha_erro($_POST['senha'] ?? '', $_POST['senha2'] ?? '')) $err[] = $e;
    if (!$err) {
        $q = db()->prepare('SELECT 1 FROM usuarios WHERE email = ? OR cpf = ?');
        $q->execute([$v['email'], $v['cpf']]);
        if ($q->fetch()) $err[] = 'Já existe uma conta com este e-mail ou CPF.';
    }
    return [$v, $err];
}

function inserir_usuario(string $tipo, array $v): int {
    $q = db()->prepare('INSERT INTO usuarios (tipo,nome,email,telefone,cpf,senha_hash) VALUES (?,?,?,?,?,?)');
    $q->execute([$tipo, $v['nome'], $v['email'], $v['telefone'], $v['cpf'], password_hash($_POST['senha'], PASSWORD_DEFAULT)]);
    return (int)db()->lastInsertId();
}

function login_usuario(int $id, string $nome, string $tipo): void {
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => $id, 'nome' => $nome, 'tipo' => $tipo];
}

/** Cabeçalho comum das telas de autenticação */
function auth_header(string $titulo, string $subtitulo = ''): void { ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · Pão &amp; Grão</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="auth">
  <aside class="brand" aria-hidden="true">
    <a class="logo" href="login.php"><span class="logo-mark">P</span>Pão &amp; Grão</a>
    <div class="brand-copy">
      <h2>Do forno e da xícara<br>direto pra sua porta.</h2>
      <p>Padarias e cafeterias do seu bairro, em um só lugar.</p>
    </div>
    <div class="steam"><span></span><span></span><span></span></div>
  </aside>
  <section class="panel">
    <div class="card">
      <a class="logo logo-sm" href="login.php"><span class="logo-mark">P</span>Pão &amp; Grão</a>
      <h1><?= e($titulo) ?></h1>
      <?php if ($subtitulo): ?><p class="lead"><?= e($subtitulo) ?></p><?php endif;
}

function auth_footer(): void { ?>
    </div>
  </section>
</main>
<script src="assets/js/auth.js"></script>
</body>
</html>
<?php }

function mostrar_erros(array $err): void {
    if (!$err) return;
    echo '<div class="alert alert-err" role="alert"><ul>';
    foreach ($err as $m) echo '<li>' . e($m) . '</li>';
    echo '</ul></div>';
}

/** Para onde cada tipo de conta vai depois de entrar */
function destino(string $tipo): string {
    return ['cliente' => 'home.php', 'entregador' => 'entregador/index.php', 'lojista' => 'lojista/index.php'][$tipo] ?? 'login.php';
}

function cnpj_valido(string $c): bool {
    if (strlen($c) !== 14 || preg_match('/^(\d)\1{13}$/', $c)) return false;
    foreach ([12, 13] as $t) {
        $s = 0; $p = $t - 7;
        for ($i = 0; $i < $t; $i++) { $s += $c[$i] * $p--; if ($p < 2) $p = 9; }
        $d = $s % 11 < 2 ? 0 : 11 - $s % 11;
        if ($c[$t] != $d) return false;
    }
    return true;
}

/** Mensagem de aviso guardada na sessão (mostrada uma única vez). */
function flash(?string $msg = null, string $tipo = 'ok'): ?array {
    if ($msg !== null) { $_SESSION['flash'] = [$tipo, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
