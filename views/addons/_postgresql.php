<?php
$on = ($d['active'] ?? '') === 'active';
$dbs = $d['databases'] ?? [];
$total = array_sum(array_column($dbs, 'bytes'));
?>
<div class="card space-y-4">
  <div class="flex items-center justify-between"><h2 class="h2 mb-0">PostgreSQL <?php if (!empty($d['server']) || !empty($d['version'])): ?><span class="text-sm font-normal text-slate-400">v<?= e($d['server'] ?: $d['version']) ?></span><?php endif; ?></h2>
    <?php if (!empty($d['installed']) && !$busy): ?><span class="badge <?= $on ? 'badge-ok' : 'badge-warn' ?>"><?= e(t($on ? 'addon.running' : 'addon.stopped')) ?></span><?php endif; ?></div>
<?php if (empty($d['installed'])): ?>
  <p class="text-sm text-slate-500"><?= e(t('addon.pg_install_hint')) ?></p>
  <?php if (!$busy): ?><form method="post" action="/addons/postgresql/install" data-confirm="<?= e(t('addon.pg_install_confirm')) ?>"><?= csrf_field() ?><button class="btn"><?= e(t('addon.install', ['name' => 'PostgreSQL'])) ?></button></form><?php endif; ?>
<?php elseif (!$busy): ?>
  <?php if (!empty($d['error'])): ?><p class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300"><?= e($d['error']) ?></p><?php endif; ?>
  <?php if ($on): ?>
  <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
    <div><dt class="text-xs text-slate-500"><?= e(t('addon.pg_address')) ?></dt><dd class="font-mono font-medium">127.0.0.1:<?= (int)$d['port'] ?></dd></div>
    <div><dt class="text-xs text-slate-500"><?= e(t('addon.pg_dbs')) ?></dt><dd class="font-medium"><?= count($dbs) ?></dd></div>
    <div><dt class="text-xs text-slate-500"><?= e(t('addon.pg_size')) ?></dt><dd class="font-medium"><?= e(bytes((int)$total)) ?></dd></div>
    <div><dt class="text-xs text-slate-500"><?= e(t('addon.pg_conns')) ?></dt><dd class="font-medium"><?= (int)$d['clients'] ?> / <?= (int)$d['config']['max_connections'] ?></dd></div>
  </dl>
  <?php endif; ?>
  <div class="flex flex-wrap gap-2">
    <form method="post" action="/addons/postgresql/service/<?= $on ? 'deactivate' : 'activate' ?>"<?= $on ? ' data-confirm="' . e(t('addon.pg_stop_confirm')) . '"' : '' ?>><?= csrf_field() ?><button class="<?= $on ? 'btn-danger' : 'btn' ?>"><?= e(t($on ? 'stack.deactivate' : 'stack.activate')) ?></button></form>
    <form method="post" action="/addons/postgresql/service/restart"><?= csrf_field() ?><button class="btn-ghost border border-slate-300 dark:border-slate-700"><?= e(t('svc.restart')) ?></button></form>
  </div>
  <form method="post" action="/addons/postgresql/settings" class="space-y-3 border-t border-slate-100 pt-4 dark:border-slate-800"><?= csrf_field() ?>
    <div class="grid gap-3 sm:grid-cols-2">
      <div><label class="label" for="pg-sb"><?= e(t('addon.pg_shared_buffers')) ?></label><input class="input" id="pg-sb" type="number" name="shared_buffers" min="32" max="<?= (int)max(32, intdiv((int)$d['mem_mb'], 2)) ?>" value="<?= (int)$d['config']['shared_buffers'] ?>"></div>
      <div><label class="label" for="pg-mc"><?= e(t('addon.pg_max_conn')) ?></label><input class="input" id="pg-mc" type="number" name="max_connections" min="10" max="2000" value="<?= (int)$d['config']['max_connections'] ?>"></div>
    </div>
    <button class="btn"><?= e(t('common.save')) ?></button>
    <p class="text-xs text-slate-500"><?= e(t('addon.pg_save_hint')) ?></p>
  </form>
  <p class="text-xs text-slate-500"><?= e(t('addon.pg_conn', ['port' => (int)$d['port']])) ?><?php if (!empty($d['php_ext'])): ?> <?= e(t('stack.redis_php', ['v' => implode(', ', $d['php_ext'])])) ?><?php endif; ?></p>
<?php endif; ?>
</div>

<?php if (!empty($d['installed']) && !$busy): ?>
<div class="card space-y-4">
  <h2 class="h2 mb-0"><?= e(t('addon.pg_db_title')) ?></h2>
  <?php if (!$on): ?>
    <p class="text-sm text-slate-500"><?= e(t('addon.pg_down')) ?></p>
  <?php else: ?>
    <?php if (!$dbs): ?>
      <p class="text-sm text-slate-500"><?= e(t('addon.pg_none')) ?></p>
    <?php else: ?>
      <div class="overflow-x-auto"><table class="table text-sm">
        <thead><tr><th><?= e(t('addon.pg_db_name')) ?></th><th><?= e(t('addon.pg_owner')) ?></th><th><?= e(t('db.size')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($dbs as $db): $n = (string)$db['name']; ?>
          <tr>
            <td class="font-mono"><?= e($n) ?></td>
            <td class="font-mono text-slate-500"><?= e($db['owner']) ?></td>
            <td class="text-slate-500"><?= e(bytes((int)$db['bytes'])) ?></td>
            <td class="whitespace-nowrap text-right">
              <?php if ($db['owner'] === $n): ?>
              <form class="inline" method="post" action="/addons/postgresql/db/<?= e($n) ?>/password" data-confirm="<?= e(t('addon.pg_new_pw_confirm', ['db' => $n])) ?>"><?= csrf_field() ?>
                <button class="btn-ghost border border-slate-300 px-2 py-1 text-xs dark:border-slate-700"><?= e(t('addon.pg_new_pw')) ?></button></form>
              <?php endif; ?>
              <details class="inline-block text-left align-middle"><summary class="btn-ghost cursor-pointer border border-rose-300 px-2 py-1 text-xs text-rose-600 dark:border-rose-500/40 dark:text-rose-400"><?= e(t('addon.pg_drop')) ?></summary>
                <form method="post" action="/addons/postgresql/db/<?= e($n) ?>/drop" class="mt-2 flex flex-wrap items-center gap-2" data-confirm="<?= e(t('addon.pg_drop_confirm', ['db' => $n])) ?>"><?= csrf_field() ?>
                  <input class="input w-44 py-1 text-xs" name="confirm" placeholder="<?= e($n) ?>" aria-label="<?= e(t('addon.pg_drop_type', ['db' => $n])) ?>" autocomplete="off" spellcheck="false" required>
                  <button class="btn-danger px-2 py-1 text-xs"><?= e(t('addon.pg_drop')) ?></button>
                </form></details>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
    <form method="post" action="/addons/postgresql/db" class="flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4 dark:border-slate-800"><?= csrf_field() ?>
      <div><label class="label" for="pg-db"><?= e(t('addon.pg_db_new')) ?></label>
        <input class="input font-mono" id="pg-db" name="db" required pattern="[a-z][a-z0-9_]{1,62}" maxlength="63" placeholder="shop_prod" autocomplete="off" spellcheck="false"></div>
      <button class="btn"><?= e(t('addon.pg_db_create')) ?></button>
      <p class="w-full text-xs text-slate-500"><?= e(t('addon.pg_db_hint')) ?></p>
    </form>
    <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-500/10 dark:text-amber-300"><?= e(t('addon.pg_backup_note')) ?></p>
  <?php endif; ?>
</div>
<?php endif; ?>
