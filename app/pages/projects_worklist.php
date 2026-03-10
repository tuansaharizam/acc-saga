<?php
ensure_module('projects');
$_SESSION['active_module'] = 'Pengkosan Projek';

$t = current_tenant();
$role = current_user_role();
$kwList = dimensi_list('kw');
$jabList = dimensi_list('jabatan');
$prjList = dimensi_list('projek');
$lokList = dimensi_list('lokasi');
$coa = $t['coa'] ?? [];

$docs = $t['project_docs'] ?? [];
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
    <div class="page-title">Projek — Pengkosan</div>
    <div class="page-sub">Dokumen transaksi projek (mock) dengan dimensi Projek + integrasi GL (auto jurnal bila pos).</div>
  </div>
  <div class="page-actions">
    <?php if ($need > 0): ?>
      <span class="badge warn"><?= $need ?> perlu tindakan</span>
    <?php endif; ?>
    <a class="btn btn-sm" href="<?= h(url('budget/worklist')) ?>">Kawalan Bajet</a>
    <a class="btn btn-sm" href="<?= h(url('gl/worklist')) ?>">Lejar Am</a>
  </div>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header"><strong>Cipta Dokumen Projek</strong></div>
    <div class="card-body">
      <?php if (!can_do('create')): ?>
        <div class="alert warning">Peranan <strong><?= h($role) ?></strong> tidak boleh cipta dokumen projek.</div>
      <?php endif; ?>

      <form method="post" action="<?= h(url('projects/worklist')) ?>" class="stack" style="max-width:680px;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="projects_add_doc">

        <div class="grid cols-2">
          <div>
            <label>Tarikh</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="date" name="tarikh" value="<?= h(system_date()) ?>">
          </div>
          <div>
            <label>Projek</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="projek">
              <option value="">— Pilih —</option>
              <?php foreach ($prjList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div>
          <label>Perihal</label>
          <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="perihal" placeholder="Contoh: Bayaran kemajuan projek" value="">
        </div>

        <div class="grid cols-2">
          <div>
            <label>Akaun Belanja</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="akaun_belanja">
              <option value="">— Pilih —</option>
              <?php foreach ($coa as $a): ?>
                <?php if (($a['jenis'] ?? '') === 'Belanja'): ?>
                  <option value="<?= h($a['kod']) ?>"><?= h($a['kod'].' — '.$a['nama']) ?></option>
                <?php endif; ?>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Jumlah (RM)</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="number" step="0.01" name="jumlah" placeholder="0.00" value="">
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

        <div>
          <label>Lokasi</label>
          <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="lokasi">
            <option value="">— Pilih —</option>
            <?php foreach ($lokList as $r): ?>
              <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <button <?= can_do('create') ? '' : 'disabled' ?> class="btn btn-primary btn-sm" type="submit">Simpan Dokumen</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><strong>Nota</strong></div>
    <div class="card-body">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">Auto jurnal</div><div class="kv-v">Apabila “Pos”, sistem akan jana jurnal GL ringkas (Belanja vs Tunai/Bank).</div></div>
        <div class="kv-row"><div class="kv-k">Dimensi</div><div class="kv-v">Projek disimpan sebagai dimensi utama untuk laporan kos projek.</div></div>
      </div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:14px;">
  <div class="card-header">
    <div><strong>Senarai Dokumen Projek</strong></div>
    <div class="muted">Klik “Lihat” untuk workflow & audit trail.</div>
  </div>
  <div class="card-body">
    <?php
      table_toolbar([
        'filters' => [
          ['label' => 'Status', 'name' => 'status', 'type' => 'select', 'options' => ['', 'Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
          ['label' => 'Projek', 'name' => 'projek', 'type' => 'select', 'options' => array_merge([''], array_map(fn($x) => $x['kod'], $prjList))],
        ],
        'actions' => [
          ['label' => 'Export CSV', 'id' => 'btnExport'],
          ['label' => 'Print', 'id' => 'btnPrint'],
        ],
      ]);
    ?>

    <table class="table datatable" data-export-buttons="#btnExport,#btnPrint" data-filters="status:status,projek:projek">
      <thead>
        <tr>
          <th>ID</th>
          <th>Tarikh</th>
          <th>Projek</th>
          <th>Perihal</th>
          <th>Akaun</th>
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
            <td><?= h($d['projek'] ?? '-') ?></td>
            <td><?= h($d['perihal'] ?? '-') ?></td>
            <td><?= h($d['akaun_belanja'] ?? '-') ?></td>
            <td style="text-align:right;"><?= h(money((float)($d['jumlah'] ?? 0))) ?></td>
            <td><span class="badge <?= h(workflow_badge_class((string)($d['status'] ?? ''))) ?>"><?= h(workflow_label((string)($d['status'] ?? ''))) ?></span></td>
            <td><a class="btn btn-sm" href="<?= h(url('projects/view', ['id' => (string)($d['id'] ?? '')])) ?>">Lihat</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
