<?php
ensure_module('assets');
$_SESSION['active_module'] = 'Pengurusan Aset';

$t = current_tenant();
$id = (string)($_GET['id'] ?? '');

$asset = null;
foreach (($t['assets_register'] ?? []) as $r) {
  if (($r['kod'] ?? '') === $id) { $asset = $r; break; }
}
if (!$asset) {
  flash('danger', 'Aset tidak ditemui.');
  redirect(url('assets/register'));
}
?>

<div class="page-header">
  <div>
    <div class="page-title">Lihat Aset</div>
    <div class="page-sub"><?= h($asset['kod'] ?? '-') ?> • <?= h($asset['perihal'] ?? '-') ?></div>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="<?= h(url('assets/register')) ?>">Kembali</a>
    <a class="btn btn-sm" href="<?= h(url('inventory/items')) ?>">Inventori</a>
  </div>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header"><strong>Maklumat Aset</strong></div>
    <div class="card-body">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">Kod</div><div class="kv-v"><?= h($asset['kod'] ?? '-') ?></div></div>
        <div class="kv-row"><div class="kv-k">Perihal</div><div class="kv-v"><?= h($asset['perihal'] ?? '-') ?></div></div>
        <div class="kv-row"><div class="kv-k">Kategori</div><div class="kv-v"><?= h($asset['kategori'] ?? '-') ?></div></div>
        <div class="kv-row"><div class="kv-k">Tarikh Perolehan</div><div class="kv-v"><?= h($asset['tarikh_peroleh'] ?? '-') ?></div></div>
        <div class="kv-row"><div class="kv-k">Kos</div><div class="kv-v"><?= h(money((float)($asset['kos'] ?? 0))) ?></div></div>
      </div>
      <hr style="border:none; border-top:1px solid var(--border); margin:12px 0;">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">KW</div><div class="kv-v"><?= h(dimensi_label('kw', (string)($asset['kw'] ?? ''))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Jabatan</div><div class="kv-v"><?= h(dimensi_label('jabatan', (string)($asset['jabatan'] ?? ''))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Lokasi</div><div class="kv-v"><?= h(dimensi_label('lokasi', (string)($asset['lokasi'] ?? ''))) ?></div></div>
        <div class="kv-row"><div class="kv-k">Status</div><div class="kv-v"><span class="badge info"><?= h($asset['status'] ?? '-') ?></span></div></div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><strong>Nota</strong></div>
    <div class="card-body">
      <div class="alert info">Ini mockup. Dalam sistem sebenar, aset akan ada: komponen, susut nilai automatik, pelupusan, pemindahan lokasi, dan integrasi dengan GL.</div>
      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a class="btn btn-sm" href="<?= h(url('assets/depreciation')) ?>">Susut Nilai</a>
        <a class="btn btn-sm" href="<?= h(url('gl/worklist')) ?>">Lejar Am</a>
      </div>
    </div>
  </div>
</div>
