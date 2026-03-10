<?php
$_SESSION['active_module'] = 'Operasi PBT';

$t = current_tenant();
$dept = strtoupper(trim((string)($_GET['dept'] ?? '')));
if ($dept === '') $dept = strtoupper(current_user_dept());

// Untuk majlis-wide role, jika dept kosong, pilih dept pertama dalam katalog.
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

$programs = [];
foreach (($t['operasi_programs'] ?? []) as $p) {
  if (strtoupper((string)($p['dept'] ?? '')) !== $dept) continue;
  $programs[] = $p;
}
$programs = array_values(array_reverse($programs)); // latest on top

$kpi = ['total'=>0,'layak'=>0,'menunggu'=>0,'lulus'=>0,'tolak'=>0,'belum'=>0];
foreach ($programs as $p) {
  $kpi['total']++;
  $eligible = operasi_program_budget_ready($p);
  if (!$eligible) { $kpi['belum']++; continue; }
  $kpi['layak']++;
  $kb = operasi_program_kebenaran_status($p);
  if ($kb === 'Belum Dimohon') $kpi['belum']++;
  if ($kb === 'Untuk Kelulusan') $kpi['menunggu']++;
  if ($kb === 'Diluluskan') $kpi['lulus']++;
  if ($kb === 'Ditolak') $kpi['tolak']++;
}

?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/utama')) ?>">← Organisasi</a>
  <a class="tab" href="<?= h(url('operasi/dept', ['dept'=>$dept])) ?>">Dashboard Jabatan</a>
  <a class="tab" href="<?= h(url('operasi/programs', ['dept'=>$dept])) ?>">Program &amp; Bajet</a>
  <a class="tab" href="<?= h(url('operasi/perb_budget', ['group'=>$groupCode])) ?>">Ringkasan Bajet</a>
  <a class="tab is-active" href="<?= h(url('operasi/kebenaran_belanja', ['dept'=>$dept])) ?>">Kebenaran Belanja</a>
  <a class="tab" href="<?= h(url('operasi/dept_perolehan', ['dept'=>$dept])) ?>">Perolehan</a>
  <a class="tab" href="<?= h(url('operasi/dept_transaksi', ['dept'=>$dept])) ?>">Transaksi</a>
  <a class="tab" href="<?= h(url('operasi/dept_laporan', ['dept'=>$dept])) ?>">Laporan</a>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($groupName) ?></span>
</div>

<div class="card card-pad">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <div class="h2">Kebenaran Belanja</div>
      <div class="muted">
        Bahagian: <strong><?= h($deptObj['name'] ?? $dept) ?></strong> (<?= h($dept) ?>) •
        Penyemak (jabatan) mohon kelulusan • Pelulus (majlis) lulus/tolak.
      </div>
      <div class="small-note" style="margin-top:6px;">
        <strong>Perolehan</strong> hanya dibuka selepas: Program <strong>Dipost</strong> + Bajet disahkan (per line) + <strong>Kebenaran Belanja Diluluskan</strong>.
      </div>
    </div>

    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:flex-start;">
      <span class="badge">Jumlah: <?= (int)$kpi['total'] ?></span>
      <span class="badge info">Belum layak: <?= (int)$kpi['belum'] ?></span>
      <span class="badge warn">Menunggu: <?= (int)$kpi['menunggu'] ?></span>
      <span class="badge ok">Diluluskan: <?= (int)$kpi['lulus'] ?></span>
      <span class="badge danger">Ditolak: <?= (int)$kpi['tolak'] ?></span>
    </div>
  </div>
</div>

<div class="card" style="margin-top:12px;">
  <div class="card-header">
    <div><strong>Senarai Program &amp; Status Kebenaran</strong></div>
    <div class="muted">* Program tidak layak akan dipaparkan sebagai <strong>Belum layak</strong>.</div>
  </div>
  <div class="card-body">
    <?php
      table_toolbar([
        'table_id' => 'tbl-kb',
        'filters' => [
          ['label' => 'Status Program', 'column' => 5, 'type' => 'select', 'options' => ['', 'Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
          ['label' => 'Status Kebenaran', 'column' => 6, 'type' => 'select', 'options' => ['', 'Belum layak','Belum dimohon','Menunggu kelulusan','Diluluskan','Ditolak']],
        ],
      ]);
    ?>

    <div class="table-wrap">
      <table id="tbl-kb" class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Tajuk</th>
            <th>Jangka Masa</th>
            <th>KW</th>
            <th style="text-align:right;">Bajet (RM)</th>
            <th>Status Program</th>
            <th>Status Kebenaran</th>
            <th style="width:180px;">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($programs as $p): ?>
            <?php
              $id = (string)($p['id'] ?? '');
              $st = (string)($p['status'] ?? '');
              $dim = $p['dimensi'] ?? ['kw'=>''];
              $kw = (string)($dim['kw'] ?? '');
              $budget = operasi_program_budget_total($p);

              $eligible = operasi_program_budget_ready($p);
              $kbRaw = $eligible ? operasi_program_kebenaran_status($p) : 'Belum Layak';
              $kbLbl = operasi_kebenaran_label($kbRaw);
              $kbCls = operasi_kebenaran_badge_class($kbRaw);

              // Untuk filter column: gunakan label BM ringkas
              $kbFilter = $kbLbl;

              $canSubmit = ($eligible && can_do('review') && user_can_access_dept($dept) && in_array($kbRaw, ['Belum Dimohon', 'Ditolak'], true));
            ?>
            <tr>
              <td><a href="<?= h(url('operasi/program_view', ['id'=>$id])) ?>"><strong><?= h($id) ?></strong></a></td>
              <td><?= h((string)($p['tajuk'] ?? '')) ?></td>
              <td><?= h((string)($p['mula'] ?? '')) ?> → <?= h((string)($p['tamat'] ?? '')) ?></td>
              <td><?= h($kw) ?></td>
              <td style="text-align:right;"><?= h(money((float)$budget)) ?></td>
              <td><span class="badge <?= h(workflow_badge_class($st)) ?>"><?= h(workflow_label($st)) ?></span></td>
              <td><span class="badge <?= h($kbCls) ?>"><?= h($kbFilter) ?></span></td>
              <td>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                  <a class="btn btn-sm" href="<?= h(url('operasi/kebenaran_view', ['id'=>$id])) ?>">Lihat</a>

                  <?php if ($canSubmit): ?>
                    <form method="post" action="<?= h(url('action')) ?>" style="display:inline;">
                      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                      <input type="hidden" name="action" value="operasi_kb_submit">
                      <input type="hidden" name="id" value="<?= h($id) ?>">
                      <button class="btn btn-primary btn-sm" type="submit">Hantar</button>
                    </form>
                  <?php else: ?>
                    <span class="muted">—</span>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>