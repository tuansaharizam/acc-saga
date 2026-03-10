<?php
$_SESSION['active_module'] = 'Operasi PBT';

$t = current_tenant();
$id = trim((string)($_GET['id'] ?? ''));

if ($id === '') {
  flash('danger', 'ID program tidak sah.');
  redirect(url('operasi/utama'));
}

$program = operasi_program_get($id);
if (!$program) {
  flash('danger', 'Program tidak ditemui.');
  redirect(url('operasi/utama'));
}

$dept = strtoupper((string)($program['dept'] ?? ''));
$deptObj = operasi_dept($dept);
$deptLabel = operasi_dept_label($dept);
$groupCode = operasi_group_code_for_dept($dept);
$groupName = operasi_group_name_for_dept($dept);

if (!user_can_access_dept($dept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
  flash('danger', 'Akses ditolak: bahagian tidak sepadan dengan profil anda.');
  redirect(url('operasi/utama'));
}

$eligible = operasi_program_budget_ready($program);
$kbRaw = $eligible ? operasi_program_kebenaran_status($program) : 'Belum Layak';
$kbLbl = operasi_kebenaran_label($kbRaw);
$kbCls = operasi_kebenaran_badge_class($kbRaw);

$role = current_user_role();
$canApprove = (can_do('approve') && ($role === 'Pelulus' || $role === 'Admin Sistem'));
$tot = operasi_program_totals($program);

$opts = [
  '' => '— Pilih —',
  'YDP' => 'YDP',
  'SU' => 'SU',
  'Ketua Jabatan' => 'Ketua Jabatan',
  'Jawatankuasa Kewangan' => 'Jawatankuasa Kewangan',
  'Mesyuarat Ahli Majlis' => 'Mesyuarat Ahli Majlis',
];
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/utama')) ?>">← Organisasi</a>
  <a class="tab" href="<?= h(url('operasi/dept', ['dept'=>$dept])) ?>">Dashboard Jabatan</a>
  <a class="tab" href="<?= h(url('operasi/programs', ['dept'=>$dept])) ?>">Program &amp; Bajet</a>
  <a class="tab" href="<?= h(url('operasi/perb_budget', ['group'=>$groupCode])) ?>">Ringkasan Bajet</a>
  <a class="tab is-active" href="<?= h(url('operasi/kebenaran_belanja', ['dept'=>$dept])) ?>">Kebenaran Belanja</a>
  <a class="tab" href="<?= h(url('operasi/dept_perolehan', ['dept'=>$dept])) ?>">Perolehan</a>
  <a class="tab" href="<?= h(url('operasi/dept_transaksi', ['dept'=>$dept])) ?>">Transaksi</a>
  <a class="tab" href="<?= h(url('operasi/dept_laporan', ['dept'=>$dept])) ?>">Laporan</a>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($groupName) ?></span>
</div>

<div class="card card-pad">
  <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start;">
    <div>
      <div class="h2">Kelulusan Kebenaran Belanja</div>
      <div class="muted">
        Program: <strong><?= h($id) ?></strong> • <?= h($deptLabel) ?> (<?= h($dept) ?>)
      </div>
      <div style="margin-top:8px;">
        Status Program:
        <span class="badge <?= h(workflow_badge_class((string)($program['status'] ?? ''))) ?>">
          <?= h(workflow_label((string)($program['status'] ?? ''))) ?>
        </span>
        &nbsp; • &nbsp;
        Status Kebenaran:
        <span class="badge <?= h($kbCls) ?>"><?= h($kbLbl) ?></span>
      </div>
    </div>
    <div style="text-align:right">
      <a class="btn btn-outline-primary btn-sm" href="<?= h(url('operasi/program_view', ['id'=>$id])) ?>">Lihat Program</a>
    </div>
  </div>

  <div class="hr"></div>

  <?php if (!$eligible): ?>
    <div class="alert info">
      Program ini <strong>Belum layak</strong> untuk kebenaran belanja. Pastikan:
      <strong>Program Dipost</strong> + Bajet belanja wujud + Semua item bajet/hasil telah disahkan (per line).
    </div>
  <?php else: ?>
    <div class="grid cols-4" style="margin-top:6px;">
      <div class="kpi-card card-pad">
        <div class="kpi-title">Bajet Mohon (Belanja)</div>
        <div class="kpi-value"><?= h(money((float)($tot['bajet'] ?? 0))) ?></div>
      </div>
      <div class="kpi-card card-pad">
        <div class="kpi-title">Komitmen PR</div>
        <div class="kpi-value"><?= h(money((float)($tot['komitmen'] ?? 0))) ?></div>
      </div>
      <div class="kpi-card card-pad">
        <div class="kpi-title">Belanja Sebenar</div>
        <div class="kpi-value"><?= h(money((float)($tot['belanja'] ?? 0))) ?></div>
      </div>
      <div class="kpi-card card-pad">
        <div class="kpi-title">Baki (Aktif)</div>
        <div class="kpi-value"><?= h(money((float)($tot['baki'] ?? 0))) ?></div>
      </div>
    </div>

    <div style="height:12px"></div>

    <div class="card" style="border:1px dashed #e5e7eb;">
      <div class="card-body">
        <div class="h2" style="margin-top:0;">Butiran Permohonan</div>

        <div class="grid cols-2" style="align-items:start;">
          <div>
            <div class="muted">Dimohon oleh</div>
            <div><strong><?= h((string)($program['kb_dimohon_oleh'] ?? '-')) ?></strong></div>
            <div class="muted" style="margin-top:6px;">Tarikh dimohon</div>
            <div><?= h((string)($program['kb_dimohon_pada'] ?? '-')) ?></div>
          </div>
          <div>
            <div class="muted">Dilulus/Disemak oleh</div>
            <div><strong><?= h((string)($program['kb_dilulus_oleh'] ?? '-')) ?></strong></div>
            <div class="muted" style="margin-top:6px;">Tarikh tindakan</div>
            <div><?= h((string)($program['kb_dilulus_pada'] ?? '-')) ?></div>
          </div>
        </div>

        <?php if ($kbRaw === 'Diluluskan'): ?>
          <div class="hr"></div>
          <div class="grid cols-2">
            <div>
              <div class="muted">Kelulusan belanja oleh</div>
              <div><strong><?= h((string)($program['kb_oleh'] ?? '-')) ?></strong></div>
            </div>
            <div>
              <div class="muted">Catatan kelulusan</div>
              <div><?= nl2br(h((string)($program['kb_catatan'] ?? '-'))) ?></div>
            </div>
          </div>
        <?php elseif ($kbRaw === 'Ditolak'): ?>
          <div class="hr"></div>
          <div class="alert danger">
            <strong>Ditolak:</strong> <?= nl2br(h((string)($program['kb_catatan'] ?? ''))) ?>
          </div>
        <?php endif; ?>

      </div>
    </div>

    <?php if ($kbRaw === 'Untuk Kelulusan' && $canApprove): ?>
      <div style="height:12px"></div>
      <div class="card">
        <div class="card-header">
          <div><strong>Tindakan Pelulus (Majlis)</strong></div>
          <div class="muted">Pilih kaedah kelulusan & masukkan catatan (jika perlu).</div>
        </div>
        <div class="card-body">
          <form method="post" action="<?= h(url('action')) ?>">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="operasi_kb_approve">
            <input type="hidden" name="id" value="<?= h($id) ?>">

            <div class="grid cols-2" style="align-items:start;">
              <div>
                <label class="label">Kelulusan belanja oleh</label>
                <select class="select2" name="oleh" required>
                  <?php foreach ($opts as $k => $v): ?>
                    <option value="<?= h($k) ?>"><?= h($v) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="muted" style="margin-top:6px;">Contoh: kelulusan dibuat melalui mesyuarat/JK/pegawai.</div>
              </div>
              <div>
                <label class="label">Catatan kelulusan (opsyenal)</label>
                <textarea class="input" name="catatan" rows="4" placeholder="Catatan ringkas kelulusan (jika ada)"></textarea>
              </div>
            </div>

            <div style="height:12px"></div>
            <button class="btn btn-primary btn-sm" type="submit">Luluskan</button>
          </form>

          <div class="hr"></div>

          <form method="post" action="<?= h(url('action')) ?>">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="operasi_kb_reject">
            <input type="hidden" name="id" value="<?= h($id) ?>">

            <label class="label">Catatan penolakan (wajib)</label>
            <textarea class="input" name="catatan" rows="3" required placeholder="Nyatakan sebab penolakan / tindakan pembetulan"></textarea>

            <div style="height:10px"></div>
            <button class="btn btn-danger btn-sm" type="submit">Tolak</button>
          </form>
        </div>
      </div>
    <?php endif; ?>

  <?php endif; ?>

</div>