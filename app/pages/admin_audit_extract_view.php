<?php
ensure_module('admin');
ensure_role(['Admin Sistem', 'Juruaudit']);

$t = current_tenant();
$id = (string)($_GET['id'] ?? '');

$pkg = null;
foreach (($t['hardening']['audit_extract_packages'] ?? []) as $p) {
  if (($p['id'] ?? '') === $id) {
    $pkg = $p;
    break;
  }
}

if (!$pkg) {
  echo '<div class="alert danger">Pakej tidak ditemui.</div>';
  echo '<a class="btn btn-sm" href="' . h(url('admin/audit_extract')) . '">Kembali</a>';
  return;
}

$data = $pkg['data'] ?? [];
$columns = [];
if (!empty($data) && is_array($data[0] ?? null)) {
  $columns = array_keys($data[0]);
}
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
    <div class="page-title" style="color:#0f172a">Lihat Pakej Ekstrak</div>
    <div class="page-sub">ID: <strong><?= h($pkg['id'] ?? '-') ?></strong> • Modul: <strong><?= h($pkg['modul'] ?? '-') ?></strong></div>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="<?= h(url('admin/audit_extract')) ?>">Kembali</a>
  </div>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Metadata</div>
    <div class="hr"></div>
    <div class="stack">
      <div><span class="muted">Julat tarikh:</span> <strong><?= h($pkg['tarikh_mula'] ?? '-') ?></strong> → <strong><?= h($pkg['tarikh_tamat'] ?? '-') ?></strong></div>
      <div><span class="muted">Format:</span> <strong><?= h($pkg['format'] ?? '-') ?></strong></div>
      <div><span class="muted">Status:</span> <span class="badge <?= ($pkg['status'] ?? '') === 'Disediakan' ? 'ok' : 'warn' ?>"><?= h($pkg['status'] ?? '-') ?></span></div>
      <div><span class="muted">Dimohon/Jana oleh:</span> <strong><?= h($pkg['dimohon_oleh'] ?? '-') ?></strong></div>
      <div><span class="muted">Dijana pada:</span> <strong><?= h($pkg['jana_pada'] ?? '-') ?></strong></div>
      <?php if (!empty($pkg['tujuan'] ?? '')): ?>
        <div><span class="muted">Tujuan:</span> <?= h($pkg['tujuan'] ?? '') ?></div>
      <?php endif; ?>
      <div><span class="muted">Bil. rekod:</span> <strong><?= h((string)($pkg['rekod'] ?? 0)) ?></strong></div>
    </div>

    <div style="height:10px"></div>
    <div class="small-note">Nota: Sistem sebenar boleh jana fail + checksum dan log akses untuk setiap muat turun.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Ringkasan</div>
    <div class="hr"></div>
    <div class="stack">
      <div><span class="badge info">Export</span> <span class="muted">CSV / Excel / Print tersedia di toolbar jadual.</span></div>
      <div><span class="badge info">Carian</span> <span class="muted">Cari, susun, dan tapis rekod.</span></div>
      <div><span class="badge info">Audit trail</span> <span class="muted">Aktiviti ini direkod dalam Log Audit & Log Sistem (mock).</span></div>
    </div>

    <div style="height:10px"></div>
    <a class="btn btn-sm" href="<?= h(url('admin/audit')) ?>">Log Audit</a>
    <a class="btn btn-sm" href="<?= h(url('admin/logs')) ?>" style="margin-left:8px">Log Sistem</a>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Data</div>
    <div class="muted">Jadual di bawah boleh export (mock).</div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <?php if (empty($data)): ?>
      <div class="alert info">Tiada rekod dalam julat tarikh ini.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <?php foreach ($columns as $c): ?>
                <th><?= h((string)$c) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($data as $row): ?>
              <tr>
                <?php foreach ($columns as $c): ?>
                  <td><?= h((string)($row[$c] ?? '')) ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

