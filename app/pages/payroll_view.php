<?php
ensure_module('payroll');
$_SESSION['active_module'] = 'Gaji';

$t = current_tenant();
$role = current_user_role();
$id = (string)($_GET['id'] ?? '');

$doc = null;
foreach (($t['payroll_runs'] ?? []) as $d) {
  if (($d['id'] ?? '') === $id) { $doc = $d; break; }
}
if (!$doc) {
  flash('danger', 'Run gaji tidak ditemui.');
  redirect(url('payroll/worklist'));
}

$st = (string)($doc['status'] ?? '');
$dim = $doc['dimensi'] ?? ['kw'=>'','jabatan'=>'','projek'=>'','lokasi'=>''];

function wf_step_class(string $cur, string $step): string {
  $order = ['Draf'=>1,'Untuk Semakan'=>2,'Untuk Kelulusan'=>3,'Diluluskan'=>4,'Dipost'=>5,'Ditolak'=>0];
  $c = $order[$cur] ?? 0;
  $s = $order[$step] ?? 0;
  if ($cur === 'Ditolak') return $step === 'Ditolak' ? 'active' : '';
  if ($s === 0) return '';
  if ($c > $s) return 'done';
  if ($c === $s) return 'active';
  return '';
}
?>

<div class="page-header">
  <div>
    <div class="page-title">Lihat Run Gaji</div>
    <div class="page-sub"><?= h($doc['id'] ?? '-') ?> • <span class="badge <?= h(workflow_badge_class($st)) ?>"><?= h(workflow_label($st)) ?></span></div>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="<?= h(url('payroll/worklist')) ?>">Kembali</a>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <div class="wf">
      <div class="wf-step <?= h(wf_step_class($st,'Draf')) ?>">Draf</div>
      <div class="wf-step <?= h(wf_step_class($st,'Untuk Semakan')) ?>">Semak</div>
      <div class="wf-step <?= h(wf_step_class($st,'Untuk Kelulusan')) ?>">Kelulus</div>
      <div class="wf-step <?= h(wf_step_class($st,'Diluluskan')) ?>">Lulus</div>
      <div class="wf-step <?= h(wf_step_class($st,'Dipost')) ?>">Pos</div>
      <?php if ($st === 'Ditolak'): ?>
        <div class="wf-step active">Ditolak</div>
      <?php endif; ?>
    </div>

    <div style="margin-top:12px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
      <?php if ($st === 'Draf' && can_do('create')): ?>
        <form method="post" action="<?= h(url('payroll/view', ['id'=>$id])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="payroll_submit_review">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Hantar untuk Semakan</button>
        </form>
      <?php endif; ?>

      <?php if ($st === 'Untuk Semakan' && can_do('review')): ?>
        <form method="post" action="<?= h(url('payroll/view', ['id'=>$id])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="payroll_submit_approval">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Sahkan Semakan</button>
        </form>
      <?php endif; ?>

      <?php if ($st === 'Untuk Kelulusan' && can_do('approve')): ?>
        <form method="post" action="<?= h(url('payroll/view', ['id'=>$id])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="payroll_approve">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Lulus</button>
        </form>
      <?php endif; ?>

      <?php if ($st === 'Diluluskan' && can_do('post')): ?>
        <form method="post" action="<?= h(url('payroll/view', ['id'=>$id])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="payroll_post">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Pos</button>
        </form>
      <?php endif; ?>

      <?php if (in_array($st, ['Untuk Semakan','Untuk Kelulusan'], true) && can_do('reject')): ?>
        <form method="post" action="<?= h(url('payroll/view', ['id'=>$id])) ?>" style="display:flex; gap:6px; align-items:center;">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="payroll_reject">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <input class="input" name="sebab" placeholder="Sebab tolak" style="max-width:220px;" />
          <button class="btn btn-sm" type="submit">Tolak</button>
        </form>
      <?php endif; ?>

      <?php if ($st === 'Ditolak' && can_do('create')): ?>
        <form method="post" action="<?= h(url('payroll/view', ['id'=>$id])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="payroll_reopen">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-sm" type="submit">Buka Semula</button>
        </form>
      <?php endif; ?>

      <?php if (($doc['gl_journal_id'] ?? '') !== ''): ?>
        <a class="btn btn-sm" href="<?= h(url('gl/journal', ['id' => (string)$doc['gl_journal_id']])) ?>">Jurnal GL (<?= h((string)$doc['gl_journal_id']) ?>)</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="grid cols-2" style="margin-top:14px;">
  <div class="card">
    <div class="card-header"><strong>Maklumat Run</strong></div>
    <div class="card-body">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">ID</div><div class="kv-v"><?= h($doc['id'] ?? '-') ?></div></div>
        <div class="kv-row"><div class="kv-k">Tempoh</div><div class="kv-v"><?= h($doc['tempoh'] ?? '-') ?></div></div>
        <div class="kv-row"><div class="kv-k">Tarikh</div><div class="kv-v"><?= h($doc['tarikh'] ?? '-') ?></div></div>
        <div class="kv-row"><div class="kv-k">Jumlah Kasar</div><div class="kv-v"><?= h(money((float)($doc['jumlah_kasar'] ?? 0))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Potongan</div><div class="kv-v"><?= h(money((float)($doc['potongan'] ?? 0))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Jumlah Bersih</div><div class="kv-v"><?= h(money((float)($doc['jumlah_bersih'] ?? 0))) ?></div></div>
      </div>

      <hr style="border:none; border-top:1px solid var(--border); margin:12px 0;">

      <div class="kv">
        <div class="kv-row"><div class="kv-k">KW</div><div class="kv-v"><?= h(dimensi_label('kw', (string)($dim['kw'] ?? ''))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Jabatan</div><div class="kv-v"><?= h(dimensi_label('jabatan', (string)($dim['jabatan'] ?? ''))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Projek</div><div class="kv-v"><?= h(dimensi_label('projek', (string)($dim['projek'] ?? ''))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Lokasi</div><div class="kv-v"><?= h(dimensi_label('lokasi', (string)($dim['lokasi'] ?? ''))) ?></div></div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><strong>Audit Trail (Dokumen)</strong></div>
    <div class="card-body">
      <?php $trail = $doc['trail'] ?? []; ?>
      <?php if (empty($trail)): ?>
        <div class="muted">Tiada rekod.</div>
      <?php else: ?>
        <table class="table">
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
                <td><?= h($tr['masa'] ?? '-') ?></td>
                <td><?= h($tr['pengguna'] ?? '-') ?></td>
                <td><?= h($tr['peristiwa'] ?? '-') ?></td>
                <td><?= h($tr['catatan'] ?? '-') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</div>
