<?php
$t = current_tenant();
$rows = $t['ar_invoices'] ?? [];
$today = system_date();

function ar_bucket(string $due, string $today): string {
  $dDue = strtotime($due);
  $dToday = strtotime($today);
  if ($dDue === false || $dToday === false) return '—';
  $diff = (int)floor(($dToday - $dDue) / 86400);
  if ($diff <= 0) return 'Semasa';
  if ($diff <= 30) return '1-30';
  if ($diff <= 60) return '31-60';
  if ($diff <= 90) return '61-90';
  return '90+';
}

$summary = ['Semasa'=>0.0,'1-30'=>0.0,'31-60'=>0.0,'61-90'=>0.0,'90+'=>0.0];
foreach ($rows as $r) {
  $b = ar_bucket((string)($r['due'] ?? ''), $today);
  if (!isset($summary[$b])) $summary[$b] = 0.0;
  $summary[$b] += (float)($r['baki'] ?? 0);
}
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('report/pack')) ?>">← Pek Penyata</a>
  <a class="tab" href="<?= h(url('report/trial_balance')) ?>">Trial Balance</a>
  <a class="tab" href="<?= h(url('report/gl')) ?>">Lejar Am</a>
  <a class="tab" href="<?= h(url('report/cashbook')) ?>">Buku Tunai</a>
  <a class="tab is-active" href="<?= h(url('report/ar_aging')) ?>">AR Aging</a>
  <a class="tab" href="<?= h(url('report/ap_aging')) ?>">AP Aging</a>
</div>

<div class="card card-pad">
  <div class="h2">AR Aging</div>
  <div class="muted">Tarikh rujukan: <?= h($today) ?> • Berdasarkan baki invois AR (mock).</div>
  <div class="hr"></div>

  <div style="display:flex; gap:8px; flex-wrap:wrap;">
    <?php foreach ($summary as $k => $v): ?>
      <span class="badge info"><?= h($k) ?>: <?= h(money($v)) ?></span>
    <?php endforeach; ?>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai invois</div>
    <div class="muted">Mock view (boleh ditapis mengikut aging).</div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table" data-filters='[{"label":"Aging","column":7,"options":["Semua|","Semasa|Semasa","1-30|1-30","31-60|31-60","61-90|61-90","90+|90+"]}]'
             data-quick='[{"text":"Buka AR","href":"<?= h(url('ar/worklist')) ?>"}]'>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tarikh</th>
            <th>Penghutang</th>
            <th>Perihal</th>
            <th>Jumlah</th>
            <th>Baki</th>
            <th>Tarikh akhir</th>
            <th>Aging</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (array_reverse($rows) as $r): ?>
            <?php $b = ar_bucket((string)($r['due'] ?? ''), $today); ?>
            <tr>
              <td><strong><?= h($r['id'] ?? '-') ?></strong></td>
              <td><?= h($r['tarikh'] ?? '-') ?></td>
              <td><?= h($r['penghutang'] ?? '-') ?></td>
              <td><?= h($r['perihal'] ?? '-') ?></td>
              <td><?= h(money((float)($r['jumlah'] ?? 0))) ?></td>
              <td><?= h(money((float)($r['baki'] ?? 0))) ?></td>
              <td><?= h($r['due'] ?? '-') ?></td>
              <td><span class="badge info"><?= h($b) ?></span></td>
              <td><span class="badge info"><?= h($r['status'] ?? '-') ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
