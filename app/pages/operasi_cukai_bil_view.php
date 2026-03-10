<?php
declare(strict_types=1);

ensure_module('quit_rent');
$_SESSION['active_module'] = 'Operasi PBT';

$t = current_tenant();
$tax = $t['tax'] ?? ['premises' => [], 'bills' => []];

$id = (string)($_GET['id'] ?? '');
$bill = null;
foreach (($tax['bills'] ?? []) as $b) {
    if ((string)($b['id'] ?? '') === $id) { $bill = $b; break; }
}
if (!$bill) {
    flash('danger', 'Bil tidak ditemui.');
    redirect(url('operasi/cukai'));
}

$status = (string)($bill['status'] ?? 'Draf');
$trail = $bill['trail'] ?? [];
if (!is_array($trail)) $trail = [];
$trail = array_reverse($trail);

function next_step_label(string $step): string {
  return [
    'submit_review' => 'Hantar Semakan',
    'submit_approval' => 'Hantar Kelulusan',
    'approve' => 'Lulus',
    'post' => 'Post',
    'reject' => 'Tolak',
    'reopen' => 'Buka Semula',
  ][$step] ?? $step;
}

function can_bill_step(string $status, string $step): bool {
  // guna capability matrix yang sama
  if (current_user_role() === 'Admin Sistem') return true;

  if ($step === 'submit_review') return $status === 'Draf' && can_do('create');
  if ($step === 'submit_approval') return $status === 'Untuk Semakan' && can_do('review');
  if ($step === 'approve') return $status === 'Untuk Kelulusan' && can_do('approve');
  if ($step === 'post') return $status === 'Diluluskan' && can_do('post');
  if ($step === 'reject') return in_array($status, ['Untuk Semakan','Untuk Kelulusan'], true) && can_do('reject');
  if ($step === 'reopen') return $status === 'Ditolak' && can_do('create');
  return false;
}

?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/cukai')) ?>">← Kembali</a>
  <a class="tab is-active" href="<?= h(url('operasi/cukai_bil', ['id'=>$id])) ?>">Bil</a>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Bil Cukai</div>
    <div class="muted"><?= h($id) ?> • <?= h((string)($bill['jenis_cukai'] ?? '')) ?></div>
    <div class="hr"></div>

    <div class="kpi"><strong>Status</strong><br/>
      <span class="badge <?= h(workflow_badge_class($status)) ?>"><?= h($status) ?></span>
    </div>

    <div class="hr"></div>

    <table class="table">
      <tbody>
        <tr><td style="width:180px;"><span class="muted">Premis</span></td><td><?= h((string)($bill['premis_id'] ?? '')) ?></td></tr>
        <tr><td><span class="muted">Tahun</span></td><td><?= h((string)($bill['tahun'] ?? '')) ?></td></tr>
        <tr><td><span class="muted">Tempoh</span></td><td><?= h((string)($bill['tempoh'] ?? '')) ?></td></tr>
        <tr><td><span class="muted">Tarikh Bil</span></td><td><?= h((string)($bill['tarikh_bil'] ?? '')) ?></td></tr>
        <tr><td><span class="muted">Tarikh Tamat</span></td><td><?= h((string)($bill['tarikh_tamat'] ?? '')) ?></td></tr>
        <tr><td><span class="muted">Amaun</span></td><td><strong>RM <?= h(number_format((float)($bill['amaun'] ?? 0),2)) ?></strong></td></tr>
        <tr><td><span class="muted">AR Invois</span></td><td><?= h((string)($bill['ar_invoice_id'] ?? '—')) ?></td></tr>
      </tbody>
    </table>

    <div class="hr"></div>
    <div class="small-note"><strong>Tindakan Workflow</strong></div>

    <form method="post" action="<?= h(url('operasi/cukai_bil', ['id'=>$id])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="tax_bill_workflow" />
      <input type="hidden" name="id" value="<?= h($id) ?>" />

      <?php foreach (['submit_review','submit_approval','approve','post','reject','reopen'] as $step): ?>
        <?php if (!can_bill_step($status, $step)) continue; ?>
        <?php
          $cls = 'btn-outline-primary';
          if (in_array($step, ['approve','post'], true)) $cls = 'btn-outline-success';
          if ($step === 'reject') $cls = 'btn-danger';
        ?>
        <button class="btn btn-sm <?= h($cls) ?>" name="step" value="<?= h($step) ?>" type="submit"><?= h(next_step_label($step)) ?></button>
      <?php endforeach; ?>
    </form>

    <div class="small-note">Posting akan menjana AR Invois (mock) untuk bil ini.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Audit Trail</div>
    <div class="muted">Jejak tindakan bil.</div>
    <div class="hr"></div>

    <?php if (empty($trail)): ?>
      <div class="small-note">Tiada rekod.</div>
    <?php else: ?>
      <table class="table datatable">
        <thead>
          <tr>
            <th>Masa</th>
            <th>Pengguna</th>
            <th>Peristiwa</th>
            <th>Catatan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($trail as $tr): ?>
            <tr>
              <td><?= h((string)($tr['masa'] ?? '')) ?></td>
              <td><?= h((string)($tr['pengguna'] ?? '')) ?></td>
              <td><?= h((string)($tr['peristiwa'] ?? '')) ?></td>
              <td><?= h((string)($tr['catatan'] ?? '')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
