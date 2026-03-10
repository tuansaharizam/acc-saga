<?php
declare(strict_types=1);

ensure_module('procurement');
$_SESSION['active_module'] = 'Perolehan';

$t = current_tenant();
$program = (string)($_GET['program'] ?? '');

// Gating: semua halaman Perolehan di bawah Program memerlukan Kebenaran Belanja.
if ($program !== '') {
  guard_program_perolehan($program);
}

$prs = $t['procurement_pr'] ?? [];
$adverts = $t['procurement_adverts'] ?? [];
$procTypes = $t['masters']['proc_types'] ?? [];

// Mode Program: lock senarai kepada program tertentu
if ($program !== '') {
  $prs = array_values(array_filter($prs, fn($x) => (string)($x['program_id'] ?? '') === $program));
  $prIds = array_flip(array_map(fn($p) => (string)($p['id'] ?? ''), $prs));
  $adverts = array_values(array_filter($adverts, function($x) use ($program, $prIds){
    $aProg = (string)($x['program_id'] ?? '');
    if ($aProg !== '' && $aProg === $program) return true;
    if ($aProg === '') {
      $pr = (string)($x['pr_id'] ?? '');
      return ($pr !== '' && isset($prIds[$pr]));
    }
    return false;
  }));
}

$prs_rev = array_reverse($prs);
$adverts_rev = array_reverse($adverts);

$prProcTypeMap = [];
foreach ($prs_rev as $pr) {
  $pid = (string)($pr['id'] ?? '');
  if ($pid === '') continue;
  $prProcTypeMap[$pid] = (string)($pr['jenis_perolehan'] ?? '');
}

function pr_label(array $pr): string {
  return (string)($pr['id'] ?? '') . ' — ' . (string)($pr['perihal'] ?? '');
}

?>

