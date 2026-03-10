<?php
declare(strict_types=1);

ensure_module('quit_rent');
$_SESSION['active_module'] = 'Operasi PBT';

$t = current_tenant();
$tax = $t['tax'] ?? ['premises' => [], 'bills' => []];

$premises = array_reverse($tax['premises'] ?? []);
$bills = array_reverse($tax['bills'] ?? []);

$zones = $t['masters']['tax_zones'] ?? [];
$customers = $t['masters']['customers'] ?? [];

$year = (int)($_GET['tahun'] ?? (int)substr(system_date(),0,4));

function zone_by_kod(array $zones, string $kod): ?array {
  foreach ($zones as $z) {
    if ((string)($z['kod'] ?? '') === $kod) return $z;
  }
  return null;
}

function cust_label(array $c): string {
  $id = (string)($c['id'] ?? '');
  $nm = (string)($c['nama'] ?? '');
  $j = (string)($c['jenis'] ?? '');
  return $id . ' — ' . $nm . ($j ? ' (' . $j . ')' : '');
}

?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/lesen')) ?>">Lesen & Permit</a>
  <a class="tab" href="<?= h(url('operasi/penguatkuasaan')) ?>">Penguatkuasaan</a>
  <a class="tab is-active" href="<?= h(url('operasi/cukai')) ?>">Cukai Pintu/Bandar</a>
  <a class="tab" href="<?= h(url('operasi/sewaan_aset')) ?>">Sewaan Aset/Premis</a>
  <a class="tab" href="<?= h(url('operasi/penyelenggaraan_aset')) ?>">Penyelenggaraan Aset</a>
  <a class="tab" href="<?= h(url('operasi/perintah_pembangunan')) ?>">Perintah Pembangunan</a>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header">
      <div><strong>Tambah Premis (Cukai)</strong></div>
      <div class="muted">Cukai Pintu & Cukai Bandar</div>
    </div>
    <div class="card-body">
      <?php if (current_user_role() !== 'Admin Sistem' && !can_do('create')): ?>
        <div class="alert warning">Peranan semasa tidak boleh tambah premis.</div>
      <?php else: ?>
        <form method="post" action="<?= h(url('operasi/cukai')) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="action" value="tax_add_premises" />

          <div class="form-row">
            <div class="col-6">
              <div class="label">No Akaun Premis</div>
              <input class="input" name="akaun" placeholder="CTH: CP-000123" required />
            </div>
            <div class="col-6">
              <div class="label">Pemilik/Pembayar</div>
              <select class="select select--sm select" name="customer_id">
                <option value="">— Pilih —</option>
                <?php foreach ($customers as $c): ?>
                  <option value="<?= h((string)($c['id'] ?? '')) ?>"><?= h(cust_label($c)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-12">
              <div class="label">Alamat Premis</div>
              <input class="input" name="alamat" placeholder="Alamat penuh..." required />
            </div>

            <div class="col-6">
              <div class="label">Zon/Kadar</div>
              <select class="select select--sm select" name="zon">
                <option value="">— Pilih —</option>
                <?php foreach ($zones as $z): ?>
                  <option value="<?= h((string)($z['kod'] ?? '')) ?>"><?= h((string)($z['kod'] ?? '') . ' — ' . (string)($z['nama'] ?? '')) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="small-note">Ditadbir dalam Data Induk → Zon/Kadar Cukai.</div>
            </div>
            <div class="col-3">
              <div class="label">Keluasan (m²)</div>
              <input class="input" type="number" step="0.01" name="keluasan" placeholder="0.00" />
            </div>
            <div class="col-3">
              <div class="label">Tempoh Bayaran (hari)</div>
              <input class="input" type="number" name="tempoh_hari" value="30" />
            </div>

            <div class="col-6">
              <div class="label">Kitaran Bil</div>
              <select class="select select--sm" name="kitaran">
                <option value="Tahunan">Tahunan</option>
                <option value="Separuh Tahun">Separuh Tahun</option>
                <option value="Suku Tahun" selected>Suku Tahun</option>
                <option value="Bulanan">Bulanan</option>
              </select>
            </div>
            <div class="col-6">
              <div class="label">Recurring</div>
              <select class="select select--sm" name="recurring">
                <option value="1" selected>Ya</option>
                <option value="0">Tidak</option>
              </select>
            </div>

            <div class="col-6">
              <div class="label">Amaun Tahunan Cukai Pintu (RM)</div>
              <input class="input" type="number" step="0.01" name="amaun_pintu" placeholder="Auto/Manual" />
              <div class="small-note">Jika kosong: auto dari zon × keluasan (jika asas=Keluasan).</div>
            </div>
            <div class="col-6">
              <div class="label">Amaun Tahunan Cukai Bandar (RM)</div>
              <input class="input" type="number" step="0.01" name="amaun_bandar" placeholder="Auto/Manual" />
            </div>
          </div>

          <button class="btn btn-primary btn-sm" type="submit">Simpan Premis</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div><strong>Senarai Premis</strong></div>
      <div class="muted"><?= h((string)count($premises)) ?> premis</div>
    </div>
    <div class="card-body">

      <?php
        table_toolbar([
          'filters' => [
            ['label'=>'Zon','name'=>'zon','type'=>'select','options'=>array_merge([''], array_map(fn($z) => (string)($z['kod'] ?? ''), $zones))],
          ],
          'quick' => [
            ['text'=>'Data Induk Zon', 'href'=>url('master/list',['type'=>'zon_cukai']), 'class'=>'secondary'],
          ],
        ]);
      ?>

      <table class="table datatable">
        <thead>
          <tr>
            <th>ID</th>
            <th>No Akaun</th>
            <th>Pembayar</th>
            <th>Zon</th>
            <th style="text-align:right;">Keluasan</th>
            <th style="text-align:right;">Amaun Pintu (Tahunan)</th>
            <th style="text-align:right;">Amaun Bandar (Tahunan)</th>
            <th>Kitaran</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($premises as $p): ?>
            <?php
              $z = zone_by_kod($zones, (string)($p['zon'] ?? ''));
              $kel = (float)($p['keluasan'] ?? 0);
              $ap = (float)($p['amaun_pintu'] ?? 0);
              $ab = (float)($p['amaun_bandar'] ?? 0);
              if ($ap <= 0 && $z && ((string)($z['asas'] ?? '') === 'Keluasan')) $ap = $kel * (float)($z['kadar_pintu'] ?? 0);
              if ($ab <= 0 && $z && ((string)($z['asas'] ?? '') === 'Keluasan')) $ab = $kel * (float)($z['kadar_bandar'] ?? 0);
            ?>
            <tr>
              <td><?= h((string)($p['id'] ?? '')) ?></td>
              <td><?= h((string)($p['akaun'] ?? '')) ?></td>
              <td><?= h((string)($p['customer_id'] ?? '')) ?></td>
              <td><?= h((string)($p['zon'] ?? '')) ?></td>
              <td style="text-align:right;"><?= h(number_format($kel,2)) ?></td>
              <td style="text-align:right;"><?= h(number_format($ap,2)) ?></td>
              <td style="text-align:right;"><?= h(number_format($ab,2)) ?></td>
              <td><?= h((string)($p['kitaran'] ?? '')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    </div>
  </div>
</div>

<div class="grid cols-2" style="margin-top:14px;">
  <div class="card card-pad">
    <div class="h2">Auto Jana Bil</div>
    <div class="muted">Jana bil ikut kitaran bayaran & amaun tahunan (mock).</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('operasi/cukai')) ?>" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="tax_generate_bills" />

      <div>
        <div class="label">Tahun</div>
        <input class="input" style="width:120px;" type="number" name="tahun" value="<?= h((string)$year) ?>" />
      </div>

      <div style="min-width:260px;">
        <div class="label">Premis (optional)</div>
        <select class="select select--sm select" name="premis_id">
          <option value="">— Semua premis —</option>
          <?php foreach ($premises as $p): ?>
            <option value="<?= h((string)($p['id'] ?? '')) ?>"><?= h((string)($p['akaun'] ?? '') . ' — ' . (string)($p['alamat'] ?? '')) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <button class="btn btn-primary btn-sm" type="submit">Jana Bil</button>
      <div class="small-note">Bil akan dijana untuk Cukai Pintu & Cukai Bandar.</div>
    </form>
  </div>

  <div class="card card-pad">
    <div class="h2">Bil Terjana</div>
    <div class="muted"><?= h((string)count($bills)) ?> bil</div>
    <div class="hr"></div>

    <?php
      table_toolbar([
        'filters' => [
          ['label'=>'Jenis','name'=>'jenis_cukai','type'=>'select','options'=>['','Cukai Pintu','Cukai Bandar']],
          ['label'=>'Status','name'=>'status','type'=>'select','options'=>['','Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
        ],
        'quick' => [
          ['text'=>'Tambah Premis', 'href'=>'#', 'class'=>'ghost', 'message'=>'Gunakan borang Tambah Premis di atas.'],
        ],
      ]);
    ?>

    <table class="table datatable">
      <thead>
        <tr>
          <th>ID Bil</th>
          <th>Premis</th>
          <th>Jenis</th>
          <th>Tahun</th>
          <th>Tempoh</th>
          <th>Tarikh Bil</th>
          <th>Tarikh Tamat</th>
          <th style="text-align:right;">Amaun (RM)</th>
          <th>Status</th>
          <th style="width:120px;">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($bills as $b): ?>
          <tr>
            <td><?= h((string)($b['id'] ?? '')) ?></td>
            <td><?= h((string)($b['premis_id'] ?? '')) ?></td>
            <td><?= h((string)($b['jenis_cukai'] ?? '')) ?></td>
            <td><?= h((string)($b['tahun'] ?? '')) ?></td>
            <td><?= h((string)($b['tempoh'] ?? '')) ?></td>
            <td><?= h((string)($b['tarikh_bil'] ?? '')) ?></td>
            <td><?= h((string)($b['tarikh_tamat'] ?? '')) ?></td>
            <td style="text-align:right;"><?= h(number_format((float)($b['amaun'] ?? 0),2)) ?></td>
            <td><span class="badge <?= h(workflow_badge_class((string)($b['status'] ?? 'Draf'))) ?>"><?= h((string)($b['status'] ?? 'Draf')) ?></span></td>
            <td>
              <a class="btn btn-sm btn-outline-dark" href="<?= h(url('operasi/cukai_bil', ['id'=>$b['id'] ?? ''])) ?>">Lihat</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  </div>
</div>
