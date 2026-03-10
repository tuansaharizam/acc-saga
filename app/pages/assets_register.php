<?php
ensure_module('assets');
$_SESSION['active_module'] = 'Pengurusan Aset';

$t = current_tenant();
$role = current_user_role();
$kwList = dimensi_list('kw');
$jabList = dimensi_list('jabatan');
$lokList = dimensi_list('lokasi');

$rows = $t['assets_register'] ?? [];
$rows = array_values($rows);

$invEnabled = module_enabled('inventory');
?>

<div class="page-header">
  <div>
    <div class="page-title">Aset</div>
    <div class="page-sub">Daftar aset (Fixed Asset Register) — ringkas untuk mockup.</div>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="<?= h(url('assets/depreciation')) ?>">Susut Nilai</a>
    <a class="btn btn-sm" href="<?= h(url('inventory/items')) ?>" <?= $invEnabled ? '' : 'aria-disabled="true"' ?>>Inventori<?= $invEnabled ? '' : ' (Off)' ?></a>
  </div>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header">
      <div><strong>Tambah Aset</strong></div>
      <div class="muted">(mockup)</div>
    </div>
    <div class="card-body">
      <?php if (!can_do('create')): ?>
        <div class="alert warning">Peranan <strong><?= h($role) ?></strong> tidak boleh tambah aset. Tukar ke <strong>Penyedia</strong> / <strong>Admin Sistem</strong>.</div>
      <?php endif; ?>

      <form method="post" action="<?= h(url('assets/register')) ?>" class="stack" style="max-width:680px;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="asset_add">

        <div class="grid cols-2">
          <div>
            <label>Kod Aset (auto jika kosong)</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="kod" placeholder="FA-0001" value="">
          </div>
          <div>
            <label>Kategori</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="kategori">
              <option value="Tanah">Tanah</option>
              <option value="Bangunan">Bangunan</option>
              <option value="Kenderaan">Kenderaan</option>
              <option value="Jentera & Peralatan">Jentera & Peralatan</option>
              <option value="Perabot">Perabot</option>
            </select>
          </div>
        </div>

        <div>
          <label>Perihal</label>
          <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="perihal" placeholder="Contoh: Komputer Riba / Lori / Mesin" value="">
        </div>

        <div class="grid cols-2">
          <div>
            <label>Tarikh Perolehan</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="date" name="tarikh_peroleh" value="<?= h(system_date()) ?>">
          </div>
          <div>
            <label>Kos Perolehan (RM)</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="number" step="0.01" name="kos" placeholder="0.00" value="">
          </div>
        </div>

        <div class="grid cols-2">
          <div>
            <label>Kumpulan Wang (KW)</label>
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

        <div style="display:flex; gap:8px;">
          <button <?= can_do('create') ? '' : 'disabled' ?> class="btn btn-primary btn-sm" type="submit">Simpan</button>
          <a class="btn btn-sm" href="<?= h(url('assets/register')) ?>">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><strong>Ringkasan</strong></div>
    <div class="card-body">
      <div class="kv">
        <div class="kv-row"><div class="kv-k">Jumlah aset</div><div class="kv-v"><?= count($rows) ?></div></div>
        <div class="kv-row"><div class="kv-k">Integrasi (mock)</div><div class="kv-v">Susut nilai boleh jana jurnal ke Lejar Am (akan ditambah dalam fasa seterusnya).</div></div>
      </div>
      <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
        <a class="btn btn-sm" href="<?= h(url('admin/audit')) ?>">Audit Log</a>
        <a class="btn btn-sm" href="<?= h(url('gl/coa')) ?>">COA</a>
      </div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:14px;">
  <div class="card-header">
    <div><strong>Daftar Aset</strong></div>
    <div class="muted">Klik “Lihat” untuk maklumat terperinci.</div>
  </div>
  <div class="card-body">
    <?php
      table_toolbar([
        'filters' => [
          ['label' => 'Kategori', 'name' => 'kategori', 'type' => 'select', 'options' => ['', 'Tanah','Bangunan','Kenderaan','Jentera & Peralatan','Perabot']],
          ['label' => 'Jabatan', 'name' => 'jabatan', 'type' => 'select', 'options' => array_merge([''], array_map(fn($x) => $x['kod'], $jabList))],
        ],
        'actions' => [
          ['label' => 'Export CSV', 'id' => 'btnExport'],
          ['label' => 'Print', 'id' => 'btnPrint'],
        ],
      ]);
    ?>

    <table class="table datatable" data-export-buttons="#btnExport,#btnPrint" data-filters="kategori:kategori,jabatan:jabatan">
      <thead>
        <tr>
          <th>Kod</th>
          <th>Perihal</th>
          <th>Kategori</th>
          <th>Tarikh Peroleh</th>
          <th>KW</th>
          <th>Jabatan</th>
          <th>Lokasi</th>
          <th style="text-align:right;">Kos (RM)</th>
          <th>Status</th>
          <th style="width:120px;">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= h($r['kod'] ?? '-') ?></td>
            <td><?= h($r['perihal'] ?? '-') ?></td>
            <td><?= h($r['kategori'] ?? '-') ?></td>
            <td><?= h($r['tarikh_peroleh'] ?? '-') ?></td>
            <td><?= h($r['kw'] ?? '') ?></td>
            <td><?= h($r['jabatan'] ?? '') ?></td>
            <td><?= h($r['lokasi'] ?? '') ?></td>
            <td style="text-align:right;"><?= h(money((float)($r['kos'] ?? 0))) ?></td>
            <td><span class="badge info"><?= h($r['status'] ?? '-') ?></span></td>
            <td><a class="btn btn-sm" href="<?= h(url('assets/view', ['id' => (string)($r['kod'] ?? '')])) ?>">Lihat</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
