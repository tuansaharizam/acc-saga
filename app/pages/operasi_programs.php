<?php
$_SESSION['active_module'] = 'Operasi PBT';

$t = current_tenant();
$role = current_user_role();

$dept = strtoupper(trim((string)($_GET['dept'] ?? '')));
if ($dept === '') $dept = strtoupper(current_user_dept());

if ($dept === '' || !operasi_dept($dept)) {
  flash('danger', 'Bahagian tidak sah.');
  redirect(url('operasi/utama'));
}

if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
  flash('danger', 'Akses ditolak.');
  redirect(url('operasi/utama'));
}

$groupCode = operasi_group_code_for_dept($dept);
$groupName = operasi_group_name_for_dept($dept);
$deptLabel = operasi_dept_label($dept);

$deptObj = operasi_dept($dept);

// Fungsi bahagian (boleh diubah per PBT)
// Nota: item legacy tidak perlu masuk dalam dropdown "cipta program".
$fxGrouped = operasi_dept_functions_grouped($dept, true);
foreach ($fxGrouped as $kat => &$bySek) {
  foreach ($bySek as $sek => &$items) {
    $items = array_values(array_filter($items, function($r){
      return empty($r['legacy_page']);
    }));
    if (empty($items)) unset($bySek[$sek]);
  }
  if (empty($bySek)) unset($fxGrouped[$kat]);
}
unset($bySek, $items);

$fxActive = array_values(array_filter(operasi_dept_functions_active($dept), function($r){
  return empty($r['legacy_page']);
}));

$preFxId = trim((string)($_GET['fxid'] ?? ''));
$preFungsi = '';
if ($preFxId !== '') {
  $r = operasi_dept_function_find($dept, $preFxId);
  if ($r) {
    $preFxId = (string)($r['id'] ?? '');
    $preFungsi = operasi_dept_function_label($r);
  } else {
    $preFxId = '';
  }
}

// Backward compatible: fx=index
if ($preFxId === '' && isset($_GET['fx'])) {
  $fxIdx = (int)($_GET['fx'] ?? -1);
  $old = is_array($deptObj) ? ($deptObj['functions'] ?? []) : [];
  if ($fxIdx >= 0 && isset($old[$fxIdx])) {
    $preFungsi = (string)$old[$fxIdx];
    foreach ($fxActive as $rr) {
      if (operasi_dept_function_label($rr) === $preFungsi) { $preFxId = (string)($rr['id'] ?? ''); break; }
    }
  }
}

if (!operasi_supports_program_budget($groupCode)) {
  flash('warning', 'Modul Program & Bajet (mock) belum diaktifkan untuk jabatan ini.');
  redirect(url('operasi/dept', ['dept' => $dept]));
}

$kwList = dimensi_list('kw');
$prjList = dimensi_list('projek');
$lokList = dimensi_list('lokasi');

$programs = array_values(array_filter(($t['operasi_programs'] ?? []), function($p) use ($dept){
  return strtoupper((string)($p['dept'] ?? '')) === $dept;
}));

// KPI ringkas untuk bahagian
$kpi = ['bil'=>0,'bajet'=>0.0,'komit'=>0.0,'belanja'=>0.0,'baki'=>0.0];
foreach ($programs as $p) {
  $kpi['bil']++;
  $tot = operasi_program_totals($p);
  $kpi['bajet'] += (float)($tot['bajet'] ?? 0);
  $kpi['komit'] += (float)($tot['komitmen'] ?? 0);
  $kpi['belanja'] += (float)($tot['belanja'] ?? 0);
  $kpi['baki'] += (float)($tot['baki'] ?? 0);
}


$showNew = ((string)($_GET['new'] ?? '')) === '1';

