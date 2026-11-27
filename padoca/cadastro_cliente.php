<?php
require __DIR__ . '/includes/config.php';
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    else {
        [$v, $err] = validar_base();
        $end = [
            'cep' => digits($_POST['cep'] ?? ''), 'endereco' => trim($_POST['endereco'] ?? ''),
            'numero' => trim($_POST['numero'] ?? ''), 'complemento' => trim($_POST['complemento'] ?? ''),
            'bairro' => trim($_POST['bairro'] ?? ''), 'cidade' => trim($_POST['cidade'] ?? ''),
            'uf' => strtoupper(trim($_POST['uf'] ?? '')),
        ];
        if (strlen($end['cep']) !== 8) $err[] = 'CEP inválido.';
        foreach (['endereco' => 'a rua', 'numero' => 'o número', 'bairro' => 'o bairro', 'cidade' => 'a cidade'] as $k => $l)
            if ($end[$k] === '') $err[] = "Informe $l.";
        if (!preg_match('/^[A-Z]{2}$/', $end['uf'])) $err[] = 'Informe a UF (ex.: GO).';

        if (!$err) {
            try {
                db()->beginTransaction();
                $id = inserir_usuario('cliente', $v);
                $q = db()->prepare('INSERT INTO clientes (usuario_id,cep,endereco,numero,complemento,bairro,cidade,uf) VALUES (?,?,?,?,?,?,?,?)');
                $q->execute([$id, $end['cep'], $end['endereco'], $end['numero'], $end['complemento'] ?: null, $end['bairro'], $end['cidade'], $end['uf']]);
                db()->commit();
                login_usuario($id, $v['nome'], 'cliente'); // já entra direto na loja
                header('Location: home.php?bemvindo=1'); exit;
            } catch (Throwable $t) {
                db()->rollBack();
                $err[] = 'Não foi possível criar a conta agora. Tente novamente.';
            }
        }
    }
}
auth_header('Conta de cliente', 'Seus dados e o endereço de entrega.');
mostrar_erros($err);
?>
<form method="post" novalidate data-validate>
  <?= csrf_field() ?>
  <div class="field"><label for="nome">Nome completo</label>
    <input id="nome" name="nome" value="<?= old('nome') ?>" autocomplete="name" required></div>
  <div class="field"><label for="email">E-mail</label>
    <input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required></div>
  <div class="row">
    <div class="field"><label for="telefone">Telefone (WhatsApp)</label>
      <input id="telefone" name="telefone" value="<?= old('telefone') ?>" data-mask="phone" inputmode="numeric" autocomplete="tel" required></div>
    <div class="field"><label for="cpf">CPF</label>
      <input id="cpf" name="cpf" value="<?= old('cpf') ?>" data-mask="cpf" inputmode="numeric" required></div>
  </div>

  <fieldset>
    <legend>Endereço de entrega</legend>
    <div class="row">
      <div class="field"><label for="cep">CEP</label>
        <input id="cep" name="cep" value="<?= old('cep') ?>" data-mask="cep" inputmode="numeric" required></div>
      <div class="field"><label for="numero">Número</label>
        <input id="numero" name="numero" value="<?= old('numero') ?>" required></div>
    </div>
    <div class="field"><label for="endereco">Rua</label>
      <input id="endereco" name="endereco" value="<?= old('endereco') ?>" required></div>
    <div class="field"><label for="complemento">Complemento <span class="opt">(opcional)</span></label>
      <input id="complemento" name="complemento" value="<?= old('complemento') ?>"></div>
    <div class="row">
      <div class="field"><label for="bairro">Bairro</label>
        <input id="bairro" name="bairro" value="<?= old('bairro') ?>" required></div>
      <div class="field"><label for="cidade">Cidade</label>
        <input id="cidade" name="cidade" value="<?= old('cidade') ?>" required></div>
      <div class="field field-uf"><label for="uf">UF</label>
        <input id="uf" name="uf" maxlength="2" value="<?= old('uf') ?>" required></div>
    </div>
  </fieldset>

  <div class="field"><label for="senha">Senha</label>
    <div class="pw"><input type="password" id="senha" name="senha" autocomplete="new-password" data-strength required>
      <button type="button" class="pw-toggle" data-toggle="senha">Mostrar</button></div>
    <div class="meter" aria-hidden="true"><i></i></div><small class="hint" id="hint-senha">Mínimo de 8 caracteres, com letras e números.</small></div>
  <div class="field"><label for="senha2">Repita a senha</label>
    <input type="password" id="senha2" name="senha2" autocomplete="new-password" data-match="senha" required></div>

  <button class="btn" type="submit">Criar conta de cliente</button>
</form>
<p class="foot"><a href="cadastro.php">Voltar</a> · Já tem conta? <a href="login.php">Entrar</a></p>
<?php auth_footer();
