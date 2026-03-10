<?php
$_SESSION['active_module'] = 'Operasi PBT';

$deptCode = strtoupper(trim((string)($_GET['dept'] ?? '')));
$dept = operasi_dept($deptCode);
if (!$dept) {
  flash('danger', 'Bahagian tidak ditemui.');
  redirect(url('operasi/utama'));
}

// Akses: staf jabatan tersebut (atau Admin Sistem). Pelulus/Pos hanya view.
if (!user_can_access_dept($deptCode) && current_user_role() !== 'Admin Sistem' && !is_council_wide_role()) {
  flash('danger', 'Akses ditolak.');
  redirect(url('operasi/utama'));
}

$groupCode = operasi_group_code_for_dept($deptCode);
$supportsProg = operasi_supports_program_budget($groupCode);

$rows =& operasi_dept_functions_ref($deptCode);

$editId = trim((string)($_GET['edit'] ?? ''));
$editRow = $editId !== '' ? operasi_dept_function_find($deptCode, $editId) : null;

$canEdit = (current_user_role() === 'Admin Sistem' || can_do('review'));

// Untuk dropdown filter
$cats = [];
$secs = [];
foreach ($rows as $r) {
  $cats[] = trim((string)($r['kategori'] ?? ''));
  $secs[] = trim((string)($r['seksyen'] ?? ''));
}
$cats = array_values(array_unique(array_filter($cats, fn($x) => $x !== '')));
$secs = array_values(array_unique(array_filter($secs, fn($x) => $x !== '')));
sort($cats);
sort($secs);

?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/utama')) ?>">← Organisasi</a>
  <a class="tab" href="<?= h(url('operasi/dept', ['dept' => $deptCode])) ?>">Dashboard</a>
  <?php if ($supportsProg): ?>
    <a class="tab" href="<?= h(url('operasi/programs', ['dept' => $deptCode])) ?>">Program & Bajet</a>
  <?php else: ?>
    <a class="tab" href="<?= h(url('operasi/dept_docs', ['dept' => $deptCode])) ?>">Dokumen</a>
  <?php endif; ?>
  <a class="tab is-active" href="<?= h(url('operasi/dept_settings', ['dept' => $deptCode])) ?>">Tetapan Bahagian</a>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($dept['group'] ?? '') ?></span>
</div>

<div class="card card-pad">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start;">
    <div>
      <div class="h2">Tetapan Bahagian — <?= h($dept['name'] ?? $deptCode) ?></div>
      <div class="muted">Konfigurasi <strong>Kategori / Seksyen / Fungsi</strong> untuk digunakan sebagai pilihan dropdown (Program/Dokumen) & submenu.</div>
      <div class="muted" style="margin-top:6px;">Kod: <strong><?= h($deptCode) ?></strong> • Penyedia/Penyemak dalam jabatan • Pelulus/Pos majlis-wide</div>
    </div>
    <div style="text-align:right;">
      <?php if (!$canEdit): ?>
        <span class="badge warn">View sahaja</span>
      <?php else: ?>
        <span class="badge ok">Boleh kemaskini</span>
      <?php endif; ?>
    </div>
  </div>
</div>

