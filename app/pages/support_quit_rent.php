<?php
ensure_module('quit_rent');
$t = current_tenant();
$rows = $t['quit_rent_accounts'] ?? [];
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('support/lesen')) ?>">Lesen & Permit</a>
  <a class="tab" href="<?= h(url('support/penguatkuasaan')) ?>">Penguatkuasaan</a>
  <a class="tab is-active" href="<?= h(url('support/quit_rent')) ?>">Quit Rent</a>
  <a class="tab" href="<?= h(url('support/sewaan_aset')) ?>">Sewaan Aset</a>
  <a class="tab" href="<?= h(url('support/penyelenggaraan_aset')) ?>">Penyelenggaraan</a>
  <a class="tab" href="<?= h(url('support/perintah_pembangunan')) ?>">Perintah Pembangunan</a>
</div>

<div class="card card-pad">
  <div class="h2">Quit Rent / Cukai Taksiran</div>
  <div class="muted">Mockup: daftar akaun & tunggakan. Integrasi hasil → H11000/H12000.</div>
  <div class="hr"></div>
  <div style="display:flex; gap:10px; flex-wrap:wrap;">
    <button class="btn btn-sm" type="button" disabled>+ Akaun Baharu</button>
    <button class="btn btn-sm" type="button" disabled>Jana bil</button>
    <button class="btn btn-sm" type="button" disabled>Terima bayaran</button>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai akaun</div>
    <div class="muted">Majlis: <?= h(tenant_label()) ?></div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Akaun</th>
            <th>Pemilik</th>
            <th>Status</th>
            <th>Tunggakan</th>
            <th style="width:160px">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><strong><?= h($r['akaun']) ?></strong></td>
                <td><?= h($r['pemilik']) ?></td>
                <td><span class="badge <?= $r['status']==='Aktif' ? 'ok' : 'warn' ?>"><?= h($r['status']) ?></span></td>
                <td><?= h(money((float)$r['tunggakan'])) ?></td>
                <td>
                  <button class="btn btn-sm" type="button" disabled>Lihat</button>
                  <button class="btn btn-sm" type="button" disabled>Bil</button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
