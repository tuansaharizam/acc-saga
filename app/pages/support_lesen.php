<?php
ensure_module('licensing');
$t = current_tenant();
$rows = array_reverse($t['licences'] ?? []);
?>

<div class="tabs">
  <a class="tab is-active" href="<?= h(url('support/lesen')) ?>">Lesen & Permit</a>
  <a class="tab" href="<?= h(url('support/penguatkuasaan')) ?>">Penguatkuasaan</a>
  <a class="tab" href="<?= h(url('support/quit_rent')) ?>">Quit Rent</a>
  <a class="tab" href="<?= h(url('support/sewaan_aset')) ?>">Sewaan Aset</a>
  <a class="tab" href="<?= h(url('support/penyelenggaraan_aset')) ?>">Penyelenggaraan</a>
  <a class="tab" href="<?= h(url('support/perintah_pembangunan')) ?>">Perintah Pembangunan</a>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-pad">
      <div class="h2">Permohonan lesen</div>
      <div class="muted">Mockup: daftar permohonan & kemudian jana bil (AR) jika perlu.</div>

      <div style="height:10px"></div>

      <form method="post" action="<?= h(url('support/lesen')) ?>">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
        <input type="hidden" name="action" value="add_licence" />

        <div class="form-row">
          <div class="col-6">
            <div class="label">Pemohon</div>
            <input class="input" name="pemohon" placeholder="Nama syarikat / individu" />
          </div>
          <div class="col-6">
            <div class="label">Jenis lesen</div>
            <select class="select" style="width:100%" name="jenis">
              <option value="Lesen Perniagaan">Lesen Perniagaan</option>
              <option value="Permit Iklan">Permit Iklan</option>
              <option value="Lesen Penjaja">Lesen Penjaja</option>
            </select>
          </div>
          <div class="col-12" style="display:flex; gap:10px;">
            <button class="btn btn-primary btn-sm" type="submit">+ Tambah</button>
            <button class="btn btn-sm" type="button" disabled>Hantar untuk kelulusan</button>
          </div>
        </div>
      </form>

      <div class="small-note">Cadangan integrasi: selepas diluluskan → jana invois AR (Hasil: Lesen), atau resit EFT.</div>
    </div>
  </div>

  <div class="card card-pad">
    <div class="h2">Ringkasan</div>
    <div class="kpi"><strong><?= h((string)count($rows)) ?></strong><br/>Rekod dalam sesi</div>
    <div class="hr"></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <span class="badge ok">Workflow (placeholder)</span>
      <span class="badge info">Invois AR (akan datang)</span>
      <span class="badge info">Bayaran EFT (akan datang)</span>
    </div>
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
                <td><?= h($r['pemohon']) ?></td>
                <td><?= h($r['jenis']) ?></td>
                <td><span class="badge info"><?= h($r['status']) ?></span></td>
                <td>
                  <button class="btn btn-sm" type="button" disabled>Lihat</button>
                  <button class="btn btn-sm" type="button" disabled>Jana bil</button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
