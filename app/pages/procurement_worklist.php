<?php
ensure_module('procurement');
$_SESSION['active_module'] = 'Perolehan';

$t = current_tenant();
$role = current_user_role();
$kwList = dimensi_list('kw');
$jabList = dimensi_list('jabatan');
$prjList = dimensi_list('projek');
$lokList = dimensi_list('lokasi');

$procTypes = $t['masters']['proc_types'] ?? [];
$procTypesMini = [];
foreach ($procTypes as $pt) {
  if (!is_array($pt)) continue;
  $procTypesMini[] = [
    'kod' => (string)($pt['kod'] ?? ''),
    'nama' => (string)($pt['nama'] ?? ''),
    'ambang' => (float)($pt['ambang'] ?? 0),
    'status' => (string)($pt['status'] ?? ''),
  ];
}

$docs = $t['procurement_pr'] ?? [];
$docs = array_values($docs);

// Opsyenal: pautkan PR kepada Program Operasi (PERB demo).
$programOptions = array_values($t['operasi_programs'] ?? []);
$preProgram = (string)($_GET['program'] ?? '');

// Gating: PR di bawah Program hanya dibenarkan selepas Kebenaran Belanja diluluskan.
if ($preProgram !== '') {
  guard_program_perolehan($preProgram);
}


// Jika user datang dari Program (?program=...), kita lock Program dan bawa dimensi dari Program.
$preProgramObj = null;
$preProgramDim = ['kw'=>'','jabatan'=>'','projek'=>'','lokasi'=>''];
if ($preProgram !== '') {
  foreach ($programOptions as $pp) {
    if ((string)($pp['id'] ?? '') === $preProgram) { $preProgramObj = $pp; break; }
  }
  if (is_array($preProgramObj)) {
    $pd = $preProgramObj['dimensi'] ?? [];
    if (is_array($pd)) {
      $preProgramDim = array_merge($preProgramDim, [
        'kw' => (string)($pd['kw'] ?? ''),
        'jabatan' => (string)($pd['jabatan'] ?? ''),
        'projek' => (string)($pd['projek'] ?? ''),
        'lokasi' => (string)($pd['lokasi'] ?? ''),
      ]);
    }
  }
}

$need = 0;
foreach ($docs as $d) {
  $st = (string)($d['status'] ?? '');
  if ($role === 'Penyemak' && $st === 'Untuk Semakan') $need++;
  if ($role === 'Pelulus' && in_array($st, ['Untuk Kelulusan', 'Diluluskan'], true)) $need++;
}

?>
<div class="page-header">
  <div>
    <div class="page-title">Perolehan</div>
    <div class="page-sub">Senarai kerja PR (Permintaan Belian) — aliran kerja Draf → Semak → Lulus → Pos.</div>
  </div>
  <div class="page-actions">
    <?php if ($need > 0): ?>
      <span class="badge warn"><?= $need ?> perlu tindakan</span>
    <?php endif; ?>
    <a class="btn btn-sm" href="<?= h(url('kewangan')) ?>">Kewangan</a>
  </div>
</div>


