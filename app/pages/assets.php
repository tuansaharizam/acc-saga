<?php
ensure_module('assets');
?>

<div class="tabs">
  <a class="tab is-active" href="<?= h(url('assets')) ?>">Ringkasan</a>
  <span class="tab" title="Placeholder">Daftar Aset</span>
  <span class="tab" title="Placeholder">Susut Nilai</span>
  <span class="tab" title="Placeholder">Inventori</span>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Aset</div>
    <div class="muted">Mockup modul aset (daftar aset, susut nilai, inventori).</div>
    <div class="hr"></div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <button class="btn btn-sm" type="button" disabled>+ Daftar Aset</button>
      <button class="btn btn-sm" type="button" disabled>Pelupusan</button>
      <button class="btn btn-sm" type="button" disabled>Pindah Milik</button>
    </div>
    <div class="small-note">Integrasi ke GL: catatan susut nilai & pelarasan aset.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Sokongan berkaitan aset</div>
    <div class="muted">Jika majlis aktifkan modul tambahan.</div>
    <div class="hr"></div>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <?php if (module_enabled('asset_maintenance')): ?>
        <a class="btn btn-sm" href="<?= h(url('operasi/penyelenggaraan_aset')) ?>">Penyelenggaraan Aset</a>
      <?php else: ?>
        <span class="badge warn">Penyelenggaraan Aset (nyahaktif)</span>
      <?php endif; ?>

      <?php if (module_enabled('asset_rental')): ?>
        <a class="btn btn-sm" href="<?= h(url('operasi/sewaan_aset')) ?>">Sewaan Aset/Premis</a>
      <?php else: ?>
        <span class="badge warn">Sewaan Aset (nyahaktif)</span>
      <?php endif; ?>
    </div>

    <div class="small-note">Modul tambahan berada di menu “Operasi PBT”.</div>
  </div>
</div>
