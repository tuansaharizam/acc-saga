<?php
$t = current_tenant();

$deptCode = strtoupper(trim((string)($_GET['dept'] ?? '')));
$dept = operasi_dept($deptCode);
if (!$dept) {
  flash('danger', 'Jabatan/Bahagian tidak ditemui.');
  redirect(url('operasi/utama'));
}

if (!user_can_access_dept($deptCode) && !is_council_wide_role()) {
  flash('danger', 'Akses ditolak: jabatan tidak sepadan dengan profil anda.');
  redirect(url('operasi/utama'));
}

// Dokumen operasi (legacy) – hanya untuk jabatan yang belum guna Program & Bajet.
$docs = array_values(array_filter(($t['operasi_docs'] ?? []), function($d) use ($deptCode){
  return strtoupper((string)($d['dept'] ?? '')) === $deptCode;
}));
$docsRecent = array_slice(array_reverse($docs), 0, 10);

$counts = ['total'=>count($docs),'draf'=>0,'semak'=>0,'lulus'=>0,'dilulus'=>0,'pos'=>0,'tolak'=>0];
$sum = ['hasil'=>0.0,'belanja'=>0.0];
foreach ($docs as $d) {
  $st = (string)($d['status'] ?? 'Draf');
  if ($st === 'Draf') $counts['draf']++;
  if ($st === 'Untuk Semakan') $counts['semak']++;
  if ($st === 'Untuk Kelulusan') $counts['lulus']++;
  if ($st === 'Diluluskan') $counts['dilulus']++;
  if ($st === 'Dipost') $counts['pos']++;
  if ($st === 'Ditolak') $counts['tolak']++;
  $imp = (string)($d['impak'] ?? 'Tiada');
  $amt = (float)($d['jumlah'] ?? 0);
  if ($imp === 'Hasil') $sum['hasil'] += $amt;
  if ($imp === 'Belanja') $sum['belanja'] += $amt;
}

$groupCode = operasi_group_code_for_dept($deptCode);
$supportsProg = operasi_supports_program_budget($groupCode);

// Ringkasan Program & Bajet dikira di bawah (mengikut status & transaksi).

// Program & Bajet (PERB/KEJ) – dashboard utama untuk jabatan ini
$progCounts = ['total'=>0,'draf'=>0,'semak'=>0,'lulus'=>0,'dilulus'=>0,'pos'=>0,'tolak'=>0];
$progSum = [
  'bajet_belanja' => 0.0,
  'bajet_hasil' => 0.0,
  'belanja_sebenar' => 0.0,
  'hasil_sebenar' => 0.0,
  'baki_aktif' => 0.0,
];
$progsRecent = [];
if ($supportsProg) {
  $progs = [];
  foreach (($t['operasi_programs'] ?? []) as $p) {
    if (strtoupper((string)($p['dept'] ?? '')) !== $deptCode) continue;
    $progs[] = $p;
    $progCounts['total']++;
    $st = (string)($p['status'] ?? 'Draf');
    if ($st === 'Draf') $progCounts['draf']++;
    if ($st === 'Untuk Semakan') $progCounts['semak']++;
    if ($st === 'Untuk Kelulusan') $progCounts['lulus']++;
    if ($st === 'Diluluskan') $progCounts['dilulus']++;
    if ($st === 'Dipost') $progCounts['pos']++;
    if ($st === 'Ditolak') $progCounts['tolak']++;
    $tot2 = operasi_program_totals($p);

    $progSum['bajet_belanja'] += (float)($tot2['bajet'] ?? 0);
    $progSum['belanja_sebenar'] += (float)($tot2['belanja'] ?? 0);
    $progSum['hasil_sebenar'] += (float)($tot2['terima'] ?? 0);

    $hasilLines = operasi_program_hasil_total($p);
    $jangka = (float)($p['jangkaan_hasil'] ?? 0);
    $progSum['bajet_hasil'] += max($hasilLines, $jangka);

    if ($st === 'Dipost') {
      $progSum['baki_aktif'] += (float)($tot2['baki'] ?? 0);
    }
  }
  $progsRecent = array_slice(array_reverse($progs), 0, 10);
}
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/utama')) ?>">← Organisasi</a>
  <a class="tab is-active" href="<?= h(url('operasi/dept', ['dept' => $deptCode])) ?>">Dashboard Jabatan</a>
  <?php if (!$supportsProg): ?>
    <a class="tab" href="<?= h(url('operasi/dept_docs', ['dept' => $deptCode])) ?>">Dokumen</a>
  <?php endif; ?>
  <?php if ($supportsProg): ?>
    <a class="tab" href="<?= h(url('operasi/programs', ['dept' => $deptCode])) ?>">Program & Bajet</a>
    <a class="tab" href="<?= h(url('operasi/perb_budget', ['group' => $groupCode])) ?>">Ringkasan Bajet</a>
    <a class="tab" href="<?= h(url('operasi/kebenaran_belanja', ['dept' => $deptCode])) ?>">Kebenaran Belanja</a>
  <a class="tab" href="<?= h(url('operasi/dept_perolehan', ['dept'=>$deptCode])) ?>">Perolehan</a>
  <a class="tab" href="<?= h(url('operasi/dept_transaksi', ['dept'=>$deptCode])) ?>">Transaksi</a>
  <a class="tab" href="<?= h(url('operasi/dept_laporan', ['dept'=>$deptCode])) ?>">Laporan</a>
  <?php endif; ?>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($dept['group'] ?? '') ?></span>
