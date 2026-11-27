<?php
require __DIR__ . '/includes/config.php';
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    else {
        [$v, $err] = validar_base();
        $veiculo = $_POST['veiculo'] ?? '';
        $cnh = digits($_POST['cnh'] ?? '');
        $placa = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $_POST['placa'] ?? ''));
        $cidade = trim($_POST['cidade'] ?? '');
        if (!in_array($veiculo, ['bicicleta', 'moto', 'carro'], true)) $err[] = 'Escolha o veículo.';
        if ($cidade === '') $err[] = 'Informe a cidade onde quer trabalhar.';
        if ($veiculo === 'moto' || $veiculo === 'carro') {
            if (strlen($cnh) !== 11) $err[] = 'Informe o número da CNH (11 dígitos).';
            if (!preg_match('/^[A-Z]{3}\d[A-Z0-9]\d{2}$/', $placa)) $err[] = 'Placa inválida.';
        }
        if (!$err) {
            try {
                db()->beginTransaction();
                $id = inserir_usuario('entregador', $v);
                $q = db()->prepare('INSERT INTO entregadores (usuario_id,cnh,veiculo,placa,cidade) VALUES (?,?,?,?,?)');
                $q->execute([$id, $cnh ?: null, $veiculo, $placa ?: null, $cidade]);
                db()->commit();
                header('Location: login.php?cadastro=1'); exit;
            } catch (Throwable $t) {
                db()->rollBack();
                $err[] = 'Não foi possível criar a conta agora. Tente novamente.';
            }
        }
    }
}
auth_header('Conta de entregador', 'Seu cadastro passa por uma análise rápida antes de liberar as corridas.');
mostrar_erros($err);
$sel = $_POST['veiculo'] ?? 'moto';
?>
<form method="post" novalidate data-validate>
  <?= csrf_field() ?>
  <div class="field"><label for="nome">Nome completo</label>
    <input id="nome" name="nome" value="<?= old('nome') ?>" autocomplete="name" required></div>
  <div class="field"><label for="email">E-mail</label>
    <input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required></div>
  <div class="row">
    <div class="field"><label for="telefone">Telefone (WhatsApp)</label>
      <input id="telefone" name="telefone" value="<?= old('telefone') ?>" data-mask="phone" inputmode="numeric" required></div>
    <div class="field"><label for="cpf">CPF</label>
      <input id="cpf" name="cpf" value="<?= old('cpf') ?>" data-mask="cpf" inputmode="numeric" required></div>
  </div>

  <fieldset>
    <legend>Veículo</legend>
    <div class="field"><label for="veiculo">Como você vai entregar?</label>
      <select id="veiculo" name="veiculo" required>
        <?php foreach (['moto' => 'Moto', 'bicicleta' => 'Bicicleta', 'carro' => 'Carro'] as $k => $l): ?>
          <option value="<?= $k ?>" <?= $sel === $k ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="row" id="docs-veiculo">
      <div class="field"><label for="cnh">CNH</label>
        <input id="cnh" name="cnh" value="<?= old('cnh') ?>" inputmode="numeric" maxlength="11"></div>
      <div class="field"><label for="placa">Placa</label>
        <input id="placa" name="placa" value="<?= old('placa') ?>" maxlength="8" style="text-transform:uppercase"></div>
    </div>
    <div class="field"><label for="cidade">Cidade onde vai trabalhar</label>
      <input id="cidade" name="cidade" value="<?= old('cidade') ?>" required></div>
  </fieldset>

  <div class="field"><label for="senha">Senha</label>
    <div class="pw"><input type="password" id="senha" name="senha" autocomplete="new-password" data-strength required>
      <button type="button" class="pw-toggle" data-toggle="senha">Mostrar</button></div>
    <div class="meter" aria-hidden="true"><i></i></div><small class="hint" id="hint-senha">Mínimo de 8 caracteres, com letras e números.</small></div>
  <div class="field"><label for="senha2">Repita a senha</label>
    <input type="password" id="senha2" name="senha2" autocomplete="new-password" data-match="senha" required></div>

  <button class="btn" type="submit">Criar conta de entregador</button>
</form>
<p class="foot"><a href="cadastro.php">Voltar</a> · Já tem conta? <a href="login.php">Entrar</a></p>
<?php auth_footer();
