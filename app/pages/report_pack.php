<?php
$t = current_tenant();
$rows = $t['report_pack'] ?? [];
?>

<div class="tabs">
  <a class="tab is-active" href="<?= h(url('report/pack')) ?>">Pek Penyata</a>
  <a class="tab" href="<?= h(url('report/trial_balance')) ?>">Trial Balance</a>
  <a class="tab" href="<?= h(url('report/gl')) ?>">Lejar Am</a>
  <a class="tab" href="<?= h(url('report/cashbook')) ?>">Buku Tunai</a>
  <a class="tab" href="<?= h(url('report/ar_aging')) ?>">AR Aging</a>
  <a class="tab" href="<?= h(url('report/ap_aging')) ?>">AP Aging</a>
</div>

<div class="card">
  <div class="card-pad" style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
    <div>
      <div class="h2">Pek Penyata Kewangan</div>
      <div class="muted">Mockup: jana/print bila-bila masa (tanpa enjin laporan sebenar).</div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a class="btn btn-sm" href="#" onclick="alert('Mockup: jana semua akan memproses dan simpan snapshot.'); return false;">Jana Semua</a>
      <a class="btn btn-primary btn-sm" href="#" onclick="alert('Mockup: eksport PDF/Excel akan dibina kemudian.'); return false;">Eksport</a>
    </div>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <div class="form-row">
      <div class="col-4">
        <div class="label">Tempoh</div>
        <input class="input" value="<?= h(substr(system_date(), 0, 7)) ?>" disabled />
      </div>
      <div class="col-4">
        <div class="label">Standard</div>
        <input class="input" value="MPSAS / SAGA" disabled />
      </div>
      <div class="col-4">
        <div class="label">Versi</div>
        <input class="input" value="v0.8.1 (mockup)" disabled />
      </div>
    </div>

    <div style="height:12px"></div>

    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Seksyen</th>
            <th>Status</th>
            <th>Kemaskini</th>
            <th>Catatan</th>
            <th style="width:160px">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $r): ?>
              <?php
                $badge = 'info';
                if ($r['status'] === 'Sedia') $badge = 'ok';
                if ($r['status'] === 'Semakan') $badge = 'warn';
              ?>
              <tr>
                <td><strong><?= h($r['seksyen']) ?></strong></td>
                <td><span class="badge <?= h($badge) ?>"><?= h($r['status']) ?></span></td>
                <td><?= h($r['kemaskini']) ?></td>
                <td><?= h($r['catatan']) ?></td>
                <td>
                  <button class="btn btn-sm" type="button" disabled>Lihat</button>
                  <button class="btn btn-sm" type="button" disabled>Jana</button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="small-note">Untuk audit: sistem sebenar perlu sokong eksport data (GL, AP, AR, aset) + jejak audit minima 2 tahun.</div>
  </div>
</div>