?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/utama')) ?>">← Organisasi</a>
  <a class="tab" href="<?= h(url('operasi/dept', ['dept'=>$dept])) ?>">Dashboard Jabatan</a>
  <a class="tab is-active" href="<?= h(url('operasi/programs', ['dept'=>$dept])) ?>">Program &amp; Bajet</a>
  <a class="tab" href="<?= h(url('operasi/perb_budget', ['group'=>$groupCode])) ?>">Ringkasan Bajet</a>
  <a class="tab" href="<?= h(url('operasi/kebenaran_belanja', ['dept'=>$dept])) ?>">Kebenaran Belanja</a>
  <a class="tab" href="<?= h(url('operasi/dept_perolehan', ['dept'=>$dept])) ?>">Perolehan</a>
  <a class="tab" href="<?= h(url('operasi/dept_transaksi', ['dept'=>$dept])) ?>">Transaksi</a>
  <a class="tab" href="<?= h(url('operasi/dept_laporan', ['dept'=>$dept])) ?>">Laporan</a>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($groupName) ?></span>
</div>

<div class="card card-pad">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <div class="h2">Program &amp; Bajet</div>
      <div class="muted"><?= h($groupName) ?> • <?= h($deptLabel) ?> • Workflow: Draf → Semak → Lulus → Pos</div>
    </div>
    <div>
      <?php if (can_do('create') && user_can_access_dept($dept)): ?>
        <a class="btn btn-primary btn-sm" href="<?= h(url('operasi/programs', ['dept'=>$dept, 'new'=>'1'])) ?>#form-program">Tambah Program</a>
      <?php else: ?>
        <span class="badge">Tambah Program</span>
      <?php endif; ?>
    </div>
  </div>
</div>
<div class="grid cols-4" style="margin-top:12px;">
  <div class="kpi-card card-pad">
    <div class="kpi-title">Bil. Program</div>
    <div class="kpi-value"><?= (int)$kpi['bil'] ?></div>
  </div>
  <div class="kpi-card card-pad">
    <div class="kpi-title">Bajet Mohon</div>
    <div class="kpi-value"><?= h(money($kpi['bajet'])) ?></div>
    <div class="kpi-sub">(RM)</div>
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

