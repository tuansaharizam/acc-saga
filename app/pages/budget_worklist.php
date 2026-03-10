<?php
ensure_module('budget');
$_SESSION['active_module'] = 'Kawalan Bajet';

$t = current_tenant();
$role = current_user_role();
$kwList = dimensi_list('kw');
$jabList = dimensi_list('jabatan');
$prjList = dimensi_list('projek');
$lokList = dimensi_list('lokasi');
$coa = $t['coa'] ?? [];

$docs = $t['budget_docs'] ?? [];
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
    <div class="page-title">Bajet — Kawalan Bajet</div>
    <div class="page-sub">Dokumen kawalan bajet (contoh: Virement) dengan workflow.</div>
  </div>
  <div class="page-actions">
    <?php if ($need > 0): ?>
      <span class="badge warn"><?= $need ?> perlu tindakan</span>
    <?php endif; ?>
    <a class="btn btn-sm" href="<?= h(url('budget/vs')) ?>">Bajet vs Sebenar</a>
    <a class="btn btn-sm" href="<?= h(url('projects/worklist')) ?>">Projek</a>
  </div>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header"><strong>Cipta Dokumen Bajet</strong></div>
    <div class="card-body">
      <?php if (!can_do('create')): ?>
        <div class="alert warning">Peranan <strong><?= h($role) ?></strong> tidak boleh cipta dokumen bajet.</div>
      <?php endif; ?>

      <form method="post" action="<?= h(url('budget/worklist')) ?>" class="stack" style="max-width:680px;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="budget_add_doc">

        <div class="grid cols-2">
          <div>
            <label>Tarikh</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="date" name="tarikh" value="<?= h(system_date()) ?>">
          </div>
          <div>
            <label>Jenis</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="jenis">
              <option value="Virement">Virement (Pindahan)</option>
              <option value="Supplementary">Tambahan Peruntukan</option>
              <option value="Reduction">Pengurangan Peruntukan</option>
            </select>
          </div>
        </div>

        <div>
          <label>Perihal</label>
          <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="perihal" placeholder="Contoh: Pindahan peruntukan" value="">
        </div>

        <div class="grid cols-2">
          <div>
            <label>Dari Akaun Bajet</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="dari_akaun">
              <option value="">— Pilih —</option>
              <?php foreach ($coa as $a): ?>
                <?php if (($a['jenis'] ?? '') === 'Belanja'): ?>
                  <option value="<?= h($a['kod']) ?>"><?= h($a['kod'].' — '.$a['nama']) ?></option>
                <?php endif; ?>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Ke Akaun Bajet</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="ke_akaun">
              <option value="">— Pilih —</option>
              <?php foreach ($coa as $a): ?>
                <?php if (($a['jenis'] ?? '') === 'Belanja'): ?>
                  <option value="<?= h($a['kod']) ?>"><?= h($a['kod'].' — '.$a['nama']) ?></option>
                <?php endif; ?>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div>
          <label>Jumlah (RM)</label>
          <input <?= can_do('create') ? '' : 'disabled' ?> type="number" step="0.01" name="jumlah" placeholder="0.00" value="">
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

        <button <?= can_do('create') ? '' : 'disabled' ?> class="btn btn-primary btn-sm" type="submit">Simpan Dokumen</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><strong>Nota</strong></div>
    <div class="card-body">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">Aliran kerja</div><div class="kv-v">Draf → Semak → Lulus → Pos</div></div>
        <div class="kv-row"><div class="kv-k">Kawalan bajet</div><div class="kv-v">Dalam sistem sebenar: semakan had peruntukan, komitmen, virement, dan laporan baki.</div></div>
      </div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:14px;">
  <div class="card-header">
    <div><strong>Senarai Dokumen Bajet</strong></div>
    <div class="muted">Klik “Lihat” untuk tindakan workflow.</div>
  </div>
  <div class="card-body">
    <?php
      table_toolbar([
        'filters' => [
          ['label' => 'Status', 'name' => 'status', 'type' => 'select', 'options' => ['', 'Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
          ['label' => 'KW', 'name' => 'kw', 'type' => 'select', 'options' => array_merge([''], array_map(fn($x) => $x['kod'], $kwList))],
        ],
        'actions' => [
          ['label' => 'Export CSV', 'id' => 'btnExport'],
          ['label' => 'Print', 'id' => 'btnPrint'],
        ],
      ]);
    ?>

    <table class="table datatable" data-export-buttons="#btnExport,#btnPrint" data-filters="status:status,kw:kw">
      <thead>
        <tr>
          <th>ID</th>
          <th>Tarikh</th>
          <th>Jenis</th>
          <th>Perihal</th>
          <th>Dari</th>
          <th>Ke</th>
          <th style="text-align:right;">Jumlah (RM)</th>
          <th>KW</th>
          <th>Status</th>
          <th style="width:120px;">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($docs as $d): ?>
          <?php $dim = $d['dimensi'] ?? ['kw'=>'','jabatan'=>'','projek'=>'','lokasi'=>'']; ?>
          <tr>
            <td><?= h($d['id'] ?? '-') ?></td>
            <td><?= h($d['tarikh'] ?? '-') ?></td>
            <td><?= h($d['jenis'] ?? '-') ?></td>
            <td><?= h($d['perihal'] ?? '-') ?></td>
            <td><?= h($d['dari_akaun'] ?? '-') ?></td>
            <td><?= h($d['ke_akaun'] ?? '-') ?></td>
            <td style="text-align:right;"><?= h(money((float)($d['jumlah'] ?? 0))) ?></td>
            <td><?= h((string)($dim['kw'] ?? '')) ?></td>
            <td><span class="badge <?= h(workflow_badge_class((string)($d['status'] ?? ''))) ?>"><?= h(workflow_label((string)($d['status'] ?? ''))) ?></span></td>
            <td><a class="btn btn-sm" href="<?= h(url('budget/view', ['id' => (string)($d['id'] ?? '')])) ?>">Lihat</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
