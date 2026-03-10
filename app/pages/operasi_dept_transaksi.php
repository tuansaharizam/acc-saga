<?php
$_SESSION['active_module'] = 'Operasi PBT';

$t = current_tenant();
$dept = strtoupper(trim((string)($_GET['dept'] ?? '')));
if ($dept === '') $dept = strtoupper(current_user_dept());

if ($dept === '' && (is_council_wide_role() || current_user_role() === 'Admin Sistem')) {
  $codes = operasi_accessible_dept_codes();
  $dept = strtoupper((string)($codes[0] ?? ''));
}

$deptObj = operasi_dept($dept);
if (!$deptObj) {
  flash('danger', 'Bahagian tidak ditemui.');
  redirect(url('operasi/utama'));
}

if (!user_can_access_dept($dept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
  flash('danger', 'Akses ditolak: bahagian tidak sepadan dengan profil anda.');
  redirect(url('operasi/utama'));
}

$groupCode = operasi_group_code_for_dept($dept);
$groupName = operasi_group_name_for_dept($dept);

// Programs in this dept
$progIds = [];
$progMap = [];
foreach (($t['operasi_programs'] ?? []) as $p) {
  if (strtoupper((string)($p['dept'] ?? '')) !== $dept) continue;
  $pid = (string)($p['id'] ?? '');
  if ($pid !== '') { $progIds[] = $pid; $progMap[$pid] = $p; }
}

// Cashbook transactions linked to programs
$txs = [];
foreach (($t['cashbook']['transactions'] ?? []) as $tx) {
  $pid = (string)($tx['program_id'] ?? '');
  if ($pid !== '' && in_array($pid, $progIds, true)) $txs[] = $tx;
}
$txs = array_values(array_reverse($txs));

function dept_program_label2(array $progMap, string $programId): string {
  if ($programId === '') return '-';
  $p = $progMap[$programId] ?? null;
  if (!$p) return $programId;
  $tajuk = (string)($p['tajuk'] ?? '');
  return $programId . ($tajuk !== '' ? (' • ' . $tajuk) : '');
}
?>
<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/utama')) ?>">← Organisasi</a>
  <a class="tab" href="<?= h(url('operasi/dept', ['dept'=>$dept])) ?>">Dashboard Jabatan</a>
  <a class="tab" href="<?= h(url('operasi/programs', ['dept'=>$dept])) ?>">Program &amp; Bajet</a>
  <a class="tab" href="<?= h(url('operasi/perb_budget', ['group'=>$groupCode])) ?>">Ringkasan Bajet</a>
  <a class="tab" href="<?= h(url('operasi/kebenaran_belanja', ['dept'=>$dept])) ?>">Kebenaran Belanja</a>
  <a class="tab" href="<?= h(url('operasi/dept_perolehan', ['dept'=>$dept])) ?>">Perolehan</a>
  <a class="tab is-active" href="<?= h(url('operasi/dept_transaksi', ['dept'=>$dept])) ?>">Transaksi</a>
  <a class="tab" href="<?= h(url('operasi/dept_laporan', ['dept'=>$dept])) ?>">Laporan</a>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($groupName) ?></span>
</div>

<div class="card card-pad">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <div class="h2">Transaksi (Jabatan)</div>
      <div class="muted">
        Bahagian: <strong><?= h($deptObj['name'] ?? $dept) ?></strong> (<?= h($dept) ?>) •
        Senarai transaksi buku tunai yang dipautkan kepada Program bahagian ini.
      </div>
      <div class="small-note" style="margin-top:6px;">
        Nota: Dalam mockup ini, transaksi program hanya boleh dibuat selepas perolehan/anugerah dipost (gating).
      </div>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-sm btn-outline-primary" href="<?= h(url('cash/worklist')) ?>">Buka Buku Tunai</a>
    </div>
  </div>
</div>

<div class="grid cols-4" style="margin-top:12px;">
  <div class="kpi-card card-pad">
    <div class="kpi-title">Transaksi Program</div>
    <div class="kpi-value"><?= (int)count($txs) ?></div>
    <div class="kpi-sub">rekod</div>
  </div>
  <div class="kpi-card card-pad">
    <div class="kpi-title">Resit</div>
    <div class="kpi-value">
      <?php $c=0; foreach($txs as $tx){ if(($tx['jenis']??'')==='Resit') $c++; } echo (int)$c; ?>
    </div>
    <div class="kpi-sub">rekod</div>
  </div>
  <div class="kpi-card card-pad">
    <div class="kpi-title">Pembayaran</div>
    <div class="kpi-value">
      <?php $c=0; foreach($txs as $tx){ if(($tx['jenis']??'')==='Pembayaran') $c++; } echo (int)$c; ?>
    </div>
    <div class="kpi-sub">rekod</div>
  </div>
  <div class="kpi-card card-pad">
    <div class="kpi-title">Jumlah (RM)</div>
    <div class="kpi-value">
      <?php $sum=0; foreach($txs as $tx){ $sum += (float)($tx['jumlah'] ?? 0); } echo h(money($sum)); ?>
    </div>
    <div class="kpi-sub">gabungan</div>
  </div>
</div>

<div class="card" style="margin-top:12px;">
  <div class="card-pad">
    <div class="h3">Senarai Transaksi Program</div>
    <div class="muted">Paparan ringkas (datatable) — ikut program/jabatan.</div>
  </div>
  <div class="table-wrap">
    <?php table_toolbar(['hint_left'=>'Cari transaksi / program', 'export'=>true]); ?>
    <table class="table datatable">
      <thead>
        <tr>
          <th>ID</th>
          <th>Tarikh</th>
          <th>Jenis</th>
          <th>Program</th>
          <th>Pihak</th>
          <th>Kaedah</th>
          <th>Jumlah (RM)</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$txs): ?>
          <tr><td colspan="8" class="muted">Tiada transaksi program untuk bahagian ini (demo).</td></tr>
        <?php endif; ?>
        <?php foreach ($txs as $tx):
          $pid = (string)($tx['program_id'] ?? '');
          $pihak = (string)($tx['pembayar'] ?? '');
        ?>
          <tr>
            <td><strong><?= h($tx['id'] ?? '-') ?></strong></td>
            <td><?= h($tx['tarikh'] ?? '-') ?></td>
            <td><?= h($tx['jenis'] ?? '-') ?></td>
            <td class="small-note"><?= h(dept_program_label2($progMap, $pid)) ?></td>
            <td><?= h($pihak) ?></td>
            <td><?= h($tx['kaedah'] ?? '-') ?></td>
            <td><?= h(money((float)($tx['jumlah'] ?? 0))) ?></td>
            <td><?= badge(h($tx['status'] ?? 'Draf'), status_class((string)($tx['status'] ?? 'Draf'))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
