<?php
ensure_module('budget');
$t = current_tenant();
$rows = $t['budgets'] ?? [];
?>

<div class="tabs">
  <a class="tab is-active" href="<?= h(url('budget/vs')) ?>">Bajet vs Sebenar</a>
  <span class="tab" title="Placeholder">Peruntukan</span>
  <span class="tab" title="Placeholder">Permohonan Viremen</span>
  <span class="tab" title="Placeholder">Laporan</span>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Ringkasan</div>
    <div class="muted">Tempoh: <strong>2026-03</strong></div>
    <div class="hr"></div>
    <?php
      $totalB = 0.0;
      $totalA = 0.0;
      foreach ($rows as $r) { $totalB += (float)$r['bajet']; $totalA += (float)$r['sebenar']; }
      $util = $totalB > 0 ? ($totalA / $totalB) * 100 : 0;
    ?>
    <div class="grid cols-2">
      <div class="kpi"><strong><?= h(money($totalB)) ?></strong><br/>Jumlah bajet</div>
      <div class="kpi"><strong><?= h(money($totalA)) ?></strong><br/>Perbelanjaan sebenar</div>
      <div class="kpi"><strong><?= h(number_format($util, 1)) ?>%</strong><br/>Kadar penggunaan</div>
      <div class="kpi"><strong><?= h(money(max($totalB - $totalA, 0))) ?></strong><br/>Baki bajet</div>
    </div>
  </div>

  <div class="card card-pad">
    <div class="h2">Penapis</div>
    <div class="form-row">
      <div class="col-6">
        <div class="label">Jabatan</div>
        <select class="select" style="width:100%" disabled>
          <option>Semua</option>
        </select>
      </div>
      <div class="col-6">
        <div class="label">Program</div>
        <select class="select" style="width:100%" disabled>
          <option>Semua</option>
        </select>
      </div>
      <div class="col-12" style="display:flex; gap:10px;">
        <button class="btn btn-sm" disabled>Tapis</button>
        <a class="btn btn-sm" href="#" onclick="alert('Mockup: eksport Excel/PDF akan dibina kemudian.'); return false;">Eksport</a>
      </div>
    </div>
    <div class="small-note">Mockup: data bajet disimpan dalam sesi; integrasi peruntukan & viremen akan dibuat kemudian.</div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad" style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
    <div>
      <div class="h2">Bajet vs Sebenar mengikut Jabatan</div>
      <div class="muted">Contoh paparan ringkas.</div>
    </div>
    <a class="btn btn-sm" href="<?= h(url('dashboard')) ?>">Kembali ke Papan Pemuka</a>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Jabatan</th>
            <th>Bajet</th>
            <th>Sebenar</th>
            <th>Baki</th>
            <th>Penggunaan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $r): ?>
              <?php
                $b = (float)$r['bajet'];
                $a = (float)$r['sebenar'];
                $bal = $b - $a;
                $pct = $b > 0 ? ($a / $b) * 100 : 0;
              ?>
              <tr>
                <td><strong><?= h($r['jabatan']) ?></strong></td>
                <td><?= h(money($b)) ?></td>
                <td><?= h(money($a)) ?></td>
                <td><?= h(money($bal)) ?></td>
                <td><span class="badge <?= $pct > 85 ? 'warn' : 'info' ?>"><?= h(number_format($pct, 1)) ?>%</span></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