</div>

<?php if ($supportsProg): ?>

  <!-- KPI Dashboard Jabatan (Program & Bajet) -->
  <div class="grid cols-3">
    <div class="kpi-card card-pad">
      <div class="kpi-title">Info Bahagian</div>
      <div class="kpi-value" style="font-size:18px; font-weight:900; margin-top:8px;">
        <?= h($dept['name'] ?? $deptCode) ?>
      </div>
      <div class="kpi-sub">Kod: <strong><?= h($deptCode) ?></strong> • Kumpulan: <strong><?= h($dept['group'] ?? $groupCode) ?></strong></div>
      <div class="kpi-sub">Penyedia/Penyemak dalam jabatan • Pelulus/Pos majlis-wide</div>
    </div>

    <div class="kpi-card card-pad">
      <div class="kpi-title">Ringkasan Tindakan</div>
      <div style="display:flex; gap:6px; flex-wrap:wrap; margin-top:10px;">
        <span class="badge"><?= h((string)$progCounts['draf']) ?> draf</span>
        <span class="badge info"><?= h((string)$progCounts['semak']) ?> semak</span>
        <span class="badge warn"><?= h((string)$progCounts['lulus']) ?> kelulusan</span>
        <span class="badge ok"><?= h((string)$progCounts['pos']) ?> pos</span>
      </div>
      <div class="kpi-sub" style="margin-top:10px;">Berdasarkan status workflow program.</div>
    </div>

    <div class="kpi-card card-pad">
      <div style="display:flex; justify-content:space-between; gap:10px; align-items:flex-start;">
        <div>
          <div class="kpi-title">Jumlah Program</div>
          <div class="kpi-value"><?= h((string)$progCounts['total']) ?></div>
          <div class="kpi-sub">Baki bajet (aktif/pos): <strong><?= h(money((float)$progSum['baki_aktif'])) ?></strong></div>
        </div>
        <div>
          <?php if (can_do('create') && user_can_access_dept($deptCode)): ?>
            <a class="btn btn-primary btn-sm" href="<?= h(url('operasi/programs', ['dept' => $deptCode, 'new' => '1'])) ?>#form-program">+ Program Baharu</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div style="height:12px"></div>

  <div class="grid cols-4">
    <div class="kpi-card card-pad">
      <div class="kpi-title">Bajet (Belanja)</div>
      <div class="kpi-value"><?= h(money((float)$progSum['bajet_belanja'])) ?></div>
      <div class="kpi-sub">Jumlah bajet dipohon (semua program).</div>
    </div>
    <div class="kpi-card card-pad">
      <div class="kpi-title">Bajet (Hasil)</div>
      <div class="kpi-value"><?= h(money((float)$progSum['bajet_hasil'])) ?></div>
      <div class="kpi-sub">Jangkaan hasil / item hasil (jika ada).</div>
    </div>
    <div class="kpi-card card-pad">
      <div class="kpi-title">Belanja Sebenar</div>
      <div class="kpi-value"><?= h(money((float)$progSum['belanja_sebenar'])) ?></div>
      <div class="kpi-sub">Berdasarkan transaksi dipos (Buku Tunai).</div>
    </div>
    <div class="kpi-card card-pad">
      <div class="kpi-title">Hasil Sebenar</div>
      <div class="kpi-value"><?= h(money((float)$progSum['hasil_sebenar'])) ?></div>
      <div class="kpi-sub">Berdasarkan resit dipos (Buku Tunai).</div>
    </div>
  </div>

