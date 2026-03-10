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

// Programs
$programs = [];
foreach (($t['operasi_programs'] ?? []) as $p) {
  if (strtoupper((string)($p['dept'] ?? '')) !== $dept) continue;
  $programs[] = $p;
}
$programs = array_values(array_reverse($programs));
?>
<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/utama')) ?>">← Organisasi</a>
  <a class="tab" href="<?= h(url('operasi/dept', ['dept'=>$dept])) ?>">Dashboard Jabatan</a>
  <a class="tab" href="<?= h(url('operasi/programs', ['dept'=>$dept])) ?>">Program &amp; Bajet</a>
  <a class="tab" href="<?= h(url('operasi/perb_budget', ['group'=>$groupCode])) ?>">Ringkasan Bajet</a>
  <a class="tab" href="<?= h(url('operasi/kebenaran_belanja', ['dept'=>$dept])) ?>">Kebenaran Belanja</a>
  <a class="tab" href="<?= h(url('operasi/dept_perolehan', ['dept'=>$dept])) ?>">Perolehan</a>
  <a class="tab" href="<?= h(url('operasi/dept_transaksi', ['dept'=>$dept])) ?>">Transaksi</a>
  <a class="tab is-active" href="<?= h(url('operasi/dept_laporan', ['dept'=>$dept])) ?>">Laporan</a>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($groupName) ?></span>
</div>

<div class="card card-pad">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <div class="h2">Laporan (Jabatan)</div>
      <div class="muted">
        Bahagian: <strong><?= h($deptObj['name'] ?? $dept) ?></strong> (<?= h($dept) ?>) •
        Akses cepat kepada laporan program (PDF) dan ringkasan bajet.
      </div>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-sm btn-outline-primary" href="<?= h(url('report/pack')) ?>">Pek Penyata Kewangan</a>
    </div>
  </div>
</div>

<div class="card" style="margin-top:12px;">
  <div class="card-pad">
    <div class="h3">Laporan Program (PDF)</div>
    <div class="muted">Cetak laporan program mengikut status semasa + tarikh cetakan.</div>
  </div>
  <div class="table-wrap">
    <?php table_toolbar(['hint_left'=>'Cari program / status', 'export'=>true]); ?>
    <table class="table datatable">
      <thead>
        <tr>
          <th>ID</th>
          <th>Jenis</th>
          <th>Tajuk</th>
          <th>Status</th>
          <th>Bajet Belanja (RM)</th>
          <th>Bajet Hasil (RM)</th>
          <th>Belanja Sebenar (RM)</th>
          <th>Hasil Sebenar (RM)</th>
          <th style="width:160px;">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$programs): ?>
          <tr><td colspan="9" class="muted">Tiada program untuk bahagian ini (demo).</td></tr>
        <?php endif; ?>
        <?php foreach ($programs as $p):
          $id = (string)($p['id'] ?? '');
          $tot = operasi_program_totals($p);
        ?>
          <tr>
            <td><strong><?= h($id) ?></strong></td>
            <td><?= h($p['jenis'] ?? '-') ?></td>
            <td><?= h($p['tajuk'] ?? '-') ?></td>
            <td><?= badge(h($p['status'] ?? 'Draf'), status_class((string)($p['status'] ?? 'Draf'))) ?></td>
            <td><?= h(money((float)($tot['bajet_belanja'] ?? 0))) ?></td>
            <td><?= h(money((float)($tot['bajet_hasil'] ?? 0))) ?></td>
            <td><?= h(money((float)($tot['belanja'] ?? 0))) ?></td>
            <td><?= h(money((float)($tot['hasil'] ?? 0))) ?></td>
            <td>
              <a class="btn btn-sm btn-outline-dark" href="<?= h(url('operasi/program_view', ['id'=>$id])) ?>">Buka</a>
              <a class="btn btn-sm btn-outline-primary" href="<?= h(url('operasi/program_report', ['id'=>$id])) ?>" target="_blank">PDF</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
