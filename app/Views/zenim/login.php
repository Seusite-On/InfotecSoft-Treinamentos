<form class="card" method="post" action="/painel/entrar">
  <h1>Painel do Zenim</h1><p class="lead">Área do dono: empresas, testes e liberações.</p>
  <?php if (!empty($msg)): ?><div class="msg"><?= $e($msg) ?></div><?php endif; ?>
  <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
  <div class="f"><label for="s">Senha</label><div class="in"><input id="s" name="senha" type="password" autocomplete="current-password" autofocus></div></div>
  <button class="btn" type="submit">Entrar</button>
</form>
