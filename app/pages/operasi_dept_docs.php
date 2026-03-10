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

$groupCode = operasi_group_code_for_dept($deptCode);
$supportsProg = operasi_supports_program_budget($groupCode);

// Untuk PERB/KEJ, aliran utama adalah Program & Bajet.
// Dokumen dianggap LEGACY (akses sementara melalui URL sahaja).
$isLegacy = $supportsProg;

$showNew = isset($_GET['new']);

// Fungsi bahagian (boleh ubah per PBT)
// Nota: item legacy yang merupakan pautan modul tidak perlu masuk dalam dropdown dokumen.
$fxGrouped = operasi_dept_functions_grouped($deptCode, true);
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

$fxActive = array_values(array_filter(operasi_dept_functions_active($deptCode), function($r){
  return empty($r['legacy_page']);
}));

$preFxId = trim((string)($_GET['fxid'] ?? ''));
$preFungsi = '';
if ($preFxId !== '') {
  $r = operasi_dept_function_find($deptCode, $preFxId);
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
  $old = $dept['functions'] ?? [];
  if ($fxIdx >= 0 && isset($old[$fxIdx])) {
    $preFungsi = (string)$old[$fxIdx];
    foreach ($fxActive as $rr) {
      if (operasi_dept_function_label($rr) === $preFungsi) { $preFxId = (string)($rr['id'] ?? ''); break; }
    }
  }
}
$preImpak = $preFungsi !== '' ? operasi_infer_impact($preFungsi) : 'Tiada';

$docs = array_values(array_filter(($t['operasi_docs'] ?? []), function($d) use ($deptCode){
  return strtoupper((string)($d['dept'] ?? '')) === $deptCode;
}));
$docs = array_reverse($docs);

$masters = $t['masters'] ?? [];
$revCodes = $masters['rev_codes'] ?? [];
$expCodes = $masters['exp_codes'] ?? [];
$funds = $masters['funds'] ?? [];
$depts = $masters['departments'] ?? [];
$projects = $masters['projects'] ?? [];
$locations = $masters['locations'] ?? [];
$customers = $masters['customers'] ?? [];
$suppliers = $masters['suppliers'] ?? [];

?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/utama')) ?>">← Organisasi</a>
  <a class="tab" href="<?= h(url('operasi/dept', ['dept' => $deptCode])) ?>">Dashboard</a>
  <a class="tab is-active" href="<?= h(url('operasi/dept_docs', ['dept' => $deptCode])) ?>">Dokumen<?= !empty($isLegacy) ? ' (Legacy)' : '' ?></a>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($dept['group'] ?? '') ?></span>
</div>

<div class="card card-pad">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start;">
    <div>
      <div class="h2"><?= h($dept['name'] ?? $deptCode) ?> — Dokumen<?= !empty($isLegacy) ? ' (Legacy)' : '' ?></div>
      <div class="muted">Semua rekod jabatan ini • Workflow: <strong>Draf → Semak → Lulus → Pos</strong></div>
    </div>
    <?php if (can_do('create') && user_can_access_dept($deptCode)): ?>
      <a class="btn btn-primary btn-sm" href="<?= h(url('operasi/dept_docs', ['dept' => $deptCode, 'new' => '1'])) ?>">+ Tambah</a>
    <?php endif; ?>
  </div>
</div>

<div style="height:12px"></div>

<?php if (!empty($isLegacy)): ?>
  <div class="alert warn">
    <strong>LEGACY sementara.</strong> Untuk bahagian ini, aliran utama adalah <strong>Program & Bajet</strong>.
    Modul Dokumen dikekalkan buat sementara untuk rujukan/pindahan data.
    <a href="<?= h(url('operasi/programs', ['dept'=>$deptCode])) ?>">Buka Program & Bajet</a>
  </div>
  <div style="height:12px"></div>
<?php endif; ?>

