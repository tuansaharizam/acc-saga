<?php
ensure_module('admin');
ensure_role(['Admin Sistem', 'Juruaudit']);

$t =& current_tenant();
$role = current_user_role();
$isAdmin = ($role === 'Admin Sistem');

if (!isset($t['hardening']) || !is_array($t['hardening'])) {
  $t['hardening'] = [
    'backup_drills' => [],
    'drp_sims' => [],
    'sop_docs' => [],
    'pentest' => [],
    'audit_extract_packages' => [],
  ];
}

$pkgs = array_reverse($t['hardening']['audit_extract_packages'] ?? []);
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

<div class="page-header">
  <div>
    <div class="page-title" style="color:#0f172a">Pakej Ekstrak Data Audit</div>
    <div class="page-sub">Fasa 5: ekstrak data dari DB untuk tujuan audit (mockup: session + DataTables export).</div>
  </div>
  <div class="page-actions">
    <a class="btn btn-sm" href="<?= h(url('admin/hardening')) ?>">Kembali</a>
  </div>
</div>

<div class="grid cols-2">
  <div class="card card-pad">
    <div class="h2"><?= $isAdmin ? 'Jana pakej' : 'Mohon pakej' ?></div>
    <div class="muted">Pilih julat tarikh + modul. Sistem sebenar: hasilkan fail & checksum + log akses.</div>
    <div class="hr"></div>

    <form method="post" action="<?= h(url('admin/audit_extract')) ?>" class="stack">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="hardening_generate_extract" />

      <div class="form-row">
        <div class="col-6">
          <div class="label">Modul</div>
          <select class="select" name="modul" style="width:100%">
            <option value="audit">Log Audit</option>
            <option value="system">Log Sistem</option>
            <option value="jurnal">Jurnal (GL)</option>
            <option value="cash">Buku Tunai</option>
            <option value="ar">Akaun Belum Terima (AR)</option>
            <option value="ap">Akaun Belum Bayar (AP)</option>
            <option value="procurement">Perolehan</option>
            <option value="assets">Aset</option>
            <option value="licensing">Lesen & Permit</option>
          </select>
        </div>
        <div class="col-3">
          <div class="label">Tarikh mula</div>
          <input class="input" type="date" name="tarikh_mula" value="<?= h(date('Y-m-01')) ?>" />
        </div>
        <div class="col-3">
          <div class="label">Tarikh tamat</div>
          <input class="input" type="date" name="tarikh_tamat" value="<?= h(system_date()) ?>" />
        </div>
        <div class="col-4">
          <div class="label">Format</div>
          <select class="select" name="format" style="width:100%">
            <option value="CSV">CSV</option>
            <option value="JSON">JSON</option>
          </select>
        </div>
        <div class="col-8">
          <div class="label">Tujuan audit (optional)</div>
          <input class="input" name="tujuan" placeholder="Contoh: Audit tahunan 2025" />
        </div>

        <div class="col-12" style="display:flex; gap:8px; align-items:flex-end;">
          <button class="btn btn-primary btn-sm" type="submit"><?= $isAdmin ? 'Jana pakej' : 'Mohon & jana (mock)' ?></button>
          <span class="muted">Pakej: <?= h((string)count($pkgs)) ?></span>
        </div>
      </div>
    </form>

    <div style="height:10px"></div>
    <div class="small-note">Mock: rekod disimpan dalam session tenant dan boleh dieksport via butang Export pada jadual.</div>
  </div>

  <div class="card card-pad">
    <div class="h2">Standard kandungan pakej</div>
    <div class="muted">Cadangan minimum untuk audit (ringkas).</div>
    <div class="hr"></div>

    <div class="stack">
      <div><span class="badge info">Metadata</span> <span class="muted">ID pakej, julat tarikh, modul, dijana oleh, masa, format</span></div>
      <div><span class="badge info">Integriti</span> <span class="muted">Checksum / hash (mock: konsep)</span></div>
      <div><span class="badge info">Jejak akses</span> <span class="muted">Siapa akses & bila (log sistem)</span></div>
      <div><span class="badge info">Retensi</span> <span class="muted">Simpan sekurang-kurangnya 2 tahun</span></div>
    </div>

    <div style="height:10px"></div>
    <a class="btn btn-sm" href="<?= h(url('admin/logs')) ?>">Rujuk Log Sistem</a>
    <a class="btn btn-sm" href="<?= h(url('admin/audit')) ?>" style="margin-left:8px">Rujuk Log Audit</a>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai pakej</div>
    <div class="muted">Klik <strong>Lihat</strong> untuk jadual data (boleh export/cetak).</div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table" data-filters='[{"label":"Status","column":6,"options":["Semua|","Dimohon|Dimohon","Disediakan|Disediakan"]}]'>
        <thead>
          <tr>
            <th>ID</th>
            <th>Modul</th>
            <th>Tarikh mula</th>
            <th>Tarikh tamat</th>
            <th>Rekod</th>
            <th>Dimohon/Jana oleh</th>
            <th>Status</th>
            <th style="width:220px">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pkgs as $p): ?>
            <?php $st = (string)($p['status'] ?? ''); ?>
            <tr>
              <td><strong><?= h($p['id'] ?? '-') ?></strong></td>
              <td><?= h($p['modul'] ?? '-') ?></td>
              <td><?= h($p['tarikh_mula'] ?? '-') ?></td>
              <td><?= h($p['tarikh_tamat'] ?? '-') ?></td>
              <td><?= h((string)($p['rekod'] ?? 0)) ?></td>
              <td><?= h($p['dimohon_oleh'] ?? '-') ?></td>
              <td><span class="badge <?= $st === 'Disediakan' ? 'ok' : 'warn' ?>"><?= h($st !== '' ? $st : '-') ?></span></td>
              <td>
                <a class="btn btn-sm" href="<?= h(url('admin/audit_extract_view', ['id' => (string)($p['id'] ?? '')])) ?>">Lihat</a>

                <?php if ($isAdmin && $st === 'Dimohon'): ?>
                  <form method="post" action="<?= h(url('admin/audit_extract')) ?>" style="display:inline">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                    <input type="hidden" name="action" value="hardening_mark_extract_ready" />
                    <input type="hidden" name="id" value="<?= h((string)($p['id'] ?? '')) ?>" />
                    <button class="btn btn-sm btn-primary" type="submit">Tandakan Disediakan</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

