<?php

declare(strict_types=1);

$profiles = $_SESSION['profiles'] ?? [];

// Susun ikut dept → peranan (untuk demo)
$rows = [];
foreach ($profiles as $key => $p) {
  $rows[] = [
    'key' => (string)$key,
    'nama' => (string)($p['nama'] ?? $key),
    'peranan' => (string)($p['peranan'] ?? ''),
    'dept' => (string)($p['dept'] ?? ''),
    'emel' => (string)($p['emel'] ?? ''),
  ];
}
usort($rows, function($a,$b){
  $x = strcmp($a['dept'], $b['dept']);
  if ($x !== 0) return $x;
  return strcmp($a['peranan'], $b['peranan']);
});

?>

<div class="auth-card">
  <div class="auth-left">
    <h1 class="auth-title">SAGA SaaS untuk PBT</h1>
    <p class="auth-sub">Mockup UI (session only) — multi-tenant, modular, workflow &amp; audit trail.</p>

    <div class="auth-badge">
      <span>Theme</span>
      <strong>Dark pastel gradient</strong>
    </div>
    <div style="height:10px"></div>
    <div class="auth-badge">
      <span>Aliran</span>
      <strong>Penyedia → Penyemak → Pelulus → Pos</strong>
    </div>

    <p class="auth-note">
      Tip: untuk demo, anda boleh masuk sebagai mana-mana profil tanpa kata laluan.
    </p>
  </div>

  <div class="auth-right">
    <h3>Log masuk (Demo Profil)</h3>

    <div class="auth-row">
      <form method="post" action="<?= h(url('dashboard')) ?>" style="display:flex; gap:10px; align-items:center; width:100%;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="switch_profile" />
        <select class="select select2" name="profile_key" style="width:100%;" data-placeholder="Pilih pengguna">
          <?php foreach ($rows as $r): ?>
            <option value="<?= h($r['key']) ?>"><?= h(($r['nama'] ?: $r['key']) . ' — ' . $r['peranan'] . ($r['dept'] ? (' • ' . $r['dept']) : '')) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-primary" type="submit">Masuk</button>
      </form>
    </div>

    <div style="height:14px"></div>

    <table class="auth-table">
      <thead>
        <tr>
          <th>Pengguna</th>
          <th>Peranan</th>
          <th>Jabatan</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td>
              <div style="font-weight:800;"><?= h($r['nama']) ?></div>
              <div style="font-size:12px; color:var(--muted);"><?= h($r['emel']) ?></div>
            </td>
            <td><?= h($r['peranan']) ?></td>
            <td><?= h($r['dept'] ?: '—') ?></td>
            <td style="text-align:right;">
              <form method="post" action="<?= h(url('dashboard')) ?>" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="switch_profile" />
                <input type="hidden" name="profile_key" value="<?= h($r['key']) ?>" />
                <button class="btn btn-outline" type="submit">Masuk</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <p class="auth-note">Nota: ini hanyalah mock login untuk menguji gating peranan &amp; workflow.</p>
  </div>
</div>