<?php else: ?>

  <div class="card card-pad">
    <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start;">
      <div>
        <div class="h2"><?= h($dept['name'] ?? $deptCode) ?></div>
        <div class="muted">Kod: <strong><?= h($deptCode) ?></strong> • Penyedia/Penyemak dalam jabatan • Pelulus/Pos majlis-wide</div>
      </div>
      <?php if (can_do('create') && user_can_access_dept($deptCode)): ?>
          <a class="btn btn-primary btn-sm" href="<?= h(url('operasi/dept_docs', ['dept' => $deptCode, 'new' => '1'])) ?>">+ Dokumen Baharu</a>
      <?php endif; ?>
    </div>
  </div>

  <div style="height:12px"></div>

  <div class="grid cols-4">
      <div class="card card-pad">
        <div class="muted">Jumlah dokumen</div>
        <div class="kpi"><strong><?= h((string)$counts['total']) ?></strong><br/>rekod</div>
      </div>
      <div class="card card-pad">
        <div class="muted">Menunggu tindakan</div>
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
          <span class="badge"><?= h((string)$counts['draf']) ?> draf</span>
          <span class="badge info"><?= h((string)$counts['semak']) ?> semak</span>
          <span class="badge warn"><?= h((string)$counts['lulus']) ?> kelulusan</span>
          <span class="badge ok"><?= h((string)$counts['dilulus']) ?> pos</span>
        </div>
      </div>
      <div class="card card-pad">
        <div class="muted">Hasil (mock)</div>
        <div class="kpi"><strong><?= h(money((float)$sum['hasil'])) ?></strong><br/>potensi</div>
      </div>
      <div class="card card-pad">
        <div class="muted">Belanja (mock)</div>
        <div class="kpi"><strong><?= h(money((float)$sum['belanja'])) ?></strong><br/>potensi</div>
      </div>
  </div>

<?php endif; ?>

