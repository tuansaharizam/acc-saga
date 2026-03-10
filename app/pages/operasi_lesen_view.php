<?php
ensure_module('licensing');
$t = current_tenant();
$id = (string)($_GET['id'] ?? '');

$doc = null;
foreach (($t['licences'] ?? []) as $l) {
  if ((string)($l['ruj'] ?? '') === $id) { $doc = $l; break; }
}

if (!$doc) {
  echo '<div class="card card-pad"><div class="h2">Rekod tidak ditemui</div><div class="muted">Sila kembali ke senarai.</div><div style="height:10px"></div><a class="btn btn-sm" href="' . h(url('operasi/lesen')) . '">Kembali</a></div>';
  return;
}

$status = (string)($doc['status'] ?? 'Draf');
$role = current_user_role();
$badge = workflow_badge_class($status);

$stepPreparedDone = true;
$stepReviewedDone = !empty($doc['disemak_oleh']);
$stepApprovedDone = !empty($doc['dilulus_oleh']);
$stepPostedDone = !empty($doc['dipos_oleh']);

// Cari invois AR yang dijana (jika dipos)
$arRef = null;
foreach (($t['ar_invoices'] ?? []) as $inv) {
  if (($inv['sumber'] ?? '') === $id) { $arRef = $inv; break; }
}
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/lesen')) ?>">← Senarai</a>
  <a class="tab is-active" href="<?= h(url('operasi/lesen_view', ['id' => $id])) ?>">Permohonan</a>
  <a class="tab" href="<?= h(url('ar/worklist')) ?>">AR</a>
  <a class="tab" href="<?= h(url('cash/worklist')) ?>">Buku Tunai</a>
</div>

