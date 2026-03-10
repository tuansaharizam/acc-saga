<?php
ensure_module('cash');
$t = current_tenant();
$role = current_user_role();

$cash = $t['cashbook'] ?? ['bank_accounts' => [], 'transactions' => [], 'bank_statements' => []];
$rows = array_reverse($cash['transactions'] ?? []);

$programId = trim((string)($_GET['program_id'] ?? ''));
$program = null;
$programTitle = '';
if ($programId !== '') {
  $program = operasi_program_get($programId);
  if (!$program) {
    flash('warning', 'Program tidak ditemui.');
    $programId = '';
  } else {
    $pDept = strtoupper((string)($program['dept'] ?? ''));
    if (!user_can_access_dept($pDept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
      flash('danger', 'Akses ditolak: program di luar jabatan anda.');
      redirect(url('cash/worklist'));
    }
    $programTitle = (string)($program['tajuk'] ?? '');
    // Filter paparan transaksi kepada program ini sahaja.
    $rows = array_values(array_filter($rows, function($tx) use ($programId){
      return (string)($tx['program_id'] ?? '') === $programId;
    }));
  }
}

$needAction = 0;
foreach ($rows as $tx) {
  if (($tx['status'] ?? '') === 'Draf' && in_array($role, ['Pelulus', 'Admin Sistem'], true)) {
    $needAction++;
  }
}
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('kewangan')) ?>">← Kewangan</a>
  <a class="tab" href="<?= h(url('gl/worklist')) ?>">Lejar Am</a>
  <a class="tab is-active" href="<?= h(url('cash/worklist')) ?>">Buku Tunai</a>
  <a class="tab" href="<?= h(url('ar/worklist')) ?>">AR</a>
  <a class="tab" href="<?= h(url('ap/worklist')) ?>">AP</a>
  <a class="tab" href="<?= h(url('bank/recon')) ?>">Bank</a>
</div>
<?php if ($programId !== '' && $program): ?>
<div class="card card-pad" style="margin-top:12px;">
  <div style="display:flex; justify-content:space-between; gap:10px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <div class="h2">Buku Tunai (Program)</div>
      <div class="muted">Program: <strong><?= h($programId) ?></strong><?= $programTitle!=='' ? ' • '.h($programTitle) : '' ?> • Bahagian: <?= h(strtoupper((string)($program['dept'] ?? ''))) ?></div>
      <div class="small-note" style="margin-top:6px;">Nota: Tambah transaksi di sini akan dipautkan kepada program ini (mock) dan tertakluk kepada gating (Anugerah dipost).</div>
    </div>
    <div>
      <a class="btn btn-sm btn-outline-dark" href="<?= h(url('operasi/program_view', ['id'=>$programId,'tab'=>'transaksi'])) ?>">Kembali ke Program</a>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Resit</div>
    <div class="muted">Daftar resit (EFT / Tunai / Cek) — mock.</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('cash/worklist')) ?>">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="cash_add_receipt" />
<?php if ($programId !== ''): ?>
      <input type="hidden" name="program_id" value="<?= h($programId) ?>" />
      <input type="hidden" name="return_to" value="<?= h(url('operasi/program_view', ['id'=>$programId, 'tab'=>'transaksi'])) ?>" />
<?php endif; ?>

      <div class="form-row">
        <div class="col-4">
          <div class="label">Tarikh</div>
          <input class="input" type="date" name="tarikh" value="<?= h(system_date()) ?>" />
        </div>
        <div class="col-8">
          <div class="label">Pembayar</div>
          <input class="input" name="pembayar" placeholder="Nama pembayar" />
        </div>
        <div class="col-4">
          <div class="label">Kaedah</div>
          <select class="select" name="kaedah" style="width:100%">
            <option value="EFT">EFT</option>
            <option value="Tunai">Tunai</option>
            <option value="Cek">Cek</option>
          </select>
        </div>
        <div class="col-4">
          <div class="label">Jumlah (RM)</div>
          <input class="input" name="jumlah" placeholder="0.00" />
        </div>
        <div class="col-4" style="display:flex; align-items:flex-end; gap:8px;">
          <button class="btn btn-primary btn-sm" type="submit">+ Tambah</button>
          <a class="btn btn-sm" href="<?= h(url('bank/recon')) ?>">Rekon bank</a>
        </div>
      </div>
    </form>
    <div class="small-note">Nota: Sistem sebenar perlu resit rasmi, nombor siri, integrasi hasil & penutupan harian.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Pembayaran</div>
    <div class="muted">Daftar pembayaran (EFT) — mock.</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('cash/worklist')) ?>">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="cash_add_payment" />
