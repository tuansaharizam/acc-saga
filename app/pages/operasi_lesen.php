<?php
ensure_module('licensing');
$t = current_tenant();
$role = current_user_role();
$rows = array_reverse($t['licences'] ?? []);

$needAction = 0;
foreach ($rows as $l) {
  $st = (string)($l['status'] ?? '');
  if ($role === 'Penyemak' && $st === 'Untuk Semakan') $needAction++;
  if ($role === 'Pelulus' && ($st === 'Untuk Kelulusan' || $st === 'Diluluskan')) $needAction++;
  if ($role === 'Penyedia' && $st === 'Ditolak') $needAction++;
}
?>

<div class="tabs">
  <a class="tab is-active" href="<?= h(url('operasi/lesen')) ?>">Lesen & Permit</a>
  <a class="tab" href="<?= h(url('operasi/penguatkuasaan')) ?>">Penguatkuasaan</a>
  <a class="tab" href="<?= h(url('operasi/cukai')) ?>">Cukai Pintu/Bandar</a>
  <a class="tab" href="<?= h(url('operasi/sewaan_aset')) ?>">Sewaan Aset</a>
  <a class="tab" href="<?= h(url('operasi/penyelenggaraan_aset')) ?>">Penyelenggaraan</a>
  <a class="tab" href="<?= h(url('operasi/perintah_pembangunan')) ?>">Perintah Pembangunan</a>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Permohonan baharu</div>
    <div class="muted">Workflow: <strong>Penyedia → Penyemak → Pelulus → Pos</strong> (mock).</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('operasi/lesen')) ?>">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="add_licence" />

      <div class="form-row">
        <div class="col-4">
          <div class="label">Tarikh</div>
          <input class="input" type="date" name="tarikh" value="<?= h(system_date()) ?>" />
        </div>
        <div class="col-8">
          <div class="label">Pemohon</div>
          <input class="input" name="pemohon" placeholder="Nama pemohon" />
        </div>
        <div class="col-6">
          <div class="label">Jenis lesen</div>
          <select class="select" name="jenis" style="width:100%">
            <option value="Lesen Perniagaan">Lesen Perniagaan</option>
            <option value="Lesen Penjaja">Lesen Penjaja</option>
            <option value="Permit Iklan">Permit Iklan</option>
            <option value="Permit Sementara">Permit Sementara</option>
          </select>
        </div>
        <div class="col-3">
          <div class="label">Jabatan</div>
          <select class="select" name="jabatan" style="width:100%">
            <option value="LIS">LIS</option>
            <option value="KEW">KEW</option>
            <option value="TEK">TEK</option>
          </select>
        </div>
        <div class="col-3">
          <div class="label">Lokasi</div>
          <select class="select" name="lokasi" style="width:100%">
            <option value="HQ">HQ</option>
            <option value="Cawangan">Cawangan</option>
          </select>
        </div>
        <div class="col-4">
          <div class="label">Jumlah (RM)</div>
          <input class="input" name="jumlah" placeholder="250.00" />
        </div>
        <div class="col-8" style="display:flex; gap:8px; align-items:flex-end;">
          <button class="btn btn-primary btn-sm" type="submit">+ Tambah</button>
          <span class="badge info">Tugasan: <?= h((string)$needAction) ?></span>
          <span class="muted">Peranan semasa: <?= h($role) ?></span>
        </div>
      </div>
    </form>

    <div class="small-note">Integrasi cadangan: fi lesen → AR + resit pembayaran + pos ke hasil (COA).</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Ringkasan</div>
    <div class="kpi"><strong><?= h((string)count($rows)) ?></strong><br/>Permohonan</div>
    <div class="hr"></div>
    <span class="badge info">Jejak audit</span>
    <span class="badge info">Lampiran (placeholder)</span>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai permohonan</div>
    <div class="muted">Klik <strong>Lihat</strong> untuk aliran kerja (session-based).</div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table" data-quick='[{"text":"Laporan AR Aging","href":"<?= h(url('report/ar_aging')) ?>"}]'
             data-filters='[{"label":"Status","column":6,"options":["Semua|","Draf|Draf","Untuk Semakan|Untuk Semakan","Untuk Kelulusan|Untuk Kelulusan","Diluluskan|Diluluskan","Dipost|Dipost","Ditolak|Ditolak"]},{"label":"Jabatan","column":4,"options":["Semua|","LIS|LIS","KEW|KEW","TEK|TEK"]}]'>
        <thead>
          <tr>
            <th>Rujukan</th>
            <th>Tarikh</th>
            <th>Pemohon</th>
            <th>Jenis</th>
            <th>Jabatan</th>
            <th>Jumlah</th>
            <th>Status</th>
            <th style="width:180px">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <?php $st = (string)($r['status'] ?? 'Draf'); ?>
            <tr>
              <td><strong><?= h($r['ruj'] ?? '-') ?></strong></td>
              <td><?= h($r['tarikh'] ?? '-') ?></td>
              <td><?= h($r['pemohon'] ?? '-') ?></td>
              <td><?= h($r['jenis'] ?? '-') ?></td>
              <td><?= h($r['jabatan'] ?? '-') ?></td>
              <td><?= h(money((float)($r['jumlah'] ?? 0))) ?></td>
              <td><span class="badge <?= h(workflow_badge_class($st)) ?>"><?= h(workflow_label($st)) ?></span></td>
              <td>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                  <a class="btn btn-sm" href="<?= h(url('operasi/lesen_view', ['id' => (string)($r['ruj'] ?? '')])) ?>">Lihat</a>
                  <?php if ($role === 'Penyemak' && $st === 'Untuk Semakan'): ?>
                    <a class="btn btn-primary btn-sm" href="<?= h(url('operasi/lesen_view', ['id' => (string)($r['ruj'] ?? '')])) ?>">Semak</a>
                  <?php elseif ($role === 'Pelulus' && $st === 'Untuk Kelulusan'): ?>
                    <a class="btn btn-primary btn-sm" href="<?= h(url('operasi/lesen_view', ['id' => (string)($r['ruj'] ?? '')])) ?>">Lulus</a>
                  <?php elseif ($role === 'Pelulus' && $st === 'Diluluskan'): ?>
                    <a class="btn btn-primary btn-sm" href="<?= h(url('operasi/lesen_view', ['id' => (string)($r['ruj'] ?? '')])) ?>">Pos</a>
                  <?php elseif ($role === 'Penyedia' && $st === 'Ditolak'): ?>
                    <a class="btn btn-primary btn-sm" href="<?= h(url('operasi/lesen_view', ['id' => (string)($r['ruj'] ?? '')])) ?>">Tindakan</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
