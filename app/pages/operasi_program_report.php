<?php
$_SESSION['active_module'] = 'Operasi PBT';

$t = current_tenant();
$id = trim((string)($_GET['id'] ?? ''));
if ($id === '') {
  flash('danger', 'ID program tidak sah.');
  redirect(url('operasi/utama'));
}

$program = operasi_program_get($id);
if (!$program) {
  flash('danger', 'Program tidak ditemui.');
  redirect(url('operasi/utama'));
}

$dept = strtoupper((string)($program['dept'] ?? ''));
if (!user_can_access_dept($dept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
  flash('danger', 'Akses ditolak.');
  redirect(url('operasi/utama'));
}

$deptLabel = operasi_dept_label($dept);
$groupName = operasi_group_name_for_dept($dept);
$status = (string)($program['status'] ?? '');
$dim = $program['dimensi'] ?? ['kw'=>'','jabatan'=>'','projek'=>'','lokasi'=>''];
$tot = operasi_program_totals($program);

$printedAt = system_datetime();
$printedBy = current_user_name();
$implikasi = (string)($program['implikasi_kewangan'] ?? 'Ada');
if (!in_array($implikasi, ['Tiada','Ada'], true)) $implikasi = 'Ada';
$fungsi = trim((string)($program['fungsi'] ?? ''));

$prs = [];
foreach (($t['procurement_pr'] ?? []) as $pr) {
  if ((string)($pr['program_id'] ?? '') === $id) $prs[] = $pr;
}

$txs = [];
foreach (($t['cashbook']['transactions'] ?? []) as $tx) {
  if ((string)($tx['program_id'] ?? '') === $id) $txs[] = $tx;
}

?>

<div class="page-header">
  <div>
    <div class="page-title">Laporan Program</div>
    <div class="page-sub"><?= h($groupName) ?> • <?= h($deptLabel) ?> • <?= h($id) ?></div>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="<?= h(url('operasi/program_view', ['id'=>$id])) ?>">Kembali</a>
    <button class="btn btn-primary btn-sm" onclick="window.print()">Cetak / PDF</button>
  </div>
</div>

<div class="card" style="margin-bottom:12px;">
  <div class="card-body">
    <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start;">
      <div>
        <div class="h2" style="margin:0;"><?= h((string)($program['tajuk'] ?? '')) ?></div>
        <div class="muted">Jenis: <?= h((string)($program['jenis'] ?? '')) ?></div>
        <div class="muted">Jangka Masa: <?= h((string)($program['mula'] ?? '')) ?> → <?= h((string)($program['tamat'] ?? '')) ?></div>
        <div style="margin-top:6px;">Status: <span class="badge <?= h(workflow_badge_class($status)) ?>"><?= h(workflow_label($status)) ?></span></div>
        <div class="muted" style="margin-top:4px;">Dicetak: <?= h($printedAt) ?> • <?= h($printedBy) ?></div>
      </div>
      <div style="text-align:right;">
        <?php if ($implikasi === 'Ada'): ?>
          <div class="muted">Bajet Aktif (RM)</div>
          <div class="h2" style="margin:0;"><?= h(money((float)($tot['available'] ?? 0))) ?></div>
          <div class="muted" style="margin-top:4px;">Komitmen PR: <?= h(money((float)($tot['komitmen'] ?? 0))) ?></div>
          <div class="muted" style="margin-top:4px;">Belanja: <?= h(money((float)($tot['belanja'] ?? 0))) ?></div>
          <div style="margin-top:6px;"><span class="badge <?= ((float)($tot['baki'] ?? 0) < 0) ? 'danger' : 'ok' ?>">Baki: <?= h(money((float)($tot['baki'] ?? 0))) ?></span></div>
        <?php else: ?>
          <div class="muted">Implikasi Kewangan</div>
          <div class="h2" style="margin:0;">Tiada</div>
          <div class="muted" style="margin-top:4px;">Tiada bajet/perolehan/transaksi.</div>
        <?php endif; ?>
      </div>
    </div>

    <div class="hr"></div>

    <div class="kv">
      <div class="kv-row"><div class="kv-k">Bahagian</div><div class="kv-v"><?= h($deptLabel) ?> (<?= h($dept) ?>)</div></div>
      <div class="kv-row"><div class="kv-k">Fungsi</div><div class="kv-v"><?= h($fungsi !== '' ? $fungsi : '-') ?></div></div>
      <div class="kv-row"><div class="kv-k">Implikasi</div><div class="kv-v"><?= h($implikasi) ?></div></div>
      <div class="kv-row"><div class="kv-k">Jangkaan Hasil</div><div class="kv-v"><?= h(money((float)($program['jangkaan_hasil'] ?? 0))) ?></div></div>
      <div class="kv-row"><div class="kv-k">KW</div><div class="kv-v"><?= h((string)($dim['kw'] ?? '')) ?></div></div>
      <div class="kv-row"><div class="kv-k">Projek</div><div class="kv-v"><?= h((string)($dim['projek'] ?? '')) ?></div></div>
      <div class="kv-row"><div class="kv-k">Lokasi</div><div class="kv-v"><?= h((string)($dim['lokasi'] ?? '')) ?></div></div>
      <div class="kv-row"><div class="kv-k">Catatan</div><div class="kv-v"><?= h((string)($program['catatan'] ?? '')) ?></div></div>
      <div class="kv-row"><div class="kv-k">Tarikh Cetak</div><div class="kv-v"><?= h($printedAt) ?></div></div>
    </div>
  </div>
</div>

<?php if ($implikasi !== 'Ada'): ?>
  <div class="alert info">Program ini ditanda sebagai <strong>Tiada implikasi kewangan</strong>. Bahagian bajet, perolehan dan transaksi tidak dipaparkan.</div>
  <?php return; ?>
<?php endif; ?>

<div class="card" style="margin-bottom:12px;">
  <div class="card-header"><strong>Butiran Bajet</strong></div>
  <div class="card-body">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th>Kod Belanja</th>
            <th>Perihal</th>
            <th style="text-align:right;">Jumlah (RM)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (($program['bajet_lines'] ?? []) as $ln): ?>
            <tr>
              <td><?= h((string)($ln['id'] ?? '')) ?></td>
              <td><?= h((string)($ln['kod_belanja'] ?? '')) ?></td>
              <td><?= h((string)($ln['perihal'] ?? '')) ?></td>
              <td style="text-align:right;"><?= h(money((float)($ln['jumlah'] ?? 0))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3" style="text-align:right;">Jumlah Bajet Mohon</th>
            <th style="text-align:right;"><?= h(money((float)($tot['bajet'] ?? 0))) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<div class="card" style="margin-bottom:12px;">
  <div class="card-header"><strong>Butiran Hasil (Item)</strong></div>
  <div class="card-body">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th>Kod Hasil</th>
            <th>Perihal</th>
            <th style="text-align:right;">Jumlah (RM)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (($program['hasil_lines'] ?? []) as $ln): ?>
            <tr>
              <td><?= h((string)($ln['id'] ?? '')) ?></td>
              <td><?= h((string)($ln['kod_hasil'] ?? '')) ?></td>
              <td><?= h((string)($ln['perihal'] ?? '')) ?></td>
              <td style="text-align:right;"><?= h(money((float)($ln['jumlah'] ?? 0))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3" style="text-align:right;">Jumlah Item Hasil</th>
            <th style="text-align:right;"><?= h(money((float)operasi_program_hasil_total($program))) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
    <div class="small-note" style="margin-top:8px;">Nota: Jangkaan hasil (manual) juga disimpan pada program dan dipaparkan pada bahagian atas laporan.</div>
  </div>
</div>

<div class="card" style="margin-bottom:12px;">
  <div class="card-header"><strong>Komitmen Perolehan (PR)</strong></div>
  <div class="card-body">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>ID PR</th>
            <th>Tarikh</th>
            <th>Perihal</th>
            <th style="text-align:right;">Jumlah (RM)</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($prs as $pr): ?>
            <?php $st = (string)($pr['status'] ?? ''); ?>
            <tr>
              <td><?= h((string)($pr['id'] ?? '')) ?></td>
              <td><?= h((string)($pr['tarikh'] ?? '')) ?></td>
              <td><?= h((string)($pr['perihal'] ?? '')) ?></td>
              <td style="text-align:right;"><?= h(money((float)($pr['jumlah'] ?? 0))) ?></td>
              <td><span class="badge <?= h(workflow_badge_class($st)) ?>"><?= h(workflow_label($st)) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="3" style="text-align:right;">Jumlah Komitmen</th>
            <th style="text-align:right;"><?= h(money((float)($tot['komitmen'] ?? 0))) ?></th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><strong>Transaksi Program (Buku Tunai)</strong></div>
  <div class="card-body">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Tarikh</th>
            <th>Jenis</th>
            <th>Pihak</th>
            <th style="text-align:right;">Jumlah (RM)</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($txs as $tx): ?>
            <?php $st = (string)($tx['status'] ?? ''); ?>
            <tr>
              <td><?= h((string)($tx['id'] ?? '')) ?></td>
              <td><?= h((string)($tx['tarikh'] ?? '')) ?></td>
              <td><?= h((string)($tx['jenis'] ?? '')) ?></td>
              <td><?= h((string)($tx['pembayar'] ?? '')) ?></td>
              <td style="text-align:right;"><?= h(money((float)($tx['jumlah'] ?? 0))) ?></td>
              <td><span class="badge <?= h(workflow_badge_class($st)) ?>"><?= h(workflow_label($st)) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