<div class="tabs">
  <?php $pQ = ($preProgram !== '') ? ['program' => $preProgram] : []; ?>
  <a class="tab is-active" href="<?= h(url('procurement/worklist', $pQ)) ?>">Permohonan</a>
  <a class="tab" href="<?= h(url('procurement/iklan', $pQ)) ?>">Iklan</a>
  <a class="tab" href="<?= h(url('procurement/pembida', $pQ)) ?>">Pembida</a>
  <a class="tab" href="<?= h(url('procurement/anugerah', $pQ)) ?>">Anugerah</a>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header">
      <div><strong>Cipta PR Baharu</strong></div>
      <div class="muted">(mockup)</div>
    </div>
    <div class="card-body">
      <?php if (!can_do('create')): ?>
        <div class="alert warning">Peranan semasa <strong><?= h($role) ?></strong> tidak boleh cipta PR. Tukar ke <strong>Penyedia</strong> atau <strong>Admin Sistem</strong>.</div>
      <?php endif; ?>

      <form method="post" action="<?= h(url('procurement/worklist')) ?>" class="stack" style="max-width:680px;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="procurement_add_pr">

        <div class="grid cols-2">
          <div>
            <label>Tarikh</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="date" name="tarikh" value="<?= h(system_date()) ?>">
          </div>
          <div>
            <label>Jenis</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="jenis">
              <option value="Bekalan">Bekalan</option>
              <option value="Perkhidmatan">Perkhidmatan</option>
              <option value="Kerja">Kerja</option>
            </select>
          </div>
        </div>

        <div>
          <label>Perihal</label>
          <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="perihal" placeholder="Contoh: Pembelian alat tulis / servis / kerja" value="">
        </div>

        <div>
          <label>Jumlah (RM)</label>
          <input <?= can_do('create') ? '' : 'disabled' ?> type="number" step="0.01" name="jumlah" placeholder="0.00" value="">
        </div>

        <div class="grid cols-2">
          <div>
            <label>Jenis Perolehan (Auto-cadang)</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="jenis_perolehan" id="prProcType">
              <option value="">— Auto —</option>
              <?php foreach ($procTypes as $pt): ?>
                <?php
                  if (!is_array($pt)) continue;
                  if ((string)($pt['status'] ?? '') !== 'Dipost') continue;
                  $kod = (string)($pt['kod'] ?? '');
                  if ($kod === '') continue;
                ?>
                <option value="<?= h($kod) ?>"><?= h($kod.' — '.(string)($pt['nama'] ?? '').' (≤ RM'.money((float)($pt['ambang'] ?? 0)).')') ?></option>
              <?php endforeach; ?>
            </select>
            <div class="small-note" id="procSuggestHint">Tip: masukkan jumlah, sistem akan auto-cadang Jenis Perolehan berdasarkan ambang master.</div>
          </div>
          <div>
            <label style="opacity:.0;">.</label>
            <div class="small-note">* Untuk PR di bawah Program, cadangan jenis perolehan membantu menetapkan flow iklan/pembida/anugerah.</div>
          </div>
        </div>

        <?php if (!$preProgramObj): ?>
          <div class="grid cols-2">
            <div>
              <label>Kumpulan Wang (KW)</label>
              <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="kw">
                <option value="">— Pilih —</option>
                <?php foreach ($kwList as $r): ?>
                  <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label>Jabatan</label>
              <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="jabatan">
                <option value="">— Pilih —</option>
                <?php foreach ($jabList as $r): ?>
                  <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="grid cols-2">
            <div>
              <label>Projek</label>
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
        <?php endif; ?>

        <div>
          <label>Program</label>

          <?php if ($preProgramObj): ?>
            <div class="alert info" style="margin-bottom:8px;">
              PR ini dipautkan kepada program <strong><?= h($preProgram) ?></strong>. Dimensi akan <strong>dibawa dari program</strong>.
            </div>
            <input type="hidden" name="program_id" value="<?= h($preProgram) ?>">
            <input type="text" value="<?= h($preProgram . ' — ' . (string)($preProgramObj['tajuk'] ?? '')) ?>" disabled>
            <div class="small-note" style="margin-top:6px;">
              Dimensi (auto): KW <strong><?= h($preProgramDim['kw'] ?: '-') ?></strong> • Jab <strong><?= h($preProgramDim['jabatan'] ?: '-') ?></strong> • Projek <strong><?= h($preProgramDim['projek'] ?: '-') ?></strong> • Lokasi <strong><?= h($preProgramDim['lokasi'] ?: '-') ?></strong>
            </div>
          <?php else: ?>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="program_id" style="width:100%">
              <option value="">— Tiada (PR biasa) —</option>
              <?php foreach ($programOptions as $p): ?>
                <?php
                  $pid = (string)($p['id'] ?? '');
                  $pt = (string)($p['tajuk'] ?? '');
                  $pDept = strtoupper((string)($p['dept'] ?? ''));
                  if ($pid === '') continue;
                  if (!user_can_access_dept($pDept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') continue;
                ?>
                <option value="<?= h($pid) ?>" <?= ($preProgram === $pid) ? 'selected' : '' ?>><?= h($pid . ' — ' . $pt) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="small-note">Jika Program dipilih, sistem akan buat kawalan bajet (mock) dan dimensi akan diambil dari Program semasa simpan.</div>
          <?php endif; ?>
        </div>

        <div style="display:flex; gap:8px;">
          <button <?= can_do('create') ? '' : 'disabled' ?> class="btn btn-primary btn-sm" type="submit">Simpan PR</button>
          <a class="btn btn-sm" href="<?= h(url('procurement/worklist')) ?>">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div><strong>Nota Pantas</strong></div>
    </div>
    <div class="card-body">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">Aliran kerja</div><div class="kv-v">Penyedia → Penyemak → Pelulus → Pos</div></div>
        <div class="kv-row"><div class="kv-k">Integrasi (mock)</div><div class="kv-v">Apabila pos, sistem menjana bil <em>AP</em> ringkas secara automatik.</div></div>
        <div class="kv-row"><div class="kv-k">Dimensi</div><div class="kv-v">KW / Jabatan / Projek / Lokasi disimpan di setiap dokumen.</div></div>
      </div>
      <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
        <a class="btn btn-sm" href="<?= h(url('ap/worklist')) ?>">Buka AP</a>
        <a class="btn btn-sm" href="<?= h(url('budget/worklist')) ?>">Kawalan Bajet</a>
        <a class="btn btn-sm" href="<?= h(url('admin/audit')) ?>">Audit Log</a>
      </div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:14px;">
  <div class="card-header">
    <div><strong>Senarai PR</strong></div>
    <div class="muted">Klik “Lihat” untuk aliran kerja & audit trail.</div>
  </div>
  <div class="card-body">
    <?php
      table_toolbar([
        'filters' => [
          ['label' => 'Status', 'name' => 'status', 'type' => 'select', 'options' => ['', 'Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
          ['label' => 'Jabatan', 'name' => 'jabatan', 'type' => 'select', 'options' => array_merge([''], array_map(fn($x) => $x['kod'], $jabList))],
        ],
        'actions' => [
          ['label' => 'Export CSV', 'id' => 'btnExport'],
          ['label' => 'Print', 'id' => 'btnPrint'],
        ],
      ]);
    ?>

    <table class="table datatable" data-export-buttons="#btnExport,#btnPrint" data-filters="status:status,jabatan:jabatan">
      <thead>
        <tr>
          <th>ID</th>
          <th>Tarikh</th>
          <th>Jenis</th>
          <th>Jenis Perolehan</th>
          <th>Perihal</th>
          <th>Program</th>
          <th>KW</th>
          <th>Jabatan</th>
          <th style="text-align:right;">Jumlah (RM)</th>
          <th>Status</th>
          <th style="width:120px;">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($docs as $d): ?>
          <?php $dim = $d['dimensi'] ?? ['kw'=>'','jabatan'=>'','projek'=>'','lokasi'=>'']; ?>
          <?php $pid = (string)($d['program_id'] ?? ''); ?>
          <tr>
            <td><?= h($d['id'] ?? '-') ?></td>
            <td><?= h($d['tarikh'] ?? '-') ?></td>
            <td><?= h($d['jenis'] ?? '-') ?></td>
            <td><?= h((string)($d['jenis_perolehan'] ?? '—')) ?></td>
            <td><?= h($d['perihal'] ?? '-') ?></td>
            <td>
              <?php if ($pid === ''): ?>
                <span class="muted">—</span>
              <?php else: ?>
                <a href="<?= h(url('operasi/program_view', ['id'=>$pid])) ?>"><?= h($pid) ?></a>
                <?php $bc = $d['budget_check'] ?? null; ?>
                <?php if (is_array($bc) && !empty($bc['flag'])): ?>
                  <div style="margin-top:4px;"><span class="badge danger">Over</span></div>
                <?php endif; ?>
              <?php endif; ?>
            </td>
            <td><?= h((string)($dim['kw'] ?? '')) ?></td>
            <td><?= h((string)($dim['jabatan'] ?? '')) ?></td>
            <td style="text-align:right;"><?= h(money((float)($d['jumlah'] ?? 0))) ?></td>
            <td><span class="badge <?= h(workflow_badge_class((string)($d['status'] ?? ''))) ?>"><?= h(workflow_label((string)($d['status'] ?? ''))) ?></span></td>
            <td>
              <a class="btn btn-sm" href="<?= h(url('procurement/view', ['id' => (string)($d['id'] ?? '')])) ?>">Lihat</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script type="application/json" id="procTypesData"><?= json_encode($procTypesMini, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]' ?></script>

<script>
(function(){
  // Auto-suggest Jenis Perolehan based on jumlah + master ambang
  const dataEl = document.getElementById('procTypesData');
  if(!dataEl) return;
  let types = [];
  try { types = JSON.parse(dataEl.textContent || '[]'); } catch(e) { types = []; }
  if(!Array.isArray(types) || types.length === 0) return;

  const amt = document.querySelector('input[name="jumlah"]');
  const sel = document.getElementById('prProcType');
  const hint = document.getElementById('procSuggestHint');
  if(!amt || !sel) return;

  function suggest(val){
    const a = parseFloat(val);
    if(!isFinite(a) || a <= 0) return '';
    const rows = types.filter(t=>t && t.kod && (t.ambang||0) > 0 && String(t.status||'') === 'Dipost')
      .sort((x,y)=>(x.ambang||0)-(y.ambang||0));
    if(rows.length === 0) return '';
    for(const r of rows){
      if(a <= (r.ambang||0)) return String(r.kod);
    }
    return String(rows[rows.length-1].kod);
  }

  function update(){
    const s = suggest(amt.value);
    if(!s){
      if(hint) hint.textContent = 'Tip: masukkan jumlah, sistem akan auto-cadang Jenis Perolehan berdasarkan ambang master.';
      return;
    }
    // Only auto set when empty
    if(!sel.value){
      sel.value = s;
      if(window.jQuery && jQuery(sel).data('select2')){ jQuery(sel).trigger('change.select2'); }
    }
    if(hint) hint.textContent = 'Cadangan: ' + s + ' (anda boleh ubah jika perlu).';
  }

  amt.addEventListener('input', update);
  amt.addEventListener('change', update);
})();
</script>