<?php if ($showNew): ?>
<div class="grid cols-2" style="margin-top:14px;">
  <div class="card" id="form-program">
    <div class="card-header">
      <div><strong>Cipta Program Baharu</strong></div>
      <div class="muted">(<?= h($groupCode) ?> • <?= h($deptLabel) ?>)</div>
    </div>
    <div class="card-body">
      <?php if (!can_do('create')): ?>
        <div class="alert warning">Peranan semasa <strong><?= h($role) ?></strong> tidak boleh cipta program. Tukar ke <strong>Penyedia</strong> atau <strong>Admin Sistem</strong>.</div>
      <?php endif; ?>

      <form method="post" action="<?= h(url('operasi/programs', ['dept'=>$dept])) ?>" class="stack" style="max-width:720px;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="operasi_program_create">
        <input type="hidden" name="dept" value="<?= h($dept) ?>">

        <div class="grid cols-2">
          <div>
            <label>Jenis</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="jenis">
              <option value="Program">Program</option>
              <option value="Projek">Projek</option>
              <option value="Event">Event</option>
            </select>
          </div>
          <div>
            <label>Kumpulan Wang (KW)</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="kw">
              <option value="">— Pilih —</option>
              <?php foreach ($kwList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="hidden" name="jabatan" value="<?= h($groupCode) ?>">
          </div>
        </div>

        <div>
          <label>Fungsi Bahagian</label>
          <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="fungsi_id" style="width:100%">
            <option value="">— Pilih fungsi —</option>
            <?php foreach ($fxGrouped as $kat => $bySek): ?>
              <?php foreach ($bySek as $sek => $items): ?>
                <?php $og = trim((string)$kat) . (($sek !== '') ? (' — ' . $sek) : ''); ?>
                <optgroup label="<?= h($og) ?>">
                  <?php foreach ($items as $r): ?>
                    <?php
                      $rid = (string)($r['id'] ?? '');
                      $lbl = operasi_dept_function_label($r);
                      $sel = ($preFxId !== '' && $rid === $preFxId) ? 'selected' : '';
                    ?>
                    <option value="<?= h($rid) ?>" <?= $sel ?>><?= h($lbl) ?></option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            <?php endforeach; ?>
            <option value="CUSTOM">Lain-lain (Custom)</option>
          </select>
          <div class="small-note">Jika pilih Custom, isi ruangan di bawah (opsyenal).</div>
          <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="fungsi_custom" placeholder="Fungsi/aksi custom (jika perlu)">
        </div>

        <div>
          <label>Implikasi Kewangan</label>
          <div class="segmented" id="segImplikasi">
            <input id="impTiada" type="radio" name="implikasi" value="Tiada">
            <label for="impTiada">Tiada</label>
            <input id="impAda" type="radio" name="implikasi" value="Ada" checked>
            <label for="impAda">Ada</label>
          </div>
          <div class="small-note">Jika <strong>Ada</strong>, isikan bajet. Jika <strong>Tiada</strong>, boleh terus hantar untuk kelulusan selepas simpan.</div>
        </div>

        <div>
          <label>Tajuk Program</label>
          <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="tajuk" placeholder="Contoh: Program Kebersihan Bandar" value="">
        </div>

        <div class="grid cols-2">
          <div>
            <label>Tarikh Mula</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="date" name="mula" value="<?= h(system_date()) ?>">
          </div>
          <div>
            <label>Tarikh Tamat</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="date" name="tamat" value="<?= h(system_date()) ?>">
          </div>
        </div>

        <div class="grid cols-2">
          <div>
            <label>Projek (Opsyenal)</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="projek">
              <option value="">— (Tiada) —</option>
              <?php foreach ($prjList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Lokasi</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="lokasi">
              <option value="">— Pilih —</option>
              <?php foreach ($lokList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div>
          <label>Catatan</label>
          <textarea <?= can_do('create') ? '' : 'disabled' ?> name="catatan" rows="3" placeholder="Ringkasan permohonan bajet / skop kerja"></textarea>
        </div>

        <div class="card" id="budgetBlock" style="background:#f8fafc; border:1px dashed var(--border); display:none;">
          <div class="card-pad">
            <div class="h2">Bajet Program (Awal)</div>
            <div class="muted">Jika bajet belum lengkap, boleh tambah item bajet selepas simpan draf di halaman “Lihat Program”.</div>
            <div class="hr"></div>

            <div class="grid cols-2">
              <div>
                <label>Jangkaan Hasil (RM) — Opsyenal</label>
                <input <?= can_do('create') ? '' : 'disabled' ?> type="number" step="0.01" min="0" name="jangkaan_hasil" placeholder="0.00">
              </div>
              <div>
                <label>Item Bajet #1 (Jumlah RM)</label>
                <input <?= can_do('create') ? '' : 'disabled' ?> type="number" step="0.01" min="0" name="bajet_jumlah" placeholder="0.00">
              </div>
            </div>

            <div class="grid cols-2">
              <div>
                <label>Kod Belanja</label>
                <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="bajet_kod_belanja" style="width:100%">
                  <option value="">— Pilih —</option>
                  <?php foreach (master_list_ref('kod_belanja') as $r): ?>
                    <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label>Perihal (Opsyenal)</label>
                <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="bajet_perihal" placeholder="Jika kosong, auto dari Kod Belanja">
              </div>
            </div>

            <div class="small-note">Nota: Bajet hanya boleh dihantar untuk semakan jika sekurang-kurangnya 1 item bajet wujud.</div>
          </div>
        </div>

        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <button <?= can_do('create') ? '' : 'disabled' ?> class="btn btn-primary btn-sm" type="submit">Simpan Draf Program</button>
          <a class="btn btn-sm" href="<?= h(url('operasi/programs', ['dept'=>$dept])) ?>">Reset</a>
        </div>

        <div class="small-note">Tip: Pilih “Implikasi: Ada” jika program memerlukan bajet/perolehan/transaksi.</div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><strong>Nota Pantas</strong></div>
    <div class="card-body">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">Bahagian</div><div class="kv-v"><?= h($deptLabel) ?></div></div>
        <div class="kv-row"><div class="kv-k">Kawalan Bajet</div><div class="kv-v">PR yang dipautkan ke program akan disemak baki bajet (mock).</div></div>
        <div class="kv-row"><div class="kv-k">Jangka Masa</div><div class="kv-v">Program wajib ada Tarikh Mula & Tamat.</div></div>
      </div>
      <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
        <a class="btn btn-sm" href="<?= h(url('procurement/worklist')) ?>">Perolehan (PR)</a>
        <a class="btn btn-sm" href="<?= h(url('cash/worklist')) ?>">Buku Tunai</a>
        <a class="btn btn-sm" href="<?= h(url('admin/audit')) ?>">Audit Log</a>
      </div>
    </div>
  </div>
</div>
<?php else: ?>
<div class="card" style="margin-top:14px;">
  <div class="card-header"><strong>Nota Pantas</strong></div>
  <div class="card-body">
    <div class="kv">
      <div class="kv-row"><div class="kv-k">Bahagian</div><div class="kv-v"><?= h($deptLabel) ?></div></div>
      <div class="kv-row"><div class="kv-k">Kawalan Bajet</div><div class="kv-v">PR yang dipautkan ke program akan disemak baki bajet (mock).</div></div>
      <div class="kv-row"><div class="kv-k">Jangka Masa</div><div class="kv-v">Program wajib ada Tarikh Mula & Tamat.</div></div>
    </div>
    <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-sm" href="<?= h(url('procurement/worklist')) ?>">Perolehan (PR)</a>
      <a class="btn btn-sm" href="<?= h(url('cash/worklist')) ?>">Buku Tunai</a>
      <a class="btn btn-sm" href="<?= h(url('admin/audit')) ?>">Audit Log</a>
    </div>
    <div class="small-note" style="margin-top:10px;">Gunakan butang <strong>Tambah Program</strong> untuk mula cipta program baharu.</div>
  </div>
</div>
<?php endif; ?>

<div class="card" style="margin-top:14px;">
  <div class="card-header">
    <div><strong>Senarai Program</strong></div>
    <div class="muted">Klik “Lihat” untuk bajet, PR, transaksi & workflow.</div>
  </div>
  <div class="card-body">
    <?php
      table_toolbar([
        'filters' => [
          ['label' => 'Status', 'name' => 'status', 'type' => 'select', 'options' => ['', 'Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
          ['label' => 'KW', 'name' => 'kw', 'type' => 'select', 'options' => array_merge([''], array_map(fn($x) => $x['kod'], $kwList))],
        ],
        'quick' => [
          ['text' => 'Tambah Program', 'href' => url('operasi/programs', ['dept'=>$dept, 'new'=>'1']) . '#form-program', 'class' => 'primary'],
        ],
      ]);
    ?>

    <table class="table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Tajuk</th>
          <th>Jangka Masa</th>
          <th>KW</th>
          <th style="text-align:right;">Bajet Mohon (RM)</th>
          <th style="text-align:right;">Komitmen PR (RM)</th>
          <th style="text-align:right;">Baki (RM)</th>
          <th>Status</th>
          <th style="width:180px;">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($programs as $p): ?>
          <?php
            $tot = operasi_program_totals($p);
            $st = (string)($p['status'] ?? 'Draf');
            $dim = $p['dimensi'] ?? ['kw'=>''];
            $jangka = (string)($p['mula'] ?? '') . ' → ' . (string)($p['tamat'] ?? '');
          ?>
          <tr>
            <td><strong><?= h($p['id'] ?? '-') ?></strong></td>
            <td>
              <?= h($p['tajuk'] ?? '-') ?>
              <div class="muted" style="margin-top:2px;"><?= h($p['jenis'] ?? '') ?></div>
            </td>
            <td><?= h($jangka) ?></td>
            <td><?= h((string)($dim['kw'] ?? '')) ?></td>
            <td style="text-align:right;"><?= h(money((float)($tot['bajet'] ?? 0))) ?></td>
            <td style="text-align:right;"><?= h(money((float)($tot['komitmen'] ?? 0))) ?></td>
            <td style="text-align:right;"><?= h(money((float)($tot['baki'] ?? 0))) ?></td>
            <td><span class="badge <?= h(workflow_badge_class($st)) ?>"><?= h(workflow_label($st)) ?></span></td>
            <td>
              <a class="btn btn-sm" href="<?= h(url('operasi/program_view', ['id'=>(string)($p['id'] ?? '')])) ?>">Lihat</a>
              <a class="btn btn-outline-primary btn-sm" target="_blank" href="<?= h(url('operasi/program_report', ['id'=>(string)($p['id'] ?? '')])) ?>">PDF</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>