<?php if ($programId !== ''): ?>
      <input type="hidden" name="program_id" value="<?= h($programId) ?>" />
      <input type="hidden" name="return_to" value="<?= h(url('operasi/program_view', ['id'=>$programId, 'tab'=>'transaksi'])) ?>" />
<?php endif; ?>

      <div class="form-row">
        <div class="col-4">
          <div class="label">Tarikh</div>
          <input class="input" type="date" name="tarikh" value="<?= h(system_date()) ?>" />
        </div>
        <div class="col-8">
          <div class="label">Pembekal</div>
          <input class="input" name="pembekal" placeholder="Nama pembekal" />
        </div>
        <div class="col-4">
          <div class="label">Kaedah</div>
          <select class="select" name="kaedah" style="width:100%">
            <option value="EFT">EFT</option>
            <option value="Tunai">Tunai</option>
            <option value="Cek">Cek</option>
          </select>
        </div>
        <div class="col-4">
          <div class="label">Jumlah (RM)</div>
          <input class="input" name="jumlah" placeholder="0.00" />
        </div>
        <div class="col-4" style="display:flex; align-items:flex-end; gap:8px;">
          <button class="btn btn-primary btn-sm" type="submit">+ Tambah</button>
          <span class="badge info">Tugasan: <?= h((string)$needAction) ?></span>
        </div>
      </div>
    </form>
    <div class="small-note">Cadangan: payment run, 2-lapis semakan & EFT file.</div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Transaksi Buku Tunai</div>
    <div class="muted">Resit & pembayaran. Status: Draf → Dipost (mock).</div>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table" data-filters='[{"label":"Status","column":6,"options":["Semua|","Draf|Draf","Dipost|Dipost"]},{"label":"Jenis","column":2,"options":["Semua|","Resit|Resit","Pembayaran|Pembayaran"]}]'
             data-quick='[{"text":"Rekonsiliasi Bank","href":"<?= h(url('bank/recon')) ?>"}]'>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tarikh</th>
            <th>Jenis</th>
            <th>Pihak</th>
            <th>Kaedah</th>
            <th>Jumlah</th>
            <th>Status</th>
            <th style="width:180px">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <?php $st = (string)($r['status'] ?? 'Draf'); ?>
            <tr>
              <td><strong><?= h($r['id'] ?? '-') ?></strong></td>
              <td><?= h($r['tarikh'] ?? '-') ?></td>
              <td><?= h($r['jenis'] ?? '-') ?></td>
              <td><?= h($r['pembayar'] ?? '-') ?></td>
              <td><?= h($r['kaedah'] ?? '-') ?></td>
              <td><?= h(money((float)($r['jumlah'] ?? 0))) ?></td>
              <td><span class="badge <?= h(workflow_badge_class($st)) ?>"><?= h($st) ?></span></td>
              <td>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                  <button class="btn btn-sm" type="button" disabled>Lihat</button>
                  <?php if ($st === 'Draf' && in_array($role, ['Pelulus', 'Admin Sistem'], true)): ?>
                    <form method="post" action="<?= h(url('cash/worklist')) ?>" style="display:inline">
                      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                      <input type="hidden" name="action" value="cash_post_tx" />
                      <input type="hidden" name="id" value="<?= h($r['id'] ?? '') ?>" />
                      <button class="btn btn-primary btn-sm" type="submit">Pos</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if (empty($rows)): ?>
      <div class="small-note">Tiada transaksi lagi. Gunakan borang Resit/Pembayaran di atas.</div>
    <?php endif; ?>
  </div>
</div>
