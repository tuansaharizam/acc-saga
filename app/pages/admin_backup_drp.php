<?php
ensure_module('admin');
ensure_role(['Admin Sistem', 'Juruaudit']);

$t =& current_tenant();
$role = current_user_role();
$isAdmin = ($role === 'Admin Sistem');

if (!isset($t['hardening']) || !is_array($t['hardening'])) {
  $t['hardening'] = [
    'backup_drills' => [],
    'drp_sims' => [],
    'sop_docs' => [],
    'pentest' => [],
    'audit_extract_packages' => [],
  ];
}

$backup = array_reverse($t['hardening']['backup_drills'] ?? []);
$drp = array_reverse($t['hardening']['drp_sims'] ?? []);
$sop = array_reverse($t['hardening']['sop_docs'] ?? []);
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('admin/majlis')) ?>">Majlis</a>
  <a class="tab" href="<?= h(url('admin/modules')) ?>">Modul</a>
  <a class="tab" href="<?= h(url('admin/users')) ?>">Pengguna & Peranan</a>
  <a class="tab" href="<?= h(url('admin/security')) ?>">Keselamatan & RBAC</a>
  <a class="tab" href="<?= h(url('admin/audit')) ?>">Log Audit</a>
  <a class="tab" href="<?= h(url('admin/logs')) ?>">Log Sistem</a>
  <a class="tab is-active" href="<?= h(url('admin/hardening')) ?>">Hardening</a>
</div>

<div class="page-header">
  <div>
    <div class="page-title" style="color:#0f172a">Backup/Restore & DRP</div>
    <div class="page-sub">Fasa 5: drill backup/restore, simulasi DRP, dan SOP (mockup, session-based).</div>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="<?= h(url('admin/hardening')) ?>">Kembali</a>
  </div>
</div>

<?php if (!$isAdmin): ?>
  <div class="alert info">Peranan <strong><?= h($role) ?></strong> adalah baca sahaja untuk modul ini. Tukar ke <strong>Admin Sistem</strong> untuk tambah rekod.</div>