<div class="tabs">
  <?php $pQ = ($program !== '') ? ['program' => $program] : []; ?>
  <a class="tab" href="<?= h(url('procurement/worklist', $pQ)) ?>">Permohonan</a>
  <a class="tab is-active" href="<?= h(url('procurement/iklan', $pQ)) ?>">Iklan</a>
  <a class="tab" href="<?= h(url('procurement/pembida', $pQ)) ?>">Pembida</a>
  <a class="tab" href="<?= h(url('procurement/anugerah', $pQ)) ?>">Anugerah</a>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header">
      <div><strong>Tambah Iklan Perolehan</strong></div>
      <div class="muted">Kaitkan kepada Permohonan/PR</div>
    </div>
    <div class="card-body">
      <?php if ($program !== ''): ?>
        <div class="alert info" style="margin-bottom:10px;">
          Mode Program: <strong><?= h($program) ?></strong> — PR/iklan akan dikunci di bawah program ini.
        </div>
      <?php endif; ?>
      <?php if (!in_array(current_user_role(), ['Penyedia','Admin Sistem'], true)): ?>
        <div class="alert warning">Hanya Penyedia boleh tambah iklan.</div>
      <?php else: ?>
        <form method="post" action="<?= h(url('procurement/iklan')) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="action" value="procurement_add_advert" />
          <?php if ($program !== ''): ?>
            <input type="hidden" name="return_program" value="<?= h($program) ?>" />
          <?php endif; ?>

          <div class="form-row">
            <div class="col-12">
              <div class="label">Permohonan (PR)</div>
              <select class="select select--sm select" name="pr_id" id="advPrSelect" required>
                <option value="">— Pilih —</option>
                <?php foreach ($prs_rev as $pr): ?>
                  <option value="<?= h((string)($pr['id'] ?? '')) ?>"><?= h(pr_label($pr)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-12">
              <div class="label">Tajuk Iklan</div>
              <input class="input" name="tajuk" required placeholder="CTH: Perolehan bekalan alat tulis..." />
            </div>

            <div class="col-6">
              <div class="label">Jenis Perolehan</div>
              <select class="select select--sm" name="jenis" id="advProcType">
                <option value="">—</option>
                <?php foreach ($procTypes as $pt): ?>
                  <option value="<?= h((string)($pt['kod'] ?? '')) ?>"><?= h((string)($pt['kod'] ?? '') . ' — ' . (string)($pt['nama'] ?? '')) ?></option>
                <?php endforeach; ?>
                <option value="LAIN">LAIN</option>
              </select>
              <div class="small-note">Tip: bila pilih PR, sistem akan auto-cadang jenis berdasarkan PR (jika ada).</div>
            </div>

            <div class="col-3">
              <div class="label">Tarikh Mula</div>
              <input class="input" type="date" name="tarikh_mula" value="<?= h(system_date()) ?>" />
            </div>
            <div class="col-3">
              <div class="label">Tarikh Tutup</div>
              <input class="input" type="date" name="tarikh_tutup" value="<?= h(date('Y-m-d', strtotime(system_date().' +14 days'))) ?>" />
            </div>

            <div class="col-12">
              <div class="label">Catatan</div>
              <input class="input" name="catatan" placeholder="Syarat, dokumen, lawatan tapak, dll." />
            </div>
          </div>

          <button class="btn btn-primary btn-sm" type="submit">Simpan (Draf)</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div><strong>Senarai Iklan</strong></div>
      <div class="muted"><?= h((string)count($adverts)) ?> iklan</div>
    </div>
    <div class="card-body">
      <?php table_toolbar([
        'filters' => [
          ['label'=>'Status','name'=>'status','type'=>'select','options'=>['','Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
        ],
        'quick' => [
          ['text'=>'Tambah','href'=>'#', 'class'=>'ghost', 'message'=>'Gunakan borang di sebelah kiri.'],
        ],
      ]); ?>

      <table class="table datatable">
        <thead>
          <tr>
            <th>ID</th>
            <th>PR</th>
            <th>Program</th>
            <th>Tajuk</th>
            <th>Jenis</th>
            <th>Mula</th>
            <th>Tutup</th>
            <th>Status</th>
            <th style="width:120px;">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($adverts_rev as $a): ?>
            <tr>
              <td><?= h((string)($a['id'] ?? '')) ?></td>
              <td><?= h((string)($a['pr_id'] ?? '')) ?></td>
              <td>
                <?php $pid = (string)($a['program_id'] ?? ''); ?>
                <?php if ($pid === ''): ?>
                  <span class="muted">—</span>
                <?php else: ?>
                  <a href="<?= h(url('operasi/program_view', ['id'=>$pid])) ?>"><?= h($pid) ?></a>
                <?php endif; ?>
              </td>
              <td><?= h((string)($a['tajuk'] ?? '')) ?></td>
              <td><?= h((string)($a['jenis'] ?? '')) ?></td>
              <td><?= h((string)($a['tarikh_mula'] ?? '')) ?></td>
              <td><?= h((string)($a['tarikh_tutup'] ?? '')) ?></td>
              <td><span class="badge <?= h(workflow_badge_class((string)($a['status'] ?? 'Draf'))) ?>"><?= h((string)($a['status'] ?? 'Draf')) ?></span></td>
              <td><a class="btn btn-sm btn-outline-dark" href="<?= h(url('procurement/iklan_view', ['id'=>$a['id'] ?? ''])) ?>">Lihat</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    </div>
  </div>
</div>

<script type="application/json" id="prProcTypeMap"><?= json_encode($prProcTypeMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}' ?></script>
<script>
(function(){
  const mapEl = document.getElementById('prProcTypeMap');
  const prSel = document.getElementById('advPrSelect');
  const ptSel = document.getElementById('advProcType');
  if(!mapEl || !prSel || !ptSel) return;
  let map = {};
  try { map = JSON.parse(mapEl.textContent || '{}'); } catch(e) { map = {}; }
  function sync(){
    const pr = prSel.value || '';
    const s = (map && pr) ? String(map[pr] || '') : '';
    if(s && !ptSel.value){
      ptSel.value = s;
      if(window.jQuery && jQuery(ptSel).data('select2')){ jQuery(ptSel).trigger('change.select2'); }
    }
  }
  prSel.addEventListener('change', sync);
  sync();
})();
</script>
