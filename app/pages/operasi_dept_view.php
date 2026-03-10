<?php
$t = current_tenant();

$deptCode = strtoupper(trim((string)($_GET['dept'] ?? '')));
$id = trim((string)($_GET['id'] ?? ''));

if ($id === '') {
  flash('danger', 'ID dokumen tidak sah.');
  redirect(url('operasi/utama'));
}

$docs = $t['operasi_docs'] ?? [];
$idx = null;
$doc = null;
foreach ($docs as $i => $d) {
  if ((string)($d['id'] ?? '') === $id) { $idx = $i; $doc = $d; break; }
}
if ($doc === null) {
  flash('danger', 'Dokumen tidak ditemui.');
  redirect(url('operasi/utama'));
}

$docDept = strtoupper((string)($doc['dept'] ?? ''));
if ($deptCode === '') $deptCode = $docDept;

$dept = operasi_dept($docDept);
if (!$dept) {
  $dept = ['name' => $docDept, 'group' => ''];
}

if (!user_can_access_dept($docDept) && !is_council_wide_role()) {
  flash('danger', 'Akses ditolak: jabatan tidak sepadan dengan profil anda.');
  redirect(url('operasi/utama'));
}

$groupCode = operasi_group_code_for_dept($docDept);
$supportsProg = operasi_supports_program_budget($groupCode);

$status = (string)($doc['status'] ?? 'Draf');
$role = current_user_role();

// Stepper ringkas
$steps = [
  ['label' => 'Penyedia (Jabatan)', 'done' => !empty($doc['disedia_pada'] ?? '')],
  ['label' => 'Penyemak (Jabatan)', 'done' => !empty($doc['disemak_pada'] ?? '')],
  ['label' => 'Pelulus (Majlis)', 'done' => !empty($doc['dilulus_pada'] ?? '')],
  ['label' => 'Pos (Majlis)', 'done' => !empty($doc['dipos_pada'] ?? '')],
];

?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/dept_docs', ['dept' => $docDept])) ?>">← Dokumen</a>
  <a class="tab" href="<?= h(url('operasi/dept', ['dept' => $docDept])) ?>">Dashboard</a>
  <?php if ($supportsProg): ?>
    <a class="tab" href="<?= h(url('operasi/programs', ['dept' => $docDept])) ?>">Program & Bajet</a>
    <a class="tab" href="<?= h(url('operasi/perb_budget', ['group' => $groupCode])) ?>">Ringkasan Bajet</a>
  <?php endif; ?>
  <a class="tab" href="<?= h(url('operasi/utama')) ?>">Organisasi</a>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($dept['group'] ?? '') ?></span>
</div>

