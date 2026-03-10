<?php
ensure_module('trust_deposit');
$_SESSION['active_module'] = 'Amanah & Deposit';

$t = current_tenant();
$role = current_user_role();
$kwList = dimensi_list('kw');
$jabList = dimensi_list('jabatan');
$prjList = dimensi_list('projek');
$lokList = dimensi_list('lokasi');

$docs = $t['trust_docs'] ?? [];
$docs = array_values($docs);

$need = 0;
foreach ($docs as $d) {
  $st = (string)($d['status'] ?? '');
  if ($role === 'Penyemak' && $st === 'Untuk Semakan') $need++;
  if ($role === 'Pelulus' && in_array($st, ['Untuk Kelulusan', 'Diluluskan'], true)) $need++;
}
?>

<div class="page-header">
  <div>
    <div class="page-title">Amanah / Deposit</div>
    <div class="page-sub">Dokumen resit amanah/deposit (mock) dengan workflow.</div>
  </div>
  <div class="page-actions">
    <?php if ($need > 0): ?>
      <span class="badge warn"><?= $need ?> perlu tindakan</span>
    <?php endif; ?>
    <a class="btn btn-sm" href="<?= h(url('cash/worklist')) ?>">Buku Tunai</a>
    <a class="btn btn-sm" href="<?= h(url('kewangan')) ?>">Kewangan</a>
  </div>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header"><strong>Cipta Dokumen Amanah/Deposit</strong></div>
    <div class="card-body">
      <?php if (!can_do('create')): ?>
        <div class="alert warning">Peranan <strong><?= h($role) ?></strong> tidak boleh cipta dokumen.</div>
      <?php endif; ?>

      <form method="post" action="<?= h(url('trust/worklist')) ?>" class="stack" style="max-width:680px;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="trust_add_doc">

        <div class="grid cols-2">
          <div>
            <label>Tarikh</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="date" name="tarikh" value="<?= h(system_date()) ?>">
          </div>
          <div>
            <label>Jenis</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="jenis">
              <option value="Deposit">Deposit</option>
              <option value="Amanah">Amanah</option>
            </select>
          </div>
        </div>

        <div class="grid cols-2">
          <div>
            <label>Pembayar</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="pembayar" placeholder="Nama pembayar" value="">
          </div>
          <div>
            <label>Jumlah (RM)</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="number" step="0.01" name="jumlah" placeholder="0.00" value="">
          </div>
        </div>

        <div>
          <label>Perihal</label>
          <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="perihal" placeholder="Contoh: Deposit lesen / Amanah acara" value="">
        </div>

        <div class="grid cols-2">
          <div>
            <label>KW</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="kw">
              <?php foreach ($kwList as $r): ?>
                <option value="<?= h($r['kod']) ?>" <?= ($r['kod'] ?? '') === 'KW3' ? 'selected' : '' ?>><?= h($r['kod'].' — '.$r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Jabatan</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="jabatan">
              <option value="">— Pilih —</option>
              <?php foreach ($jabList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="grid cols-2">
          <div>
            <label>Projek</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="projek">
              <option value="">— (Tiada) —</option>
              <?php foreach ($prjList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Lokasi</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="lokasi">
              <option value="">— Pilih —</option>
              <?php foreach ($lokList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <button <?= can_do('create') ? '' : 'disabled' ?> class="btn btn-primary btn-sm" type="submit">Simpan Dokumen</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><strong>Nota</strong></div>
    <div class="card-body">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">Integrasi (mock)</div><div class="kv-v">Apabila “Pos”, sistem akan tambah transaksi Resit ke Buku Tunai.</div></div>
        <div class="kv-row"><div class="kv-k">Tujuan</div><div class="kv-v">Akaun amanah/deposit biasanya perlu pengasingan (KW khusus) & laporan baki.</div></div>
      </div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:14px;">
  <div class="card-header">
    <div><strong>Senarai Dokumen</strong></div>
    <div class="muted">Klik “Lihat” untuk workflow & audit trail.</div>
  </div>
  <div class="card-body">
    <?php
      table_toolbar([
        'filters' => [
          ['label' => 'Status', 'name' => 'status', 'type' => 'select', 'options' => ['', 'Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
          ['label' => 'Jenis', 'name' => 'jenis', 'type' => 'select', 'options' => ['', 'Deposit','Amanah']],
        ],
        'actions' => [
          ['label' => 'Export CSV', 'id' => 'btnExport'],
          ['label' => 'Print', 'id' => 'btnPrint'],
        ],
      ]);
    ?>

    <table class="table datatable" data-export-buttons="#btnExport,#btnPrint" data-filters="status:status,jenis:jenis">
      <thead>
        <tr>
          <th>ID</th>
          <th>Tarikh</th>
          <th>Jenis</th>
          <th>Pembayar</th>
          <th>Perihal</th>
          <th style="text-align:right;">Jumlah (RM)</th>
          <th>Status</th>
          <th style="width:120px;">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($docs as $d): ?>
          <tr>
            <td><?= h($d['id'] ?? '-') ?></td>
            <td><?= h($d['tarikh'] ?? '-') ?></td>
            <td><?= h($d['jenis'] ?? '-') ?></td>
            <td><?= h($d['pembayar'] ?? '-') ?></td>
            <td><?= h($d['perihal'] ?? '-') ?></td>
            <td style="text-align:right;"><?= h(money((float)($d['jumlah'] ?? 0))) ?></td>
            <td><span class="badge <?= h(workflow_badge_class((string)($d['status'] ?? ''))) ?>"><?= h(workflow_label((string)($d['status'] ?? ''))) ?></span></td>
            <td><a class="btn btn-sm" href="<?= h(url('trust/view', ['id' => (string)($d['id'] ?? '')])) ?>">Lihat</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
