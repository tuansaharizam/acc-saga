<?php
declare(strict_types=1);

ensure_can('view');
$_SESSION['active_module'] = 'Data Induk';

$type = (string)($_GET['type'] ?? '');
$id = (string)($_GET['id'] ?? '');
$def = master_def($type);
if (!$def || $id === '') {
    flash('danger', 'Rekod tidak ditemui.');
    redirect(url('master/list', ['type'=>'pembekal']));
}

$row = master_find($type, $id);
if (!$row) {
    flash('danger', 'Rekod tidak ditemui.');
    redirect(url('master/list', ['type'=>$type]));
}

$status = (string)($row['status'] ?? 'Draf');
$isAdmin = (current_user_role() === 'Admin Sistem');

function can_step(string $status, string $step): bool {
    // Role-based: Admin semua; selain admin hanya lihat.
    if (current_user_role() === 'Admin Sistem') return true;
    return false;
}

function step_next(string $status, string $step): ?string {
    $map = [
      'submit_review' => ['from'=>['Draf','Ditolak'], 'to'=>'Untuk Semakan'],
      'submit_approval' => ['from'=>['Untuk Semakan'], 'to'=>'Untuk Kelulusan'],
      'approve' => ['from'=>['Untuk Kelulusan'], 'to'=>'Diluluskan'],
      'post' => ['from'=>['Diluluskan'], 'to'=>'Dipost'],
      'reject' => ['from'=>['Untuk Semakan','Untuk Kelulusan'], 'to'=>'Ditolak'],
      'reopen' => ['from'=>['Ditolak'], 'to'=>'Draf'],
    ];
    if (!isset($map[$step])) return null;
    if (!in_array($status, $map[$step]['from'], true)) return null;
    return $map[$step]['to'];
}

$trail = $row['trail'] ?? [];
if (!is_array($trail)) $trail = [];
$trail = array_reverse($trail);
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('master/list', ['type'=>$type])) ?>">← Kembali</a>
  <a class="tab is-active" href="<?= h(url('master/view', ['type'=>$type,'id'=>$id])) ?>">Lihat</a>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2"><?= h((string)($def['title'] ?? 'Data Induk')) ?></div>
    <div class="muted"><?= h($id) ?></div>
    <div class="hr"></div>

    <div class="kpi"><strong>Status</strong><br/>
      <span class="badge <?= h(workflow_badge_class($status)) ?>"><?= h($status) ?></span>
    </div>

    <div class="hr"></div>

    <div class="small-note"><strong>Ringkasan</strong></div>
    <table class="table">
      <tbody>
        <?php foreach ($row as $k => $v): ?>
          <?php if (in_array($k, ['trail'], true)) continue; ?>
          <tr>
            <td style="width:180px;"><span class="muted"><?= h((string)$k) ?></span></td>
            <td><?= h(is_scalar($v) ? (string)$v : json_encode($v)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <?php if ($isAdmin): ?>
      <div class="hr"></div>
      <div class="small-note"><strong>Tindakan Workflow</strong></div>

      <form method="post" action="<?= h(url('master/view', ['type'=>$type,'id'=>$id])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
        <input type="hidden" name="action" value="master_workflow" />
        <input type="hidden" name="master_type" value="<?= h($type) ?>" />
        <input type="hidden" name="id" value="<?= h($id) ?>" />

        <?php foreach (['submit_review'=>'Hantar Semakan','submit_approval'=>'Hantar Kelulusan','approve'=>'Lulus','post'=>'Post','reject'=>'Tolak','reopen'=>'Buka Semula'] as $step => $label): ?>
          <?php $to = step_next($status, $step); ?>
          <?php if ($to === null) continue; ?>
          <button class="btn btn-sm <?= h(($step==='approve'||$step==='post') ? 'btn-outline-success' : ($step==='reject' ? 'btn-danger' : 'btn-outline-primary')) ?>" name="step" value="<?= h($step) ?>" type="submit">
            <?= h($label) ?>
          </button>
        <?php endforeach; ?>
      </form>
    <?php endif; ?>
  </div>

  <div class="card card-pad">
    <div class="h2">Audit Trail</div>
    <div class="muted">Jejak tindakan (mock).</div>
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
