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
$suppliers = $t['masters']['suppliers'] ?? [];

// Mode Program: lock senarai kepada program tertentu
if ($program !== '') {
  $adverts = array_values(array_filter($adverts, fn($x) => (string)($x['program_id'] ?? '') === $program));
  $advIds = array_flip(array_map(fn($a) => (string)($a['id'] ?? ''), $adverts));
  $bidders = array_values(array_filter($bidders, function($b) use ($advIds){
    $aid = (string)($b['advert_id'] ?? '');
    return $aid !== '' && isset($advIds[$aid]);
  }));
}

$adverts_rev = array_reverse($adverts);
$bidders_rev = array_reverse($bidders);

function adv_label(array $a): string {
  return (string)($a['id'] ?? '') . ' — ' . (string)($a['tajuk'] ?? '');
}
function sup_label(array $s): string {
  return (string)($s['id'] ?? '') . ' — ' . (string)($s['nama'] ?? '');
}
?>

<div class="tabs">
  <?php $pQ = ($program !== '') ? ['program' => $program] : []; ?>
  <a class="tab" href="<?= h(url('procurement/worklist', $pQ)) ?>">Permohonan</a>
  <a class="tab" href="<?= h(url('procurement/iklan', $pQ)) ?>">Iklan</a>
  <a class="tab is-active" href="<?= h(url('procurement/pembida', $pQ)) ?>">Pembida</a>
  <a class="tab" href="<?= h(url('procurement/anugerah', $pQ)) ?>">Anugerah</a>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header">
      <div><strong>Tambah Pembida</strong></div>
      <div class="muted">Senarai pembida per iklan</div>
    </div>
    <div class="card-body">
      <?php if ($program !== ''): ?>
        <div class="alert info" style="margin-bottom:10px;">
          Mode Program: <strong><?= h($program) ?></strong> — pembida dikunci untuk iklan di bawah program ini.
        </div>
      <?php endif; ?>
      <?php if (!in_array(current_user_role(), ['Penyedia','Admin Sistem'], true)): ?>
        <div class="alert warning">Hanya Penyedia boleh tambah pembida.</div>
      <?php else: ?>
        <form method="post" action="<?= h(url('procurement/pembida')) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="action" value="procurement_add_bidder" />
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
              <div class="label">Pembekal</div>
              <select class="select select--sm select" name="supplier_id" required>
                <option value="">— Pilih —</option>
                <?php foreach ($suppliers as $s): ?>
                  <option value="<?= h((string)($s['id'] ?? '')) ?>"><?= h(sup_label($s)) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="small-note">Ditadbir dalam Data Induk → Pembekal.</div>
            </div>

            <div class="col-6">
              <div class="label">Amaun Bidaan (RM)</div>
              <input class="input" type="number" step="0.01" name="amaun" required />
            </div>
            <div class="col-6">
              <div class="label">Tarikh Hantar</div>
              <input class="input" type="date" name="tarikh_hantar" value="<?= h(system_date()) ?>" />
            </div>

            <div class="col-12">
              <div class="label">Shortlisted?</div>
              <select class="select select--sm" name="shortlisted">
                <option value="0" selected>Tidak</option>
                <option value="1">Ya</option>
              </select>
            </div>
          </div>

          <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div><strong>Senarai Pembida</strong></div>
      <div class="muted"><?= h((string)count($bidders)) ?> rekod</div>
    </div>
    <div class="card-body">

      <?php table_toolbar([
        'filters' => [
          ['label'=>'Shortlist','name'=>'shortlisted','type'=>'select','options'=>['','0','1']],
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
            <th>Pembekal</th>
            <th style="text-align:right;">Amaun</th>
            <th>Tarikh</th>
            <th>Shortlist</th>
            <th style="width:140px;">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bidders_rev as $b): ?>
            <tr>
              <td><?= h((string)($b['id'] ?? '')) ?></td>
              <td><?= h((string)($b['advert_id'] ?? '')) ?></td>
              <td>
                <?php $pid = (string)($b['program_id'] ?? ''); ?>
                <?php if ($pid === ''): ?>
                  <span class="muted">—</span>
                <?php else: ?>
                  <a href="<?= h(url('operasi/program_view', ['id'=>$pid])) ?>"><?= h($pid) ?></a>
                <?php endif; ?>
              </td>
              <td><?= h((string)($b['supplier_id'] ?? '')) ?></td>
              <td style="text-align:right;"><?= h(number_format((float)($b['amaun'] ?? 0),2)) ?></td>
              <td><?= h((string)($b['tarikh_hantar'] ?? '')) ?></td>
              <td><?= !empty($b['shortlisted']) ? '<span class="badge success">Ya</span>' : '<span class="badge">Tidak</span>' ?></td>
              <td>
                <?php if (in_array(current_user_role(), ['Penyedia','Admin Sistem'], true)): ?>
                  <form method="post" action="<?= h(url('procurement/pembida')) ?>" style="display:inline;">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                    <input type="hidden" name="action" value="procurement_toggle_shortlist" />
                    <input type="hidden" name="id" value="<?= h((string)($b['id'] ?? '')) ?>" />
                    <?php if ($program !== ''): ?>
                      <input type="hidden" name="return_program" value="<?= h($program) ?>" />
                    <?php endif; ?>
                    <button class="btn btn-sm btn-outline-primary" type="submit">Toggle</button>
                  </form>
                <?php else: ?>
                  <span class="muted">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    </div>
  </div>
</div>
