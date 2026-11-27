<?php
require __DIR__ . '/includes/config.php';
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$reg = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $q = db()->prepare('SELECT * FROM recuperacao_senha WHERE token_hash = ? AND usado = 0 AND expira_em > NOW()');
    $q->execute([hash('sha256', $token)]);
    $reg = $q->fetch();
}
$err = [];
if ($reg && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    elseif ($e = senha_erro($_POST['senha'] ?? '', $_POST['senha2'] ?? '')) $err[] = $e;
    else {
        db()->beginTransaction();
        db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([password_hash($_POST['senha'], PASSWORD_DEFAULT), $reg['usuario_id']]);
        db()->prepare('UPDATE recuperacao_senha SET usado = 1 WHERE usuario_id = ?')->execute([$reg['usuario_id']]);
        db()->commit();
        header('Location: login.php?senha=1'); exit;
    }
}
auth_header('Nova senha', $reg ? 'Escolha uma senha nova para a sua conta.' : '');
if (!$reg): ?>
  <div class="alert alert-err" role="alert">Este link é inválido ou já expirou.</div>
  <a class="btn" href="recuperar_senha.php">Pedir novo link</a>
<?php else:
  mostrar_erros($err); ?>
<form method="post" novalidate data-validate>
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <div class="field"><label for="senha">Nova senha</label>
    <div class="pw"><input type="password" id="senha" name="senha" autocomplete="new-password" data-strength required>
      <button type="button" class="pw-toggle" data-toggle="senha">Mostrar</button></div>
    <div class="meter" aria-hidden="true"><i></i></div><small class="hint" id="hint-senha">Mínimo de 8 caracteres, com letras e números.</small></div>
  <div class="field"><label for="senha2">Repita a senha</label>
    <input type="password" id="senha2" name="senha2" autocomplete="new-password" data-match="senha" required></div>
  <button class="btn" type="submit">Salvar nova senha</button>
</form>
<?php endif;
auth_footer();
