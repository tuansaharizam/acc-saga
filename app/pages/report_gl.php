<?php
$t = current_tenant();
$journals = $t['journals'] ?? [];

$posted = [];
foreach ($journals as $j) {
  if (($j['status'] ?? '') === 'Dipost') $posted[] = $j;
}

// Flatten to lines
$lines = [];
foreach ($posted as $j) {
  foreach (($j['lines'] ?? []) as $ln) {
    $lines[] = [
      'tarikh' => (string)($j['tarikh'] ?? ''),
      'jurnal' => (string)($j['id'] ?? ''),
      'rujukan' => (string)($j['rujukan'] ?? ''),
      'akaun' => (string)($ln['akaun'] ?? ''),
      'perihal' => (string)($ln['perihal'] ?? ''),
      'dc' => (string)($ln['dc'] ?? 'D'),
      'amaun' => (float)($ln['amaun'] ?? 0),
      'jabatan' => (string)($ln['jabatan'] ?? ''),
      'kw' => (string)($ln['kw'] ?? ''),
      'projek' => (string)($ln['projek'] ?? ''),
      'lokasi' => (string)($ln['lokasi'] ?? ''),
    ];
  }
}
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('report/pack')) ?>">← Pek Penyata</a>
  <a class="tab" href="<?= h(url('report/trial_balance')) ?>">Trial Balance</a>
  <a class="tab is-active" href="<?= h(url('report/gl')) ?>">Lejar Am</a>
  <a class="tab" href="<?= h(url('report/cashbook')) ?>">Buku Tunai</a>
  <a class="tab" href="<?= h(url('report/ar_aging')) ?>">AR Aging</a>
  <a class="tab" href="<?= h(url('report/ap_aging')) ?>">AP Aging</a>
</div>

<div class="card card-pad">
  <div class="h2">Lejar Am (GL)</div>
  <div class="muted">Mock view: semua baris jurnal yang telah <strong>Dipost</strong>.</div>
  <div class="hr"></div>
  <div class="small-note">Tip: pos jurnal dari modul Lejar Am untuk tambah data di sini.</div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad" style="padding-bottom:0;">
    <div class="table-wrap">
      <table class="table" data-filters='[{"label":"DC","column":5,"options":["Semua|","D|D","C|C"]}]'
             data-quick='[{"text":"Buka Lejar Am","href":"<?= h(url('gl/worklist')) ?>"}]'>
        <thead>
          <tr>
            <th>Tarikh</th>
            <th>Jurnal</th>
            <th>Rujukan</th>
            <th>Akaun</th>
            <th>Perihal</th>
            <th>DC</th>
            <th>Amaun</th>
            <th>Jabatan</th>
            <th>KW</th>
            <th>Projek</th>
            <th>Lokasi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lines as $ln): ?>
            <tr>
              <td><?= h($ln['tarikh']) ?></td>
              <td><strong><?= h($ln['jurnal']) ?></strong></td>
              <td><?= h($ln['rujukan']) ?></td>
              <td><?= h($ln['akaun']) ?></td>
              <td><?= h($ln['perihal']) ?></td>
              <td><?= h($ln['dc']) ?></td>
              <td><?= h(money((float)$ln['amaun'])) ?></td>
              <td><?= h($ln['jabatan']) ?></td>
              <td><?= h($ln['kw']) ?></td>
              <td><?= h($ln['projek']) ?></td>
              <td><?= h($ln['lokasi']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
