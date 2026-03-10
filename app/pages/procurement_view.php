<?php
ensure_module('procurement');
$_SESSION['active_module'] = 'Perolehan';

$t = current_tenant();
$role = current_user_role();
$id = (string)($_GET['id'] ?? '');

$doc = null;
foreach (($t['procurement_pr'] ?? []) as $d) {
  if (($d['id'] ?? '') === $id) { $doc = $d; break; }
}
if (!$doc) {
  flash('danger', 'PR tidak ditemui.');
  redirect(url('procurement/worklist'));
}

$st = (string)($doc['status'] ?? '');
$dim = $doc['dimensi'] ?? ['kw'=>'','jabatan'=>'','projek'=>'','lokasi'=>''];
$programId = (string)($doc['program_id'] ?? '');

// Gating: PR di bawah Program memerlukan Kebenaran Belanja.
if ($programId !== '') {
  guard_program_perolehan($programId);
}

$programTitle = (string)($doc['program_title'] ?? '');
$jenisPerolehan = (string)($doc['jenis_perolehan'] ?? '');
$jenisPerolehanSar = (string)($doc['jenis_perolehan_saranan'] ?? '');
$bc = $doc['budget_check'] ?? null;
$bakiNow = null;
if ($programId !== '') {
  $bakiNow = (float)operasi_program_remaining($programId);
}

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
    <div class="page-title">Lihat PR</div>
    <div class="page-sub"><?= h($doc['id'] ?? '-') ?> • Status: <span class="badge <?= h(workflow_badge_class($st)) ?>"><?= h(workflow_label($st)) ?></span></div>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="<?= h(url('procurement/worklist')) ?>">Kembali</a>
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
        <form method="post" action="<?= h(url('procurement/view', ['id'=>$id])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="procurement_submit_review">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Hantar untuk Semakan</button>
        </form>
      <?php endif; ?>

      <?php if ($st === 'Untuk Semakan' && can_do('review')): ?>
        <form method="post" action="<?= h(url('procurement/view', ['id'=>$id])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="procurement_submit_approval">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Sahkan Semakan</button>
        </form>
      <?php endif; ?>

      <?php if ($st === 'Untuk Kelulusan' && can_do('approve')): ?>
        <form method="post" action="<?= h(url('procurement/view', ['id'=>$id])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="procurement_approve">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Lulus</button>
        </form>
      <?php endif; ?>

      <?php if ($st === 'Diluluskan' && can_do('post')): ?>
        <form method="post" action="<?= h(url('procurement/view', ['id'=>$id])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="procurement_post">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Pos</button>
        </form>
      <?php endif; ?>

      <?php if (in_array($st, ['Untuk Semakan','Untuk Kelulusan'], true) && can_do('reject')): ?>
        <form method="post" action="<?= h(url('procurement/view', ['id'=>$id])) ?>" style="display:flex; gap:6px; align-items:center;">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="procurement_reject">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <input class="input" name="sebab" placeholder="Sebab tolak" style="max-width:220px;" />
          <button class="btn btn-sm" type="submit">Tolak</button>
        </form>
      <?php endif; ?>

      <?php if ($st === 'Ditolak' && can_do('create')): ?>
        <form method="post" action="<?= h(url('procurement/view', ['id'=>$id])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="procurement_reopen">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-sm" type="submit">Buka Semula</button>
        </form>
      <?php endif; ?>

      <?php if (($doc['ap_bill_id'] ?? '') !== ''): ?>
        <a class="btn btn-sm" href="<?= h(url('ap/worklist')) ?>">Lihat AP (<?= h($doc['ap_bill_id']) ?>)</a>
      <?php endif; ?>

      <?php if ($programId !== ''): ?>
        <a class="btn btn-sm" href="<?= h(url('procurement/iklan', ['program'=>$programId])) ?>">Iklan (Program)</a>
        <a class="btn btn-sm" href="<?= h(url('procurement/pembida', ['program'=>$programId])) ?>">Pembida (Program)</a>
        <a class="btn btn-sm" href="<?= h(url('procurement/anugerah', ['program'=>$programId])) ?>">Anugerah (Program)</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="grid cols-2" style="margin-top:14px;">
  <div class="card">
    <div class="card-header"><strong>Maklumat PR</strong></div>
    <div class="card-body">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">ID</div><div class="kv-v"><?= h($doc['id'] ?? '-') ?></div></div>
        <div class="kv-row"><div class="kv-k">Tarikh</div><div class="kv-v"><?= h($doc['tarikh'] ?? '-') ?></div></div>
        <div class="kv-row"><div class="kv-k">Jenis</div><div class="kv-v"><?= h($doc['jenis'] ?? '-') ?></div></div>
        <div class="kv-row"><div class="kv-k">Jenis Perolehan</div><div class="kv-v">
          <?php if ($jenisPerolehan === ''): ?>
            <span class="muted">—</span>
          <?php else: ?>
            <strong><?= h($jenisPerolehan) ?></strong>
          <?php endif; ?>
          <?php if ($jenisPerolehanSar !== '' && $jenisPerolehanSar !== $jenisPerolehan): ?>
            <div class="small-note">Cadangan sistem: <?= h($jenisPerolehanSar) ?></div>
          <?php endif; ?>
        </div></div>
        <div class="kv-row"><div class="kv-k">Perihal</div><div class="kv-v"><?= h($doc['perihal'] ?? '-') ?></div></div>
        <div class="kv-row"><div class="kv-k">Jumlah</div><div class="kv-v"><?= h(money((float)($doc['jumlah'] ?? 0))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Program</div><div class="kv-v">
          <?php if ($programId === ''): ?>
            <span class="muted">—</span>
          <?php else: ?>
            <a href="<?= h(url('operasi/program_view', ['id'=>$programId])) ?>"><strong><?= h($programId) ?></strong></a>
            <?php if ($programTitle !== ''): ?><div class="muted" style="margin-top:2px;"><?= h($programTitle) ?></div><?php endif; ?>
            <?php if (is_array($bc) && !empty($bc['flag'])): ?>
              <div style="margin-top:6px;"><span class="badge danger">Over Bajet</span></div>
            <?php else: ?>
              <div style="margin-top:6px;"><span class="badge ok">Semak Bajet OK</span></div>
            <?php endif; ?>
            <?php if ($bakiNow !== null): ?>
              <div class="muted" style="margin-top:4px;">Baki bajet (selepas komitmen): <?= h(money($bakiNow)) ?></div>
            <?php endif; ?>
          <?php endif; ?>
        </div></div>
      </div>
      <hr style="border:none; border-top:1px solid var(--border); margin:12px 0;">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">KW</div><div class="kv-v"><?= h(dimensi_label('kw', (string)($dim['kw'] ?? ''))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Jabatan</div><div class="kv-v"><?= h(dimensi_label('jabatan', (string)($dim['jabatan'] ?? ''))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Projek</div><div class="kv-v"><?= h(dimensi_label('projek', (string)($dim['projek'] ?? ''))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Lokasi</div><div class="kv-v"><?= h(dimensi_label('lokasi', (string)($dim['lokasi'] ?? ''))) ?></div></div>
      </div>

      <?php if (($doc['dimensi_source'] ?? '') === 'program'): ?>
        <div class="alert info" style="margin-top:10px;">
          Dimensi untuk PR ini <strong>dibawa daripada Program</strong> (anda tidak perlu isi dimensi semula semasa cipta PR di bawah Program).
        </div>
      <?php endif; ?>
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
