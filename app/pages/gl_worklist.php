<?php
ensure_module('gl');
$t = current_tenant();
$role = current_user_role();

$journals = $t['journals'] ?? [];

$needAction = 0;
foreach ($journals as $j) {
  $st = $j['status'] ?? '';
  if ($role === 'Penyemak' && $st === 'Untuk Semakan') $needAction++;
  if ($role === 'Pelulus' && $st === 'Untuk Kelulusan') $needAction++;
  if ($role === 'Pelulus' && $st === 'Diluluskan') $needAction++; // pos
  if ($role === 'Penyedia' && $st === 'Ditolak') $needAction++;
}
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('kewangan')) ?>">← Kewangan</a>
  <a class="tab is-active" href="<?= h(url('gl/worklist')) ?>">Senarai Kerja</a>
  <a class="tab" href="<?= h(url('gl/coa')) ?>">Carta Akaun</a>
  <a class="tab" href="<?= h(url('gl/jurnal_baharu')) ?>">Jurnal</a>
  <span class="tab" title="Placeholder">Batch</span>
  <span class="tab" title="Placeholder">Tutup Tempoh</span>
  <span class="tab" title="Placeholder">Laporan</span>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Ringkasan</div>
    <div class="muted">Tempoh semasa: <strong>2026-03</strong></div>
    <div class="hr"></div>
    <div class="grid cols-2">
      <div class="kpi"><strong><?= h((string)count($journals)) ?></strong><br/>Jurnal</div>
      <div class="kpi"><strong><?= h((string)count($t['batches'])) ?></strong><br/>Batch (contoh)</div>
    </div>
    <div style="height:10px"></div>
    <div class="small-note">
      Tugasan untuk peranan anda (<strong><?= h($role) ?></strong>): <strong><?= h((string)$needAction) ?></strong>
      <?php if ($role !== 'Penyedia' && $role !== 'Penyemak' && $role !== 'Pelulus'): ?>
        <div class="muted" style="margin-top:4px;">Tip: tukar profil di bar atas untuk demo workflow.</div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card card-pad">
    <div class="h2">Akses pantas</div>
    <div class="muted">Semua fungsi maksimum 3 klik dari papan pemuka.</div>
    <div class="hr"></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-primary btn-sm" href="<?= h(url('gl/jurnal_baharu')) ?>">+ Jurnal Baharu</a>
      <a class="btn btn-sm" href="<?= h(url('gl/coa')) ?>">Urus COA</a>
      <a class="btn btn-ghost btn-sm" href="<?= h(url('admin/audit')) ?>">Log Audit</a>
    </div>
    <div class="small-note">Nota: penutupan harian/period end akan dibina kemudian (mockup).</div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad" style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
    <div>
      <div class="h2">Senarai kerja — Perakaunan (Batch)</div>
      <div class="muted">Contoh batch yang memerlukan tindakan.</div>
    </div>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table" data-filters='[{"label":"Status","column":4,"options":["Semua|","Menunggu kelulusan|Menunggu kelulusan","Diluluskan|Diluluskan"]}]'>
        <thead>
          <tr>
            <th>Batch</th>
            <th>Jenis</th>
            <th>Disedia oleh</th>
            <th>Jumlah</th>
            <th>Status</th>
            <th style="width:180px">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (($t['batches'] ?? []) as $b): ?>
            <tr>
              <td><strong><?= h($b['batch']) ?></strong></td>
              <td><?= h($b['jenis']) ?></td>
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
                  <form method="post" action="<?= h(url('gl/worklist')) ?>" style="display:flex; gap:8px;">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                    <input type="hidden" name="action" value="approve_batch" />
                    <input type="hidden" name="batch_id" value="<?= h($b['batch']) ?>" />
                    <button class="btn btn-primary btn-sm" type="submit">Lulus</button>
                    <button class="btn btn-sm" type="button" disabled>Lihat</button>
                  </form>
                <?php else: ?>
                  <button class="btn btn-sm" type="button" disabled>Lihat</button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad" style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
    <div>
      <div class="h2">Jurnal</div>
      <div class="muted">Draf, semakan & kelulusan (sesi semasa).</div>
    </div>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table" data-quick='[{"text":"+ Jurnal","href":"<?= h(url('gl/jurnal_baharu')) ?>"}]'
             data-filters='[{"label":"Status","column":5,"options":["Semua|","Draf|Draf","Untuk Semakan|Untuk Semakan","Untuk Kelulusan|Untuk Kelulusan","Diluluskan|Diluluskan","Dipost|Dipost","Ditolak|Ditolak"]}]'>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tarikh</th>
            <th>Rujukan</th>
            <th>Keterangan</th>
            <th>Jumlah</th>
            <th>Status</th>
            <th style="width:180px">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (array_reverse($journals) as $j): ?>
            <?php
              $st = (string)($j['status'] ?? 'Draf');
              $badge = workflow_badge_class($st);
              $id = (string)($j['id'] ?? '');
            ?>
            <tr>
              <td><strong><?= h($id) ?></strong></td>
              <td><?= h($j['tarikh'] ?? '-') ?></td>
              <td><?= h(($j['rujukan'] ?? '') ?: '-') ?></td>
              <td><?= h(($j['keterangan'] ?? '') ?: '-') ?></td>
              <td><?= h(money((float)($j['jumlah'] ?? 0))) ?></td>
              <td><span class="badge <?= h($badge) ?>"><?= h($st) ?></span></td>
              <td>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                  <a class="btn btn-sm" href="<?= h(url('gl/jurnal', ['id' => $id])) ?>">Lihat</a>

                  <?php if ($role === 'Penyemak' && $st === 'Untuk Semakan'): ?>
                    <a class="btn btn-primary btn-sm" href="<?= h(url('gl/jurnal', ['id' => $id])) ?>">Semak</a>
                  <?php elseif ($role === 'Pelulus' && $st === 'Untuk Kelulusan'): ?>
                    <a class="btn btn-primary btn-sm" href="<?= h(url('gl/jurnal', ['id' => $id])) ?>">Lulus</a>
                  <?php elseif ($role === 'Pelulus' && $st === 'Diluluskan'): ?>
                    <a class="btn btn-primary btn-sm" href="<?= h(url('gl/jurnal', ['id' => $id])) ?>">Pos</a>
                  <?php elseif ($role === 'Penyedia' && $st === 'Ditolak'): ?>
                    <a class="btn btn-primary btn-sm" href="<?= h(url('gl/jurnal', ['id' => $id])) ?>">Tindakan</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if (empty($journals)): ?>
      <div class="small-note">Tiada jurnal lagi. Klik <strong>+ Jurnal</strong> untuk mula.</div>
    <?php endif; ?>
  </div>
</div>
