<?php
declare(strict_types=1);

ensure_can('view');
$_SESSION['active_module'] = 'Data Induk';

$type = (string)($_GET['type'] ?? 'pembekal');
$def = master_def($type);
if (!$def) {
    flash('danger', 'Jenis master data tidak sah.');
    redirect(url('master/list', ['type' => 'pembekal']));
}

$title = (string)($def['title'] ?? 'Data Induk');
$list = master_list_ref($type);
$list = array_values($list);
$list = array_reverse($list);

$isAdmin = (current_user_role() === 'Admin Sistem');

function field(string $k, array $r, string $fallback=''): string {
    $v = $r[$k] ?? $fallback;
    return is_string($v) ? $v : (string)$v;
}
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('dashboard')) ?>">← Papan Pemuka</a>
  <a class="tab is-active" href="<?= h(url('master/list', ['type'=>$type])) ?>"><?= h($title) ?></a>
  <a class="tab" href="<?= h(url('master/dimensi')) ?>">Dimensi</a>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header">
      <div><strong>Tambah <?= h($title) ?></strong></div>
      <div class="muted">Data induk (mock, session)</div>
    </div>
    <div class="card-body">

      <?php if (!$isAdmin): ?>
        <div class="alert warning">Hanya <strong>Admin Sistem</strong> boleh tambah/kemaskini data induk.</div>
      <?php else: ?>
        <form method="post" action="<?= h(url('master/list', ['type'=>$type])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="action" value="master_add" />
          <input type="hidden" name="master_type" value="<?= h($type) ?>" />

          <?php if (in_array($type, ['pembekal','item','bank','kaedah_bayaran','kod_hasil','kod_belanja','zon_cukai','jenis_perolehan','jenis_resit','jenis_bayaran','jenis_lesen'], true)): ?>
            <div class="form-row">
              <div class="col-6">
                <div class="label">Kod</div>
                <input class="input" name="kod" placeholder="Contoh: ABC001" />
              </div>
              <div class="col-6">
                <div class="label">Nama</div>
                <input class="input" name="nama" placeholder="<?= h($title) ?>" required />
              </div>
            </div>
          <?php endif; ?>

          <?php if ($type === 'pelanggan'): ?>
            <div class="form-row">
              <div class="col-6">
                <div class="label">Jenis</div>
                <select class="select select--sm" name="jenis">
                  <option value="Individu">Individu</option>
                  <option value="Syarikat/Organisasi">Syarikat/Organisasi</option>
                </select>
              </div>
              <div class="col-6">
                <div class="label">Nama</div>
                <input class="input" name="nama" required />
              </div>
              <div class="col-12">
                <div class="label">No IC / SSM</div>
                <input class="input" name="no_id" placeholder="900101-10-1234 / 201001234567" />
              </div>
            </div>
          <?php endif; ?>

          <?php if ($type === 'pembekal'): ?>
            <div class="form-row">
              <div class="col-6">
                <div class="label">No SSM</div>
                <input class="input" name="ssm" placeholder="123456-A" />
              </div>
              <div class="col-6">
                <div class="label">Telefon</div>
                <input class="input" name="telefon" placeholder="03-xxxx xxxx" />
              </div>
              <div class="col-12">
                <div class="label">Emel</div>
                <input class="input" name="emel" placeholder="akaun@..." />
              </div>
            </div>
          <?php endif; ?>

          <?php if ($type === 'item'): ?>
            <div class="form-row">
              <div class="col-6">
                <div class="label">Unit</div>
                <input class="input" name="unit" placeholder="Unit / Bulan / Lot" />
              </div>
              <div class="col-6">
                <div class="label">Harga Default (RM)</div>
                <input class="input" type="number" step="0.01" name="harga" placeholder="0.00" />
              </div>
            </div>
          <?php endif; ?>

          <?php if ($type === 'bank'): ?>
            <div class="form-row">
              <div class="col-12">
                <div class="label">No Akaun Bank</div>
                <input class="input" name="no_akaun" placeholder="1234567890" />
              </div>
            </div>
          <?php endif; ?>

          <?php if ($type === 'kod_hasil' || $type === 'kod_belanja'): ?>
            <div class="form-row">
              <div class="col-12">
                <div class="label">Pautan COA (optional)</div>
                <input class="input" name="coa" placeholder="H11000 / B21000" />
              </div>
            </div>
          <?php endif; ?>

          <?php if ($type === 'zon_cukai'): ?>
            <div class="form-row">
              <div class="col-6">
                <div class="label">Asas Kiraan</div>
                <select class="select select--sm" name="asas">
                  <option value="Keluasan">Keluasan</option>
                  <option value="Manual">Manual</option>
                </select>
              </div>
              <div class="col-3">
                <div class="label">Kadar Pintu (RM/m²)</div>
                <input class="input" type="number" step="0.01" name="kadar_pintu" placeholder="0.00" />
              </div>
              <div class="col-3">
                <div class="label">Kadar Bandar (RM/m²)</div>
                <input class="input" type="number" step="0.01" name="kadar_bandar" placeholder="0.00" />
              </div>
            </div>
          <?php endif; ?>

          <?php if ($type === 'jenis_perolehan'): ?>
            <div class="form-row">
              <div class="col-12">
                <div class="label">Ambang (RM)</div>
                <input class="input" type="number" step="0.01" name="ambang" placeholder="0.00" />
              </div>
            </div>
          <?php endif; ?>

          <?php if ($type === 'jenis_lesen'): ?>
            <div class="form-row">
              <div class="col-12">
                <div class="label">Fi (RM)</div>
                <input class="input" type="number" step="0.01" name="fi" placeholder="0.00" />
              </div>
            </div>
          <?php endif; ?>

          <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:10px;">
            <button class="btn btn-primary btn-sm" type="submit">Simpan (Draf)</button>
          </div>
        </form>
      <?php endif; ?>

      <div class="small-note">Nota: Setiap rekod master guna status workflow (Draf→Semak→Lulus→Post) untuk demo.</div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div><strong>Senarai <?= h($title) ?></strong></div>
      <div class="muted"><?= h(tenant_label()) ?></div>
    </div>
    <div class="card-body">

      <?php
        table_toolbar([
          'filters' => [
            ['label'=>'Status','name'=>'status','type'=>'select','options'=>['','Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
          ],
          'quick' => [
            ['text'=>'Tambah','href'=>'#add','class'=>'primary'],
          ],
        ]);
      ?>

      <table class="table datatable">
        <thead>
          <tr>
            <th>ID</th>
            <th>Kod</th>
            <th>Nama</th>
            <?php if ($type === 'pelanggan'): ?><th>Jenis</th><?php endif; ?>
            <?php if ($type === 'pembekal'): ?><th>No SSM</th><?php endif; ?>
            <?php if ($type === 'bank'): ?><th>No Akaun</th><?php endif; ?>
            <?php if ($type === 'item'): ?><th>Unit</th><th style="text-align:right;">Harga</th><?php endif; ?>
            <?php if ($type === 'zon_cukai'): ?><th>Asas</th><th style="text-align:right;">K.Pintu</th><th style="text-align:right;">K.Bandar</th><?php endif; ?>
            <?php if ($type === 'jenis_perolehan'): ?><th style="text-align:right;">Ambang</th><?php endif; ?>
            <?php if ($type === 'kod_hasil' || $type === 'kod_belanja'): ?><th>COA</th><?php endif; ?>
            <?php if ($type === 'jenis_lesen'): ?><th style="text-align:right;">Fi</th><?php endif; ?>
            <th>Status</th>
            <th style="width:120px;">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($list as $r): ?>
            <tr>
              <td><?= h(field('id',$r)) ?></td>
              <td><?= h(field('kod',$r)) ?></td>
              <td><?= h(field('nama',$r)) ?></td>
              <?php if ($type === 'pelanggan'): ?><td><?= h(field('jenis',$r)) ?></td><?php endif; ?>
              <?php if ($type === 'pembekal'): ?><td><?= h(field('ssm',$r)) ?></td><?php endif; ?>
              <?php if ($type === 'bank'): ?><td><?= h(field('no_akaun',$r)) ?></td><?php endif; ?>
              <?php if ($type === 'item'): ?>
                <td><?= h(field('unit',$r)) ?></td>
                <td style="text-align:right;"><?= h(number_format((float)($r['harga'] ?? 0),2)) ?></td>
              <?php endif; ?>
              <?php if ($type === 'zon_cukai'): ?>
                <td><?= h(field('asas',$r)) ?></td>
                <td style="text-align:right;"><?= h(number_format((float)($r['kadar_pintu'] ?? 0),2)) ?></td>
                <td style="text-align:right;"><?= h(number_format((float)($r['kadar_bandar'] ?? 0),2)) ?></td>
              <?php endif; ?>
              <?php if ($type === 'jenis_perolehan'): ?>
                <td style="text-align:right;"><?= h(number_format((float)($r['ambang'] ?? 0),2)) ?></td>
              <?php endif; ?>
              <?php if ($type === 'kod_hasil' || $type === 'kod_belanja'): ?><td><?= h(field('coa',$r)) ?></td><?php endif; ?>
              <?php if ($type === 'jenis_lesen'): ?><td style="text-align:right;"><?= h(number_format((float)($r['fi'] ?? 0),2)) ?></td><?php endif; ?>
              <td><span class="badge <?= h(workflow_badge_class((string)($r['status'] ?? 'Draf'))) ?>"><?= h((string)($r['status'] ?? 'Draf')) ?></span></td>
              <td>
                <a class="btn btn-sm btn-outline-dark" href="<?= h(url('master/view', ['type'=>$type, 'id'=>$r['id'] ?? ''])) ?>">Lihat</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    </div>
  </div>
</div>