<?php if (can_do('create') && user_can_access_dept($deptCode)): ?>
  <details class="card" <?= $showNew ? 'open' : '' ?>>
    <summary class="card-pad" style="cursor:pointer; display:flex; align-items:center; justify-content:space-between; gap:12px;">
      <div>
        <div class="h2" style="margin:0">Tambah Dokumen Baharu</div>
        <div class="muted">Pilih fungsi jabatan & tetapkan impak kewangan (jika ada).</div>
      </div>
      <span class="badge info"><?= h($deptCode) ?></span>
    </summary>
    <div class="card-pad" style="padding-top:0;">
      <form method="post" action="<?= h(url('action')) ?>" class="stack">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="operasi_add_doc">
        <input type="hidden" name="dept" value="<?= h($deptCode) ?>">

        <div class="grid cols-2">
          <div>
            <label>Tarikh</label>
            <input type="date" name="tarikh" value="<?= h(system_date()) ?>">
          </div>
          <div>
            <label>Fungsi Jabatan</label>
            <select class="select" name="fungsi_id">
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
            <div class="small-note">Jika pilih Custom, isi ruangan di bawah.</div>
            <input type="text" name="fungsi_custom" placeholder="Fungsi/aksi custom (jika perlu)">
          </div>
        </div>

        <div class="grid cols-3">
          <div>
            <label>Impak Kewangan</label>
            <select class="select" name="impak">
              <?php
                $opts = ['Tiada','Hasil','Belanja'];
                foreach ($opts as $o) {
                  $sel = ($o === $preImpak) ? 'selected' : '';
                  echo '<option value="' . h($o) . '" ' . $sel . '>' . h($o) . '</option>';
                }
              ?>
            </select>
            <div class="small-note">Default berdasarkan kata kunci (mock).</div>
          </div>
          <div>
            <label>Jumlah (RM)</label>
            <input type="number" step="0.01" name="jumlah" placeholder="0.00">
          </div>
          <div>
            <label>Lokasi Ringkas</label>
            <input type="text" name="lokasi_ringkas" placeholder="Contoh: Z14 / HQ / Pasar...">
          </div>
        </div>

        <div class="grid cols-2">
          <div>
            <label>Pelanggan/Pemohon (jika Hasil)</label>
            <select class="select" name="pelanggan">
              <option value="">— (Opsyen) —</option>
              <?php foreach ($customers as $c): ?>
                <option value="<?= h((string)($c['nama'] ?? '')) ?>"><?= h((string)($c['nama'] ?? '-')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Pembekal (jika Belanja)</label>
            <select class="select" name="pembekal">
              <option value="">— (Opsyen) —</option>
              <?php foreach ($suppliers as $s): ?>
                <option value="<?= h((string)($s['nama'] ?? '')) ?>"><?= h((string)($s['nama'] ?? '-')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div>
          <label>Perihal / Catatan</label>
          <textarea name="catatan" rows="3" placeholder="Ringkasan permohonan/kes/aktiviti"></textarea>
        </div>

        <div class="grid cols-2">
          <div>
            <label>Kod Hasil (jika Hasil)</label>
            <select class="select" name="kod_hasil">
              <option value="">— (Opsyen) —</option>
              <?php foreach ($revCodes as $rc): ?>
                <option value="<?= h((string)($rc['kod'] ?? '')) ?>"><?= h((string)($rc['kod'] ?? '')) ?> — <?= h((string)($rc['nama'] ?? '')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Kod Belanja (jika Belanja)</label>
            <select class="select" name="kod_belanja">
              <option value="">— (Opsyen) —</option>
              <?php foreach ($expCodes as $ec): ?>
                <option value="<?= h((string)($ec['kod'] ?? '')) ?>"><?= h((string)($ec['kod'] ?? '')) ?> — <?= h((string)($ec['nama'] ?? '')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="card" style="background:#f8fafc; border:1px dashed var(--border);">
          <div class="card-pad">
            <div class="h2">Dimensi (Structured)</div>
            <div class="muted">KW / Jabatan / Projek / Lokasi – untuk penggredan & laporan standard.</div>
            <div class="hr"></div>
            <div class="grid cols-4">
              <div>
                <label>Kumpulan Wang (KW)</label>
                <select class="select" name="kw">
                  <option value="">—</option>
                  <?php foreach ($funds as $f): ?>
                    <option value="<?= h((string)($f['kod'] ?? '')) ?>"><?= h((string)($f['kod'] ?? '')) ?> — <?= h((string)($f['nama'] ?? '')) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label>Jabatan (Dimensi)</label>
                <select class="select" name="jabatan">
                  <option value="">—</option>
                  <?php foreach ($depts as $d2): ?>
                    <option value="<?= h((string)($d2['kod'] ?? '')) ?>"><?= h((string)($d2['kod'] ?? '')) ?> — <?= h((string)($d2['nama'] ?? '')) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label>Projek</label>
                <select class="select" name="projek">
                  <option value="">—</option>
                  <?php foreach ($projects as $p): ?>
                    <option value="<?= h((string)($p['kod'] ?? '')) ?>"><?= h((string)($p['kod'] ?? '')) ?> — <?= h((string)($p['nama'] ?? '')) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label>Lokasi (Dimensi)</label>
                <select class="select" name="lokasi">
                  <option value="">—</option>
                  <?php foreach ($locations as $l): ?>
                    <option value="<?= h((string)($l['kod'] ?? '')) ?>"><?= h((string)($l['kod'] ?? '')) ?> — <?= h((string)($l['nama'] ?? '')) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>
        </div>

        <div style="display:flex; gap:8px;">
          <button class="btn btn-primary btn-sm" type="submit">Simpan (Draf)</button>
          <a class="btn btn-sm" href="<?= h(url('operasi/dept_docs', ['dept' => $deptCode])) ?>">Batal</a>
        </div>
      </form>
    </div>
  </details>
  <div style="height:12px"></div>
<?php endif; ?>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai Dokumen</div>
    <div class="muted">Semua dokumen operasi untuk jabatan ini.</div>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <?php
      $quick = [
        ['text' => 'Dashboard', 'href' => url('operasi/dept', ['dept' => $deptCode]), 'class' => 'ghost'],
      ];
      if (can_do('create') && user_can_access_dept($deptCode)) {
        $quick[] = ['text' => '+ Tambah', 'href' => url('operasi/dept_docs', ['dept' => $deptCode, 'new' => '1']), 'class' => 'primary'];
      }

      table_toolbar([
        'table_id' => 'tbl-dept-docs',
        'filters' => [
          ['label' => 'Status', 'column' => 6],
          ['label' => 'Impak', 'column' => 4],
        ],
        'quick' => $quick,
      ]);
    ?>

    <div class="table-wrap">
      <table id="tbl-dept-docs" class="table">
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
          <?php foreach ($docs as $r): ?>
            <?php $id = (string)($r['id'] ?? ''); ?>
            <tr>
              <td><strong><?= h($id) ?></strong></td>
              <td><?= h((string)($r['tarikh'] ?? '-')) ?></td>
              <td><?= h((string)($r['fungsi'] ?? '-')) ?></td>
              <td><?= h((string)($r['pihak'] ?? '-')) ?></td>
              <td><span class="badge info"><?= h((string)($r['impak'] ?? 'Tiada')) ?></span></td>
              <td><?= h(money((float)($r['jumlah'] ?? 0))) ?></td>
              <td><?= workflow_badge((string)($r['status'] ?? 'Draf')) ?></td>
              <td>
                <a class="btn btn-sm" href="<?= h(url('operasi/dept_view', ['dept' => $deptCode, 'id' => $id])) ?>">Lihat</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
