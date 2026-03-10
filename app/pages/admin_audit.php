<?php
ensure_module('admin');
ensure_role(['Admin Sistem','Juruaudit']);
$t = current_tenant();
$rows = array_reverse($t['audit'] ?? []);
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('admin/majlis')) ?>">Majlis</a>
  <a class="tab" href="<?= h(url('admin/modules')) ?>">Modul</a>
  <a class="tab" href="<?= h(url('admin/users')) ?>">Pengguna & Peranan</a>
  <a class="tab" href="<?= h(url('admin/security')) ?>">Keselamatan & RBAC</a>
  <a class="tab is-active" href="<?= h(url('admin/audit')) ?>">Log Audit</a>
  <a class="tab" href="<?= h(url('admin/logs')) ?>">Log Sistem</a>
  <a class="tab" href="<?= h(url('admin/hardening')) ?>">Hardening</a>
</div>

<div class="card">
  <div class="card-pad" style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
    <div>
      <div class="h2">Jejak Audit</div>
      <div class="muted">Rekod aktiviti pengguna (mockup). Sistem sebenar perlu simpan sekurang-kurangnya 2 tahun.</div>
    </div>
    <a class="btn btn-sm" href="#" onclick="alert('Mockup: eksport CSV untuk audit akan dibina kemudian.'); return false;">Eksport</a>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <div class="form-row">
      <div class="col-4">
        <div class="label">Pengguna</div>
        <input class="input" placeholder="Cari pengguna…" disabled />
      </div>
      <div class="col-4">
        <div class="label">Modul</div>
        <input class="input" placeholder="Lejar Am / Bajet / …" disabled />
      </div>
      <div class="col-4">
        <div class="label">Tarikh</div>
        <input class="input" placeholder="YYYY-MM-DD" disabled />
      </div>
    </div>

    <div style="height:12px"></div>

    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Masa</th>
            <th>Pengguna</th>
            <th>Modul</th>
            <th>Peristiwa</th>
            <th>Objek</th>
            <th>Keputusan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= h($r['masa']) ?></td>
                <td><?= h($r['pengguna']) ?></td>
                <td><?= h($r['modul']) ?></td>
                <td><strong><?= h($r['peristiwa']) ?></strong></td>
                <td><?= h($r['objek']) ?></td>
                <td><span class="badge ok"><?= h($r['keputusan']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="small-note">Keperluan teknikal: log akses pelayan & DB, enkripsi pemindahan data, backup berkala, ujian restore & DRP.</div>
  </div>
</div>
