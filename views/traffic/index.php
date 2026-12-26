<?php
$total = array_sum(array_column($series, 'bytes'));
$hits = array_sum(array_column($series, 'hits'));
$sum = fn(string $k) => array_sum(array_column($series, $k));
$W = 700; $H = 210; $pad = 34;
$n = max(1, count($series));
$max = max(1, $series ? max(array_column($series, 'bytes')) : 1);
$bw = ($W - 2 * $pad) / $n;
$srcLabel = fn(string $h) => $h === '' ? t('traffic.direct') : ($h === '*' ? t('traffic.other') : $h);
$srcToken = fn(string $h) => $h === '' ? '-' : $h;
$q = fn(array $p) => '/traffic?' . http_build_query(['domain_id' => $d ? (int)$d['id'] : 0, 'days' => $days] + $p);
$srcTotal = array_sum(array_map('intval', array_column($sources, 'bytes'))) + (int)($other['bytes'] ?? 0);
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
  <h1 class="h1 mb-0"><?= e(t('nav.traffic')) ?></h1>
  <form method="get" action="/traffic" class="flex flex-wrap items-center gap-2">
    <select class="input w-auto" name="domain_id"><?php foreach ($domains as $x): ?><option value="<?= (int)$x['id'] ?>" <?= $d && (int)$x['id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?></select>
    <select class="input w-auto" name="days"><?php foreach ([7, 30, 90, 365] as $o): ?><option value="<?= $o ?>" <?= $o === $days ? 'selected' : '' ?>><?= $o ?> <?= e(t('traffic.days')) ?></option><?php endforeach; ?></select>
    <button class="btn"><?= e(t('waf.apply_filter')) ?></button>
    <?php if ($d): ?><a class="btn-ghost border border-slate-300 dark:border-slate-700" href="/traffic/export?<?= e(http_build_query(['domain_id' => (int)$d['id'], 'days' => $days] + ($source !== null ? ['source' => $srcToken($source)] : []))) ?>">CSV</a><?php endif; ?>
  </form>
</div>
<?php if (!$d): ?><p class="card text-slate-400"><?= e(t('common.empty')) ?></p><?php else: ?>
<?php if (!$d['logs_enabled']): ?><div class="mb-4 rounded-lg bg-amber-100 p-3 text-sm text-amber-900"><?= e(t('traffic.logs_off')) ?></div><?php endif; ?>
<?php if ($source !== null): ?>
<div class="mb-4 flex flex-wrap items-center gap-3 rounded-lg bg-brand/10 p-3 text-sm">
  <span><?= e(t('traffic.filtered', ['s' => $srcLabel($source)])) ?></span>
  <a class="link" href="<?= e($q([])) ?>">✕ <?= e(t('traffic.all_sources')) ?></a>
</div>
<?php endif; ?>
<div class="mb-6 grid gap-4 sm:grid-cols-4">
  <div class="card"><p class="text-sm text-slate-500"><?= e(t('traffic.bandwidth')) ?></p><p class="mt-1 text-2xl font-bold"><?= e(bytes($total)) ?></p></div>
  <div class="card"><p class="text-sm text-slate-500"><?= e(t('traffic.hits')) ?></p><p class="mt-1 text-2xl font-bold"><?= number_format($hits) ?></p></div>
  <?php if ($source === null): ?>
  <div class="card"><p class="text-sm text-slate-500">2xx / 3xx</p><p class="mt-1 text-2xl font-bold"><?= number_format($sum('s2')) ?> / <?= number_format($sum('s3')) ?></p></div>
  <div class="card"><p class="text-sm text-slate-500">4xx / 5xx</p><p class="mt-1 text-2xl font-bold"><?= number_format($sum('s4')) ?> / <?= number_format($sum('s5')) ?></p></div>
  <?php else: ?>
  <div class="card sm:col-span-2"><p class="text-sm text-slate-500"><?= e(t('traffic.share')) ?></p><p class="mt-1 text-2xl font-bold"><?= $srcTotal > 0 ? e(number_format($total / $srcTotal * 100, 1)) . '%' : '–' ?></p></div>
  <?php endif; ?>
</div>
<div class="card mb-6 overflow-x-auto">
  <svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="h-56 w-full min-w-[480px]" role="img" aria-label="<?= e(t('traffic.bandwidth')) ?>">
    <line x1="<?= $pad ?>" y1="<?= $H - $pad ?>" x2="<?= $W - $pad ?>" y2="<?= $H - $pad ?>" class="stroke-slate-300 dark:stroke-slate-700" stroke-width="1"/>
    <text x="<?= $pad ?>" y="14" class="fill-slate-500 text-[11px]"><?= e(bytes($max)) ?></text>
    <?php foreach ($series as $i => $r): $h = ($r['bytes'] / $max) * ($H - 2 * $pad); ?>
      <rect x="<?= round($pad + $i * $bw + 1, 2) ?>" y="<?= round($H - $pad - $h, 2) ?>" width="<?= round(max(1, $bw - 2), 2) ?>" height="<?= round(max($r['bytes'] > 0 ? 1 : 0, $h), 2) ?>" rx="1" class="fill-brand">
        <title><?= e($r['day'] . ' · ' . bytes((int)$r['bytes']) . ' · ' . $r['hits'] . ' ' . t('traffic.hits')) ?></title></rect>
    <?php endforeach; ?>
    <?php if ($series): ?>
      <text x="<?= $pad ?>" y="<?= $H - 10 ?>" class="fill-slate-500 text-[11px]"><?= e($series[0]['day']) ?></text>
      <text x="<?= $W - $pad ?>" y="<?= $H - 10 ?>" text-anchor="end" class="fill-slate-500 text-[11px]"><?= e($series[count($series) - 1]['day']) ?></text>
    <?php endif; ?>
  </svg>
</div>
<div class="card mb-6 p-0">
  <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 p-4 dark:border-slate-800">
    <h2 class="h2 mb-0"><?= e(t('traffic.sources')) ?></h2>
    <?php if ($sources || ($other['hits'] ?? 0)): ?><a class="link text-sm" href="/traffic/export?<?= e(http_build_query(['domain_id' => (int)$d['id'], 'days' => $days, 'what' => 'sources'])) ?>">CSV</a><?php endif; ?>
  </div>
  <?php if (!$sources && !($other['hits'] ?? 0)): ?>
    <p class="p-4 text-sm text-slate-400"><?= e(t('traffic.sources_empty')) ?></p>
  <?php else: ?>
  <div class="max-h-96 overflow-auto"><table class="table">
    <thead><tr><th><?= e(t('traffic.source')) ?></th><th class="text-right"><?= e(t('traffic.hits')) ?></th><th class="text-right"><?= e(t('traffic.bandwidth')) ?></th><th><?= e(t('traffic.share')) ?></th></tr></thead>
    <tbody>
    <?php $rows = $sources; if (($other['hits'] ?? 0) > 0) { $rows[] = ['host' => '*', 'hits' => $other['hits'], 'bytes' => $other['bytes']]; } ?>
    <?php foreach ($rows as $r): $h = (string)$r['host']; $pct = $srcTotal > 0 ? (int)$r['bytes'] / $srcTotal * 100 : 0; ?>
      <tr class="<?= $source === $h ? 'bg-brand/10' : '' ?>">
        <td class="max-w-xs truncate"><a class="link <?= $h === '' || $h === '*' ? 'italic' : '' ?>" href="<?= e($q(['source' => $srcToken($h)])) ?>"><?= e($srcLabel($h)) ?></a><?php if ($h === '*' && ($other['sites'] ?? 0) > 0): ?> <span class="text-xs text-slate-500">(<?= e(t('traffic.other_n', ['n' => (int)$other['sites']])) ?>)</span><?php endif; ?></td>
        <td class="text-right tabular-nums"><?= number_format((int)$r['hits']) ?></td>
        <td class="text-right tabular-nums"><?= e(bytes((int)$r['bytes'])) ?></td>
        <td><div class="flex items-center gap-2"><svg viewBox="0 0 100 6" class="h-1.5 w-24 shrink-0" aria-hidden="true"><rect width="100" height="6" rx="3" class="fill-slate-200 dark:fill-slate-800"/><rect width="<?= round(max($pct > 0 ? 1 : 0, $pct), 2) ?>" height="6" rx="3" class="fill-brand"/></svg><span class="text-xs tabular-nums text-slate-500"><?= e(number_format($pct, 1)) ?>%</span></div></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
  <p class="border-t border-slate-200 p-4 text-xs text-slate-500 dark:border-slate-800"><?= e(t('traffic.sources_hint')) ?></p>
</div>
<div class="card max-h-96 overflow-auto p-0"><table class="table">
  <thead><tr><th><?= e(t('traffic.day')) ?></th><th><?= e(t('traffic.bandwidth')) ?></th><th><?= e(t('traffic.hits')) ?></th><?php if ($source === null): ?><th>2xx</th><th>3xx</th><th>4xx</th><th>5xx</th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach (array_reverse($series) as $r): ?>
    <tr><td><?= e($r['day']) ?></td><td><?= e(bytes((int)$r['bytes'])) ?></td><td><?= number_format((int)$r['hits']) ?></td><?php if ($source === null): ?><td><?= (int)$r['s2'] ?></td><td><?= (int)$r['s3'] ?></td><td><?= (int)$r['s4'] ?></td><td><?= (int)$r['s5'] ?></td><?php endif; ?></tr>
  <?php endforeach; ?>
  </tbody></table></div>
<p class="mt-2 text-xs text-slate-500"><?= e(t('traffic.hint')) ?></p>
<?php endif; ?>
