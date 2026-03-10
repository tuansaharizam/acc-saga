<?php
$t = current_tenant();
$batchCount = count($t['batches'] ?? []);
$coaCount = count($t['coa'] ?? []);
$licCount = count($t['licences'] ?? []);
$enfCount = count($t['enforcement_cases'] ?? []);
?>

<div class="grid cols-3">
  <div class="card card-pad">
    <div class="h2">Tindakan pantas</div>
    <div class="muted">Mulakan kerja dalam 1 klik.</div>
    <div class="hr"></div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a class="btn btn-primary btn-sm" href="<?= h(url('gl/jurnal_baharu')) ?>">+ Jurnal Baharu</a>
      <a class="btn btn-sm" href="<?= h(url('cash/worklist')) ?>">Buku Tunai</a>
      <a class="btn btn-sm" href="<?= h(url('gl/coa')) ?>">Carta Akaun</a>
      <a class="btn btn-sm" href="<?= h(url('report/pack')) ?>">Jana Pek Penyata</a>
      <a class="btn btn-sm" href="<?= h(url('operasi/lesen')) ?>">Permohonan Lesen</a>
    </div>
    <div class="small-note">Sasaran UX: ≤ 3 klik dari papan pemuka ke fungsi utama.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Ringkasan</div>
    <div class="grid cols-2" style="margin-top:10px;">
      <div class="kpi"><strong><?= h((string)$batchCount) ?></strong><br/>Batch/kerja menunggu</div>
      <div class="kpi"><strong><?= h((string)$coaCount) ?></strong><br/>Akaun COA</div>
      <div class="kpi"><strong><?= h((string)$licCount) ?></strong><br/>Lesen (rekod)</div>
      <div class="kpi"><strong><?= h((string)$enfCount) ?></strong><br/>Kes penguatkuasaan</div>
    </div>
  </div>

  <div class="card card-pad">
    <div class="h2">Status pematuhan</div>
    <div class="muted">SAGA: workflow, EFT, jejak audit, eksport audit.</div>
    <div class="hr"></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <span class="badge ok">Jejak audit</span>
      <span class="badge ok">Aliran kerja</span>
      <span class="badge info">Multi-penyewa</span>
      <span class="badge warn">DRP (placeholder)</span>
    </div>
    <div class="small-note">Nota: ini mockup UI sahaja (tiada integrasi EFT/bank).</div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad" style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
    <div>
      <div class="h2">Senarai kerja</div>
      <div class="muted">Item yang memerlukan tindakan/kelulusan.</div>
    </div>
    <a class="btn btn-sm" href="<?= h(url('kewangan')) ?>">Buka modul Kewangan</a>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <div class="form-row">
      <div class="col-4">
        <div class="label">Penapis ringkas</div>
        <input class="input" placeholder="Jenis / status / kata kunci… (mockup)" disabled />
      </div>
      <div class="col-4">
        <div class="label">Julat tarikh</div>
        <input class="input" placeholder="2026-03-01 hingga 2026-03-31" disabled />
      </div>
      <div class="col-4">
        <div class="label">&nbsp;</div>
        <button class="btn btn-sm" disabled>Carian</button>
      </div>
    </div>

    <div style="height:12px"></div>

    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Jenis</th>
            <th>Rujukan</th>
            <th>Disedia oleh</th>
            <th>Jumlah</th>
            <th>Status</th>
            <th style="width:160px">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($t['batches'])): ?>
            <?php foreach ($t['batches'] as $b): ?>
              <tr>
                <td><?= h($b['jenis']) ?></td>
                <td><strong><?= h($b['batch']) ?></strong></td>
                <td><?= h($b['disedia_oleh']) ?></td>
                <td><?= h(money((float)$b['jumlah'])) ?></td>
                <td>
                  <?php
                    $badge = 'info';
                    if ($b['status'] === 'Menunggu kelulusan') $badge = 'warn';
                    if ($b['status'] === 'Diluluskan') $badge = 'ok';
                  ?>
                  <span class="badge <?= h($badge) ?>"><?= h($b['status']) ?></span>
                </td>
                <td>
                  <?php if ($b['status'] === 'Menunggu kelulusan'): ?>
                    <form method="post" action="<?= h(url('dashboard')) ?>" style="display:flex; gap:8px;">
                      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                      <input type="hidden" name="action" value="approve_batch" />
                      <input type="hidden" name="batch_id" value="<?= h($b['batch']) ?>" />
                      <button class="btn btn-primary btn-sm" type="submit">Lulus</button>
                      <a class="btn btn-sm" href="<?= h(url('gl/worklist')) ?>">Lihat</a>
                    </form>
                  <?php else: ?>
                    <a class="btn btn-sm" href="<?= h(url('gl/worklist')) ?>">Lihat</a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="small-note">Tip: guna carian global <span class="kbd">Ctrl</span> + <span class="kbd">K</span> untuk lompat terus ke modul.</div>
  </div>
</div>