<?php endif; ?>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Rekod drill Backup/Restore</div>
    <div class="muted">Cadangan: sekurang-kurangnya 1 kali setahun + dokumentasi SOP.</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('admin/backup_drp')) ?>" class="stack" style="max-width:720px;">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="hardening_add_backup_drill" />

      <div class="form-row">
        <div class="col-4">
          <div class="label">Tarikh</div>
          <input class="input" type="date" name="tarikh" value="<?= h(system_date()) ?>" <?= !$isAdmin ? 'disabled' : '' ?> />
        </div>
        <div class="col-4">
          <div class="label">Jenis</div>
          <select class="select" name="jenis" style="width:100%" <?= !$isAdmin ? 'disabled' : '' ?>>
            <option value="Backup">Backup</option>
            <option value="Restore">Restore</option>
            <option value="Backup+Restore">Backup + Restore</option>
            <option value="DR Drill">Disaster Recovery Drill</option>
          </select>
        </div>
        <div class="col-4">
          <div class="label">Keputusan</div>
          <select class="select" name="keputusan" style="width:100%" <?= !$isAdmin ? 'disabled' : '' ?>>
            <option value="Berjaya">Berjaya</option>
            <option value="Isu">Isu (perlu tindakan)</option>
            <option value="Gagal">Gagal</option>
          </select>
        </div>
        <div class="col-12">
          <div class="label">Catatan ringkas</div>
          <input class="input" name="catatan" placeholder="Contoh: Restore test dari backup harian (DB + fail lampiran)" <?= !$isAdmin ? 'disabled' : '' ?> />
        </div>
        <div class="col-12" style="display:flex; gap:8px; align-items:flex-end;">
          <button class="btn btn-primary btn-sm" type="submit" <?= !$isAdmin ? 'disabled' : '' ?>>+ Tambah rekod</button>
          <span class="muted">Rekod: <?= h((string)count($backup)) ?></span>
        </div>
      </div>
    </form>
  </div>

  <div class="card card-pad">
    <div class="h2">Senarai drill</div>
    <div class="muted">Gunakan export/cetak untuk bukti audit.</div>
    <div class="hr"></div>

    <div class="table-wrap">
      <table class="table" data-filters='[{"label":"Keputusan","column":3,"options":["Semua|","Berjaya|Berjaya","Isu|Isu","Gagal|Gagal"]}]'>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tarikh</th>
            <th>Jenis</th>
            <th>Keputusan</th>
            <th>Catatan</th>
            <th>Direkod oleh</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($backup as $r): ?>
            <tr>
              <td><strong><?= h($r['id'] ?? '-') ?></strong></td>
              <td><?= h($r['tarikh'] ?? '-') ?></td>
              <td><?= h($r['jenis'] ?? '-') ?></td>
              <td><span class="badge <?= ($r['keputusan'] ?? '') === 'Berjaya' ? 'ok' : ((($r['keputusan'] ?? '') === 'Gagal') ? 'danger' : 'warn') ?>"><?= h($r['keputusan'] ?? '-') ?></span></td>
              <td><?= h($r['catatan'] ?? '') ?></td>
              <td><?= h($r['direkod_oleh'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Simulasi DRP</div>
    <div class="muted">Ujian pemulihan (contoh: failover, restore snapshot, latihan komunikasi).</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('admin/backup_drp')) ?>" class="stack" style="max-width:720px;">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="hardening_add_drp_sim" />

      <div class="form-row">
        <div class="col-4">
          <div class="label">Tarikh</div>
          <input class="input" type="date" name="tarikh" value="<?= h(system_date()) ?>" <?= !$isAdmin ? 'disabled' : '' ?> />
        </div>
        <div class="col-8">
          <div class="label">Skop</div>
          <input class="input" name="skop" placeholder="Contoh: Aplikasi + DB + fail storan" <?= !$isAdmin ? 'disabled' : '' ?> />
        </div>
        <div class="col-4">
          <div class="label">Keputusan</div>
          <select class="select" name="keputusan" style="width:100%" <?= !$isAdmin ? 'disabled' : '' ?>>
            <option value="Berjaya">Berjaya</option>
            <option value="Isu">Isu (perlu tindakan)</option>
            <option value="Gagal">Gagal</option>
          </select>
        </div>
        <div class="col-8">
          <div class="label">Catatan</div>
          <input class="input" name="catatan" placeholder="Contoh: RTO 4 jam, RPO 15 min" <?= !$isAdmin ? 'disabled' : '' ?> />
        </div>
        <div class="col-12" style="display:flex; gap:8px; align-items:flex-end;">
          <button class="btn btn-primary btn-sm" type="submit" <?= !$isAdmin ? 'disabled' : '' ?>>+ Tambah simulasi</button>
          <span class="muted">Rekod: <?= h((string)count($drp)) ?></span>
        </div>
      </div>
    </form>

    <div style="height:12px"></div>

    <div class="table-wrap">
      <table class="table" data-filters='[{"label":"Keputusan","column":3,"options":["Semua|","Berjaya|Berjaya","Isu|Isu","Gagal|Gagal"]}]'>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tarikh</th>
            <th>Skop</th>
            <th>Keputusan</th>
            <th>Catatan</th>
            <th>Direkod oleh</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($drp as $r): ?>
            <tr>
              <td><strong><?= h($r['id'] ?? '-') ?></strong></td>
              <td><?= h($r['tarikh'] ?? '-') ?></td>
              <td><?= h($r['skop'] ?? '-') ?></td>
              <td><span class="badge <?= ($r['keputusan'] ?? '') === 'Berjaya' ? 'ok' : ((($r['keputusan'] ?? '') === 'Gagal') ? 'danger' : 'warn') ?>"><?= h($r['keputusan'] ?? '-') ?></span></td>
              <td><?= h($r['catatan'] ?? '') ?></td>
              <td><?= h($r['direkod_oleh'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card card-pad">
    <div class="h2">SOP (Standard Operating Procedure)</div>
    <div class="muted">Dokumen SOP berkaitan backup, DRP, keselamatan, log, dsb.</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('admin/backup_drp')) ?>" class="stack" style="max-width:720px;">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="hardening_add_sop" />

      <div class="form-row">
        <div class="col-6">
          <div class="label">Tajuk SOP</div>
          <input class="input" name="tajuk" placeholder="Contoh: SOP Backup & Restore" <?= !$isAdmin ? 'disabled' : '' ?> />
        </div>
        <div class="col-3">
          <div class="label">Versi</div>
          <input class="input" name="versi" placeholder="1.0" <?= !$isAdmin ? 'disabled' : '' ?> />
        </div>
        <div class="col-3">
          <div class="label">Tarikh semakan</div>
          <input class="input" type="date" name="tarikh_semak" value="<?= h(system_date()) ?>" <?= !$isAdmin ? 'disabled' : '' ?> />
        </div>
        <div class="col-4">
          <div class="label">Status</div>
          <select class="select" name="status" style="width:100%" <?= !$isAdmin ? 'disabled' : '' ?>>
            <option value="Aktif">Aktif</option>
            <option value="Usang">Usang</option>
          </select>
        </div>
        <div class="col-8">
          <div class="label">Catatan</div>
          <input class="input" name="catatan" placeholder="Contoh: Rujuk versi baharu selepas perubahan infra" <?= !$isAdmin ? 'disabled' : '' ?> />
        </div>
        <div class="col-12" style="display:flex; gap:8px; align-items:flex-end;">
          <button class="btn btn-primary btn-sm" type="submit" <?= !$isAdmin ? 'disabled' : '' ?>>+ Tambah SOP</button>
          <span class="muted">Dokumen: <?= h((string)count($sop)) ?></span>
        </div>
      </div>
    </form>

    <div style="height:12px"></div>

    <div class="table-wrap">
      <table class="table" data-filters='[{"label":"Status","column":4,"options":["Semua|","Aktif|Aktif","Usang|Usang"]}]'>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tajuk</th>
            <th>Versi</th>
            <th>Tarikh semakan</th>
            <th>Status</th>
            <th>Kemaskini oleh</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($sop as $r): ?>
            <tr>
              <td><strong><?= h($r['id'] ?? '-') ?></strong></td>
              <td><?= h($r['tajuk'] ?? '-') ?></td>
              <td><?= h($r['versi'] ?? '-') ?></td>
              <td><?= h($r['tarikh_semak'] ?? '-') ?></td>
              <td><span class="badge <?= ($r['status'] ?? '') === 'Aktif' ? 'ok' : 'warn' ?>"><?= h($r['status'] ?? '-') ?></span></td>
              <td><?= h($r['kemaskini_oleh'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div style="height:10px"></div>
    <div class="small-note">Dalam sistem sebenar: SOP perlu versi, kelulusan, dan lampiran dokumen.</div>
  </div>
</div>

