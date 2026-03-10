<?php
ensure_module('admin');
ensure_role(['Admin Sistem']);

$logs = array_reverse($_SESSION['system_logs'] ?? []);
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('admin/majlis')) ?>">Majlis</a>
  <a class="tab" href="<?= h(url('admin/modules')) ?>">Modul</a>
  <a class="tab" href="<?= h(url('admin/users')) ?>">Pengguna & Peranan</a>
  <a class="tab" href="<?= h(url('admin/security')) ?>">Keselamatan & RBAC</a>
  <a class="tab" href="<?= h(url('admin/audit')) ?>">Log Audit</a>
  <a class="tab is-active" href="<?= h(url('admin/logs')) ?>">Log Sistem</a>
  <a class="tab" href="<?= h(url('admin/hardening')) ?>">Hardening</a>
</div>

<div class="card card-pad">
  <div class="h2">Log Sistem (Pelayan/DB) — Mock</div>
  <div class="muted">Fasa 1: log server/db (simulasi). Direkod setiap akses halaman + tindakan penting.</div>
  <div class="hr"></div>

  <div class="table-wrap">
    <table class="table" data-filters='[{"label":"Majlis","column":1,"options":["Semua|","mbpj|mbpj","mbsa|mbsa"]}]'>
      <thead>
        <tr>
          <th>Masa</th>
          <th>Majlis</th>
          <th>Pengguna</th>
          <th>Peristiwa</th>
          <th>Objek</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $l): ?>
          <tr>
            <td><?= h($l['masa'] ?? '-') ?></td>
            <td><?= h($l['majlis'] ?? '-') ?></td>
            <td><?= h($l['pengguna'] ?? '-') ?></td>
            <td><?= h($l['peristiwa'] ?? '-') ?></td>
            <td><?= h($l['objek'] ?? '-') ?></td>
            <td class="muted"><?= h($l['ip'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if (empty($logs)): ?>
    <div class="small-note">Tiada log lagi. Akses beberapa halaman untuk lihat rekod.</div>
  <?php endif; ?>
</div>
