<?php
ensure_module('assets');
$_SESSION['active_module'] = 'Pengurusan Aset';

$t = current_tenant();
$assets = $t['assets_register'] ?? [];
?>

<div class="page-header">
  <div>
    <div class="page-title">Susut Nilai</div>
    <div class="page-sub">Placeholder untuk fasa seterusnya (jadual susut nilai & auto jurnal).</div>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="<?= h(url('assets/register')) ?>">Daftar Aset</a>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <div class="alert info">
      Dalam versi ini, skrin susut nilai hanya mockup. Cadangan flow:
      <ol style="margin:8px 0 0 18px;">
        <li>Pilih tempoh (bulan/akhir tahun) & kaedah.</li>
        <li>Sistem kira susut nilai berdasarkan kategori/umur guna.</li>
        <li>Jana jurnal ke Lejar Am (Belanja Susut Nilai / Susut Nilai Terkumpul).</li>
      </ol>
    </div>

    <h4 style="margin:12px 0 8px;">Aset Aktif (Ringkas)</h4>
    <table class="table">
      <thead>
        <tr>
          <th>Kod</th>
          <th>Perihal</th>
          <th>Kategori</th>
          <th style="text-align:right;">Kos (RM)</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($assets as $a): ?>
          <tr>
            <td><?= h($a['kod'] ?? '-') ?></td>
            <td><?= h($a['perihal'] ?? '-') ?></td>
            <td><?= h($a['kategori'] ?? '-') ?></td>
            <td style="text-align:right;"><?= h(money((float)($a['kos'] ?? 0))) ?></td>
            <td><span class="badge info"><?= h($a['status'] ?? '-') ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
