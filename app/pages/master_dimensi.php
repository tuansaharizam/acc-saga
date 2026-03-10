<?php
declare(strict_types=1);

ensure_can('view');
$_SESSION['active_module'] = 'Data Induk';

$isAdmin = (current_user_role() === 'Admin Sistem');

$tab = (string)($_GET['tab'] ?? 'kw');
$allowed = ['kw'=>'Kumpulan Wang','jabatan'=>'Jabatan','projek'=>'Projek','lokasi'=>'Lokasi/Cawangan'];
if (!isset($allowed[$tab])) $tab = 'kw';

$list = dimensi_list($tab);
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('dashboard')) ?>">← Papan Pemuka</a>
  <a class="tab" href="<?= h(url('master/list', ['type'=>'pembekal'])) ?>">Data Induk</a>
  <a class="tab is-active" href="<?= h(url('master/dimensi', ['tab'=>$tab])) ?>">Dimensi</a>
</div>

<div class="tabs">
  <?php foreach ($allowed as $k => $label): ?>
    <a class="tab <?= $k===$tab ? 'is-active' : '' ?>" href="<?= h(url('master/dimensi', ['tab'=>$k])) ?>"><?= h($label) ?></a>
  <?php endforeach; ?>
</div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header">
      <div><strong>Tambah <?= h($allowed[$tab]) ?></strong></div>
      <div class="muted">Master dimensi</div>
    </div>
    <div class="card-body">
      <?php if (!$isAdmin): ?>
        <div class="alert warning">Hanya <strong>Admin Sistem</strong> boleh kemaskini dimensi.</div>
      <?php else: ?>
        <form method="post" action="<?= h(url('master/dimensi', ['tab'=>$tab])) ?>">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="action" value="dimensi_add" />
          <input type="hidden" name="dimensi" value="<?= h($tab) ?>" />

          <div class="form-row">
            <div class="col-4">
              <div class="label">Kod</div>
              <input class="input" name="kod" required />
            </div>
            <div class="col-8">
              <div class="label">Nama</div>
              <input class="input" name="nama" required />
            </div>
          </div>

          <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
        </form>
      <?php endif; ?>

      <div class="small-note">Dimensi ini digunakan pada transaksi (KW/Jabatan/Projek/Lokasi).</div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div><strong>Senarai <?= h($allowed[$tab]) ?></strong></div>
      <div class="muted"><?= h((string)count($list)) ?> rekod</div>
    </div>
    <div class="card-body">

      <?php table_toolbar([
        'filters' => [],
        'quick' => [],
      ]); ?>

      <table class="table datatable">
        <thead>
          <tr>
            <th>Kod</th>
            <th>Nama</th>
            <th style="width:120px;">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($list as $r): ?>
            <tr>
              <td><?= h((string)($r['kod'] ?? '')) ?></td>
              <td><?= h((string)($r['nama'] ?? '')) ?></td>
              <td>
                <?php if ($isAdmin): ?>
                  <form method="post" action="<?= h(url('master/dimensi', ['tab'=>$tab])) ?>" style="display:inline;">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                    <input type="hidden" name="action" value="dimensi_delete" />
                    <input type="hidden" name="dimensi" value="<?= h($tab) ?>" />
                    <input type="hidden" name="kod" value="<?= h((string)($r['kod'] ?? '')) ?>" />
                    <button class="btn btn-sm btn-danger" type="submit">Padam</button>
                  </form>
                <?php else: ?>
                  <span class="muted">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    </div>
  </div>
</div>
