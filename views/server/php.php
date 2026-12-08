<?php
/** @var array $o overview (rows, installed, available, panel, cli, pma), $s update job status (state, finished, log) */
$running = $s['state'] === 'running';
$badge = static function (array $sp): string {
    $cls = ['active' => 'badge-ok', 'security' => 'badge', 'soon' => 'badge-warn', 'ended' => 'badge-err', 'unknown' => 'badge'][$sp['state']];
    return '<span class="badge ' . $cls . '">' . e(t('phpv.st_' . $sp['state'])) . '</span>';
};
$until = static fn(array $sp): string => $sp['security'] ? t('phpv.until', ['d' => $sp['security']]) : '';
$dis = $running ? ' disabled' : '';
$small = 'whitespace-nowrap px-2.5 py-1 text-xs';
?>
<?php if ($running && preg_match('/^Update \(php-/', $s['log'])): ?><div data-autorefresh></div><?php endif; ?>
<div class="mb-6"><h1 class="h1 mb-0"><?= e(t('phpv.title')) ?></h1><p class="mt-1 max-w-3xl text-sm text-slate-500"><?= e(t('phpv.intro')) ?></p></div>

<?php $phpJob = (bool)preg_match('/^Update \(php-(install|remove|panel|pma)/', $s['log']); if ($phpJob && ($running || $s['log'] !== '')): ?>
  <section class="card mb-6">
    <p class="mb-2 text-sm font-medium"><?= e(t('osu.log')) ?>
      <span class="badge <?= $running ? 'badge-warn' : ($s['state'] === 'done' ? 'badge-ok' : 'badge-err') ?>"><?= e(t('osu.st_' . ($running ? 'running' : ($s['state'] === 'done' ? 'done' : 'failed')))) ?></span></p>
    <?php if ($running): ?><p class="mb-2 text-xs text-slate-500"><?= e(t('phpv.running_hint')) ?></p><?php endif; ?>
    <details<?= $running ? ' open' : '' ?>><summary class="cursor-pointer text-sm text-slate-500"><?= e(t('osu.show_log')) ?></summary>
      <pre class="mt-2 max-h-80 overflow-auto rounded-lg bg-ink-950 p-3 text-xs leading-relaxed text-slate-200"><?= e($s['log']) ?></pre></details>
  </section>
<?php endif; ?>

<section class="mb-6 grid gap-4 sm:grid-cols-3">
  <?php foreach (['panel' => $o['panel'], 'cli' => $o['cli'], 'pma' => $o['pma']] as $role => $v): if ($role === 'pma' && $v === '') continue; ?>
    <div class="card"><p class="text-xs text-slate-500"><?= e(t('phpv.sum_' . $role)) ?></p>
      <p class="mt-1 text-lg font-semibold"><?= $v !== '' ? 'PHP ' . e($v) : '–' ?></p>
      <p class="text-xs text-slate-500"><?= e(t('phpv.' . $role . '_hint')) ?></p></div>
  <?php endforeach; ?>
</section>

<section class="card mb-6 p-0">
  <div class="p-4 pb-2"><h2 class="h2 mb-0"><?= e(t('phpv.all')) ?></h2></div>
  <div class="overflow-x-auto"><table class="table text-sm">
    <thead><tr><th><?= e(t('phpv.version')) ?></th><th><?= e(t('phpv.support')) ?></th><th><?= e(t('phpv.status')) ?></th><th><?= e(t('phpv.sites')) ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($o['rows'] as $r): $v = $r['version']; $sp = $r['support']; $inst = $r['state'] === 'installed'; ?>
      <tr<?= !$inst && $sp['state'] === 'ended' ? ' class="opacity-70"' : '' ?>>
        <td class="whitespace-nowrap"><span class="font-semibold">PHP <?= e($v) ?></span>
          <?php if ($r['package'] !== ''): ?> <span class="font-mono text-xs text-slate-500"><?= e($r['package']) ?></span><?php endif; ?>
          <?php foreach ($r['roles'] as $role): ?> <span class="badge" title="<?= e(t('phpv.' . $role . '_hint')) ?>"><?= e(t('phpv.' . $role)) ?></span><?php endforeach; ?></td>
        <td><?= $badge($sp) ?><span class="mt-0.5 block text-xs text-slate-500"><?= e($until($sp)) ?></span></td>
        <td class="whitespace-nowrap"><?php if ($inst): ?><span class="badge badge-ok"><?= e(t('phpv.s_installed')) ?></span>
          <?php elseif ($r['state'] === 'available'): ?><span class="text-xs text-slate-600 dark:text-slate-300"><?= e(t('phpv.s_available')) ?></span>
          <?php else: ?><span class="text-xs text-slate-400"><?= e(t('phpv.s_unavailable')) ?></span><?php endif; ?></td>
        <td><?php if ($r['sites']): ?>
            <details><summary class="cursor-pointer"><?= e(t('phpv.n_sites', ['n' => count($r['sites'])])) ?></summary>
              <ul class="mt-1 space-y-0.5 text-xs"><?php foreach ($r['sites'] as $d): ?><li><a class="link" href="/domains/<?= (int)$d['id'] ?>/php"><?= e($d['name']) ?></a></li><?php endforeach; ?></ul></details>
          <?php else: ?><span class="text-slate-400">–</span><?php endif; ?></td>
        <td class="text-right">
          <div class="flex flex-wrap justify-end gap-1.5">
          <?php if ($inst): ?>
            <?php if ($r['can_panel']): ?>
              <form method="post" action="/server/php/panel" data-confirm="<?= e(t('phpv.use_panel_confirm', ['v' => $v])) ?>"><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($v) ?>">
                <button class="btn-ghost border border-slate-300 <?= $small ?> dark:border-slate-700"<?= $dis ?>><?= e(t('phpv.use_panel')) ?></button></form>
            <?php endif; ?>
            <?php if ($r['can_pma']): ?>
              <form method="post" action="/server/php/pma" data-confirm="<?= e(t('phpv.use_pma_confirm', ['v' => $v])) ?>"><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($v) ?>">
                <button class="btn-ghost border border-slate-300 <?= $small ?> dark:border-slate-700"<?= $dis ?>><?= e(t('phpv.use_pma')) ?></button></form>
            <?php endif; ?>
            <?php if ($r['blocked'] === ''): ?>
              <form method="post" action="/server/php/remove" data-confirm="<?= e(t('phpv.confirm_remove', ['v' => $v])) ?>"><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($v) ?>">
                <button class="btn-danger <?= $small ?>"<?= $dis ?>><?= e(t('phpv.remove')) ?></button></form>
            <?php else: ?><span class="self-center text-xs text-slate-500"><?= e(t('phpv.keep_' . $r['blocked'])) ?></span><?php endif; ?>
          <?php elseif ($r['state'] === 'available'): ?>
            <form method="post" action="/server/php/install" data-confirm="<?= e(t($sp['state'] === 'ended' ? 'phpv.confirm_install_eol' : 'phpv.confirm_install', ['v' => $v])) ?>"><?= csrf_field() ?><input type="hidden" name="version" value="<?= e($v) ?>">
              <button class="btn <?= $small ?>"<?= $dis ?>><?= e(t('phpv.install')) ?></button></form>
          <?php endif; ?>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="space-y-1 p-4 pt-2 text-xs text-slate-500">
    <p><?= e(t('phpv.install_hint')) ?></p>
    <p><?= e(t('phpv.remove_hint')) ?></p>
    <p><?= e(t('phpv.move_hint')) ?></p>
  </div>
</section>
