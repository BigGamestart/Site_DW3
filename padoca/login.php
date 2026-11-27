<?php
require __DIR__ . '/includes/config.php';
if (!empty($_SESSION['user'])) { header('Location: ' . destino($_SESSION['user']['tipo'])); exit; }

$err = [];
$ok = isset($_GET['cadastro']) ? 'Conta criada! Entre com seu e-mail e senha.' : (isset($_GET['senha']) ? 'Senha redefinida. Já pode entrar.' : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['tentativas'] = $_SESSION['tentativas'] ?? 0;
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    elseif ($_SESSION['tentativas'] >= 5 && time() < ($_SESSION['bloqueio'] ?? 0)) $err[] = 'Muitas tentativas. Aguarde alguns minutos.';
    else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $q = db()->prepare('SELECT * FROM usuarios WHERE email = ?');
        $q->execute([$email]);
        $u = $q->fetch();
        if ($u && password_verify($_POST['senha'] ?? '', $u['senha_hash'])) {
            $_SESSION['tentativas'] = 0;
            login_usuario((int)$u['id'], $u['nome'], $u['tipo']);
            header('Location: ' . destino($u['tipo'])); exit;
        }
        $_SESSION['tentativas']++;
        if ($_SESSION['tentativas'] >= 5) $_SESSION['bloqueio'] = time() + 300;
        $err[] = 'E-mail ou senha incorretos.';
    }
}
auth_header('Entrar', 'Peça seu café e seus pães favoritos.');
if ($ok) echo '<div class="alert alert-ok" role="status">' . e($ok) . '</div>';
mostrar_erros($err);
?>
<form method="post" novalidate data-validate>
  <?= csrf_field() ?>
  <div class="field">
    <label for="email">E-mail</label>
    <input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required>
  </div>
  <div class="field">
    <label for="senha">Senha</label>
    <div class="pw">
      <input type="password" id="senha" name="senha" autocomplete="current-password" required>
      <button type="button" class="pw-toggle" data-toggle="senha">Mostrar</button>
    </div>
  </div>
  <a class="link-right" href="recuperar_senha.php">Esqueci minha senha</a>
  <button class="btn" type="submit">Entrar</button>
</form>
<p class="foot">Ainda não tem conta? <a href="cadastro.php">Criar conta</a></p>
<?php auth_footer();
