<?php
ensure_module('admin');
ensure_role(['Admin Sistem']);
$t = current_tenant();
$rows = $t['users'] ?? [];
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('admin/majlis')) ?>">Majlis</a>
  <a class="tab" href="<?= h(url('admin/modules')) ?>">Modul</a>
  <a class="tab is-active" href="<?= h(url('admin/users')) ?>">Pengguna & Peranan</a>
  <a class="tab" href="<?= h(url('admin/security')) ?>">Keselamatan & RBAC</a>
  <a class="tab" href="<?= h(url('admin/audit')) ?>">Log Audit</a>
  <a class="tab" href="<?= h(url('admin/logs')) ?>">Log Sistem</a>
  <a class="tab" href="<?= h(url('admin/hardening')) ?>">Hardening</a>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Ringkasan</div>
    <div class="muted">Pengurusan akses pengguna (mockup).</div>
    <div class="hr"></div>
    <div class="kpi"><strong><?= h((string)count($rows)) ?></strong><br/>Pengguna berdaftar</div>
    <div class="small-note">Sistem sebenar: perlu User Security Profile, had akses, dan surat lantikan admin (rujuk keperluan teknikal).</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Tambah pengguna</div>
    <div class="muted">Mockup (belum simpan).</div>
    <div class="hr"></div>
    <div class="form-row">
      <div class="col-6">
        <div class="label">Nama</div>
        <input class="input" placeholder="Nama pengguna" disabled />
      </div>
      <div class="col-6">
        <div class="label">Emel</div>
        <input class="input" placeholder="nama@majlis.gov.my" disabled />
      </div>
      <div class="col-6">
        <div class="label">Peranan</div>
        <select class="select" style="width:100%" disabled>
          <option>Penyedia</option>
          <option>Penyemak</option>
          <option>Pelulus</option>
          <option>Pegawai Pos</option>
          <option>Juruaudit</option>
          <option>Admin Sistem</option>
        </select>
      </div>
      <div class="col-6">
        <div class="label">Status</div>
        <select class="select" style="width:100%" disabled>
          <option>Aktif</option>
          <option>Tidak Aktif</option>
        </select>
      </div>
      <div class="col-12">
        <button class="btn btn-primary btn-sm" disabled>Simpan</button>
      </div>
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai pengguna</div>
    <div class="muted">Majlis: <?= h(tenant_label()) ?></div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Emel</th>
            <th>Peranan</th>
            <th>Modul</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $u): ?>
              <tr>
                <td><strong><?= h($u['nama']) ?></strong></td>
                <td><?= h($u['emel']) ?></td>
                <td><?= h($u['peranan']) ?></td>
                <td><?= h($u['modul']) ?></td>
                <td><span class="badge <?= $u['status']==='Aktif' ? 'ok' : 'warn' ?>"><?= h($u['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
