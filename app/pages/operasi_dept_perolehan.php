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
$programs = [];
$progIds = [];
$progMap = [];
foreach (($t['operasi_programs'] ?? []) as $p) {
  if (strtoupper((string)($p['dept'] ?? '')) !== $dept) continue;
  $programs[] = $p;
  $pid = (string)($p['id'] ?? '');
  if ($pid !== '') { $progIds[] = $pid; $progMap[$pid] = $p; }
}
$programs = array_values(array_reverse($programs)); // latest on top

// PR linked to programs
$prs = [];
foreach (($t['procurement_pr'] ?? []) as $pr) {
  $pid = (string)($pr['program_id'] ?? '');
  if ($pid !== '' && in_array($pid, $progIds, true)) $prs[] = $pr;
}
$prs = array_values(array_reverse($prs));

// Adverts linked
$adverts = [];
foreach (($t['procurement_adverts'] ?? []) as $a) {
  $pid = (string)($a['program_id'] ?? '');
  if ($pid !== '' && in_array($pid, $progIds, true)) $adverts[] = $a;
}
$adverts = array_values(array_reverse($adverts));

// Awards linked
$awards = [];
foreach (($t['procurement_awards'] ?? []) as $aw) {
  $pid = (string)($aw['program_id'] ?? '');
  if ($pid !== '' && in_array($pid, $progIds, true)) $awards[] = $aw;
}
$awards = array_values(array_reverse($awards));

function dept_program_label(array $progMap, string $programId): string {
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
  <a class="tab is-active" href="<?= h(url('operasi/dept_perolehan', ['dept'=>$dept])) ?>">Perolehan</a>
  <a class="tab" href="<?= h(url('operasi/dept_transaksi', ['dept'=>$dept])) ?>">Transaksi</a>
  <a class="tab" href="<?= h(url('operasi/dept_laporan', ['dept'=>$dept])) ?>">Laporan</a>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($groupName) ?></span>
</div>

<div class="card card-pad">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <div class="h2">Perolehan (Jabatan)</div>
      <div class="muted">
        Bahagian: <strong><?= h($deptObj['name'] ?? $dept) ?></strong> (<?= h($dept) ?>) •
        Paparan ringkas PR/Iklan/Anugerah yang dipautkan kepada <strong>Program</strong> bahagian ini.
      </div>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-sm btn-outline-primary" href="<?= h(url('procurement/worklist', ['program'=>''])) ?>">Buka modul Perolehan</a>
    </div>
  </div>
</div>

<div class="grid cols-3" style="margin-top:12px;">
  <div class="kpi-card card-pad">
    <div class="kpi-title">PR Program</div>
    <div class="kpi-value"><?= (int)count($prs) ?></div>
    <div class="kpi-sub">rekod</div>
  </div>
  <div class="kpi-card card-pad">
    <div class="kpi-title">Iklan Program</div>
    <div class="kpi-value"><?= (int)count($adverts) ?></div>
    <div class="kpi-sub">rekod</div>
  </div>
  <div class="kpi-card card-pad">
    <div class="kpi-title">Anugerah Program</div>
    <div class="kpi-value"><?= (int)count($awards) ?></div>
    <div class="kpi-sub">rekod</div>
  </div>
</div>

<div class="grid cols-1" style="margin-top:12px;">
  <div class="card">
    <div class="card-pad">
      <div style="display:flex; justify-content:space-between; gap:10px; align-items:center; flex-wrap:wrap;">
        <div>
          <div class="h3">Permohonan Perolehan (PR) — bawah Program</div>
          <div class="muted">Senarai PR yang diikat kepada program bahagian ini.</div>
        </div>
      </div>
    </div>
    <div class="table-wrap">
      <?php table_toolbar(['hint_left'=>'Cari PR / Program', 'export'=>true]); ?>
      <table class="table datatable">
        <thead>
          <tr>
            <th>ID</th>
            <th>Tarikh</th>
            <th>Program</th>
            <th>Perihal</th>
            <th>Jumlah (RM)</th>
            <th>Jenis Perolehan</th>
            <th>Status</th>
            <th style="width:140px;">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$prs): ?>
            <tr><td colspan="8" class="muted">Tiada PR program untuk bahagian ini (demo).</td></tr>
          <?php endif; ?>
          <?php foreach ($prs as $pr): 
            $pid = (string)($pr['program_id'] ?? '');
          ?>
            <tr>
              <td><strong><?= h($pr['id'] ?? '-') ?></strong></td>
              <td><?= h($pr['tarikh'] ?? '-') ?></td>
              <td class="small-note"><?= h(dept_program_label($progMap, $pid)) ?></td>
              <td><?= h($pr['perihal'] ?? '-') ?></td>
              <td><?= h(money((float)($pr['jumlah'] ?? 0))) ?></td>
              <td><?= h($pr['jenis_perolehan'] ?? ($pr['jenis'] ?? '-')) ?></td>
              <td><?= badge(h($pr['status'] ?? 'Draf'), status_class((string)($pr['status'] ?? 'Draf'))) ?></td>
              <td>
                <a class="btn btn-sm" href="<?= h(url('procurement/view', ['id'=>(string)($pr['id'] ?? '')])) ?>">Lihat PR</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card" style="margin-top:12px;">
    <div class="card-pad">
      <div class="h3">Anugerah — bawah Program</div>
      <div class="muted">Transaksi perolehan yang telah dibuat keputusan/anugerah.</div>
    </div>
    <div class="table-wrap">
      <?php table_toolbar(['hint_left'=>'Cari anugerah / program', 'export'=>true]); ?>
      <table class="table datatable">
        <thead>
          <tr>
            <th>ID</th>
            <th>Tarikh</th>
            <th>Program</th>
            <th>Pembekal</th>
            <th>Amaun (RM)</th>
            <th>Status</th>
            <th style="width:160px;">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$awards): ?>
            <tr><td colspan="7" class="muted">Tiada anugerah program untuk bahagian ini (demo).</td></tr>
          <?php endif; ?>
          <?php foreach ($awards as $aw): 
            $pid = (string)($aw['program_id'] ?? '');
          ?>
            <tr>
              <td><strong><?= h($aw['id'] ?? '-') ?></strong></td>
              <td><?= h($aw['tarikh'] ?? '-') ?></td>
              <td class="small-note"><?= h(dept_program_label($progMap, $pid)) ?></td>
              <td><?= h(master_lookup('pembekal', (string)($aw['supplier_id'] ?? ''), 'nama')) ?></td>
              <td><?= h(money((float)($aw['amaun'] ?? 0))) ?></td>
              <td><?= badge(h($aw['status'] ?? 'Draf'), status_class((string)($aw['status'] ?? 'Draf'))) ?></td>
              <td>
                <a class="btn btn-sm" href="<?= h(url('procurement/anugerah_view', ['id'=>(string)($aw['id'] ?? '')])) ?>">Lihat</a>
                <?php if ($pid !== ''): ?>
                  <a class="btn btn-sm btn-outline-dark" href="<?= h(url('operasi/program_view', ['id'=>$pid,'tab'=>'perolehan'])) ?>">Program</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
