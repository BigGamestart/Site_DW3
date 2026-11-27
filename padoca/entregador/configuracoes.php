<?php
require __DIR__ . '/../includes/entregador.php';
$ent = exigir_entregador();
$uid = (int)$ent['id'];
$err = []; $secao = '';

function cv(string $k, array $ent): string { return e($_POST[$k] ?? $ent[$k] ?? ''); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $secao = $_POST['acao'] ?? '';
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    elseif ($secao === 'perfil') {
        $nome = trim($_POST['nome'] ?? ''); $tel = digits($_POST['telefone'] ?? ''); $cid = trim($_POST['cidade'] ?? '');
        if (mb_strlen($nome) < 3) $err[] = 'Informe seu nome completo.';
        if (!preg_match('/^\d{10,11}$/', $tel)) $err[] = 'Informe o telefone com DDD.';
        if ($cid === '') $err[] = 'Informe a cidade onde trabalha.';
        if (!$err) {
            db()->prepare('UPDATE usuarios SET nome = ?, telefone = ? WHERE id = ?')->execute([$nome, $tel, $uid]);
            db()->prepare('UPDATE entregadores SET cidade = ? WHERE usuario_id = ?')->execute([$cid, $uid]);
            $_SESSION['user']['nome'] = $nome;
            flash('Perfil atualizado.'); header('Location: configuracoes.php#perfil'); exit;
        }
    } elseif ($secao === 'veiculo') {
        $v = $_POST['veiculo'] ?? ''; $cnh = digits($_POST['cnh'] ?? ''); $placa = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $_POST['placa'] ?? ''));
        if (!isset(VEICULOS[$v])) $err[] = 'Escolha o veículo.';
        if ($v === 'moto' || $v === 'carro') {
            if (strlen($cnh) !== 11) $err[] = 'Informe a CNH (11 dígitos).';
            if (!preg_match('/^[A-Z]{3}\d[A-Z0-9]\d{2}$/', $placa)) $err[] = 'Placa inválida.';
        } else { $cnh = ''; $placa = ''; }
        if (!$err) {
            db()->prepare('UPDATE entregadores SET veiculo = ?, cnh = ?, placa = ? WHERE usuario_id = ?')->execute([$v, $cnh ?: null, $placa ?: null, $uid]);
            flash('Veículo atualizado.'); header('Location: configuracoes.php#veiculo'); exit;
        }
    } elseif ($secao === 'recebimento') {
        $t = $_POST['pix_tipo'] ?? ''; $k = trim($_POST['pix_chave'] ?? ''); $meta = (float)($_POST['meta_diaria'] ?? 0);
        if (!isset(PIX_TIPOS[$t])) $err[] = 'Escolha o tipo da chave Pix.';
        else {
            if ($t === 'cpf') { $k = digits($k); if (!cpf_valido($k)) $err[] = 'CPF da chave Pix inválido.'; }
            elseif ($t === 'telefone') { $k = digits($k); if (!preg_match('/^\d{10,11}$/', $k)) $err[] = 'Telefone da chave Pix inválido.'; }
            elseif ($t === 'email') { $k = strtolower($k); if (!filter_var($k, FILTER_VALIDATE_EMAIL)) $err[] = 'E-mail da chave Pix inválido.'; }
            else { $k = strtolower($k); if (!preg_match('/^[0-9a-f]{8}-([0-9a-f]{4}-){3}[0-9a-f]{12}$/', $k)) $err[] = 'Chave aleatória inválida.'; }
        }
        if ($meta < 10 || $meta > 2000) $err[] = 'A meta diária deve ficar entre R$ 10 e R$ 2.000.';
        if (!$err) {
            db()->prepare('UPDATE entregadores SET pix_tipo = ?, pix_chave = ?, meta_diaria = ? WHERE usuario_id = ?')->execute([$t, $k, $meta, $uid]);
            flash('Dados de recebimento salvos.'); header('Location: configuracoes.php#recebimento'); exit;
        }
    } elseif ($secao === 'preferencias') {
        $raio = (int)($_POST['raio_km'] ?? 0);
        if ($raio < 1 || $raio > 30) $err[] = 'O raio deve ficar entre 1 e 30 km.';
        if (!$err) {
            db()->prepare('UPDATE entregadores SET raio_km = ?, som_alerta = ? WHERE usuario_id = ?')->execute([$raio, empty($_POST['som_alerta']) ? 0 : 1, $uid]);
            flash('Preferências salvas.'); header('Location: configuracoes.php#preferencias'); exit;
        }
    } elseif ($secao === 'senha') {
        $q = db()->prepare('SELECT senha_hash FROM usuarios WHERE id = ?'); $q->execute([$uid]);
        if (!password_verify($_POST['atual'] ?? '', (string)$q->fetchColumn())) $err[] = 'A senha atual está incorreta.';
        elseif ($e2 = senha_erro($_POST['nova'] ?? '', $_POST['nova2'] ?? '')) $err[] = $e2;
        else {
            db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([password_hash($_POST['nova'], PASSWORD_DEFAULT), $uid]);
            flash('Senha alterada com sucesso.'); header('Location: configuracoes.php#senha'); exit;
        }
    }
}
$ent = ent_carregar($uid);
$vSel = $_POST['veiculo'] ?? $ent['veiculo'];
$stLabel = ['pendente' => ['Em análise', 'off'], 'aprovado' => ['Aprovado', 'ok'], 'bloqueado' => ['Bloqueado', 'off']][$ent['status']];

