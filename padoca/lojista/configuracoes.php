<?php
require __DIR__ . '/../includes/lojista.php';
$L = exigir_lojista();
$uid = (int)$L['uid']; $lid = (int)$L['id'];
$err = []; $sec = '';
$emojis = ['padaria' => '🥖', 'cafeteria' => '☕', 'confeitaria' => '🍰', 'doceria' => '🍩'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sec = $_POST['acao'] ?? '';
    if (!csrf_ok()) $err[] = 'Sessão expirada. Recarregue a página.';
    elseif ($sec === 'loja') {
        $nome = trim($_POST['nome'] ?? ''); $tipo = $_POST['tipo'] ?? ''; $desc = trim($_POST['descricao'] ?? '');
        $cep = digits($_POST['cep'] ?? ''); $rua = trim($_POST['endereco'] ?? ''); $num = trim($_POST['numero'] ?? '');
        $bairro = trim($_POST['bairro'] ?? ''); $cidade = trim($_POST['cidade'] ?? ''); $uf = strtoupper(trim($_POST['uf'] ?? ''));
        if (mb_strlen($nome) < 3) $err[] = 'Informe o nome da loja.';
        if (!isset(LOJ_TIPOS[$tipo])) $err[] = 'Escolha o tipo da loja.';
        if (mb_strlen($desc) < 10 || mb_strlen($desc) > 200) $err[] = 'Descreva a loja em 10 a 200 caracteres.';
        if (strlen($cep) !== 8 || $rua === '' || $num === '' || $bairro === '' || $cidade === '' || !preg_match('/^[A-Z]{2}$/', $uf)) $err[] = 'Preencha o endereço completo da loja.';
        $erroImg = null; $capa = salvar_upload('capa', 'lojas', $erroImg);
        if ($erroImg) $err[] = $erroImg;
        if (!$err) {
            $img = $L['imagem'];
            if ($capa) { apagar_upload($img); $img = $capa; }
            elseif (!empty($_POST['remover_capa'])) { apagar_upload($img); $img = null; }
            db()->prepare('UPDATE lojas SET nome=?, tipo=?, descricao=?, emoji=?, imagem=?, cep=?, endereco=?, bairro=?, cidade=?, uf=? WHERE id=?')
                ->execute([$nome, $tipo, $desc, $emojis[$tipo], $img, $cep, "$rua, $num", $bairro, $cidade, $uf, $lid]);
            flash('Dados da loja atualizados.'); header('Location: configuracoes.php#loja'); exit;
        }
    } elseif ($sec === 'funcionamento') {
        $abre = $_POST['abre'] ?? ''; $fecha = $_POST['fecha'] ?? '';
        $taxa = (float)($_POST['taxa'] ?? 0); $min = (float)($_POST['minimo'] ?? 0); $t1 = (int)($_POST['tempo_min'] ?? 0); $t2 = (int)($_POST['tempo_max'] ?? 0);
        if (!preg_match('/^\d{2}:\d{2}$/', $abre) || !preg_match('/^\d{2}:\d{2}$/', $fecha)) $err[] = 'Informe o horário de funcionamento.';
        if ($taxa < 0 || $taxa > 50) $err[] = 'A taxa de entrega deve ficar entre R$ 0 e R$ 50.';
        if ($min < 0 || $min > 500) $err[] = 'O pedido mínimo deve ficar entre R$ 0 e R$ 500.';
        if ($t1 < 5 || $t2 < $t1 || $t2 > 180) $err[] = 'Confira o tempo de entrega (mínimo e máximo).';
        if (!$err) {
            db()->prepare('UPDATE lojas SET horario=?, taxa_entrega=?, pedido_minimo=?, tempo_min=?, tempo_max=? WHERE id=?')->execute(["$abre às $fecha", $taxa, $min, $t1, $t2, $lid]);
            flash('Funcionamento atualizado.'); header('Location: configuracoes.php#funcionamento'); exit;
        }
    } elseif ($sec === 'responsavel') {
        $nome = trim($_POST['dono_nome'] ?? ''); $tel = digits($_POST['telefone'] ?? '');
        if (mb_strlen($nome) < 3) $err[] = 'Informe seu nome completo.';
        if (!preg_match('/^\d{10,11}$/', $tel)) $err[] = 'Informe o telefone com DDD.';
        if (!$err) {
            db()->prepare('UPDATE usuarios SET nome = ?, telefone = ? WHERE id = ?')->execute([$nome, $tel, $uid]);
            $_SESSION['user']['nome'] = $nome;
            flash('Dados do responsável atualizados.'); header('Location: configuracoes.php#responsavel'); exit;
        }
    } elseif ($sec === 'senha') {
        $q = db()->prepare('SELECT senha_hash FROM usuarios WHERE id = ?'); $q->execute([$uid]);
        if (!password_verify($_POST['atual'] ?? '', (string)$q->fetchColumn())) $err[] = 'A senha atual está incorreta.';
        elseif ($e2 = senha_erro($_POST['nova'] ?? '', $_POST['nova2'] ?? '')) $err[] = $e2;
        else {
            db()->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([password_hash($_POST['nova'], PASSWORD_DEFAULT), $uid]);
            flash('Senha alterada com sucesso.'); header('Location: configuracoes.php#senha'); exit;
        }
    }
}
$L = loj_carregar($uid);
function lv(string $k, array $L): string { return e($_POST[$k] ?? $L[$k] ?? ''); }
[$abre, $fecha] = array_pad(explode(' às ', $L['horario']), 2, '');
$ruaNum = explode(', ', $L['endereco']); $num = array_pop($ruaNum); $rua = implode(', ', $ruaNum);

