<?php
ensure_module('gl');
$t =& current_tenant();

$id = (string)($_GET['id'] ?? '');
$journal = null;
foreach (($t['journals'] ?? []) as $j) {
  if (($j['id'] ?? '') === $id) { $journal = $j; break; }
}

if (!$journal) {
  flash('danger', 'Jurnal tidak ditemui.');
  redirect(url('gl/worklist'));
}

$coaIndex = [];
foreach (($t['coa'] ?? []) as $a) {
  $coaIndex[$a['kod']] = $a;
}

$status = (string)($journal['status'] ?? 'Draf');
$badge = workflow_badge_class($status);
$role = current_user_role();

// Helpers for workflow status
$stepPreparedDone = true; // always created
$stepReviewedDone = !empty($journal['disemak_oleh']);
$stepApprovedDone = !empty($journal['dilulus_oleh']);
$stepPostedDone = !empty($journal['dipos_oleh']);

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

<div class="card">
  <div class="card-pad" style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start;">
    <div>
      <div class="h2">Jurnal: <?= h($journal['id']) ?></div>
      <div class="muted">Status: <span class="badge <?= h($badge) ?>"><?= h($status) ?></span></div>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end;">
      <a class="btn btn-sm" href="<?= h(url('gl/worklist')) ?>">← Kembali</a>
      <a class="btn btn-ghost btn-sm" href="#" onclick="window.print(); return false;">Cetak</a>
    </div>
  </div>

  <div class="card-pad" style="padding-top:0;">

    <!-- Workflow Stepper (draft → semak → lulus → pos) -->
    <div class="wf">
      <div class="wf-step <?= $stepPreparedDone ? 'done' : '' ?>">
        <div class="wf-dot"></div>
        <div class="wf-title">Penyedia</div>
        <div class="wf-meta muted"><?= h($journal['disedia_oleh'] ?? '-') ?> • <?= h($journal['disedia_pada'] ?? '-') ?></div>
      </div>

      <div class="wf-line"></div>

      <div class="wf-step <?= $stepReviewedDone ? 'done' : ($status === 'Untuk Semakan' ? 'active' : '') ?>">
        <div class="wf-dot"></div>
        <div class="wf-title">Penyemak</div>
        <div class="wf-meta muted"><?= h(($journal['disemak_oleh'] ?? '-') ?: '-') ?><?= !empty($journal['disemak_pada']) ? ' • ' . h($journal['disemak_pada']) : '' ?></div>
      </div>

      <div class="wf-line"></div>

      <div class="wf-step <?= $stepApprovedDone ? 'done' : ($status === 'Untuk Kelulusan' ? 'active' : '') ?>">
        <div class="wf-dot"></div>
        <div class="wf-title">Pelulus</div>
        <div class="wf-meta muted"><?= h(($journal['dilulus_oleh'] ?? '-') ?: '-') ?><?= !empty($journal['dilulus_pada']) ? ' • ' . h($journal['dilulus_pada']) : '' ?></div>
      </div>

      <div class="wf-line"></div>

      <div class="wf-step <?= $stepPostedDone ? 'done' : ($status === 'Diluluskan' ? 'active' : '') ?>">
        <div class="wf-dot"></div>
        <div class="wf-title">Pos</div>
        <div class="wf-meta muted"><?= h(($journal['dipos_oleh'] ?? '-') ?: '-') ?><?= !empty($journal['dipos_pada']) ? ' • ' . h($journal['dipos_pada']) : '' ?></div>
      </div>
    </div>

    <?php if ($status === 'Ditolak'): ?>
      <div class="flash flash-warning" style="margin-top:10px;">
        <strong>Ditolak:</strong> <?= h($journal['ditolak_sebab'] ?? '-') ?>
        <div class="muted" style="margin-top:4px;">Oleh <?= h($journal['ditolak_oleh'] ?? '-') ?> pada <?= h($journal['ditolak_pada'] ?? '-') ?>.</div>
      </div>
    <?php endif; ?>

    <div style="height:12px"></div>

    <!-- Header Summary -->
    <div class="grid cols-2">
      <div class="card card-pad">
        <div class="h2">Ringkasan</div>
        <div class="hr"></div>
        <div class="kv">
          <div class="kv-row"><div class="kv-k">Tarikh</div><div class="kv-v"><?= h($journal['tarikh'] ?? '-') ?></div></div>
          <div class="kv-row"><div class="kv-k">Tempoh</div><div class="kv-v"><?= h($journal['tempoh'] ?? '-') ?></div></div>
          <div class="kv-row"><div class="kv-k">Rujukan</div><div class="kv-v"><?= h(($journal['rujukan'] ?? '') ?: '-') ?></div></div>
          <div class="kv-row"><div class="kv-k">Keterangan</div><div class="kv-v"><?= h(($journal['keterangan'] ?? '') ?: '-') ?></div></div>
          <div class="kv-row"><div class="kv-k">Jumlah</div><div class="kv-v"><strong><?= h(money((float)($journal['jumlah'] ?? 0))) ?></strong></div></div>
        </div>
      </div>

      <div class="card card-pad">
        <div class="h2">Dimensi</div>
        <div class="muted">Struktur KW/Jabatan/Projek/Lokasi (header)</div>
        <div class="hr"></div>
        <?php $d = $journal['dimensi'] ?? ['kw'=>'','jabatan'=>'','projek'=>'','lokasi'=>'']; ?>
        <div class="kv">
          <div class="kv-row"><div class="kv-k">KW</div><div class="kv-v"><?= h(dimensi_label('kw', (string)($d['kw'] ?? ''))) ?></div></div>
          <div class="kv-row"><div class="kv-k">Jabatan</div><div class="kv-v"><?= h(dimensi_label('jabatan', (string)($d['jabatan'] ?? ''))) ?></div></div>
          <div class="kv-row"><div class="kv-k">Projek</div><div class="kv-v"><?= h(($d['projek'] ?? '') ?: '-') ?></div></div>
          <div class="kv-row"><div class="kv-k">Lokasi</div><div class="kv-v"><?= h(dimensi_label('lokasi', (string)($d['lokasi'] ?? ''))) ?></div></div>
        </div>
      </div>
    </div>

    <div style="height:12px"></div>

    <!-- Actions (role-based) -->
    <div class="actions-bar" style="justify-content:flex-start; flex-wrap:wrap;">

      <?php if ($status === 'Draf' && $role === 'Penyedia'): ?>
        <form method="post" action="<?= h(url('gl/jurnal', ['id' => $journal['id']])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="action" value="journal_submit_review" />
          <input type="hidden" name="id" value="<?= h($journal['id']) ?>" />
          <button class="btn btn-primary btn-sm" type="submit">Hantar untuk semakan</button>
        </form>
      <?php endif; ?>

      <?php if ($status === 'Ditolak' && $role === 'Penyedia'): ?>
        <form method="post" action="<?= h(url('gl/jurnal', ['id' => $journal['id']])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="action" value="journal_reopen" />
          <input type="hidden" name="id" value="<?= h($journal['id']) ?>" />
          <button class="btn btn-sm" type="submit">Buka semula (Draf)</button>
          <button class="btn btn-primary btn-sm" type="button" disabled>Kemaskini (mock)</button>
        </form>
      <?php endif; ?>

      <?php if ($status === 'Untuk Semakan' && $role === 'Penyemak'): ?>
        <form method="post" action="<?= h(url('gl/jurnal', ['id' => $journal['id']])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="id" value="<?= h($journal['id']) ?>" />
          <button class="btn btn-primary btn-sm" type="submit" name="action" value="journal_submit_approval">Sahkan & hantar kepada Pelulus</button>
          <button class="btn btn-sm" type="button" onclick="document.getElementById('rejectBox').classList.toggle('is-open'); return false;">Tolak</button>
        </form>
      <?php endif; ?>

      <?php if ($status === 'Untuk Kelulusan' && $role === 'Pelulus'): ?>
        <form method="post" action="<?= h(url('gl/jurnal', ['id' => $journal['id']])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="id" value="<?= h($journal['id']) ?>" />
          <button class="btn btn-primary btn-sm" type="submit" name="action" value="journal_approve">Lulus</button>
          <button class="btn btn-sm" type="button" onclick="document.getElementById('rejectBox').classList.toggle('is-open'); return false;">Tolak</button>
        </form>
      <?php endif; ?>

      <?php if ($status === 'Diluluskan'): ?>
        <?php if (in_array($role, ['Pelulus', 'Admin Sistem'], true)): ?>
          <form method="post" action="<?= h(url('gl/jurnal', ['id' => $journal['id']])) ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
            <input type="hidden" name="action" value="journal_post" />
            <input type="hidden" name="id" value="<?= h($journal['id']) ?>" />
            <button class="btn btn-primary btn-sm" type="submit">Pos ke lejar</button>
            <span class="muted">Lulus → pos (mock).</span>
          </form>
        <?php else: ?>
          <span class="badge ok">Diluluskan</span>
          <span class="muted">Menunggu tindakan pos oleh Pelulus.</span>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ($status === 'Dipost'): ?>
        <span class="badge ok">Dipost</span>
        <span class="muted">Telah dipos ke lejar (mock).</span>
      <?php endif; ?>

      <?php if (($status === 'Untuk Semakan' && $role !== 'Penyemak') || ($status === 'Untuk Kelulusan' && $role !== 'Pelulus')): ?>
        <span class="muted">Tiada tindakan untuk peranan anda pada status ini.</span>
      <?php endif; ?>

    </div>

    <div id="rejectBox" class="collapse" style="margin-top:10px;">
      <div class="card card-pad" style="border:1px solid #f59e0b;">
        <div class="h2">Tolak dokumen</div>
        <div class="muted">Masukkan sebab ringkas (akan direkod dalam jejak audit).</div>
        <div style="height:8px"></div>
        <form method="post" action="<?= h(url('gl/jurnal', ['id' => $journal['id']])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="action" value="journal_reject" />
          <input type="hidden" name="id" value="<?= h($journal['id']) ?>" />
          <div class="form-row">
            <div class="col-9">
              <input class="input" name="sebab" placeholder="Contoh: Akaun tidak tepat / dokumen sokongan tidak lengkap" />
            </div>
            <div class="col-3">
              <button class="btn btn-sm" type="submit">Sahkan Tolak</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div style="height:12px"></div>

    <!-- Lines -->
    <div class="card">
      <div class="card-pad">
        <div class="h2">Butiran (baris jurnal)</div>
        <div class="muted">Debit = Kredit (seimbang).</div>
      </div>
      <div class="card-pad" style="padding-top:0;">
        <div class="table-wrap">
          <table class="table" data-filters='[{"label":"KW","column":2,"options":["Semua|","KW1|KW1","KW2|KW2","KW3|KW3"]},{"label":"Jabatan","column":3,"options":["Semua|","KEW|KEW","KEJ|KEJ","KPP|KPP","LDS|LDS","PKT|PKT","LIS|LIS"]}]'>
            <thead>
              <tr>
                <th style="width:60px">#</th>
                <th style="min-width:240px">Akaun</th>
                <th>KW</th>
                <th>Jabatan</th>
                <th>Projek</th>
                <th>Lokasi</th>
                <th style="width:140px">Debit</th>
                <th style="width:140px">Kredit</th>
              </tr>
            </thead>
            <tbody>
              <?php $i = 1; foreach (($journal['lines'] ?? []) as $ln): ?>
                <?php $a = $coaIndex[$ln['akaun']] ?? null; ?>
                <tr>
                  <td class="muted"><?= $i++ ?></td>
                  <td>
                    <strong><?= h($ln['akaun']) ?></strong>
                    <div class="muted" style="margin-top:2px; font-size:12px;">
                      <?= h($a['perihal'] ?? '-') ?>
                    </div>
                  </td>
                  <td><?= h($ln['kw'] ?? '') ?></td>
                  <td><?= h($ln['jabatan'] ?? '') ?></td>
                  <td><?= h(($ln['projek'] ?? '') ?: '-') ?></td>
                  <td><?= h($ln['lokasi'] ?? '') ?></td>
                  <td><?= h(money((float)($ln['debit'] ?? 0))) ?></td>
                  <td><?= h(money((float)($ln['kredit'] ?? 0))) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div style="height:12px"></div>

    <!-- Audit trail -->
    <div class="card">
      <div class="card-pad">
        <div class="h2">Jejak audit (dokumen)</div>
        <div class="muted">Disimpan dalam sesi (mockup).</div>
      </div>
      <div class="card-pad" style="padding-top:0;">
        <div class="table-wrap">
          <table class="table" data-quick='[{"text":"Buka Log Audit (Admin)","href":"<?= h(url('admin/audit')) ?>","class":"ghost"}]'>
            <thead>
              <tr>
                <th>Masa</th>
                <th>Pengguna</th>
                <th>Peristiwa</th>
                <th>Catatan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach (($journal['trail'] ?? []) as $tr): ?>
                <tr>
                  <td><?= h($tr['masa'] ?? '') ?></td>
                  <td><?= h($tr['pengguna'] ?? '') ?></td>
                  <td><?= h($tr['peristiwa'] ?? '') ?></td>
                  <td><?= h(($tr['catatan'] ?? '') ?: '-') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</div>

