<?php
$t = current_tenant();

$coa = $t['coa'] ?? [];
$journals = $t['journals'] ?? [];

// Ambil jurnal yang telah dipos sahaja
$posted = [];
foreach ($journals as $j) {
  if (($j['status'] ?? '') === 'Dipost') {
    $posted[] = $j;
  }
}

$sum = []; // account => ['debit'=>, 'credit'=>]
foreach ($posted as $j) {
  foreach (($j['lines'] ?? []) as $ln) {
    $acc = (string)($ln['akaun'] ?? '');
    if ($acc === '') continue;
    if (!isset($sum[$acc])) $sum[$acc] = ['debit' => 0.0, 'credit' => 0.0];
    $amt = (float)($ln['amaun'] ?? 0);
    $dc = (string)($ln['dc'] ?? 'D');
    if ($dc === 'C') $sum[$acc]['credit'] += $amt; else $sum[$acc]['debit'] += $amt;
  }
}

// Peta COA untuk nama
$coaMap = [];
foreach ($coa as $a) {
  $coaMap[(string)($a['kod'] ?? '')] = (string)($a['nama'] ?? '');
}

$rows = [];
$totalDebit = 0.0;
$totalCredit = 0.0;
foreach ($sum as $acc => $v) {
  $net = ($v['debit'] ?? 0) - ($v['credit'] ?? 0);
  $d = $net > 0 ? $net : 0;
  $c = $net < 0 ? abs($net) : 0;
  $totalDebit += $d;
  $totalCredit += $c;
  $rows[] = [
    'akaun' => $acc,
    'nama' => $coaMap[$acc] ?? '—',
    'debit' => $d,
    'credit' => $c,
  ];
}

usort($rows, function($a,$b){ return strcmp($a['akaun'], $b['akaun']); });
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('report/pack')) ?>">← Pek Penyata</a>
  <a class="tab is-active" href="<?= h(url('report/trial_balance')) ?>">Trial Balance</a>
  <a class="tab" href="<?= h(url('report/gl')) ?>">Lejar Am</a>
  <a class="tab" href="<?= h(url('report/cashbook')) ?>">Buku Tunai</a>
  <a class="tab" href="<?= h(url('report/ar_aging')) ?>">AR Aging</a>
  <a class="tab" href="<?= h(url('report/ap_aging')) ?>">AP Aging</a>
</div>

<div class="card card-pad">
  <div class="h2">Trial Balance</div>
  <div class="muted">Sumber: jurnal berstatus <strong>Dipost</strong> (mock). Tempoh: <?= h(substr(system_date(), 0, 7)) ?></div>
  <div class="hr"></div>
  <div class="small-note">Jika tiada data: pos sekurang-kurangnya 1 jurnal untuk lihat kesan pada TB.</div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad" style="padding-bottom:0;">
    <div class="table-wrap">
      <table class="table" data-quick='[{"text":"Buka Lejar Am","href":"<?= h(url('gl/worklist')) ?>"}]'>
        <thead>
          <tr>
            <th>Akaun</th>
            <th>Nama</th>
            <th style="text-align:right">Debit</th>
            <th style="text-align:right">Kredit</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><strong><?= h($r['akaun']) ?></strong></td>
              <td><?= h($r['nama']) ?></td>
              <td style="text-align:right"><?= h(money((float)$r['debit'])) ?></td>
              <td style="text-align:right"><?= h(money((float)$r['credit'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="2" style="text-align:right">Jumlah</th>
            <th style="text-align:right"><?= h(money($totalDebit)) ?></th>
            <th style="text-align:right"><?= h(money($totalCredit)) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>