loj_header('Ajustes', 'config', $L);
?>
<h1 class="title">Ajustes da loja</h1>
<?php mostrar_erros($err); ?>

<section class="card" id="loja">
  <h2>Dados da loja</h2>
  <form method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="loja">
    <div class="row">
      <div class="field"><label for="nome">Nome da loja</label><input id="nome" name="nome" value="<?= lv('nome', $L) ?>" required></div>
      <div class="field"><label for="tipo">Tipo</label><select id="tipo" name="tipo"><?php $ts = $_POST['tipo'] ?? $L['tipo']; foreach (LOJ_TIPOS as $k => $l): ?><option value="<?= $k ?>" <?= $ts === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field"><label for="descricao">Descrição</label><input id="descricao" name="descricao" maxlength="200" value="<?= lv('descricao', $L) ?>"></div>
    <div class="field"><label for="capa">Foto de capa <span class="opt">(JPG, PNG ou WebP, até 3 MB)</span></label>
      <div class="upload"><div class="prev" id="preview"><?= lfoto($L['imagem'], $L['emoji'], 'Capa', 'thumb-lg') ?></div>
        <div><input type="file" id="capa" name="capa" accept="image/jpeg,image/png,image/webp" data-preview="#preview">
          <?php if ($L['imagem']): ?><label class="check"><input type="checkbox" name="remover_capa" value="1"> Remover a capa atual</label><?php endif; ?></div></div></div>
    <div class="row">
      <div class="field"><label for="cep">CEP</label><input id="cep" name="cep" data-mask="cep" inputmode="numeric" value="<?= e($_POST['cep'] ?? $L['cep'] ?? '') ?>"></div>
      <div class="field field-sm"><label for="numero">Número</label><input id="numero" name="numero" value="<?= e($_POST['numero'] ?? $num) ?>"></div>
    </div>
    <div class="field"><label for="endereco">Rua</label><input id="endereco" name="endereco" value="<?= e($_POST['endereco'] ?? $rua) ?>"></div>
    <div class="row">
      <div class="field"><label for="bairro">Bairro</label><input id="bairro" name="bairro" value="<?= lv('bairro', $L) ?>"></div>
      <div class="field"><label for="cidade">Cidade</label><input id="cidade" name="cidade" value="<?= lv('cidade', $L) ?>"></div>
      <div class="field field-sm"><label for="uf">UF</label><input id="uf" name="uf" maxlength="2" value="<?= lv('uf', $L) ?>"></div>
    </div>
    <p class="hint">CNPJ cadastrado: <?= e(preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', (string)$L['cnpj'])) ?> (para alterar, fale com o suporte)</p>
    <button class="btn btn-fit" type="submit">Salvar dados da loja</button>
  </form>
</section>

<section class="card" id="funcionamento">
  <h2>Funcionamento e entrega</h2>
  <form method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="funcionamento">
    <div class="row">
      <div class="field"><label for="abre">Abre às</label><input type="time" id="abre" name="abre" value="<?= e($_POST['abre'] ?? $abre) ?>"></div>
      <div class="field"><label for="fecha">Fecha às</label><input type="time" id="fecha" name="fecha" value="<?= e($_POST['fecha'] ?? $fecha) ?>"></div>
    </div>
    <div class="row">
      <div class="field"><label for="taxa">Taxa de entrega (R$)</label><input type="number" step="0.01" min="0" max="50" id="taxa" name="taxa" value="<?= e($_POST['taxa'] ?? $L['taxa_entrega']) ?>"></div>
      <div class="field"><label for="minimo">Pedido mínimo (R$)</label><input type="number" step="0.01" min="0" max="500" id="minimo" name="minimo" value="<?= e($_POST['minimo'] ?? $L['pedido_minimo']) ?>"></div>
    </div>
    <div class="row">
      <div class="field"><label for="tempo_min">Tempo mínimo (min)</label><input type="number" min="5" max="180" id="tempo_min" name="tempo_min" value="<?= e($_POST['tempo_min'] ?? $L['tempo_min']) ?>"></div>
      <div class="field"><label for="tempo_max">Tempo máximo (min)</label><input type="number" min="5" max="180" id="tempo_max" name="tempo_max" value="<?= e($_POST['tempo_max'] ?? $L['tempo_max']) ?>"></div>
    </div>
    <p class="hint">O horário é informativo. Para receber ou parar de receber pedidos, use a chave "Loja aberta" no topo da tela.</p>
    <button class="btn btn-fit" type="submit">Salvar</button>
  </form>
</section>

<section class="card" id="responsavel">
  <h2>Responsável pela conta</h2>
  <form method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="acao" value="responsavel">
    <div class="field"><label for="dono_nome">Nome completo</label><input id="dono_nome" name="dono_nome" value="<?= e($_POST['dono_nome'] ?? $L['dono_nome']) ?>"></div>
    <div class="row">
      <div class="field"><label for="telefone">Telefone (WhatsApp)</label><input id="telefone" name="telefone" data-mask="phone" inputmode="numeric" value="<?= e($_POST['telefone'] ?? $L['dono_tel']) ?>"></div>
      <div class="field"><label>E-mail</label><input value="<?= e($L['email']) ?>" disabled></div>
    </div>
    <button class="btn btn-fit" type="submit">Salvar</button>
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
    <p class="hint">Mínimo de 8 caracteres, com letras e números.</p>
    <button class="btn btn-fit" type="submit">Alterar senha</button>
  </form>
</section>
<a class="btn btn-ghost btn-fit sair" href="../logout.php">Sair da conta</a>
<?php loj_footer();
