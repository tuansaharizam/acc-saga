<?php
ensure_module('development_order');
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/lesen')) ?>">Lesen & Permit</a>
  <a class="tab" href="<?= h(url('operasi/penguatkuasaan')) ?>">Penguatkuasaan</a>
  <a class="tab" href="<?= h(url('operasi/cukai')) ?>">Cukai Pintu/Bandar</a>
  <a class="tab" href="<?= h(url('operasi/sewaan_aset')) ?>">Sewaan Aset</a>
  <a class="tab" href="<?= h(url('operasi/penyelenggaraan_aset')) ?>">Penyelenggaraan</a>
  <a class="tab is-active" href="<?= h(url('operasi/perintah_pembangunan')) ?>">Perintah Pembangunan</a>
</div>

<div class="card card-pad">
  <div class="h2">Perintah Pembangunan</div>
  <div class="muted">Placeholder UI. Cadangan: permohonan → semakan teknikal → kelulusan → pos hasil/fi.</div>
  <div class="hr"></div>
  <div class="small-note">Boleh diseragamkan dengan workflow platform (draft→semak→lulus→pos) dan audit trail.</div>
</div>
