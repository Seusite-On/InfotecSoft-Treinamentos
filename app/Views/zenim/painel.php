<?php
$st = ['teste' => 0, 'ativo' => 0, 'bloqueado' => 0, 'vencido' => 0];
foreach ($rows as $r) { $b = \App\Core\Tenant::blocked($r); $st[$b && $r['status'] === 'teste' ? 'vencido' : $r['status']]++; }
?>
<div class="card wide">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px">
    <div><h1>Empresas no Zenim</h1><p class="lead" style="margin:0"><?= count($rows) ?> no total · <?= $st['teste'] ?> em teste · <?= $st['ativo'] ?> ativas · <?= $st['vencido'] ?> com teste vencido · <?= $st['bloqueado'] ?> bloqueadas</p></div>
    <a href="/painel/sair">Sair</a>
  </div>
  <?php if (!empty($msg)): ?><div class="msg ok"><?= $e($msg) ?></div><?php endif; ?>
  <div style="overflow-x:auto">
  <table style="width:100%;border-collapse:collapse;font-size:14px;min-width:900px">
    <thead><tr style="text-align:left;color:rgba(200,220,255,.65);font-size:12px;text-transform:uppercase;letter-spacing:.05em">
      <th style="padding:8px">Empresa</th><th style="padding:8px">Contato</th><th style="padding:8px">Situação</th><th style="padding:8px">Criado</th><th style="padding:8px">Ações</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
        $venc = \App\Core\Tenant::blocked($r);
        $dias = \App\Core\Tenant::daysLeft($r);
        $sit = $r['status'] === 'ativo' ? 'Ativo' . ($r['plan'] ? ' (' . $r['plan'] . ')' : '') . ($r['paid_until'] ? ' até ' . date('d/m/Y', strtotime($r['paid_until'])) : '')
            : ($r['status'] === 'bloqueado' ? 'Bloqueado' : ($venc ? 'Teste vencido' : "Teste: $dias dia(s)"));
        $cor = $r['status'] === 'ativo' ? '#86EFAC' : ($venc || $r['status'] === 'bloqueado' ? '#FCA5A5' : '#FCD34D');
        $fone = preg_replace('/\D/', '', (string) $r['owner_phone']); ?>
      <tr style="border-top:1px solid rgba(140,190,255,.14)">
        <td style="padding:10px 8px"><b><?= $e($r['name']) ?></b><br><a href="/<?= $e($r['slug']) ?>/" target="_blank">app.zenim.me/<?= $e($r['slug']) ?></a><br><small style="color:rgba(200,220,255,.55)"><?= $e($r['cnpj']) ?></small></td>
        <td style="padding:10px 8px"><?= $e($r['owner_name']) ?><br><a href="mailto:<?= $e($r['owner_email']) ?>"><?= $e($r['owner_email']) ?></a><?php if ($fone): ?><br><a href="https://wa.me/55<?= $e(ltrim($fone, '0')) ?>" target="_blank">WhatsApp</a><?php endif; ?></td>
        <td style="padding:10px 8px;color:<?= $cor ?>;font-weight:700"><?= $e($sit) ?></td>
        <td style="padding:10px 8px"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
        <td style="padding:10px 8px">
          <form method="post" action="/painel/acao" style="display:flex;gap:6px;flex-wrap:wrap">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="id" value="<?= (int) $r['tenant_id'] ?>">
            <button name="acao" value="mes" style="cursor:pointer;border:0;border-radius:8px;padding:7px 10px;font:600 13px Inter;background:#1E6FE0;color:#fff">Pagou mês</button>
            <button name="acao" value="ano" style="cursor:pointer;border:0;border-radius:8px;padding:7px 10px;font:600 13px Inter;background:#15803D;color:#fff">Pagou ano</button>
            <button name="acao" value="mais7" style="cursor:pointer;border:1px solid rgba(140,190,255,.35);border-radius:8px;padding:7px 10px;font:600 13px Inter;background:transparent;color:#DCE6F5">+7 dias teste</button>
            <?php if ($r['status'] === 'bloqueado'): ?>
            <button name="acao" value="ativar" style="cursor:pointer;border:1px solid rgba(134,239,172,.4);border-radius:8px;padding:7px 10px;font:600 13px Inter;background:transparent;color:#86EFAC">Desbloquear</button>
            <?php else: ?>
            <button name="acao" value="bloquear" style="cursor:pointer;border:1px solid rgba(248,113,113,.4);border-radius:8px;padding:7px 10px;font:600 13px Inter;background:transparent;color:#FCA5A5">Bloquear</button>
            <?php endif; ?>
          </form>
        </td>
      </tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="5" style="padding:20px 8px;color:rgba(200,220,255,.6)">Nenhuma empresa cadastrada ainda.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
