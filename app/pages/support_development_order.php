<?php
ensure_module('development_order');
$t = current_tenant();
$rows = $t['development_orders'] ?? [];
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('support/lesen')) ?>">Lesen & Permit</a>
  <a class="tab" href="<?= h(url('support/penguatkuasaan')) ?>">Penguatkuasaan</a>
  <a class="tab" href="<?= h(url('support/quit_rent')) ?>">Quit Rent</a>
  <a class="tab" href="<?= h(url('support/sewaan_aset')) ?>">Sewaan Aset</a>
  <a class="tab" href="<?= h(url('support/penyelenggaraan_aset')) ?>">Penyelenggaraan</a>
  <a class="tab is-active" href="<?= h(url('support/perintah_pembangunan')) ?>">Perintah Pembangunan</a>
</div>

<div class="card card-pad">
  <div class="h2">Perintah Pembangunan</div>
  <div class="muted">Mockup: permohonan, semakan, kelulusan, caj pembangunan. Integrasi hasil → H85000.</div>
  <div class="hr"></div>
  <div style="display:flex; gap:10px; flex-wrap:wrap;">
    <button class="btn btn-sm" type="button" disabled>+ Permohonan</button>
    <button class="btn btn-sm" type="button" disabled>Semakan</button>
    <button class="btn btn-sm" type="button" disabled>Jana caj</button>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai permohonan</div>
    <div class="muted">Majlis: <?= h(tenant_label()) ?></div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Rujukan</th>
            <th>Pemohon</th>
            <th>Status</th>
            <th style="width:160px">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><strong><?= h($r['ruj']) ?></strong></td>
                <td><?= h($r['pemohon']) ?></td>
                <td><span class="badge warn"><?= h($r['status']) ?></span></td>
                <td>
                  <button class="btn btn-sm" type="button" disabled>Lihat</button>
                  <button class="btn btn-sm" type="button" disabled>Kelulusan</button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
