<?php
$_SESSION['active_module'] = 'Operasi PBT';

$t = current_tenant();
$group = strtoupper(trim((string)($_GET['group'] ?? 'PERB')));
if ($group === '') $group = 'PERB';

// Akses: hanya staf dalam kumpulan tersebut (atau majlis-wide)
$allowedDepts = operasi_dept_codes_in_group($group);
if (!is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
  $my = strtoupper(current_user_dept());
  if ($my === '' || !in_array($my, $allowedDepts, true)) {
    flash('danger', 'Akses ditolak.');
    redirect(url('operasi/utama'));
  }
}

$groupName = '';
foreach (operasi_catalog() as $g) {
  if (strtoupper((string)($g['code'] ?? '')) === $group) { $groupName = (string)($g['group'] ?? ''); break; }
}
if ($groupName === '') $groupName = 'Jabatan';

$programs = operasi_programs_for_group($group);

// build summary by bahagian + KW + status
$summary = [];
$kpi = ['bil'=>0,'mohon'=>0.0,'aktif'=>0.0,'komit'=>0.0,'belanja'=>0.0,'baki'=>0.0];
foreach ($programs as $p) {
  $dept = strtoupper((string)($p['dept'] ?? ''));
  $dim = $p['dimensi'] ?? ['kw'=>''];
  $kw = (string)($dim['kw'] ?? '');
  $st = (string)($p['status'] ?? '');
  $key = $dept . '|' . $kw . '|' . $st;
  if (!isset($summary[$key])) {
    $summary[$key] = [
      'dept' => $dept,
      'kw' => $kw,
      'status' => $st,
      'bil' => 0,
      'mohon' => 0.0,
      'aktif' => 0.0,
      'komit' => 0.0,
      'belanja' => 0.0,
      'baki' => 0.0,
    ];
  }
  $tot = operasi_program_totals($p);
  $summary[$key]['bil'] += 1;
  $summary[$key]['mohon'] += (float)($tot['bajet'] ?? 0);
  $summary[$key]['aktif'] += (float)($tot['available'] ?? 0);
  $summary[$key]['komit'] += (float)($tot['komitmen'] ?? 0);
  $summary[$key]['belanja'] += (float)($tot['belanja'] ?? 0);
  $summary[$key]['baki'] += (float)($tot['baki'] ?? 0);

  $kpi['bil']++;
  $kpi['mohon'] += (float)($tot['bajet'] ?? 0);
  $kpi['aktif'] += (float)($tot['available'] ?? 0);
  $kpi['komit'] += (float)($tot['komitmen'] ?? 0);
  $kpi['belanja'] += (float)($tot['belanja'] ?? 0);
  $kpi['baki'] += (float)($tot['baki'] ?? 0);
}

$rows = array_values($summary);
usort($rows, function($a,$b){
  return strcmp($a['dept'].'|'.$a['kw'].'|'.$a['status'], $b['dept'].'|'.$b['kw'].'|'.$b['status']);
});

$kwList = dimensi_list('kw');
$kwCodes = array_map(fn($x) => (string)$x['kod'], $kwList);

// Untuk breadcrumb/tab: pilih bahagian dalam kumpulan ini.
$navDept = strtoupper(current_user_dept());
if ($navDept === '' || !in_array($navDept, $allowedDepts, true)) {
  $navDept = strtoupper((string)($allowedDepts[0] ?? ''));
}

?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/utama')) ?>">← Organisasi</a>
  <a class="tab" href="<?= h(url('operasi/dept', ['dept'=>$navDept])) ?>">Dashboard Jabatan</a>
  <a class="tab" href="<?= h(url('operasi/programs', ['dept'=>$navDept])) ?>">Program &amp; Bajet</a>
  <a class="tab is-active" href="<?= h(url('operasi/perb_budget', ['group'=>$group])) ?>">Ringkasan Bajet</a>
  <a class="tab" href="<?= h(url('operasi/kebenaran_belanja', ['dept'=>$navDept])) ?>">Kebenaran Belanja</a>
  <a class="tab" href="<?= h(url('operasi/dept_perolehan', ['dept'=>$navDept])) ?>">Perolehan</a>
  <a class="tab" href="<?= h(url('operasi/dept_transaksi', ['dept'=>$navDept])) ?>">Transaksi</a>
  <a class="tab" href="<?= h(url('operasi/dept_laporan', ['dept'=>$navDept])) ?>">Laporan</a>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($groupName) ?></span>
</div>

<div class="card card-pad">
  <div class="h2">Ringkasan Bajet Jabatan</div>
  <div class="muted">Ringkasan mengikut bahagian • KW • status program/bajet.</div>
