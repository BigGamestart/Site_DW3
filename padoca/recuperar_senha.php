<?php
require __DIR__ . '/includes/config.php';
$err = []; $enviado = false; $link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Informe um e-mail válido.';
        else {
            $q = db()->prepare('SELECT id, nome FROM usuarios WHERE email = ?');
            $q->execute([$email]);
            if ($u = $q->fetch()) {
                $token = bin2hex(random_bytes(32));
                db()->prepare('UPDATE recuperacao_senha SET usado = 1 WHERE usuario_id = ?')->execute([$u['id']]);
                db()->prepare('INSERT INTO recuperacao_senha (usuario_id, token_hash, expira_em) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))')
                    ->execute([$u['id'], hash('sha256', $token)]);
                $base = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
                $link = "$base/redefinir_senha.php?token=$token";
                // PRODUÇÃO: envie por e-mail (PHPMailer/SMTP). Exemplo simples:
                // mail($email, 'Redefinir senha - Pão & Grão', "Olá, {$u['nome']}!\nAcesse: $link\nO link vale por 30 minutos.");
            }
            $enviado = true; // mesma resposta exista ou não o e-mail (evita descobrir contas)
        }
    }
}
auth_header('Recuperar senha', 'Informe seu e-mail e enviaremos um link para criar uma nova senha.');
mostrar_erros($err);
if ($enviado): ?>
  <div class="alert alert-ok" role="status">Se o e-mail estiver cadastrado, o link de redefinição foi enviado. Ele vale por 30 minutos.</div>
  <?php if (APP_DEBUG && $link): ?>
    <div class="alert alert-dev"><strong>Modo desenvolvimento:</strong> como o envio de e-mail não está configurado, use este link:<br><a href="<?= e($link) ?>"><?= e($link) ?></a></div>
  <?php endif; ?>
<?php else: ?>
<form method="post" novalidate data-validate>
  <?= csrf_field() ?>
  <div class="field"><label for="email">E-mail da conta</label>
    <input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required></div>
  <button class="btn" type="submit">Enviar link</button>
</form>
<?php endif; ?>
<p class="foot"><a href="login.php">Voltar para o login</a></p>
<?php auth_footer();