ent_header('Ajustes', 'config', $ent);
?>
<h1 class="title">Ajustes</h1>
<?php mostrar_erros($err); ?>

<section class="card conta">
  <span class="avatar avatar-lg"><?= e(mb_strtoupper(mb_substr($ent['nome'], 0, 1))) ?></span>
  <div><b><?= e($ent['nome']) ?></b><small><?= e($ent['email']) ?></small></div>
  <span class="pill <?= $stLabel[1] ?>"><?= $stLabel[0] ?></span>
</section>

<section class="card" id="perfil">
  <h2>Perfil</h2>
  <form method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="perfil">
    <div class="field"><label for="nome">Nome completo</label><input id="nome" name="nome" value="<?= cv('nome', $ent) ?>" required></div>
    <div class="row">
      <div class="field"><label for="telefone">Telefone (WhatsApp)</label><input id="telefone" name="telefone" data-mask="phone" inputmode="numeric" value="<?= cv('telefone', $ent) ?>" required></div>
      <div class="field"><label for="cidade">Cidade onde trabalha</label><input id="cidade" name="cidade" value="<?= cv('cidade', $ent) ?>" required></div>
    </div>
    <div class="row">
      <div class="field"><label>E-mail</label><input value="<?= e($ent['email']) ?>" disabled></div>
      <div class="field"><label>CPF</label><input value="<?= e(preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $ent['cpf'])) ?>" disabled></div>
    </div>
    <button class="btn btn-fit" type="submit">Salvar perfil</button>
  </form>
</section>

<section class="card" id="veiculo">
  <h2>Veículo</h2>
  <form method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="veiculo">
    <div class="seg seg-3">
      <?php foreach (VEICULOS as $k => $l): ?><label><input type="radio" name="veiculo" value="<?= $k ?>" <?= $vSel === $k ? 'checked' : '' ?>><span><b><?= $l ?></b></span></label><?php endforeach; ?>
    </div>
    <div class="row" id="docs-veiculo">
      <div class="field"><label for="cnh">CNH</label><input id="cnh" name="cnh" inputmode="numeric" maxlength="11" value="<?= cv('cnh', $ent) ?>"></div>
      <div class="field"><label for="placa">Placa</label><input id="placa" name="placa" maxlength="8" style="text-transform:uppercase" value="<?= cv('placa', $ent) ?>"></div>
    </div>
    <button class="btn btn-fit" type="submit">Salvar veículo</button>
  </form>
</section>

<section class="card" id="recebimento">
  <h2>Recebimento e meta</h2>
  <p class="sub">Os saques são feitos por Pix para a chave abaixo.</p>
  <form method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="recebimento">
    <div class="row">
      <div class="field"><label for="pix_tipo">Tipo da chave</label>
        <select id="pix_tipo" name="pix_tipo"><?php $ps = $_POST['pix_tipo'] ?? $ent['pix_tipo'] ?? 'cpf'; foreach (PIX_TIPOS as $k => $l): ?><option value="<?= $k ?>" <?= $ps === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="pix_chave">Chave Pix</label><input id="pix_chave" name="pix_chave" value="<?= cv('pix_chave', $ent) ?>" autocomplete="off"></div>
    </div>
    <div class="field"><label for="meta_diaria">Meta de ganhos por dia (R$)</label><input id="meta_diaria" name="meta_diaria" type="number" step="1" min="10" max="2000" value="<?= cv('meta_diaria', $ent) ?>"></div>
    <button class="btn btn-fit" type="submit">Salvar</button>
  </form>
</section>

<section class="card" id="preferencias">
  <h2>Preferências de entrega</h2>
  <form method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="preferencias">
    <div class="field"><label for="raio_km">Raio máximo das entregas: <b id="raio-v"><?= (int)($_POST['raio_km'] ?? $ent['raio_km']) ?> km</b></label>
      <input type="range" id="raio_km" name="raio_km" min="1" max="30" value="<?= (int)($_POST['raio_km'] ?? $ent['raio_km']) ?>"></div>
    <label class="check"><input type="checkbox" name="som_alerta" value="1" <?= ($secao === 'preferencias' ? !empty($_POST['som_alerta']) : $ent['som_alerta']) ? 'checked' : '' ?>> Tocar um som quando chegar uma nova entrega</label>
    <button class="btn btn-fit" type="submit">Salvar preferências</button>
  </form>
</section>

<section class="card" id="senha">
  <h2>Alterar senha</h2>
  <form method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="senha">
    <div class="field"><label for="atual">Senha atual</label><input type="password" id="atual" name="atual" autocomplete="current-password"></div>
    <div class="row">
      <div class="field"><label for="nova">Nova senha</label><input type="password" id="nova" name="nova" autocomplete="new-password"></div>
      <div class="field"><label for="nova2">Repita a nova senha</label><input type="password" id="nova2" name="nova2" autocomplete="new-password"></div>
    </div>
    <small class="hint">Mínimo de 8 caracteres, com letras e números.</small>
    <button class="btn btn-fit" type="submit">Alterar senha</button>
  </form>
</section>

<a class="btn btn-ghost btn-fit sair" href="../logout.php">Sair da conta</a>
<?php ent_footer();
