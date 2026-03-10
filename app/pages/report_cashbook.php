<?php
$t = current_tenant();
$cash = $t['cashbook'] ?? ['transactions' => []];
$rows = array_reverse($cash['transactions'] ?? []);

$totalIn = 0.0;
$totalOut = 0.0;
foreach ($rows as $r) {
  $amt = (float)($r['jumlah'] ?? 0);
  if (($r['jenis'] ?? '') === 'Pembayaran') $totalOut += $amt; else $totalIn += $amt;
}
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('report/pack')) ?>">← Pek Penyata</a>
  <a class="tab" href="<?= h(url('report/trial_balance')) ?>">Trial Balance</a>
  <a class="tab" href="<?= h(url('report/gl')) ?>">Lejar Am</a>
  <a class="tab is-active" href="<?= h(url('report/cashbook')) ?>">Buku Tunai</a>
  <a class="tab" href="<?= h(url('report/ar_aging')) ?>">AR Aging</a>
  <a class="tab" href="<?= h(url('report/ap_aging')) ?>">AP Aging</a>
</div>

<div class="grid cols-3">
  <div class="card card-pad">
    <div class="h2">Ringkasan</div>
    <div class="muted">Tempoh: <?= h(substr(system_date(), 0, 7)) ?></div>
    <div class="hr"></div>
    <div class="kpi"><strong><?= h(money($totalIn)) ?></strong><br/>Jumlah resit</div>
  </div>
  <div class="card card-pad">
    <div class="h2">&nbsp;</div>
    <div class="muted">&nbsp;</div>
    <div class="hr"></div>
    <div class="kpi"><strong><?= h(money($totalOut)) ?></strong><br/>Jumlah pembayaran</div>
  </div>
  <div class="card card-pad">
    <div class="h2">&nbsp;</div>
    <div class="muted">&nbsp;</div>
    <div class="hr"></div>
    <div class="kpi"><strong><?= h(money($totalIn - $totalOut)) ?></strong><br/>Net</div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Laporan Buku Tunai</div>
    <div class="muted">Mock view: transaksi buku tunai.</div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table" data-filters='[{"label":"Jenis","column":2,"options":["Semua|","Resit|Resit","Pembayaran|Pembayaran"]},{"label":"Status","column":6,"options":["Semua|","Draf|Draf","Dipost|Dipost"]}]'
             data-quick='[{"text":"Buka Buku Tunai","href":"<?= h(url('cash/worklist')) ?>"}]'>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tarikh</th>
            <th>Jenis</th>
            <th>Pihak</th>
            <th>Kaedah</th>
            <th>Jumlah</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <?php $st = (string)($r['status'] ?? 'Draf'); ?>
            <tr>
              <td><strong><?= h($r['id'] ?? '-') ?></strong></td>
              <td><?= h($r['tarikh'] ?? '-') ?></td>
              <td><?= h($r['jenis'] ?? '-') ?></td>
              <td><?= h($r['pembayar'] ?? '-') ?></td>
              <td><?= h($r['kaedah'] ?? '-') ?></td>
              <td><?= h(money((float)($r['jumlah'] ?? 0))) ?></td>
              <td><span class="badge <?= h(workflow_badge_class($st)) ?>"><?= h($st) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
