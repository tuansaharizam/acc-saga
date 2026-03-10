<?php
ensure_module('ap');
$t = current_tenant();
$rows = array_reverse($t['ap_bills'] ?? []);

$today = system_date();

function ap_aging_bucket(string $due, string $today): string {
  $dDue = strtotime($due);
  $dToday = strtotime($today);
  if ($dDue === false || $dToday === false) return '—';
  $diff = (int)floor(($dToday - $dDue) / 86400);
  if ($diff <= 0) return 'Semasa';
  if ($diff <= 7) return '1-7';
  if ($diff <= 14) return '8-14';
  if ($diff <= 30) return '15-30';
  return '30+';
}
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('kewangan')) ?>">← Kewangan</a>
  <a class="tab" href="<?= h(url('gl/worklist')) ?>">Lejar Am</a>
  <a class="tab" href="<?= h(url('cash/worklist')) ?>">Buku Tunai</a>
  <a class="tab" href="<?= h(url('ar/worklist')) ?>">AR</a>
  <a class="tab is-active" href="<?= h(url('ap/worklist')) ?>">AP</a>
  <a class="tab" href="<?= h(url('bank/recon')) ?>">Bank</a>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Tambah bil AP</div>
    <div class="muted">Ringkas: bil pembekal (mock).</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('ap/worklist')) ?>">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="ap_add_bill" />

      <div class="form-row">
        <div class="col-4">
          <div class="label">Tarikh</div>
          <input class="input" type="date" name="tarikh" value="<?= h(system_date()) ?>" />
        </div>
        <div class="col-8">
          <div class="label">Pembekal</div>
          <input class="input" name="pembekal" placeholder="Nama pembekal" />
        </div>
        <div class="col-8">
          <div class="label">Perihal</div>
          <input class="input" name="perihal" placeholder="Contoh: sewaan / servis / kerja" />
        </div>
        <div class="col-4">
          <div class="label">Jumlah (RM)</div>
          <input class="input" name="jumlah" placeholder="0.00" />
        </div>
        <div class="col-4">
          <div class="label">Tarikh akhir</div>
          <input class="input" type="date" name="due" value="<?= h(date('Y-m-d', strtotime(system_date() . ' +14 days'))) ?>" />
        </div>
        <div class="col-8" style="display:flex; align-items:flex-end; gap:8px;">
          <button class="btn btn-primary btn-sm" type="submit">+ Tambah</button>
          <a class="btn btn-sm" href="<?= h(url('report/ap_aging')) ?>">Laporan aging</a>
        </div>
      </div>
    </form>

    <div class="small-note">Nota: Sistem sebenar perlu invois, PO, baucar bayaran, kelulusan, dan EFT.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Ringkasan</div>
    <div class="kpi"><strong><?= h((string)count($rows)) ?></strong><br/>Bil</div>
    <div class="hr"></div>
    <span class="badge info">Payment run (placeholder)</span>
    <span class="badge info">Aging</span>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai Bil AP</div>
    <div class="muted">Status ringkas: Terbuka / Selesai (mock).</div>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table" data-filters='[{"label":"Aging","column":8,"options":["Semua|","Semasa|Semasa","1-7|1-7","8-14|8-14","15-30|15-30","30+|30+"]}]'>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tarikh</th>
            <th>Pembekal</th>
            <th>Perihal</th>
            <th>Program</th>
            <th>Jumlah</th>
            <th>Baki</th>
            <th>Tarikh akhir</th>
            <th>Aging</th>
            <th>Status</th>
            <th style="width:180px">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <?php
              $due = (string)($r['due'] ?? '');
              $bucket = ap_aging_bucket($due, $today);
            ?>
            <tr>
              <td><strong><?= h($r['id'] ?? '-') ?></strong></td>
              <td><?= h($r['tarikh'] ?? '-') ?></td>
              <td><?= h($r['pembekal'] ?? '-') ?></td>
              <td><?= h($r['perihal'] ?? '-') ?></td>
              <td>
                <?php $pid = (string)($r['program_id'] ?? ''); ?>
                <?php if ($pid === ''): ?>
                  <span class="muted">—</span>
                <?php else: ?>
                  <a href="<?= h(url('operasi/program_view', ['id'=>$pid])) ?>"><?= h($pid) ?></a>
                <?php endif; ?>
              </td>
              <td><?= h(money((float)($r['jumlah'] ?? 0))) ?></td>
              <td><?= h(money((float)($r['baki'] ?? 0))) ?></td>
              <td><?= h($due ?: '-') ?></td>
              <td><span class="badge info"><?= h($bucket) ?></span></td>
              <td><span class="badge info"><?= h($r['status'] ?? '-') ?></span></td>
              <td>
                <button class="btn btn-sm" type="button" disabled>Lihat</button>
                <button class="btn btn-sm" type="button" disabled>Bayar</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
