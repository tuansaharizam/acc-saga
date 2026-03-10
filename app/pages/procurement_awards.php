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

$adverts = $t['procurement_adverts'] ?? [];
$bidders = $t['procurement_bidders'] ?? [];
$awards = $t['procurement_awards'] ?? [];

// Mode Program: lock senarai kepada program tertentu
if ($program !== '') {
  $prProgramMap = [];
  foreach (($t['procurement_pr'] ?? []) as $pr) {
    $pid = (string)($pr['id'] ?? '');
    if ($pid !== '') $prProgramMap[$pid] = (string)($pr['program_id'] ?? '');
  }
  $adverts = array_values(array_filter($adverts, function($x) use ($program, $prProgramMap){
    $aProg = (string)($x['program_id'] ?? '');
    if ($aProg !== '' && $aProg === $program) return true;
    if ($aProg === '') {
      $prId = (string)($x['pr_id'] ?? '');
      return ($prId !== '' && isset($prProgramMap[$prId]) && $prProgramMap[$prId] === $program);
    }
    return false;
  }));
  $advIds = array_flip(array_map(fn($a) => (string)($a['id'] ?? ''), $adverts));
  $bidders = array_values(array_filter($bidders, function($b) use ($advIds){
    $aid = (string)($b['advert_id'] ?? '');
    return $aid !== '' && isset($advIds[$aid]);
  }));
  $awards = array_values(array_filter($awards, function($a) use ($advIds){
    $aid = (string)($a['advert_id'] ?? '');
    return $aid !== '' && isset($advIds[$aid]);
  }));
}

$adverts_rev = array_reverse($adverts);
$awards_rev = array_reverse($awards);

function adv_label(array $a): string { return (string)($a['id'] ?? '') . ' — ' . (string)($a['tajuk'] ?? ''); }
function bid_label(array $b): string { return (string)($b['id'] ?? '') . ' — ' . (string)($b['supplier_id'] ?? '') . ' (RM ' . number_format((float)($b['amaun'] ?? 0),2) . ')'; }

?>

<div class="tabs">
  <?php $pQ = ($program !== '') ? ['program' => $program] : []; ?>
  <a class="tab" href="<?= h(url('procurement/worklist', $pQ)) ?>">Permohonan</a>
  <a class="tab" href="<?= h(url('procurement/iklan', $pQ)) ?>">Iklan</a>
  <a class="tab" href="<?= h(url('procurement/pembida', $pQ)) ?>">Pembida</a>
  <a class="tab is-active" href="<?= h(url('procurement/anugerah', $pQ)) ?>">Anugerah</a>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header">
      <div><strong>Tambah Anugerah</strong></div>
      <div class="muted">Shortlisted & award</div>
    </div>
    <div class="card-body">
      <?php if ($program !== ''): ?>
        <div class="alert info" style="margin-bottom:10px;">
          Mode Program: <strong><?= h($program) ?></strong> — anugerah dikunci di bawah program ini.
        </div>
      <?php endif; ?>
      <?php if (!in_array(current_user_role(), ['Penyedia','Admin Sistem'], true)): ?>
        <div class="alert warning">Hanya Penyedia boleh cipta anugerah.</div>
      <?php else: ?>
        <form method="post" action="<?= h(url('procurement/anugerah')) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="action" value="procurement_add_award" />
          <?php if ($program !== ''): ?>
            <input type="hidden" name="return_program" value="<?= h($program) ?>" />
          <?php endif; ?>

          <div class="form-row">
            <div class="col-12">
              <div class="label">Iklan</div>
              <select class="select select--sm select" name="advert_id" required>
                <option value="">— Pilih —</option>
                <?php foreach ($adverts_rev as $a): ?>
                  <option value="<?= h((string)($a['id'] ?? '')) ?>"><?= h(adv_label($a)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-12">
              <div class="label">Pemenang (Bidaan)</div>
              <select class="select select--sm select" name="bidder_id" required>
                <option value="">— Pilih —</option>
                <?php foreach (array_reverse($bidders) as $b): ?>
                  <option value="<?= h((string)($b['id'] ?? '')) ?>"><?= h(bid_label($b)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-6">
              <div class="label">Amaun Anugerah (RM)</div>
              <input class="input" type="number" step="0.01" name="amaun" required />
            </div>
            <div class="col-6">
              <div class="label">Tarikh Anugerah</div>
              <input class="input" type="date" name="tarikh" value="<?= h(system_date()) ?>" />
            </div>

            <div class="col-12">
              <div class="label">Catatan</div>
              <input class="input" name="catatan" placeholder="Keputusan jawatankuasa, syarat, dll." />
            </div>
          </div>

          <button class="btn btn-primary btn-sm" type="submit">Simpan (Draf)</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div><strong>Senarai Anugerah</strong></div>
      <div class="muted"><?= h((string)count($awards)) ?> rekod</div>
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
            <th>Iklan</th>
            <th>Program</th>
            <th>Pemenang</th>
            <th style="text-align:right;">Amaun</th>
            <th>Tarikh</th>
            <th>Status</th>
            <th style="width:120px;">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($awards_rev as $a): ?>
            <tr>
              <td><?= h((string)($a['id'] ?? '')) ?></td>
              <td><?= h((string)($a['advert_id'] ?? '')) ?></td>
              <td>
                <?php $pid = (string)($a['program_id'] ?? ''); ?>
                <?php if ($pid === ''): ?>
                  <span class="muted">—</span>
                <?php else: ?>
                  <a href="<?= h(url('operasi/program_view', ['id'=>$pid])) ?>"><?= h($pid) ?></a>
                <?php endif; ?>
              </td>
              <td><?= h((string)($a['supplier_id'] ?? '')) ?></td>
              <td style="text-align:right;"><?= h(number_format((float)($a['amaun'] ?? 0),2)) ?></td>
              <td><?= h((string)($a['tarikh'] ?? '')) ?></td>
              <td><span class="badge <?= h(workflow_badge_class((string)($a['status'] ?? 'Draf'))) ?>"><?= h((string)($a['status'] ?? 'Draf')) ?></span></td>
              <td><a class="btn btn-sm btn-outline-dark" href="<?= h(url('procurement/anugerah_view', ['id'=>$a['id'] ?? ''])) ?>">Lihat</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    </div>
  </div>
</div>
