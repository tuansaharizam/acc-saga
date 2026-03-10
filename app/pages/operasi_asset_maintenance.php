<?php
ensure_module('asset_maintenance');
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/lesen')) ?>">Lesen & Permit</a>
  <a class="tab" href="<?= h(url('operasi/penguatkuasaan')) ?>">Penguatkuasaan</a>
  <a class="tab" href="<?= h(url('operasi/cukai')) ?>">Cukai Pintu/Bandar</a>
  <a class="tab" href="<?= h(url('operasi/sewaan_aset')) ?>">Sewaan Aset</a>
  <a class="tab is-active" href="<?= h(url('operasi/penyelenggaraan_aset')) ?>">Penyelenggaraan</a>
  <a class="tab" href="<?= h(url('operasi/perintah_pembangunan')) ?>">Perintah Pembangunan</a>
</div>

<div class="card card-pad">
  <div class="h2">Penyelenggaraan Aset</div>
  <div class="muted">Placeholder UI. Fokus: aduan/kerja → kelulusan → kos AP → posting.</div>
  <div class="hr"></div>
  <div class="small-note">Cadangan: integrasi aset, work order, kontraktor, dan baucar bayaran.</div>
  <div style="height:10px"></div>
  <a class="btn btn-sm" href="<?= h(url('ap/worklist')) ?>">Buka AP</a>
</div>
