<?php
declare(strict_types=1);

ensure_module('procurement');
$_SESSION['active_module'] = 'Perolehan';

$t = current_tenant();
$id = (string)($_GET['id'] ?? '');
$adverts = $t['procurement_adverts'] ?? [];
$adv = null;
foreach ($adverts as $a) { if ((string)($a['id'] ?? '') === $id) { $adv = $a; break; } }
if (!$adv) {
  flash('danger','Iklan tidak ditemui.');
  redirect(url('procurement/iklan'));
}

$status = (string)($adv['status'] ?? 'Draf');
$programId = (string)($adv['program_id'] ?? '');
if ($programId === '') {
  $prId = (string)($adv['pr_id'] ?? '');
  if ($prId !== '') {
    foreach (($t['procurement_pr'] ?? []) as $pr) {
      if ((string)($pr['id'] ?? '') === $prId) { $programId = (string)($pr['program_id'] ?? ''); break; }
    }
  }
}
// Gating: Iklan di bawah Program memerlukan Kebenaran Belanja.
if ($programId !== '') {
  guard_program_perolehan($programId);
}

$pQ = ($programId !== '') ? ['program' => $programId] : [];
$trail = $adv['trail'] ?? [];
if (!is_array($trail)) $trail = [];
$trail = array_reverse($trail);

$bidders = array_values(array_filter($t['procurement_bidders'] ?? [], fn($b) => (string)($b['advert_id'] ?? '') === $id));
$bidders = array_reverse($bidders);

function can_step(string $status, string $step): bool {
  if (current_user_role() === 'Admin Sistem') return true;
  if ($step === 'submit_review') return $status === 'Draf' && can_do('create');
  if ($step === 'submit_approval') return $status === 'Untuk Semakan' && can_do('review');
  if ($step === 'approve') return $status === 'Untuk Kelulusan' && can_do('approve');
  if ($step === 'post') return $status === 'Diluluskan' && can_do('post');
  if ($step === 'reject') return in_array($status,['Untuk Semakan','Untuk Kelulusan'],true) && can_do('reject');
  if ($step === 'reopen') return $status === 'Ditolak' && can_do('create');
  return false;
}
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('procurement/iklan', $pQ)) ?>">← Kembali</a>
  <a class="tab is-active" href="<?= h(url('procurement/iklan_view', ['id'=>$id])) ?>">Iklan</a>
  <a class="tab" href="<?= h(url('procurement/pembida', $pQ)) ?>">Pembida</a>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Iklan Perolehan</div>
    <div class="muted"><?= h($id) ?></div>
    <div class="hr"></div>

    <div class="kpi"><strong>Status</strong><br/>
      <span class="badge <?= h(workflow_badge_class($status)) ?>"><?= h($status) ?></span>
    </div>

    <div class="hr"></div>

    <table class="table">
      <tbody>
        <?php if ($programId !== ''): ?>
          <tr><td style="width:180px;"><span class="muted">Program</span></td><td><a href="<?= h(url('operasi/program_view', ['id'=>$programId])) ?>"><?= h($programId) ?></a></td></tr>
        <?php endif; ?>
        <tr><td style="width:180px;"><span class="muted">PR</span></td><td><?= h((string)($adv['pr_id'] ?? '')) ?></td></tr>
        <tr><td><span class="muted">Tajuk</span></td><td><?= h((string)($adv['tajuk'] ?? '')) ?></td></tr>
        <tr><td><span class="muted">Jenis</span></td><td><?= h((string)($adv['jenis'] ?? '')) ?></td></tr>
        <tr><td><span class="muted">Tarikh Mula</span></td><td><?= h((string)($adv['tarikh_mula'] ?? '')) ?></td></tr>
        <tr><td><span class="muted">Tarikh Tutup</span></td><td><?= h((string)($adv['tarikh_tutup'] ?? '')) ?></td></tr>
        <tr><td><span class="muted">Catatan</span></td><td><?= h((string)($adv['catatan'] ?? '')) ?></td></tr>
      </tbody>
    </table>

    <div class="hr"></div>
    <div class="small-note"><strong>Tindakan Workflow</strong></div>

    <form method="post" action="<?= h(url('procurement/iklan_view', ['id'=>$id])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="procurement_doc_workflow" />
      <input type="hidden" name="doc_type" value="advert" />
      <input type="hidden" name="id" value="<?= h($id) ?>" />
      <?php if ($programId !== ''): ?>
        <input type="hidden" name="return_program" value="<?= h($programId) ?>" />
      <?php endif; ?>

      <?php foreach (['submit_review'=>'Hantar Semakan','submit_approval'=>'Hantar Kelulusan','approve'=>'Lulus','post'=>'Post','reject'=>'Tolak','reopen'=>'Buka Semula'] as $step => $label): ?>
        <?php if (!can_step($status, $step)) continue; ?>
        <?php $cls = 'btn-outline-primary'; if (in_array($step,['approve','post'],true)) $cls='btn-outline-success'; if ($step==='reject') $cls='btn-danger'; ?>
        <button class="btn btn-sm <?= h($cls) ?>" name="step" value="<?= h($step) ?>" type="submit"><?= h($label) ?></button>
      <?php endforeach; ?>
    </form>

    <div class="small-note">Tip: Masukkan pembida pada tab <strong>Pembida</strong>.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Senarai Pembida</div>
    <div class="muted"><?= h((string)count($bidders)) ?> pembida</div>
    <div class="hr"></div>

    <table class="table datatable">
      <thead>
        <tr>
          <th>ID</th>
          <th>Pembekal</th>
          <th style="text-align:right;">Amaun Bidaan</th>
          <th>Shortlist</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($bidders as $b): ?>
          <tr>
            <td><?= h((string)($b['id'] ?? '')) ?></td>
            <td><?= h((string)($b['supplier_id'] ?? '')) ?></td>
            <td style="text-align:right;"><?= h(number_format((float)($b['amaun'] ?? 0),2)) ?></td>
            <td><?= !empty($b['shortlisted']) ? '<span class="badge success">Ya</span>' : '<span class="badge">Tidak</span>' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="hr"></div>
    <div class="h2">Audit Trail</div>
    <?php if (empty($trail)): ?>
      <div class="small-note">Tiada rekod.</div>
    <?php else: ?>
      <table class="table datatable">
        <thead><tr><th>Masa</th><th>Pengguna</th><th>Peristiwa</th><th>Catatan</th></tr></thead>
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
