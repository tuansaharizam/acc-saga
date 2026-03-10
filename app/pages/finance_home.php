<?php
// Fasa 2 – Ringkasan Kewangan Teras

$t = current_tenant();

$journals = $t['journals'] ?? [];
$cashTx = $t['cashbook']['transactions'] ?? [];
$ar = $t['ar_invoices'] ?? [];
$ap = $t['ap_bills'] ?? [];

$countByStatus = function(array $rows, string $key = 'status'): array {
  $out = [];
  foreach ($rows as $r) {
    $st = (string)($r[$key] ?? '');
    $out[$st] = ($out[$st] ?? 0) + 1;
  }
  ksort($out);
  return $out;
};

$jStat = $countByStatus($journals);
$cStat = $countByStatus($cashTx);

?>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Kewangan Teras (MVP)</div>
    <div class="muted">Ringkasan modul: Lejar Am, Buku Tunai, AR, AP, Rekonsiliasi Bank.</div>
    <div class="hr"></div>
    <div class="small-note">
      Tarikh sistem: <strong><?= h(system_date()) ?></strong> • Majlis: <strong><?= h(tenant_label()) ?></strong>
    </div>
  </div>

  <div class="card card-pad">
    <div class="h2">Akses pantas</div>
    <div class="muted">Semua fungsi maksimum 3 klik dari papan pemuka.</div>
    <div class="hr"></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-primary btn-sm" href="<?= h(url('gl/jurnal_baharu')) ?>">+ Jurnal</a>
      <a class="btn btn-sm" href="<?= h(url('cash/worklist')) ?>">+ Resit/Pembayaran</a>
      <a class="btn btn-sm" href="<?= h(url('bank/recon')) ?>">Muat naik penyata</a>
      <a class="btn btn-ghost btn-sm" href="<?= h(url('report/trial_balance')) ?>">Trial Balance</a>
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="grid cols-3">
  <div class="card card-pad">
    <div class="h2">Lejar Am</div>
    <div class="muted">Jurnal + batch + posting rules (mock).</div>
    <div class="hr"></div>
    <div class="kpi"><strong><?= h((string)count($journals)) ?></strong><br/>Jurnal</div>
    <div class="small-note">
      <?php if (!empty($jStat)): ?>
        <?php foreach ($jStat as $st => $c): ?>
          <span class="badge info" style="margin-right:6px;"><?= h($st) ?>: <?= h((string)$c) ?></span>
        <?php endforeach; ?>
      <?php else: ?>
        <span class="muted">Tiada data lagi.</span>
      <?php endif; ?>
    </div>
    <div style="height:10px"></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-sm" href="<?= h(url('gl/worklist')) ?>">Senarai kerja</a>
      <a class="btn btn-sm" href="<?= h(url('gl/coa')) ?>">COA</a>
    </div>
  </div>

  <div class="card card-pad">
    <div class="h2">Buku Tunai</div>
    <div class="muted">Resit/Pembayaran + EFT (mock).</div>
    <div class="hr"></div>
    <div class="kpi"><strong><?= h((string)count($cashTx)) ?></strong><br/>Transaksi</div>
    <div class="small-note">
      <?php if (!empty($cStat)): ?>
        <?php foreach ($cStat as $st => $c): ?>
          <span class="badge info" style="margin-right:6px;"><?= h($st) ?>: <?= h((string)$c) ?></span>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <div style="height:10px"></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-sm" href="<?= h(url('cash/worklist')) ?>">Buka buku tunai</a>
      <a class="btn btn-sm" href="<?= h(url('bank/recon')) ?>">Rekonsiliasi bank</a>
    </div>
  </div>

  <div class="card card-pad">
    <div class="h2">AR / AP</div>
    <div class="muted">Ringkas: invois/bil + aging.</div>
    <div class="hr"></div>
    <div class="grid cols-2">
      <div class="kpi"><strong><?= h((string)count($ar)) ?></strong><br/>AR</div>
      <div class="kpi"><strong><?= h((string)count($ap)) ?></strong><br/>AP</div>
    </div>
    <div style="height:10px"></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-sm" href="<?= h(url('ar/worklist')) ?>">Buka AR</a>
      <a class="btn btn-sm" href="<?= h(url('ap/worklist')) ?>">Buka AP</a>
    </div>
  </div>
</div>


<div style="height:14px"></div>

<div class="grid cols-3">
  <div class="card card-pad">
    <div class="h2">Amanah / Deposit</div>
    <div class="muted">Dokumen amanah/deposit (workflow) + integrasi buku tunai (mock).</div>
    <div class="hr"></div>
    <?php $trustDocs = $t['trust_docs'] ?? []; ?>
    <div class="kpi"><strong><?= h((string)count($trustDocs)) ?></strong><br/>Dokumen</div>
    <div style="height:10px"></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-sm" href="<?= h(url('trust/worklist')) ?>">Senarai kerja</a>
      <a class="btn btn-sm" href="<?= h(url('cash/worklist')) ?>">Buku Tunai</a>
    </div>
  </div>

  <div class="card card-pad">
    <div class="h2">Pinjaman / Pajakan</div>
    <div class="muted">Dokumen pinjaman/pajakan (workflow) — placeholder integrasi GL.</div>
    <div class="hr"></div>
    <?php $llDocs = $t['loan_lease_docs'] ?? []; ?>
    <div class="kpi"><strong><?= h((string)count($llDocs)) ?></strong><br/>Dokumen</div>
    <div style="height:10px"></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-sm" href="<?= h(url('loan_lease/worklist')) ?>">Senarai kerja</a>
      <a class="btn btn-sm" href="<?= h(url('gl/worklist')) ?>">Lejar Am</a>
    </div>
  </div>

  <div class="card card-pad">
    <div class="h2">Payroll</div>
    <div class="muted">Run gaji (workflow) + auto jurnal (mock).</div>
    <div class="hr"></div>
    <?php $payRuns = $t['payroll_runs'] ?? []; ?>
    <div class="kpi"><strong><?= h((string)count($payRuns)) ?></strong><br/>Run</div>
    <div style="height:10px"></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a class="btn btn-sm" href="<?= h(url('payroll/worklist')) ?>">Senarai kerja</a>
      <a class="btn btn-sm" href="<?= h(url('gl/worklist')) ?>">Lejar Am</a>
    </div>
  </div>
</div>
