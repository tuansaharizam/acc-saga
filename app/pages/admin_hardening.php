<?php
ensure_module('admin');
ensure_role(['Admin Sistem', 'Juruaudit']);

$t = current_tenant();
$role = current_user_role();
$isAdmin = ($role === 'Admin Sistem');

$hard = $t['hardening'] ?? [
  'backup_drills' => [],
  'drp_sims' => [],
  'sop_docs' => [],
  'pentest' => [],
  'audit_extract_packages' => [],
];

$backup = $hard['backup_drills'] ?? [];
$drp = $hard['drp_sims'] ?? [];
$sop = $hard['sop_docs'] ?? [];
$pentest = $hard['pentest'] ?? [];
$extract = $hard['audit_extract_packages'] ?? [];

$lastBackup = !empty($backup) ? ($backup[count($backup)-1]['tarikh'] ?? '-') : '-';
$lastDrp = !empty($drp) ? ($drp[count($drp)-1]['tarikh'] ?? '-') : '-';
$lastPentest = !empty($pentest) ? ($pentest[count($pentest)-1]['tarikh'] ?? '-') : '-';
$lastExtract = !empty($extract) ? ($extract[count($extract)-1]['jana_pada'] ?? '-') : '-';

$sysLogs = $_SESSION['system_logs'] ?? [];
$sysCount = 0;
foreach ($sysLogs as $l) {
  if (($l['majlis'] ?? '') === current_tenant_id()) $sysCount++;
}
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('admin/majlis')) ?>">Majlis</a>
  <a class="tab" href="<?= h(url('admin/modules')) ?>">Modul</a>
  <a class="tab" href="<?= h(url('admin/users')) ?>">Pengguna & Peranan</a>
  <a class="tab" href="<?= h(url('admin/security')) ?>">Keselamatan & RBAC</a>
  <a class="tab" href="<?= h(url('admin/audit')) ?>">Log Audit</a>
  <a class="tab" href="<?= h(url('admin/logs')) ?>">Log Sistem</a>
  <a class="tab is-active" href="<?= h(url('admin/hardening')) ?>">Hardening</a>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2">Backup, Restore & DRP</div>
    <div class="muted">Latihan berkala + bukti untuk audit (mockup).</div>
    <div class="hr"></div>

    <div class="grid cols-2">
      <div class="kpi"><strong><?= h((string)count($backup)) ?></strong><br/>Rekod drill</div>
      <div class="kpi"><strong><?= h($lastBackup) ?></strong><br/>Drill terakhir</div>
      <div class="kpi"><strong><?= h((string)count($drp)) ?></strong><br/>Simulasi DRP</div>
      <div class="kpi"><strong><?= h($lastDrp) ?></strong><br/>Simulasi terakhir</div>
    </div>

    <div style="height:10px"></div>
    <a class="btn btn-sm btn-primary" href="<?= h(url('admin/backup_drp')) ?>">Buka modul Backup/DRP</a>
    <span class="muted" style="margin-left:8px">SOP: <?= h((string)count($sop)) ?> dokumen</span>

    <?php if (!$isAdmin): ?>
      <div style="height:10px"></div>
      <div class="alert info">Peranan <strong><?= h($role) ?></strong> boleh melihat sahaja. (Admin Sistem untuk rekod baharu)</div>
    <?php endif; ?>
  </div>

  <div class="card card-pad">
    <div class="h2">Penilaian Keselamatan (Pentest)</div>
    <div class="muted">Status kesiapsiagaan keselamatan + bukti (mockup).</div>
    <div class="hr"></div>

    <div class="grid cols-2">
      <div class="kpi"><strong><?= h((string)count($pentest)) ?></strong><br/>Rekod pentest</div>
      <div class="kpi"><strong><?= h($lastPentest) ?></strong><br/>Pentest terakhir</div>
    </div>

    <div style="height:10px"></div>
    <a class="btn btn-sm btn-primary" href="<?= h(url('admin/pentest')) ?>">Buka modul Pentest</a>
    <a class="btn btn-sm" href="<?= h(url('admin/security')) ?>" style="margin-left:8px">Keselamatan & RBAC</a>

    <div style="height:10px"></div>
    <div class="small-note">Cadangan: jadual tahunan + laporan vendor + tindakan pembetulan (CAPA).</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Logging Standard</div>
    <div class="muted">Standard log aplikasi/pelayan/DB + retensi minima (mockup).</div>
    <div class="hr"></div>

    <div class="grid cols-2">
      <div class="kpi"><strong><?= h((string)$sysCount) ?></strong><br/>Log sistem (tenant)</div>
      <div class="kpi"><strong>≥ 2 tahun</strong><br/>Retensi (sasaran)</div>
    </div>

    <div style="height:10px"></div>
    <a class="btn btn-sm btn-primary" href="<?= h(url('admin/logs')) ?>">Lihat log sistem</a>
    <span class="muted" style="margin-left:8px">(Akses: Admin Sistem)</span>

    <div style="height:10px"></div>
    <div class="small-note">Nota: sistem sebenar perlu log berstruktur (JSON), correlation-id, dan central logging.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Pakej Ekstrak Data Audit</div>
    <div class="muted">Ekstrak data untuk juruaudit (mockup).</div>
    <div class="hr"></div>

    <div class="grid cols-2">
      <div class="kpi"><strong><?= h((string)count($extract)) ?></strong><br/>Pakej dijana</div>
      <div class="kpi"><strong><?= h($lastExtract) ?></strong><br/>Terakhir</div>
    </div>

    <div style="height:10px"></div>
    <a class="btn btn-sm btn-primary" href="<?= h(url('admin/audit_extract')) ?>">Bina/lihat pakej</a>

    <div style="height:10px"></div>
    <div class="small-note">Output mock: jadual + export (CSV/Excel/Print) melalui DataTables.</div>
  </div>
</div>

