<?php
require __DIR__ . '/includes/config.php';

// Redireciona conforme a escolha (funciona mesmo sem JavaScript)
$destinos = ['cliente' => 'cadastro_cliente.php', 'entregador' => 'cadastro_entregador.php', 'lojista' => 'cadastro_lojista.php'];
if (isset($destinos[$_GET['tipo'] ?? ''])) { header('Location: ' . $destinos[$_GET['tipo']]); exit; }

auth_header('Criar conta', 'Como você quer usar o Pão & Grão?');
?>
<form method="get" id="form-tipo">
  <div class="choices" role="radiogroup" aria-label="Tipo de conta">
    <label class="choice">
      <input type="radio" name="tipo" value="cliente" required>
      <span class="choice-body">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h12v5a5 5 0 0 1-5 5h-2a5 5 0 0 1-5-5V8zm12 1h1.5a2.5 2.5 0 0 1 0 5H17M7 21h8"/></svg>
        <span class="txt"><strong>Sou cliente</strong><small>Quero pedir pães, bolos e cafés.</small></span>
      </span>
    </label>
    <label class="choice">
      <input type="radio" name="tipo" value="lojista">
      <span class="choice-body">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9a2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0M9.5 20v-6h5v6"/></svg>
        <span class="txt"><strong>Sou lojista</strong><small>Tenho uma padaria ou cafeteria e quero vender aqui.</small></span>
      </span>
    </label>
    <label class="choice">
      <input type="radio" name="tipo" value="entregador">
      <span class="choice-body">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="6" cy="17" r="3"/><circle cx="18" cy="17" r="3"/><path d="M6 17l3-7h5l4 7M9 10l-1-3H5M14 10l-1-3"/></svg>
        <span class="txt"><strong>Sou entregador</strong><small>Quero fazer entregas e ganhar por corrida.</small></span>
      </span>
    </label>
  </div>
  <button class="btn" type="submit" id="btn-tipo" disabled>Continuar</button>
</form>
<p class="foot">Já tem conta? <a href="login.php">Entrar</a></p>
<?php auth_footer();
