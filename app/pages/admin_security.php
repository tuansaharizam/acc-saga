<?php
ensure_module('admin');
ensure_role(['Admin Sistem']);

$sec = $_SESSION['security'] ?? ['idle_timeout_min' => 20];
$idle = (int)($sec['idle_timeout_min'] ?? 20);
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('admin/majlis')) ?>">Majlis</a>
  <a class="tab" href="<?= h(url('admin/modules')) ?>">Modul</a>
  <a class="tab" href="<?= h(url('admin/users')) ?>">Pengguna & Peranan</a>
  <a class="tab is-active" href="<?= h(url('admin/security')) ?>">Keselamatan & RBAC</a>
  <a class="tab" href="<?= h(url('admin/audit')) ?>">Log Audit</a>
  <a class="tab" href="<?= h(url('admin/logs')) ?>">Log Sistem</a>
  <a class="tab" href="<?= h(url('admin/hardening')) ?>">Hardening</a>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Keselamatan sesi (auto logoff)</div>
    <div class="muted">Fasa 1: RBAC + keselamatan + auto logoff (idle timeout).</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('admin/security')) ?>">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="update_security" />

      <div class="form-row">
        <div class="col-6">
          <div class="label">Idle timeout (minit)</div>
          <input class="input" name="idle_timeout_min" value="<?= h((string)$idle) ?>" />
          <div class="small-note">0 = tiada auto logoff (tidak digalakkan).</div>
        </div>
        <div class="col-6">
          <div class="label">Tarikh sistem (demo)</div>
          <input class="input" type="date" name="system_date" value="<?= h(system_date()) ?>" />
          <div class="small-note">Diguna untuk "kuat kuasa" modul & laporan.</div>
        </div>
        <div class="col-12" style="display:flex; gap:8px; align-items:flex-end;">
          <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
          <span class="muted">Perubahan berkuat kuasa serta-merta.</span>
        </div>
      </div>
    </form>

    <div class="small-note">Sistem sebenar: polisi kata laluan, MFA/SSO, IP allowlist, rate limit, dan encryption at rest/in transit.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">RBAC (ringkas)</div>
    <div class="muted">Hak akses asas per peranan — demo.</div>
    <div class="hr"></div>

    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Peranan</th>
            <th>Draft</th>
            <th>Semak</th>
            <th>Lulus</th>
            <th>Pos</th>
            <th>Admin</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><strong>Penyedia</strong></td>
            <td>✅</td><td>—</td><td>—</td><td>—</td><td>—</td>
          </tr>
          <tr>
            <td><strong>Penyemak</strong></td>
            <td>—</td><td>✅</td><td>—</td><td>—</td><td>—</td>
          </tr>
          <tr>
            <td><strong>Pelulus</strong></td>
            <td>—</td><td>—</td><td>✅</td><td>✅</td><td>—</td>
          </tr>
          <tr>
            <td><strong>Juruaudit</strong></td>
            <td>—</td><td>—</td><td>—</td><td>—</td><td>—</td>
          </tr>
          <tr>
            <td><strong>Admin Sistem</strong></td>
            <td>✅</td><td>✅</td><td>✅</td><td>✅</td><td>✅</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="small-note">Nota: Ini hanya representasi UI. Enforcement sebenar perlu polisi per modul, per tindakan, per data scope.</div>
  </div>
</div>
