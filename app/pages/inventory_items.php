<?php
ensure_module('inventory');
$_SESSION['active_module'] = 'Inventori';

$t = current_tenant();
$role = current_user_role();
$jabList = dimensi_list('jabatan');
$lokList = dimensi_list('lokasi');

$items = $t['inventory_items'] ?? [];
$items = array_values($items);
?>

<div class="page-header">
  <div>
    <div class="page-title">Inventori</div>
    <div class="page-sub">Stok item asas — ringkas untuk mockup.</div>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="<?= h(url('assets/register')) ?>">Aset</a>
  </div>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header"><strong>Tambah Item</strong></div>
    <div class="card-body">
      <?php if (!can_do('create')): ?>
        <div class="alert warning">Peranan <strong><?= h($role) ?></strong> tidak boleh tambah item. Tukar ke <strong>Penyedia</strong> / <strong>Admin Sistem</strong>.</div>
      <?php endif; ?>

      <form method="post" action="<?= h(url('inventory/items')) ?>" class="stack" style="max-width:680px;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="inventory_add_item">

        <div class="grid cols-2">
          <div>
            <label>Kod (auto jika kosong)</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="kod" placeholder="INV-1001" value="">
          </div>
          <div>
            <label>UOM</label>
            <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="uom">
              <option value="Unit">Unit</option>
              <option value="Kotak">Kotak</option>
              <option value="Rim">Rim</option>
              <option value="Pcs">Pcs</option>
            </select>
          </div>
        </div>

        <div>
          <label>Perihal</label>
          <input <?= can_do('create') ? '' : 'disabled' ?> type="text" name="perihal" placeholder="Contoh: Kertas A4 / Tonner" value="">
        </div>

        <div class="grid cols-2">
          <div>
            <label>Stok Permulaan</label>
            <input <?= can_do('create') ? '' : 'disabled' ?> type="number" step="1" name="stok" value="0">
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

        <div>
          <label>Jabatan</label>
          <select <?= can_do('create') ? '' : 'disabled' ?> class="select" name="jabatan">
            <option value="">— Pilih —</option>
            <?php foreach ($jabList as $r): ?>
              <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <button <?= can_do('create') ? '' : 'disabled' ?> class="btn btn-primary btn-sm" type="submit">Simpan</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><strong>Nota</strong></div>
    <div class="card-body">
      <div class="alert info">Untuk fasa seterusnya: stok masuk/keluar, stok min, integrasi perolehan & pelaporan inventori.</div>
    </div>
  </div>
</div>

<div class="card" style="margin-top:14px;">
  <div class="card-header">
    <div><strong>Senarai Item</strong></div>
    <div class="muted">Mock data disimpan dalam session.</div>
  </div>
  <div class="card-body">
    <?php
      table_toolbar([
        'filters' => [
          ['label' => 'Jabatan', 'name' => 'jabatan', 'type' => 'select', 'options' => array_merge([''], array_map(fn($x) => $x['kod'], $jabList))],
          ['label' => 'Lokasi', 'name' => 'lokasi', 'type' => 'select', 'options' => array_merge([''], array_map(fn($x) => $x['kod'], $lokList))],
        ],
        'actions' => [
          ['label' => 'Export CSV', 'id' => 'btnExport'],
          ['label' => 'Print', 'id' => 'btnPrint'],
        ],
      ]);
    ?>

    <table class="table datatable" data-export-buttons="#btnExport,#btnPrint" data-filters="jabatan:jabatan,lokasi:lokasi">
      <thead>
        <tr>
          <th>Kod</th>
          <th>Perihal</th>
          <th>UOM</th>
          <th style="text-align:right;">Stok</th>
          <th>Lokasi</th>
          <th>Jabatan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $r): ?>
          <tr>
            <td><?= h($r['kod'] ?? '-') ?></td>
            <td><?= h($r['perihal'] ?? '-') ?></td>
            <td><?= h($r['uom'] ?? '-') ?></td>
            <td style="text-align:right;"><?= h((string)($r['stok'] ?? 0)) ?></td>
            <td><?= h($r['lokasi'] ?? '') ?></td>
            <td><?= h($r['jabatan'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
