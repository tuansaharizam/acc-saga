<?php
ensure_module('enforcement');
$t = current_tenant();
$rows = array_reverse($t['enforcement_cases'] ?? []);
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/lesen')) ?>">Lesen & Permit</a>
  <a class="tab is-active" href="<?= h(url('operasi/penguatkuasaan')) ?>">Penguatkuasaan</a>
  <a class="tab" href="<?= h(url('operasi/cukai')) ?>">Cukai Pintu/Bandar</a>
  <a class="tab" href="<?= h(url('operasi/sewaan_aset')) ?>">Sewaan Aset</a>
  <a class="tab" href="<?= h(url('operasi/penyelenggaraan_aset')) ?>">Penyelenggaraan</a>
  <a class="tab" href="<?= h(url('operasi/perintah_pembangunan')) ?>">Perintah Pembangunan</a>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Kes baharu</div>
    <div class="muted">Mock: daftar kes penguatkuasaan.</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('operasi/penguatkuasaan')) ?>">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="add_enforcement" />

      <div class="form-row">
        <div class="col-8">
          <div class="label">Lokasi</div>
          <input class="input" name="lokasi" placeholder="Alamat / kawasan" />
        </div>
        <div class="col-4">
          <div class="label">Jenis tindakan</div>
          <select class="select" name="jenis" style="width:100%">
            <option value="Notis">Notis</option>
            <option value="Kompaun">Kompaun</option>
            <option value="Sitaan">Sitaan</option>
          </select>
        </div>
        <div class="col-12" style="display:flex; gap:8px; align-items:flex-end;">
          <button class="btn btn-primary btn-sm" type="submit">+ Tambah</button>
          <span class="muted">Workflow penuh (draft→semak→lulus→pos) boleh diseragamkan seperti modul Lesen.</span>
        </div>
      </div>
    </form>
  </div>

  <div class="card card-pad">
    <div class="h2">Ringkasan</div>
    <div class="kpi"><strong><?= h((string)count($rows)) ?></strong><br/>Kes</div>
    <div class="hr"></div>
    <span class="badge info">Lampiran (placeholder)</span>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai kes</div>
    <div class="muted">Mock data sahaja.</div>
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
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><strong><?= h($r['ruj'] ?? '-') ?></strong></td>
              <td><?= h($r['lokasi'] ?? '-') ?></td>
              <td><?= h($r['jenis'] ?? '-') ?></td>
              <td><span class="badge info"><?= h($r['status'] ?? '-') ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