<div style="height:12px"></div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Quick Actions</div>
    <div class="muted">Fungsi jabatan diterjemah sebagai aksi sistem (mock).</div>
    <div class="hr"></div>

    <?php if ($supportsProg): ?>
      <div class="alert info" style="margin-bottom:10px;">
        Modul <strong>Program & Bajet</strong> digunakan sebagai aliran utama untuk <strong><?= h($groupCode) ?></strong>. Program wajib ada <strong>jangka masa</strong>.
      </div>
      <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
        <a class="btn btn-primary btn-sm" href="<?= h(url('operasi/programs', ['dept' => $deptCode])) ?>">Program & Bajet</a>
        <a class="btn btn-sm" href="<?= h(url('operasi/perb_budget', ['group' => $groupCode])) ?>">Ringkasan Bajet Jabatan</a>
        <a class="btn btn-sm" href="<?= h(url('operasi/kebenaran_belanja', ['dept' => $deptCode])) ?>">Kebenaran Belanja</a>
        <a class="btn btn-sm" href="<?= h(url('procurement/worklist')) ?>">Perolehan (PR)</a>
      </div>
      <div class="hr"></div>
    <?php endif; ?>

    <div class="muted">Fungsi jabatan kini berada di submenu sidebar (lebih kemas).</div>
  </div>

  <div class="card">
    <div class="card-pad">
      <?php if ($supportsProg): ?>
        <div class="h2">Program terkini</div>
        <div class="muted">Senarai 10 program terakhir untuk bahagian ini.</div>
      <?php else: ?>
        <div class="h2">Dokumen terkini</div>
        <div class="muted">Senarai 10 rekod terakhir untuk jabatan ini.</div>
      <?php endif; ?>
    </div>
    <div class="card-pad" style="padding-top:0;">
      <?php if ($supportsProg): ?>
        <?php
          table_toolbar([
            'table_id' => 'tbl-dept-prog',
            'filters' => [
	              ['label' => 'Status', 'column' => 5, 'options' => ['Semua|', 'Draf|Draf', 'Untuk Semakan|Untuk Semakan', 'Untuk Kelulusan|Untuk Kelulusan', 'Diluluskan|Diluluskan', 'Dipost|Dipost', 'Ditolak|Ditolak']],
            ],
          ]);
        ?>
        <div class="table-wrap">
          <table id="tbl-dept-prog" class="table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Tajuk</th>
                <th>Jangka Masa</th>
                <th style="text-align:right;">Bajet Mohon</th>
                <th style="text-align:right;">Baki</th>
                <th>Status</th>
                <th style="width:180px">Tindakan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($progsRecent as $p): ?>
                <?php $st = (string)($p['status'] ?? ''); $tot3 = operasi_program_totals($p); ?>
                <tr>
                  <td><strong><?= h((string)($p['id'] ?? '')) ?></strong></td>
                  <td><?= h((string)($p['tajuk'] ?? '')) ?></td>
                  <td><?= h((string)($p['mula'] ?? '')) ?> → <?= h((string)($p['tamat'] ?? '')) ?></td>
                  <td style="text-align:right;"><?= h(money((float)($tot3['bajet'] ?? 0))) ?></td>
                  <td style="text-align:right;"><span class="badge <?= ((float)($tot3['baki'] ?? 0) < 0) ? 'danger' : 'ok' ?>"><?= h(money((float)($tot3['baki'] ?? 0))) ?></span></td>
                  <td><?= workflow_badge($st) ?></td>
                  <td>
                    <a class="btn btn-sm" href="<?= h(url('operasi/program_view', ['id'=>(string)($p['id'] ?? '')])) ?>">Lihat</a>
                    <a class="btn btn-outline-primary btn-sm" target="_blank" href="<?= h(url('operasi/program_report', ['id'=>(string)($p['id'] ?? '')])) ?>">PDF</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <?php
          table_toolbar([
            'table_id' => 'tbl-dept-recent',
            'filters' => [
              ['label' => 'Status', 'column' => 6, 'options' => ['Semua|', 'Draf|Draf', 'Untuk Semakan|Untuk Semakan', 'Untuk Kelulusan|Untuk Kelulusan', 'Diluluskan|Diluluskan', 'Dipost|Dipost', 'Ditolak|Ditolak']],
              ['label' => 'Impak', 'column' => 4, 'options' => ['Semua|', 'Tiada|Tiada', 'Hasil|Hasil', 'Belanja|Belanja']],
            ],
          ]);
        ?>
        <div class="table-wrap">
          <table id="tbl-dept-recent" class="table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Tarikh</th>
                <th>Fungsi</th>
                <th>Pihak</th>
                <th>Impak</th>
                <th>Jumlah</th>
                <th>Status</th>
                <th style="width:120px">Tindakan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($docsRecent as $r): ?>
                <?php
                  $id = (string)($r['id'] ?? '');
                  $st = (string)($r['status'] ?? '');
                ?>
                <tr>
                  <td><strong><?= h($id) ?></strong></td>
                  <td><?= h((string)($r['tarikh'] ?? '-')) ?></td>
                  <td><?= h((string)($r['fungsi'] ?? '-')) ?></td>
                  <td><?= h((string)($r['pihak'] ?? '-')) ?></td>
                  <td><span class="badge info"><?= h((string)($r['impak'] ?? 'Tiada')) ?></span></td>
                  <td><?= h(money((float)($r['jumlah'] ?? 0))) ?></td>
                  <td><?= workflow_badge($st) ?></td>
                  <td>
                    <a class="btn btn-sm" href="<?= h(url('operasi/dept_view', ['dept' => $deptCode, 'id' => $id])) ?>">Lihat</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>