</div>
<div class="grid cols-5" style="margin-top:12px;">
  <div class="kpi-card card-pad">
    <div class="kpi-title">Bil. Program</div>
    <div class="kpi-value"><?= (int)$kpi['bil'] ?></div>
  </div>
  <div class="kpi-card card-pad">
    <div class="kpi-title">Bajet Mohon</div>
    <div class="kpi-value"><?= h(money($kpi['mohon'])) ?></div>
    <div class="kpi-sub">(RM)</div>
  </div>
  <div class="kpi-card card-pad">
    <div class="kpi-title">Bajet Aktif</div>
    <div class="kpi-value"><?= h(money($kpi['aktif'])) ?></div>
    <div class="kpi-sub">(RM) • selepas Dipost</div>
  </div>
  <div class="kpi-card card-pad">
    <div class="kpi-title">Komitmen PR</div>
    <div class="kpi-value"><?= h(money($kpi['komit'])) ?></div>
    <div class="kpi-sub">(RM)</div>
  </div>
  <div class="kpi-card card-pad">
    <div class="kpi-title">Baki</div>
    <div class="kpi-value"><?= h(money($kpi['baki'])) ?></div>
    <div class="kpi-sub">(RM)</div>
  </div>
</div>

<div class="card" style="margin-top:14px;">
  <div class="card-header">
    <div><strong>Ringkasan Bajet (<?= h($group) ?>)</strong></div>
    <div class="muted">*Bajet Aktif hanya selepas <strong>Dipost</strong> (mock).</div>
  </div>
  <div class="card-body">
    <?php
      table_toolbar([
        'table_id' => 'tbl-sum',
        'filters' => [
          ['label' => 'Bahagian', 'column' => 0, 'type' => 'select', 'options' => array_merge([''], $allowedDepts)],
          ['label' => 'KW', 'column' => 1, 'type' => 'select', 'options' => array_merge([''], $kwCodes)],
          ['label' => 'Status', 'column' => 2, 'type' => 'select', 'options' => ['', 'Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
        ],
      ]);
    ?>

    <div class="table-wrap">
      <table id="tbl-sum" class="table">
        <thead>
          <tr>
            <th>Bahagian</th>
            <th>KW</th>
            <th>Status</th>
            <th style="text-align:right;">Bil</th>
            <th style="text-align:right;">Bajet Mohon (RM)</th>
            <th style="text-align:right;">Bajet Aktif (RM)</th>
            <th style="text-align:right;">Komitmen PR (RM)</th>
            <th style="text-align:right;">Belanja (RM)</th>
            <th style="text-align:right;">Baki (RM)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <?php
              $baki = (float)($r['baki'] ?? 0);
              $bCls = $baki < 0 ? 'danger' : 'ok';
            ?>
            <tr>
              <td><?= h($r['dept']) ?> <span class="muted">— <?= h(operasi_dept_label((string)$r['dept'])) ?></span></td>
              <td><?= h($r['kw']) ?></td>
              <td><span class="badge <?= h(workflow_badge_class((string)$r['status'])) ?>"><?= h(workflow_label((string)$r['status'])) ?></span></td>
              <td style="text-align:right;"><?= (int)$r['bil'] ?></td>
              <td style="text-align:right;"><?= h(money((float)$r['mohon'])) ?></td>
              <td style="text-align:right;"><?= h(money((float)$r['aktif'])) ?></td>
              <td style="text-align:right;"><?= h(money((float)$r['komit'])) ?></td>
              <td style="text-align:right;"><?= h(money((float)$r['belanja'])) ?></td>
              <td style="text-align:right;"><span class="badge <?= $bCls ?>"><?= h(money($baki)) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card" style="margin-top:14px;">
  <div class="card-header">
    <div><strong>Senarai Program (<?= h($group) ?>)</strong></div>
    <div class="muted">Rujukan pantas — klik ID untuk lihat.</div>
  </div>
  <div class="card-body">
    <?php
      table_toolbar([
        'table_id' => 'tbl-list',
        'filters' => [
          ['label' => 'Bahagian', 'column' => 1, 'type' => 'select', 'options' => array_merge([''], $allowedDepts)],
          ['label' => 'Status', 'column' => 6, 'type' => 'select', 'options' => ['', 'Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
        ],
      ]);
    ?>

    <div class="table-wrap">
      <table id="tbl-list" class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Bahagian</th>
            <th>Tajuk</th>
            <th>Jangka Masa</th>
            <th>KW</th>
            <th style="text-align:right;">Bajet Mohon (RM)</th>
            <th>Status</th>
            <th style="width:110px;">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($programs as $p): ?>
            <?php
              $dept = strtoupper((string)($p['dept'] ?? ''));
              $dim = $p['dimensi'] ?? ['kw'=>''];
              $st = (string)($p['status'] ?? '');
              $tot = operasi_program_totals($p);
            ?>
            <tr>
              <td><a href="<?= h(url('operasi/program_view', ['id'=>(string)($p['id'] ?? '')])) ?>"><strong><?= h((string)($p['id'] ?? '')) ?></strong></a></td>
              <td><?= h($dept) ?></td>
              <td><?= h((string)($p['tajuk'] ?? '')) ?></td>
              <td><?= h((string)($p['mula'] ?? '')) ?> → <?= h((string)($p['tamat'] ?? '')) ?></td>
              <td><?= h((string)($dim['kw'] ?? '')) ?></td>
              <td style="text-align:right;"><?= h(money((float)($tot['bajet'] ?? 0))) ?></td>
              <td><span class="badge <?= h(workflow_badge_class($st)) ?>"><?= h(workflow_label($st)) ?></span></td>
              <td><a class="btn btn-sm" href="<?= h(url('operasi/program_view', ['id'=>(string)($p['id'] ?? ''), 'tab'=>'bajet'])) ?>">Lihat</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>