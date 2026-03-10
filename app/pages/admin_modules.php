<?php
ensure_module('admin');
ensure_role(['Admin Sistem']);
$t = current_tenant();
$catalog = $_SESSION['module_catalog'] ?? [];

// Group modules by group
$groups = [];
foreach ($catalog as $key => $m) {
    $g = $m['group'] ?? 'Lain-lain';
    $groups[$g][$key] = $m;
}
ksort($groups);
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('admin/majlis')) ?>">Majlis</a>
  <a class="tab is-active" href="<?= h(url('admin/modules')) ?>">Modul</a>
  <a class="tab" href="<?= h(url('admin/users')) ?>">Pengguna & Peranan</a>
  <a class="tab" href="<?= h(url('admin/security')) ?>">Keselamatan & RBAC</a>
  <a class="tab" href="<?= h(url('admin/audit')) ?>">Log Audit</a>
  <a class="tab" href="<?= h(url('admin/logs')) ?>">Log Sistem</a>
  <a class="tab" href="<?= h(url('admin/hardening')) ?>">Hardening</a>
</div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Pengurusan Modul (Multi-penyewa)</div>
    <div class="muted">Majlis aktif: <strong><?= h(tenant_label()) ?></strong>. Aktif/nyahaktif modul mengikut keperluan majlis.</div>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <?php foreach ($groups as $groupName => $mods): ?>
      <div class="h2" style="font-size:16px; margin-top:6px;"><?= h($groupName) ?></div>
      <div class="table-wrap" style="margin-bottom:12px;">
        <table class="table">
          <thead>
            <tr>
              <th style="width:48px">Aktif</th>
              <th>Modul</th>
              <th style="width:140px">Kuat kuasa</th>
              <th style="width:110px">Versi</th>
              <th>Kumpulan</th>
              <th style="width:220px">Nota</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($mods as $key => $m): ?>
              <?php $cfg = module_config($key); ?>
              <tr>
                <td>
                  <form method="post" action="<?= h(url('admin/modules')) ?>">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                    <input type="hidden" name="action" value="toggle_module" />
                    <input type="hidden" name="module_key" value="<?= h($key) ?>" />
                    <input type="hidden" name="kuat_kuasa" value="<?= h((string)$cfg['kuat_kuasa']) ?>" />
                    <input type="hidden" name="versi" value="<?= h((string)$cfg['versi']) ?>" />
                    <input type="checkbox" name="enabled" value="1" <?= module_enabled($key) ? 'checked' : '' ?> <?= $key === 'admin' ? 'disabled' : '' ?> onchange="this.form.submit()" />
                  </form>
                </td>
                <td><strong><?= h($m['label']) ?></strong></td>
                <td>
                  <form method="post" action="<?= h(url('admin/modules')) ?>" style="display:flex; gap:6px; align-items:center;">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                    <input type="hidden" name="action" value="toggle_module" />
                    <input type="hidden" name="module_key" value="<?= h($key) ?>" />
                    <input type="hidden" name="enabled" value="<?= ((bool)$cfg['enabled']) ? '1' : '0' ?>" />
                    <input class="input" type="date" name="kuat_kuasa" value="<?= h((string)$cfg['kuat_kuasa']) ?>" style="padding:6px 8px; height:34px;" />
                    <input type="hidden" name="versi" value="<?= h((string)$cfg['versi']) ?>" />
                    <button class="btn btn-sm" type="submit">Simpan</button>
                  </form>
                </td>
                <td>
                  <form method="post" action="<?= h(url('admin/modules')) ?>" style="display:flex; gap:6px; align-items:center;">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                    <input type="hidden" name="action" value="toggle_module" />
                    <input type="hidden" name="module_key" value="<?= h($key) ?>" />
                    <input type="hidden" name="enabled" value="<?= ((bool)$cfg['enabled']) ? '1' : '0' ?>" />
                    <input class="input" type="hidden" name="kuat_kuasa" value="<?= h((string)$cfg['kuat_kuasa']) ?>" />
                    <input class="input" type="text" name="versi" value="<?= h((string)$cfg['versi']) ?>" style="width:86px; height:34px; padding:6px 8px;" />
                    <button class="btn btn-sm" type="submit">Simpan</button>
                  </form>
                </td>
                <td><?= h($m['group'] ?? '-') ?></td>
                <td class="muted"><?= h($key) ?><?= $key === 'admin' ? ' • (kekal aktif)' : '' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endforeach; ?>

    <div class="small-note">Nota: ini mockup. Sistem sebenar perlu kawalan akses (RBAC), SOP, auto logoff, enkripsi, backup & DRP.</div>
  </div>
</div>