<div class="card card-pad">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start;">
    <div>
      <div class="h2">Dokumen Operasi: <?= h($id) ?></div>
      <div class="muted"><?= h($dept['name'] ?? $docDept) ?> • Kod: <strong><?= h($docDept) ?></strong></div>
      <div style="margin-top:6px">Status: <?= workflow_badge($status) ?></div>
    </div>
    <div style="text-align:right">
      <div class="muted">Impak</div>
      <div class="h2" style="margin:0"><?= h((string)($doc['impak'] ?? 'Tiada')) ?> • <?= h(money((float)($doc['jumlah'] ?? 0))) ?></div>
    </div>
  </div>

  <div class="hr"></div>

  <div style="display:flex; gap:8px; flex-wrap:wrap;">
    <?php foreach ($steps as $s): ?>
      <span class="badge <?= $s['done'] ? 'ok' : 'info' ?>"><?= h((string)$s['label']) ?></span>
    <?php endforeach; ?>
  </div>

  <div style="height:12px"></div>

  <div class="grid cols-2">
    <div>
      <div class="muted">Fungsi</div>
      <div><strong><?= h((string)($doc['fungsi'] ?? '-')) ?></strong></div>
      <div style="height:10px"></div>
      <div class="muted">Tarikh</div>
      <div><?= h((string)($doc['tarikh'] ?? '-')) ?></div>
      <div style="height:10px"></div>
      <div class="muted">Pihak berkaitan</div>
      <div><?= h((string)($doc['pihak'] ?? '-')) ?></div>
      <div style="height:10px"></div>
      <div class="muted">Catatan</div>
      <div><?= h((string)($doc['catatan'] ?? '-')) ?></div>
    </div>
    <div>
      <div class="muted">Kod Hasil</div>
      <div><?= h((string)($doc['kod_hasil'] ?? '-')) ?></div>
      <div style="height:10px"></div>
      <div class="muted">Kod Belanja</div>
      <div><?= h((string)($doc['kod_belanja'] ?? '-')) ?></div>
      <div style="height:10px"></div>
      <div class="muted">Dimensi</div>
      <div style="display:flex; gap:6px; flex-wrap:wrap;">
        <span class="badge">KW: <?= h((string)($doc['kw'] ?? '-')) ?></span>
        <span class="badge">Jab: <?= h((string)($doc['jabatan'] ?? '-')) ?></span>
        <span class="badge">Projek: <?= h((string)($doc['projek'] ?? '-')) ?></span>
        <span class="badge">Lokasi: <?= h((string)($doc['lokasi'] ?? '-')) ?></span>
      </div>
      <div style="height:10px"></div>
      <div class="muted">Rujukan perakaunan (jika Dipost)</div>
      <div>
        <?php if (!empty($doc['ref_ar'] ?? '')): ?>
          <span class="badge ok">AR: <?= h((string)$doc['ref_ar']) ?></span>
        <?php endif; ?>
        <?php if (!empty($doc['ref_ap'] ?? '')): ?>
          <span class="badge ok">AP: <?= h((string)$doc['ref_ap']) ?></span>
        <?php endif; ?>
        <?php if (empty($doc['ref_ar'] ?? '') && empty($doc['ref_ap'] ?? '')): ?>
          <span class="muted">—</span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="hr"></div>

  <div>
    <div class="h2">Tindakan</div>
    <div class="muted">Paparan tindakan mengikut peranan & status.</div>
    <div style="height:10px"></div>

    <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-start;">
      <?php if ($status === 'Draf' && $role === 'Penyedia' && user_can_access_dept($docDept)): ?>
        <form method="post" action="<?= h(url('action')) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="operasi_submit_review">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Hantar untuk Semakan</button>
        </form>
      <?php endif; ?>

      <?php if ($status === 'Untuk Semakan' && $role === 'Penyemak' && user_can_access_dept($docDept)): ?>
        <form method="post" action="<?= h(url('action')) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="operasi_submit_approval">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Sahkan & Hantar Pelulus</button>
        </form>
      <?php endif; ?>

      <?php if ($status === 'Untuk Kelulusan' && $role === 'Pelulus'): ?>
        <form method="post" action="<?= h(url('action')) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="operasi_approve">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Lulus</button>
        </form>
      <?php endif; ?>

      <?php if ($status === 'Diluluskan' && $role === 'Pegawai Pos'): ?>
        <form method="post" action="<?= h(url('action')) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="operasi_post">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-primary btn-sm" type="submit">Pos (Jana transaksi)</button>
        </form>
      <?php endif; ?>

      <?php if ($status === 'Ditolak' && $role === 'Penyedia' && user_can_access_dept($docDept)): ?>
        <form method="post" action="<?= h(url('action')) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="operasi_reopen">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <button class="btn btn-sm" type="submit">Buka Semula (Kembali ke Draf)</button>
        </form>
      <?php endif; ?>

      <?php
        $allowReject = false;
        if ($role === 'Admin Sistem') $allowReject = true;
        if ($status === 'Untuk Semakan' && $role === 'Penyemak' && user_can_access_dept($docDept)) $allowReject = true;
        if ($status === 'Untuk Kelulusan' && $role === 'Pelulus') $allowReject = true;
      ?>
      <?php if ($allowReject): ?>
        <form method="post" action="<?= h(url('action')) ?>" class="stack" style="min-width:280px;">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="operasi_reject">
          <input type="hidden" name="id" value="<?= h($id) ?>">
          <label>Sebab Tolak</label>
          <input type="text" name="sebab" placeholder="Ringkas (wajib)" required>
          <button class="btn btn-danger btn-sm" type="submit">Tolak</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<div style="height:12px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Audit Trail</div>
    <div class="muted">Jejak aktiviti pengguna (mock, session-based).</div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <?php
      table_toolbar([
        'table_id' => 'tbl-trail',
        'filters' => [
          ['label' => 'Pengguna', 'column' => 1],
        ],
        'quick' => [
          ['text' => 'Kembali', 'href' => url('operasi/dept_docs', ['dept' => $docDept]), 'class' => 'ghost'],
        ],
      ]);
    ?>
    <div class="table-wrap">
      <table id="tbl-trail" class="table">
        <thead>
          <tr>
            <th>Masa</th>
            <th>Pengguna</th>
            <th>Peristiwa</th>
            <th>Catatan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (($doc['trail'] ?? []) as $tr): ?>
            <tr>
              <td><?= h((string)($tr['masa'] ?? '')) ?></td>
              <td><?= h((string)($tr['pengguna'] ?? '')) ?></td>
              <td><?= h((string)($tr['peristiwa'] ?? '')) ?></td>
              <td><?= h((string)($tr['catatan'] ?? '')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