<div style="height:12px"></div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-pad">
      <div class="h2" style="margin:0"><?= $editRow ? 'Kemaskini Fungsi' : 'Tambah Fungsi Baharu' ?></div>
      <div class="muted">Minimum: isi <strong>Fungsi</strong>. Kategori/Seksyen boleh kosong (akan dikelaskan sebagai Umum).</div>
    </div>
    <div class="card-pad" style="padding-top:0;">
      <form method="post" action="<?= h(url('action')) ?>" class="stack" style="max-width:760px;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="operasi_dept_function_save">
        <input type="hidden" name="dept" value="<?= h($deptCode) ?>">
        <?php if ($editRow): ?>
          <input type="hidden" name="id" value="<?= h((string)($editRow['id'] ?? '')) ?>">
        <?php endif; ?>

        <div class="grid cols-2">
          <div>
            <label>Kategori</label>
            <input <?= $canEdit ? '' : 'disabled' ?> type="text" name="kategori" placeholder="Contoh: Operasi" value="<?= h((string)($editRow['kategori'] ?? '')) ?>">
          </div>
          <div>
            <label>Seksyen</label>
            <input <?= $canEdit ? '' : 'disabled' ?> type="text" name="seksyen" placeholder="Contoh: Pemeriksaan" value="<?= h((string)($editRow['seksyen'] ?? '')) ?>">
          </div>
        </div>

        <div>
          <label>Fungsi</label>
          <input <?= $canEdit ? '' : 'disabled' ?> type="text" name="fungsi" placeholder="Contoh: Pemeriksaan & penggredan premis makanan" value="<?= h((string)($editRow['fungsi'] ?? '')) ?>">
        </div>

        <div style="display:flex; gap:10px; align-items:center; justify-content:space-between; flex-wrap:wrap;">
          <label style="display:flex; gap:8px; align-items:center; margin:0;">
            <input <?= $canEdit ? '' : 'disabled' ?> type="checkbox" name="aktif" value="1" <?= (($editRow === null) || (($editRow['aktif'] ?? true) ? true : false)) ? 'checked' : '' ?>>
            <span>Aktif</span>
          </label>

          <div style="display:flex; gap:8px; align-items:center;">
            <?php if ($editRow): ?>
              <a class="btn btn-outline-secondary btn-sm" href="<?= h(url('operasi/dept_settings', ['dept'=>$deptCode])) ?>">Batal</a>
            <?php endif; ?>
            <button class="btn btn-primary btn-sm" <?= $canEdit ? '' : 'disabled' ?> type="submit">Simpan</button>
          </div>
        </div>

        <div class="small-note">Tip: Kategori/Seksyen akan digunakan untuk <strong>grouping</strong> di dropdown Select2 & menu.</div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-pad">
      <div class="h2" style="margin:0">Senarai Fungsi Bahagian</div>
      <div class="muted">Digunakan oleh Program/Dokumen. Tukar <strong>Aktif</strong> untuk sembunyikan sementara.</div>
    </div>
    <div class="card-pad" style="padding-top:0;">
      <?php
        table_toolbar([
          'table_id' => 'tbl-fx',
          'filters' => [
            ['label' => 'Kategori', 'column' => 1, 'type' => 'select', 'options' => array_merge([''], $cats)],
            ['label' => 'Seksyen', 'column' => 2, 'type' => 'select', 'options' => array_merge([''], $secs)],
            ['label' => 'Aktif', 'column' => 4, 'type' => 'select', 'options' => ['', 'Ya', 'Tidak']],
          ],
        ]);
      ?>

      <div class="table-wrap">
        <table id="tbl-fx" class="table">
          <thead>
            <tr>
              <th style="width:140px">ID</th>
              <th>Kategori</th>
              <th>Seksyen</th>
              <th>Fungsi</th>
              <th style="width:90px">Aktif</th>
              <th style="width:170px">Tindakan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><strong><?= h((string)($r['id'] ?? '')) ?></strong></td>
                <td><?= h((string)($r['kategori'] ?? '')) ?></td>
                <td><?= h((string)($r['seksyen'] ?? '')) ?></td>
                <td><?= h((string)($r['fungsi'] ?? '')) ?></td>
                <td>
                  <?= (($r['aktif'] ?? true) ? '<span class="badge ok">Ya</span>' : '<span class="badge">Tidak</span>') ?>
                </td>
                <td>
                  <a class="btn btn-sm" href="<?= h(url('operasi/dept_settings', ['dept'=>$deptCode, 'edit'=>(string)($r['id'] ?? '')])) ?>">Edit</a>
                  <form method="post" action="<?= h(url('action')) ?>" style="display:inline" onsubmit="return confirm('Padam fungsi ini?')">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="operasi_dept_function_delete">
                    <input type="hidden" name="dept" value="<?= h($deptCode) ?>">
                    <input type="hidden" name="id" value="<?= h((string)($r['id'] ?? '')) ?>">
                    <button class="btn btn-danger btn-sm" <?= $canEdit ? '' : 'disabled' ?> type="submit">Padam</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
