<?php
ensure_module('admin');
ensure_role(['Admin Sistem']);

$tenants = $_SESSION['tenants'] ?? [];
?>

<div class="tabs">
  <a class="tab is-active" href="<?= h(url('admin/majlis')) ?>">Majlis</a>
  <a class="tab" href="<?= h(url('admin/modules')) ?>">Modul</a>
  <a class="tab" href="<?= h(url('admin/users')) ?>">Pengguna & Peranan</a>
  <a class="tab" href="<?= h(url('admin/security')) ?>">Keselamatan & RBAC</a>
  <a class="tab" href="<?= h(url('admin/audit')) ?>">Log Audit</a>
  <a class="tab" href="<?= h(url('admin/logs')) ?>">Log Sistem</a>
  <a class="tab" href="<?= h(url('admin/hardening')) ?>">Hardening</a>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Tenant onboarding — Cipta majlis</div>
    <div class="muted">Fasa 1: create majlis (tanpa DB, guna session).</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('admin/majlis')) ?>">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="create_tenant" />

      <div class="form-row">
        <div class="col-4">
          <div class="label">Kod Majlis</div>
          <input class="input" name="code" placeholder="cth: MBPG" />
        </div>
        <div class="col-8">
          <div class="label">Nama Majlis</div>
          <input class="input" name="name" placeholder="cth: Majlis Bandaraya Contoh" />
        </div>
        <div class="col-12" style="display:flex; gap:8px; align-items:flex-end;">
          <button class="btn btn-primary btn-sm" type="submit">+ Cipta Majlis</button>
          <span class="muted">Onboarding akan clone COA template + modul default.</span>
        </div>
      </div>
    </form>

    <div class="small-note">Nota: Dalam SaaS sebenar, onboarding juga perlu domain/subdomain, polisi keselamatan, modul ikut tarikh kuat kuasa, dan migrasi data.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Majlis aktif</div>
    <div class="muted">Anda sedang berada di tenant: <strong><?= h(tenant_label()) ?></strong></div>
    <div class="hr"></div>
    <div class="small-note">Tukar majlis boleh dibuat melalui dropdown di bar atas.</div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai majlis (tenant)</div>
    <div class="muted">Semua data demo disimpan dalam session.</div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Kod</th>
            <th>Nama</th>
            <th>Modul aktif (kira)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tenants as $id => $tn): ?>
            <?php
              $mods = $tn['modules'] ?? [];
              $cnt = 0;
              foreach ($mods as $k => $v) {
                if (is_array($v) && !empty($v['enabled'])) $cnt++;
                if (is_bool($v) && $v) $cnt++;
              }
            ?>
            <tr>
              <td><strong><?= h((string)$id) ?></strong></td>
              <td><?= h($tn['code'] ?? '-') ?></td>
              <td><?= h($tn['name'] ?? '-') ?></td>
              <td><?= h((string)$cnt) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