<div class="card">
  <div class="card-pad" style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap;">
    <div>
      <div class="h2">Permohonan Lesen</div>
      <div class="muted">Rujukan: <strong><?= h($doc['ruj'] ?? '-') ?></strong> • Pemohon: <strong><?= h($doc['pemohon'] ?? '-') ?></strong></div>
    </div>
    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
      <span class="badge <?= h($badge) ?>"><?= h(workflow_label($status)) ?></span>
      <a class="btn btn-sm" href="<?= h(url('operasi/lesen')) ?>">Kembali</a>
    </div>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <div class="wf">
      <div class="wf-step done">
        <div class="wf-dot"></div>
        <div class="wf-title">Penyedia</div>
        <div class="wf-meta muted"><?= h(($doc['disedia_oleh'] ?? '-') ?: '-') ?><?= !empty($doc['disedia_pada']) ? ' • ' . h($doc['disedia_pada']) : '' ?></div>
      </div>

      <div class="wf-line"></div>

      <div class="wf-step <?= $stepReviewedDone ? 'done' : ($status === 'Untuk Semakan' ? 'active' : '') ?>">
        <div class="wf-dot"></div>
        <div class="wf-title">Penyemak</div>
        <div class="wf-meta muted"><?= h(($doc['disemak_oleh'] ?? '-') ?: '-') ?><?= !empty($doc['disemak_pada']) ? ' • ' . h($doc['disemak_pada']) : '' ?></div>
      </div>

      <div class="wf-line"></div>

      <div class="wf-step <?= $stepApprovedDone ? 'done' : ($status === 'Untuk Kelulusan' ? 'active' : '') ?>">
        <div class="wf-dot"></div>
        <div class="wf-title">Pelulus</div>
        <div class="wf-meta muted"><?= h(($doc['dilulus_oleh'] ?? '-') ?: '-') ?><?= !empty($doc['dilulus_pada']) ? ' • ' . h($doc['dilulus_pada']) : '' ?></div>
      </div>

      <div class="wf-line"></div>

      <div class="wf-step <?= $stepPostedDone ? 'done' : ($status === 'Diluluskan' ? 'active' : '') ?>">
        <div class="wf-dot"></div>
        <div class="wf-title">Pos</div>
        <div class="wf-meta muted"><?= h(($doc['dipos_oleh'] ?? '-') ?: '-') ?><?= !empty($doc['dipos_pada']) ? ' • ' . h($doc['dipos_pada']) : '' ?></div>
      </div>
    </div>

    <div style="height:12px"></div>

    <div class="grid cols-2">
      <div class="card card-pad" style="background:transparent; box-shadow:none; border:1px dashed var(--border);">
        <div class="h2">Butiran</div>
        <div class="hr"></div>
        <div class="form-row">
          <div class="col-6"><div class="label">Jenis</div><input class="input" value="<?= h($doc['jenis'] ?? '-') ?>" disabled></div>
          <div class="col-6"><div class="label">Tarikh</div><input class="input" value="<?= h($doc['tarikh'] ?? '-') ?>" disabled></div>
          <div class="col-6"><div class="label">Jabatan</div><input class="input" value="<?= h($doc['jabatan'] ?? '-') ?>" disabled></div>
          <div class="col-6"><div class="label">Lokasi</div><input class="input" value="<?= h($doc['lokasi'] ?? '-') ?>" disabled></div>
          <div class="col-6"><div class="label">Jumlah (RM)</div><input class="input" value="<?= h(money((float)($doc['jumlah'] ?? 0))) ?>" disabled></div>
          <div class="col-6"><div class="label">Peranan semasa</div><input class="input" value="<?= h($role) ?>" disabled></div>
        </div>
      </div>

      <div class="card card-pad" style="background:transparent; box-shadow:none; border:1px dashed var(--border);">
        <div class="h2">Tindakan</div>
        <div class="hr"></div>

        <?php if ($status === 'Draf' && in_array($role, ['Penyedia','Admin Sistem'], true)): ?>
          <form method="post" action="<?= h(url('operasi/lesen_view', ['id' => $id])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
            <input type="hidden" name="action" value="licence_submit_review" />
            <input type="hidden" name="id" value="<?= h($id) ?>" />
            <button class="btn btn-primary btn-sm" type="submit">Hantar untuk semakan</button>
            <span class="muted">Draf → Untuk Semakan</span>
          </form>
        <?php elseif ($status === 'Untuk Semakan' && in_array($role, ['Penyemak','Admin Sistem'], true)): ?>
          <form method="post" action="<?= h(url('operasi/lesen_view', ['id' => $id])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
            <input type="hidden" name="action" value="licence_submit_approval" />
            <input type="hidden" name="id" value="<?= h($id) ?>" />
            <button class="btn btn-primary btn-sm" type="submit">Sahkan & hantar pelulus</button>
          </form>

          <div style="height:8px"></div>
          <form method="post" action="<?= h(url('operasi/lesen_view', ['id' => $id])) ?>" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
            <input type="hidden" name="action" value="licence_reject" />
            <input type="hidden" name="id" value="<?= h($id) ?>" />
            <input class="input" name="sebab" placeholder="Sebab tolak" style="width:220px;" />
            <button class="btn btn-danger btn-sm" type="submit">Tolak</button>
          </form>

        <?php elseif ($status === 'Untuk Kelulusan' && in_array($role, ['Pelulus','Admin Sistem'], true)): ?>
          <form method="post" action="<?= h(url('operasi/lesen_view', ['id' => $id])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
            <input type="hidden" name="action" value="licence_approve" />
            <input type="hidden" name="id" value="<?= h($id) ?>" />
            <button class="btn btn-primary btn-sm" type="submit">Lulus</button>
          </form>

          <div style="height:8px"></div>
          <form method="post" action="<?= h(url('operasi/lesen_view', ['id' => $id])) ?>" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
            <input type="hidden" name="action" value="licence_reject" />
            <input type="hidden" name="id" value="<?= h($id) ?>" />
            <input class="input" name="sebab" placeholder="Sebab tolak" style="width:220px;" />
            <button class="btn btn-danger btn-sm" type="submit">Tolak</button>
          </form>

        <?php elseif ($status === 'Diluluskan' && in_array($role, ['Pelulus','Admin Sistem'], true)): ?>
          <form method="post" action="<?= h(url('operasi/lesen_view', ['id' => $id])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
            <input type="hidden" name="action" value="licence_post" />
            <input type="hidden" name="id" value="<?= h($id) ?>" />
            <button class="btn btn-primary btn-sm" type="submit">Pos (jana AR)</button>
            <span class="muted">Diluluskan → Dipost</span>
          </form>
        <?php elseif ($status === 'Ditolak' && in_array($role, ['Penyedia','Admin Sistem'], true)): ?>
          <div class="badge danger">Ditolak</div>
          <div class="small-note">Sebab: <?= h($doc['ditolak_sebab'] ?? '-') ?></div>
          <div style="height:8px"></div>
          <form method="post" action="<?= h(url('operasi/lesen_view', ['id' => $id])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
            <input type="hidden" name="action" value="licence_reopen" />
            <input type="hidden" name="id" value="<?= h($id) ?>" />
            <button class="btn btn-primary btn-sm" type="submit">Buka semula (Draf)</button>
          </form>
        <?php elseif ($status === 'Dipost'): ?>
          <span class="badge ok">Dipost</span>
          <span class="muted">Rekod selesai (mock).</span>
          <?php if ($arRef): ?>
            <div style="height:8px"></div>
            <div class="small-note">Invois AR dijana: <strong><?= h($arRef['id'] ?? '-') ?></strong> • Jumlah: <?= h(money((float)($arRef['jumlah'] ?? 0))) ?></div>
            <a class="btn btn-sm" href="<?= h(url('ar/worklist')) ?>">Buka AR</a>
          <?php endif; ?>
        <?php else: ?>
          <span class="muted">Tiada tindakan untuk peranan <strong><?= h($role) ?></strong> pada status ini.</span>
        <?php endif; ?>

      </div>
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Jejak audit (UI)</div>
    <div class="muted">Trail disimpan dalam session (mock).</div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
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
          <?php foreach (array_reverse($doc['trail'] ?? []) as $tr): ?>
            <tr>
              <td><?= h($tr['masa'] ?? '-') ?></td>
              <td><?= h($tr['pengguna'] ?? '-') ?></td>
              <td><?= h($tr['peristiwa'] ?? '-') ?></td>
              <td><?= h($tr['catatan'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
