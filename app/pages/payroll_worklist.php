<?php
ensure_module('payroll');
$_SESSION['active_module'] = 'Gaji';

$t = current_tenant();
$role = current_user_role();
$kwList = dimensi_list('kw');
$jabList = dimensi_list('jabatan');
$prjList = dimensi_list('projek');
$lokList = dimensi_list('lokasi');

$docs = $t['payroll_runs'] ?? [];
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
    <div class="page-title">Payroll (Gaji)</div>
    <div class="page-sub">Run gaji ringkas (mock) dengan workflow & auto jurnal GL (bila pos).</div>
  </div>
  <div class="page-actions">
    <?php if ($need > 0): ?>
      <span class="badge warn"><?= $need ?> perlu tindakan</span>
    <?php endif; ?>
    <a class="btn btn-sm" href="<?= h(url('gl/worklist')) ?>">Lejar Am</a>
    <a class="btn btn-sm" href="<?= h(url('kewangan')) ?>">Kewangan</a>
  </div>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header"><strong>Cipta Run Gaji</strong></div>
    <div class="card-body">
      <?php if (!can_do('create')): ?>
        <div class="alert warning">Peranan <strong><?= h($role) ?></strong> tidak boleh cipta run gaji.</div>
      <?php endif; ?>

      <form method="post" action="<?= h(url('payroll/worklist')) ?>" class="stack" style="max-width:680px;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="payroll_add_run">

        <div class="grid cols-2">
          <div>
            <label>Tempoh (YYYY-MM)</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="month" name="tempoh" value="<?= h(substr(system_date(),0,7)) ?>">
          </div>
          <div>
            <label>Tarikh Bayaran</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="date" name="tarikh" value="<?= h(system_date()) ?>">
          </div>
        </div>

        <div class="grid cols-3">
          <div>
            <label>Jumlah Kasar (RM)</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="number" step="0.01" name="jumlah_kasar" placeholder="0.00" value="">
          </div>
          <div>
            <label>Potongan (RM)</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="number" step="0.01" name="potongan" placeholder="0.00" value="">
          </div>
          <div>
            <label>Jumlah Bersih (RM)</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="number" step="0.01" name="jumlah_bersih" placeholder="0.00" value="">
          </div>
        </div>

        <div class="grid cols-2">
          <div>
            <label>KW</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="kw">
              <option value="">— Pilih —</option>
              <?php foreach ($kwList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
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

        <button <?= can_do('create') ? '' : 'disabled' ?> class="btn btn-primary btn-sm" type="submit">Simpan Run</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><strong>Nota</strong></div>
    <div class="card-body">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">Auto jurnal</div><div class="kv-v">Bila pos: Belanja Gaji (Debit) / Potongan (Kredit) / Tunai (Kredit).</div></div>
        <div class="kv-row"><div class="kv-k">Keselamatan</div><div class="kv-v">Dalam sistem sebenar: akses payroll biasanya diasingkan (role khusus) & data pekerja dilindungi.</div></div>
      </div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:14px;">
  <div class="card-header">
    <div><strong>Senarai Run Gaji</strong></div>
    <div class="muted">Klik “Lihat” untuk workflow.</div>
  </div>
  <div class="card-body">
    <?php
      table_toolbar([
        'filters' => [
          ['label' => 'Status', 'name' => 'status', 'type' => 'select', 'options' => ['', 'Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
        ],
        'actions' => [
          ['label' => 'Export CSV', 'id' => 'btnExport'],
          ['label' => 'Print', 'id' => 'btnPrint'],
        ],
      ]);
    ?>

    <table class="table datatable" data-export-buttons="#btnExport,#btnPrint" data-filters="status:status">
      <thead>
        <tr>
          <th>ID</th>
          <th>Tempoh</th>
          <th>Tarikh</th>
          <th style="text-align:right;">Kasar (RM)</th>
          <th style="text-align:right;">Potongan (RM)</th>
          <th style="text-align:right;">Bersih (RM)</th>
          <th>Status</th>
          <th style="width:120px;">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($docs as $d): ?>
          <tr>
            <td><?= h($d['id'] ?? '-') ?></td>
            <td><?= h($d['tempoh'] ?? '-') ?></td>
            <td><?= h($d['tarikh'] ?? '-') ?></td>
            <td style="text-align:right;"><?= h(money((float)($d['jumlah_kasar'] ?? 0))) ?></td>
            <td style="text-align:right;"><?= h(money((float)($d['potongan'] ?? 0))) ?></td>
            <td style="text-align:right;"><?= h(money((float)($d['jumlah_bersih'] ?? 0))) ?></td>
            <td><span class="badge <?= h(workflow_badge_class((string)($d['status'] ?? ''))) ?>"><?= h(workflow_label((string)($d['status'] ?? ''))) ?></span></td>
            <td><a class="btn btn-sm" href="<?= h(url('payroll/view', ['id' => (string)($d['id'] ?? '')])) ?>">Lihat</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
