<?php
$missing = (string)($_SESSION['last_missing_page'] ?? '');
?>
<div class="page-header">
  <div>
    <div class="page-title">Halaman Tidak Ditemui</div>
    <div class="page-sub">Routing tidak dijumpai. Ini membantu semak link/menu yang belum dipasang.</div>
  </div>
  <div class="page-actions">
    <a class="btn" href="<?= h(url('dashboard')) ?>">Kembali ke Dashboard</a>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <div class="kv">
      <div class="kv-row"><div class="kv-k">Route diminta</div><div class="kv-v"><strong><?= h($missing !== '' ? $missing : '-') ?></strong></div></div>
      <div class="kv-row"><div class="kv-k">Petua</div><div class="kv-v">Semak fail <code>public/index.php</code> (array <code>$routes</code>) dan pastikan semua <code>url('...')</code> wujud.</div></div>
    </div>

    <div style="margin-top:12px; display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-sm" href="<?= h(url('kewangan')) ?>">Kewangan</a>
      <a class="btn btn-sm" href="<?= h(url('budget/worklist')) ?>">Bajet</a>
      <a class="btn btn-sm" href="<?= h(url('procurement/worklist')) ?>">Perolehan</a>
      <a class="btn btn-sm" href="<?= h(url('assets/register')) ?>">Aset</a>
      <a class="btn btn-sm" href="<?= h(url('operasi/lesen')) ?>">Operasi PBT</a>
      <a class="btn btn-sm" href="<?= h(url('admin/modules')) ?>">Konfigurasi Modul</a>
    </div>
  </div>
</div>
