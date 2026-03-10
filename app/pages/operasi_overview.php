<?php
// Operasi PBT (Plugin Jabatan) – ringkasan
$t = current_tenant();
$role = current_user_role();

$groups = operasi_accessible_groups();
$docsAll = $t['operasi_docs'] ?? [];
$progsAll = $t['operasi_programs'] ?? [];

// KPI ringkas per jabatan (Dokumen legacy)
$kpiDocs = [];
foreach ($docsAll as $d) {
  $dept = strtoupper((string)($d['dept'] ?? ''));
  if ($dept === '') continue;
  if (!user_can_access_dept($dept)) {
    // Pelulus/Pos/Admin boleh lihat semua; Penyedia/Penyemak terhad jabatan sendiri
    if (!is_council_wide_role()) continue;
  }
  if (!isset($kpiDocs[$dept])) {
    $kpiDocs[$dept] = ['total' => 0, 'draf' => 0, 'semak' => 0, 'lulus' => 0, 'dilulus' => 0, 'pos' => 0, 'hasil' => 0.0, 'belanja' => 0.0];
  }
  $kpiDocs[$dept]['total']++;
  $st = (string)($d['status'] ?? 'Draf');
  if ($st === 'Draf') $kpiDocs[$dept]['draf']++;
  if ($st === 'Untuk Semakan') $kpiDocs[$dept]['semak']++;
  if ($st === 'Untuk Kelulusan') $kpiDocs[$dept]['lulus']++;
  if ($st === 'Diluluskan') $kpiDocs[$dept]['dilulus']++;
  if ($st === 'Dipost') $kpiDocs[$dept]['pos']++;
  $imp = (string)($d['impak'] ?? 'Tiada');
  $amt = (float)($d['jumlah'] ?? 0);
  if ($imp === 'Hasil') $kpiDocs[$dept]['hasil'] += $amt;
  if ($imp === 'Belanja') $kpiDocs[$dept]['belanja'] += $amt;
}

// KPI ringkas per jabatan (Program & Bajet)
$kpiProg = [];
foreach ($progsAll as $p) {
  $dept = strtoupper((string)($p['dept'] ?? ''));
  if ($dept === '') continue;
  if (!user_can_access_dept($dept)) {
    if (!is_council_wide_role()) continue;
  }
  if (!isset($kpiProg[$dept])) {
    $kpiProg[$dept] = ['total' => 0, 'draf' => 0, 'semak' => 0, 'lulus' => 0, 'dilulus' => 0, 'pos' => 0, 'hasil_jangka' => 0.0, 'belanja' => 0.0, 'baki' => 0.0];
  }
  $kpiProg[$dept]['total']++;
  $st = (string)($p['status'] ?? 'Draf');
  if ($st === 'Draf') $kpiProg[$dept]['draf']++;
  if ($st === 'Untuk Semakan') $kpiProg[$dept]['semak']++;
  if ($st === 'Untuk Kelulusan') $kpiProg[$dept]['lulus']++;
  if ($st === 'Diluluskan') $kpiProg[$dept]['dilulus']++;
  if ($st === 'Dipost') $kpiProg[$dept]['pos']++;
  $kpiProg[$dept]['hasil_jangka'] += (float)($p['jangkaan_hasil'] ?? 0);
  $tot = operasi_program_totals($p);
  $kpiProg[$dept]['belanja'] += (float)($tot['belanja'] ?? 0);
  $kpiProg[$dept]['baki'] += (float)($tot['baki'] ?? 0);
}
?>

<div class="card card-pad">
  <div class="h2">Operasi PBT — Organisasi Jabatan</div>
  <div class="muted">
    Konsep plugin jabatan: transaksi operasi akan mengemaskini perakaunan apabila <strong>Dipost</strong>.
    <span class="badge info">Penyedia/Penyemak: dalam jabatan</span>
    <span class="badge info">Pelulus/Pos: majlis-wide</span>
  </div>
</div>

<div style="height:12px"></div>

