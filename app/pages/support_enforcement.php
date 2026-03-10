<?php
ensure_module('enforcement');
$t = current_tenant();
$rows = array_reverse($t['enforcement_cases'] ?? []);
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('support/lesen')) ?>">Lesen & Permit</a>
  <a class="tab is-active" href="<?= h(url('support/penguatkuasaan')) ?>">Penguatkuasaan</a>
  <a class="tab" href="<?= h(url('support/quit_rent')) ?>">Quit Rent</a>
  <a class="tab" href="<?= h(url('support/sewaan_aset')) ?>">Sewaan Aset</a>
  <a class="tab" href="<?= h(url('support/penyelenggaraan_aset')) ?>">Penyelenggaraan</a>
  <a class="tab" href="<?= h(url('support/perintah_pembangunan')) ?>">Perintah Pembangunan</a>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Kes baharu</div>
    <div class="muted">Mockup: rekod notis/kompaun. Integrasi hasil → H76000.</div>

    <div style="height:10px"></div>

    <form method="post" action="<?= h(url('support/penguatkuasaan')) ?>">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="add_enforcement" />

      <div class="form-row">
        <div class="col-6">
          <div class="label">Lokasi</div>
          <input class="input" name="lokasi" placeholder="Contoh: Seksyen 14" />
        </div>
        <div class="col-6">
          <div class="label">Jenis tindakan</div>
          <select class="select" style="width:100%" name="jenis">
            <option value="Notis">Notis</option>
            <option value="Kompaun">Kompaun</option>
            <option value="Rampasan">Rampasan</option>
          </select>
        </div>
        <div class="col-12" style="display:flex; gap:10px;">
          <button class="btn btn-primary btn-sm" type="submit">+ Tambah</button>
          <button class="btn btn-sm" type="button" disabled>Jana kompaun</button>
        </div>
      </div>
    </form>

    <div class="small-note">Cadangan integrasi: kompaun → AR (hasil denda/kompaun) + resit pembayaran.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Ringkasan</div>
    <div class="kpi"><strong><?= h((string)count($rows)) ?></strong><br/>Kes direkod</div>
    <div class="hr"></div>
    <span class="badge info">Jejak audit</span>
    <span class="badge info">Lampiran (placeholder)</span>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai kes</div>
    <div class="muted">Majlis: <?= h(tenant_label()) ?></div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Rujukan</th>
            <th>Lokasi</th>
            <th>Jenis</th>
            <th>Status</th>
            <th style="width:160px">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><strong><?= h($r['ruj']) ?></strong></td>
                <td><?= h($r['lokasi']) ?></td>
                <td><?= h($r['jenis']) ?></td>
                <td><span class="badge warn"><?= h($r['status']) ?></span></td>
                <td>
                  <button class="btn btn-sm" type="button" disabled>Lihat</button>
                  <button class="btn btn-sm" type="button" disabled>Tutup</button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
