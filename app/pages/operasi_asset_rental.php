<?php
ensure_module('asset_rental');
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/lesen')) ?>">Lesen & Permit</a>
  <a class="tab" href="<?= h(url('operasi/penguatkuasaan')) ?>">Penguatkuasaan</a>
  <a class="tab" href="<?= h(url('operasi/cukai')) ?>">Cukai Pintu/Bandar</a>
  <a class="tab is-active" href="<?= h(url('operasi/sewaan_aset')) ?>">Sewaan Aset</a>
  <a class="tab" href="<?= h(url('operasi/penyelenggaraan_aset')) ?>">Penyelenggaraan</a>
  <a class="tab" href="<?= h(url('operasi/perintah_pembangunan')) ?>">Perintah Pembangunan</a>
</div>

<div class="card card-pad">
  <div class="h2">Sewaan Aset / Premis</div>
  <div class="muted">Placeholder UI. Fokus fasa seterusnya: kontrak sewaan → bil AR → kutipan.</div>
  <div class="hr"></div>
  <div class="small-note">Cadangan: jadual sewaan, deposit, denda lewat, integrasi resit.</div>
  <div style="height:10px"></div>
  <a class="btn btn-sm" href="<?= h(url('ar/worklist')) ?>">Buka AR</a>
</div>