<div class="grid cols-3">
  <?php foreach ($groups as $grp): ?>
    <?php foreach (($grp['depts'] ?? []) as $d): ?>
      <?php
        $dc = strtoupper((string)($d['code'] ?? ''));
        $deptName = (string)($d['name'] ?? $dc);
        $gName = (string)($grp['group'] ?? '');
        $groupCode = operasi_group_code_for_dept($dc);
        $supportsProg = operasi_supports_program_budget($groupCode);
        $kkDocs = $kpiDocs[$dc] ?? ['total'=>0,'draf'=>0,'semak'=>0,'lulus'=>0,'dilulus'=>0,'pos'=>0,'hasil'=>0,'belanja'=>0];
        $kkProg = $kpiProg[$dc] ?? ['total'=>0,'draf'=>0,'semak'=>0,'lulus'=>0,'dilulus'=>0,'pos'=>0,'hasil_jangka'=>0,'belanja'=>0,'baki'=>0];
      ?>
      <div class="card card-pad">
        <div style="display:flex; justify-content:space-between; gap:10px; align-items:flex-start;">
          <div>
            <div class="h2" style="margin-bottom:2px;"><?= h($deptName) ?></div>
            <div class="muted"><?= h($gName) ?> • Kod: <strong><?= h($dc) ?></strong></div>
          </div>
          <?php if ($supportsProg): ?>
            <span class="badge info"><?= h((string)$kkProg['total']) ?> program</span>
          <?php else: ?>
            <span class="badge info"><?= h((string)$kkDocs['total']) ?> dokumen</span>
          <?php endif; ?>
        </div>

        <div class="hr"></div>

        <div style="display:flex; gap:6px; flex-wrap:wrap;">
          <?php if ($supportsProg): ?>
            <span class="badge"><?= h((string)$kkProg['draf']) ?> draf</span>
            <span class="badge info"><?= h((string)$kkProg['semak']) ?> semak</span>
            <span class="badge warn"><?= h((string)$kkProg['lulus']) ?> kelulusan</span>
            <span class="badge ok"><?= h((string)$kkProg['dilulus']) ?> pos</span>
            <span class="badge ok"><?= h((string)$kkProg['pos']) ?> dipost</span>
          <?php else: ?>
            <span class="badge"><?= h((string)$kkDocs['draf']) ?> draf</span>
            <span class="badge info"><?= h((string)$kkDocs['semak']) ?> semak</span>
            <span class="badge warn"><?= h((string)$kkDocs['lulus']) ?> kelulusan</span>
            <span class="badge ok"><?= h((string)$kkDocs['dilulus']) ?> dilulus</span>
            <span class="badge ok"><?= h((string)$kkDocs['pos']) ?> pos</span>
          <?php endif; ?>
        </div>

        <div style="height:10px"></div>
        <?php if ($supportsProg): ?>
          <div class="small-note">Hasil (jangkaan): <strong><?= h(money((float)$kkProg['hasil_jangka'])) ?></strong> • Belanja: <strong><?= h(money((float)$kkProg['belanja'])) ?></strong> • Baki (agg): <strong><?= h(money((float)$kkProg['baki'])) ?></strong></div>
        <?php else: ?>
          <div class="small-note">Hasil (mock): <strong><?= h(money((float)$kkDocs['hasil'])) ?></strong> • Belanja (mock): <strong><?= h(money((float)$kkDocs['belanja'])) ?></strong></div>
        <?php endif; ?>

        <div style="height:10px"></div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <a class="btn btn-primary btn-sm" href="<?= h(url('operasi/dept', ['dept' => $dc])) ?>">Dashboard</a>
          <?php if ($supportsProg): ?>
            <a class="btn btn-sm" href="<?= h(url('operasi/programs', ['dept' => $dc])) ?>">Program & Bajet</a>
            <a class="btn btn-sm" href="<?= h(url('operasi/perb_budget', ['group' => $groupCode])) ?>">Ringkasan Bajet</a>
            <?php if (can_do('create') && user_can_access_dept($dc)): ?>
              <a class="btn btn-sm" href="<?= h(url('operasi/programs', ['dept' => $dc, 'new' => '1'])) ?>#form-program">+ Program</a>
            <?php endif; ?>
          <?php else: ?>
            <a class="btn btn-sm" href="<?= h(url('operasi/dept_docs', ['dept' => $dc])) ?>">Dokumen</a>
            <?php if (can_do('create') && user_can_access_dept($dc)): ?>
              <a class="btn btn-sm" href="<?= h(url('operasi/dept_docs', ['dept' => $dc, 'new' => '1'])) ?>">+ Baharu</a>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endforeach; ?>
</div>

<div style="height:12px"></div>

<div class="card card-pad">
  <div class="h2">Legacy Modules (sementara)</div>
  <div class="muted">Masih boleh diakses sementara migrasi ke plugin jabatan dibuat sepenuhnya.</div>
  <div class="hr"></div>
  <div style="display:flex; gap:8px; flex-wrap:wrap;">
    <a class="btn btn-sm" href="<?= h(url('operasi/lesen')) ?>">Lesen & Permit</a>
    <a class="btn btn-sm" href="<?= h(url('operasi/penguatkuasaan')) ?>">Penguatkuasaan</a>
    <a class="btn btn-sm" href="<?= h(url('operasi/cukai')) ?>">Cukai Pintu/Bandar</a>
    <a class="btn btn-sm" href="<?= h(url('operasi/sewaan_aset')) ?>">Sewaan Aset/Premis</a>
    <a class="btn btn-sm" href="<?= h(url('operasi/penyelenggaraan_aset')) ?>">Penyelenggaraan Aset</a>
    <a class="btn btn-sm" href="<?= h(url('operasi/perintah_pembangunan')) ?>">Perintah Pembangunan</a>
  </div>
</div>
