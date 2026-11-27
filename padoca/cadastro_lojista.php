<?php
require __DIR__ . '/includes/config.php';
$err = [];
$emojis = ['padaria' => '🥖', 'cafeteria' => '☕', 'confeitaria' => '🍰', 'doceria' => '🍩'];
$tipos = ['padaria' => 'Padaria', 'cafeteria' => 'Cafeteria', 'confeitaria' => 'Confeitaria', 'doceria' => 'Doceria'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    else {
        [$v, $err] = validar_base();
        $f = [];
        foreach (['lnome', 'tipo', 'descricao', 'cep', 'endereco', 'numero', 'bairro', 'cidade', 'uf', 'abre', 'fecha'] as $k) $f[$k] = trim($_POST[$k] ?? '');
        $cnpj = digits($_POST['cnpj'] ?? '');
        $f['cep'] = digits($f['cep']); $f['uf'] = strtoupper($f['uf']);
        $taxa = (float)($_POST['taxa'] ?? 0); $min = (float)($_POST['minimo'] ?? 0);
        $t1 = (int)($_POST['tempo_min'] ?? 0); $t2 = (int)($_POST['tempo_max'] ?? 0);

        if (mb_strlen($f['lnome']) < 3) $err[] = 'Informe o nome da loja.';
        if (!isset($tipos[$f['tipo']])) $err[] = 'Escolha o tipo da loja.';
        if (mb_strlen($f['descricao']) < 10 || mb_strlen($f['descricao']) > 200) $err[] = 'Descreva a loja em 10 a 200 caracteres.';
        if (!cnpj_valido($cnpj)) $err[] = 'CNPJ inválido.';
        if (strlen($f['cep']) !== 8) $err[] = 'CEP inválido.';
        foreach (['endereco' => 'a rua', 'numero' => 'o número', 'bairro' => 'o bairro', 'cidade' => 'a cidade'] as $k => $l) if ($f[$k] === '') $err[] = "Informe $l da loja.";
        if (!preg_match('/^[A-Z]{2}$/', $f['uf'])) $err[] = 'Informe a UF (ex.: GO).';
        if (!preg_match('/^\d{2}:\d{2}$/', $f['abre']) || !preg_match('/^\d{2}:\d{2}$/', $f['fecha'])) $err[] = 'Informe o horário de funcionamento.';
        if ($taxa < 0 || $taxa > 50) $err[] = 'A taxa de entrega deve ficar entre R$ 0 e R$ 50.';
        if ($min < 0 || $min > 500) $err[] = 'O pedido mínimo deve ficar entre R$ 0 e R$ 500.';
        if ($t1 < 5 || $t2 < $t1 || $t2 > 180) $err[] = 'Confira o tempo de entrega (mínimo e máximo).';
        if (!$err) {
            $q = db()->prepare('SELECT 1 FROM lojas WHERE cnpj = ?'); $q->execute([$cnpj]);
            if ($q->fetch()) $err[] = 'Já existe uma loja cadastrada com este CNPJ.';
        }
        if (!$err) {
            try {
                db()->beginTransaction();
                $id = inserir_usuario('lojista', $v);
                db()->prepare('INSERT INTO lojas (dono_id,nome,tipo,descricao,emoji,bairro,cidade,uf,cep,endereco,cnpj,taxa_entrega,pedido_minimo,tempo_min,tempo_max,nota,avaliacoes,horario,aberta)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,0,?,0)')
                    ->execute([$id, $f['lnome'], $f['tipo'], $f['descricao'], $emojis[$f['tipo']], $f['bairro'], $f['cidade'], $f['uf'], $f['cep'],
                               $f['endereco'] . ', ' . $f['numero'], $cnpj, $taxa, $min, $t1, $t2, $f['abre'] . ' às ' . $f['fecha']]);
                db()->commit();
                login_usuario($id, $v['nome'], 'lojista');
                header('Location: lojista/index.php?bemvindo=1'); exit;
            } catch (Throwable $t) {
                if (db()->inTransaction()) db()->rollBack();
                $err[] = 'Não foi possível criar a conta agora. Tente novamente.';
            }
        }
    }
}
auth_header('Conta de lojista', 'Seus dados e os dados da sua loja. Depois é só montar o cardápio.');
mostrar_erros($err);
?>
<form method="post" novalidate data-validate>
  <?= csrf_field() ?>
  <fieldset>
    <legend>Responsável</legend>
    <div class="field"><label for="nome">Seu nome completo</label><input id="nome" name="nome" value="<?= old('nome') ?>" autocomplete="name" required></div>
    <div class="field"><label for="email">E-mail</label><input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required></div>
    <div class="row">
      <div class="field"><label for="telefone">Telefone (WhatsApp)</label><input id="telefone" name="telefone" value="<?= old('telefone') ?>" data-mask="phone" inputmode="numeric" required></div>
      <div class="field"><label for="cpf">Seu CPF</label><input id="cpf" name="cpf" value="<?= old('cpf') ?>" data-mask="cpf" inputmode="numeric" required></div>
    </div>
  </fieldset>

  <fieldset>
    <legend>Sua loja</legend>
    <div class="field"><label for="lnome">Nome da loja</label><input id="lnome" name="lnome" value="<?= old('lnome') ?>" required></div>
    <div class="row">
      <div class="field"><label for="tipo">Tipo</label>
        <select id="tipo" name="tipo"><?php foreach ($tipos as $k => $l): ?><option value="<?= $k ?>" <?= ($_POST['tipo'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="cnpj">CNPJ</label><input id="cnpj" name="cnpj" value="<?= old('cnpj') ?>" data-mask="cnpj" inputmode="numeric" required></div>
    </div>
    <div class="field"><label for="descricao">Descrição <span class="opt">(aparece para os clientes)</span></label>
      <input id="descricao" name="descricao" maxlength="200" value="<?= old('descricao') ?>" placeholder="Ex.: Pães artesanais e bolos caseiros feitos todo dia" required></div>
  </fieldset>

  <fieldset>
    <legend>Endereço da loja</legend>
    <div class="row">
      <div class="field"><label for="cep">CEP</label><input id="cep" name="cep" value="<?= old('cep') ?>" data-mask="cep" inputmode="numeric" required></div>
      <div class="field"><label for="numero">Número</label><input id="numero" name="numero" value="<?= old('numero') ?>" required></div>
    </div>
    <div class="field"><label for="endereco">Rua</label><input id="endereco" name="endereco" value="<?= old('endereco') ?>" required></div>
    <div class="row">
      <div class="field"><label for="bairro">Bairro</label><input id="bairro" name="bairro" value="<?= old('bairro') ?>" required></div>
      <div class="field"><label for="cidade">Cidade</label><input id="cidade" name="cidade" value="<?= old('cidade') ?>" required></div>
      <div class="field field-uf"><label for="uf">UF</label><input id="uf" name="uf" maxlength="2" value="<?= old('uf') ?>" required></div>
    </div>
  </fieldset>

  <fieldset>
    <legend>Funcionamento e entrega</legend>
    <div class="row">
      <div class="field"><label for="abre">Abre às</label><input type="time" id="abre" name="abre" value="<?= e($_POST['abre'] ?? '07:00') ?>" required></div>
      <div class="field"><label for="fecha">Fecha às</label><input type="time" id="fecha" name="fecha" value="<?= e($_POST['fecha'] ?? '19:00') ?>" required></div>
    </div>
    <div class="row">
      <div class="field"><label for="taxa">Taxa de entrega (R$)</label><input type="number" step="0.01" min="0" max="50" id="taxa" name="taxa" value="<?= e($_POST['taxa'] ?? '5.00') ?>"></div>
      <div class="field"><label for="minimo">Pedido mínimo (R$)</label><input type="number" step="0.01" min="0" max="500" id="minimo" name="minimo" value="<?= e($_POST['minimo'] ?? '15.00') ?>"></div>
    </div>
    <div class="row">
      <div class="field"><label for="tempo_min">Tempo mínimo (min)</label><input type="number" min="5" max="180" id="tempo_min" name="tempo_min" value="<?= e($_POST['tempo_min'] ?? '25') ?>"></div>
      <div class="field"><label for="tempo_max">Tempo máximo (min)</label><input type="number" min="5" max="180" id="tempo_max" name="tempo_max" value="<?= e($_POST['tempo_max'] ?? '40') ?>"></div>
    </div>
  </fieldset>

  <div class="field"><label for="senha">Senha</label>
    <div class="pw"><input type="password" id="senha" name="senha" autocomplete="new-password" data-strength required>
      <button type="button" class="pw-toggle" data-toggle="senha">Mostrar</button></div>
    <div class="meter" aria-hidden="true"><i></i></div><small class="hint" id="hint-senha">Mínimo de 8 caracteres, com letras e números.</small></div>
  <div class="field"><label for="senha2">Repita a senha</label>
    <input type="password" id="senha2" name="senha2" autocomplete="new-password" data-match="senha" required></div>

  <button class="btn" type="submit">Criar conta e cadastrar minha loja</button>
</form>
<p class="foot"><a href="cadastro.php">Voltar</a> · Já tem conta? <a href="login.php">Entrar</a></p>
<?php auth_footer();
