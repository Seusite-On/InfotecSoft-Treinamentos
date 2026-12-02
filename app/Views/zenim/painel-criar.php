<form class="card" method="post" action="/painel/criar">
  <h1>Criar a senha do painel</h1><p class="lead">Primeiro acesso. Use o código de configuração que está no arquivo .env do servidor (ZENIM_SETUP_CODE).</p>
  <?php if (!empty($msg)): ?><div class="msg"><?= $e($msg) ?></div><?php endif; ?>
  <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
  <div class="f"><label for="c">Código de configuração</label><div class="in"><input id="c" name="codigo" autocomplete="off"></div></div>
  <div class="f"><label for="s">Nova senha (10+ caracteres, letras e números)</label><div class="in"><input id="s" name="senha" type="password" autocomplete="new-password"></div></div>
  <div class="f"><label for="s2">Repita a senha</label><div class="in"><input id="s2" name="senha2" type="password" autocomplete="new-password"></div></div>
  <button class="btn" type="submit">Salvar senha</button>
</form>
