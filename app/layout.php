<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function active_section(string $page): string {
    if ($page === 'dashboard' || $page === 'not_found') return 'dashboard';

    // Kewangan patuh SAGA (gabungan Kewangan Teras + Modul SAGA)
    if (
        $page === 'kewangan' ||
        starts_with($page, 'gl/') ||
        starts_with($page, 'cash/') ||
        starts_with($page, 'ar/') ||
        starts_with($page, 'ap/') ||
        starts_with($page, 'bank/') ||
        starts_with($page, 'procurement') ||
        starts_with($page, 'assets') ||
        starts_with($page, 'inventory/') ||
        starts_with($page, 'budget/') ||
        starts_with($page, 'projects/') ||
        starts_with($page, 'trust/') ||
        starts_with($page, 'loan_lease/') ||
        starts_with($page, 'payroll/')
    ) return 'kewangan_saga';

    // Data Induk (Master Data)
    if (starts_with($page, 'master/')) return 'master';


    // Operasi PBT
    if (starts_with($page, 'operasi/') || starts_with($page, 'support/')) return 'operasi';

    if (starts_with($page, 'report/')) return 'pelaporan';
    if (starts_with($page, 'admin/')) return 'pentadbiran';

    return 'dashboard';
}


function render_layout(string $title, string $page, callable $content): void {
    $tenant = current_tenant();
    $flash = consume_flash();

    // Halaman login (tanpa shell aplikasi).
    $isLogin = ($page === 'login');

    $active = $isLogin ? 'dashboard' : active_section($page);
    $role = current_user_role();
    $isAdmin = (!$isLogin && $role === 'Admin Sistem');
    $isAuditor = (!$isLogin && $role === 'Juruaudit');

    $tenantOptions = $_SESSION['tenants'] ?? [];

    // Render page content into a buffer first.
    // This avoids "headers already sent" warnings when a page triggers redirect() / ensure_role().
    ob_start();
    $content();
    $contentHtml = ob_get_clean();

    ?><!doctype html>
<html lang="ms">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= h($title) ?></title>
    <!-- Vendor (CDN) – mockup sahaja. Boleh pindah ke vendor tempatan bila nak deploy intranet. -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css" />
    <link rel="stylesheet" href="assets/app.css?v=0.8.1" />
</head>
<body>

<?php if ($isLogin): ?>
  <div class="auth-shell">
    <?php if (!empty($flash)): ?>
      <div class="flash-area" style="max-width:980px; margin:18px auto 0 auto; padding:0 18px;">
        <?php foreach ($flash as $f): ?>
          <div class="flash <?= h($f['type']) ?>"><?= h($f['message']) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <main class="auth-main">
      <?= $contentHtml ?>
    </main>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script src="assets/app.js?v=0.8.1"></script>
  </body>
  </html>
  <?php return; ?>
<?php endif; ?>

<div class="app" id="appShell">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-title">PBT Malaysia</div>
            <div class="brand-sub">Mockup SaaS • SAGA/MPSAS</div>
        </div>

        <nav class="nav">
            <div class="nav-section">
                <div class="nav-section-title">Umum</div>
                <?= nav_item('Papan Pemuka', url('dashboard'), $page === 'dashboard') ?>
            </div>

            <details class="nav-group" <?= $active === 'kewangan_saga' ? 'open' : '' ?>>
                <summary class="nav-summary" data-title="Kewangan patuh SAGA"><span class="nav-icon">KS</span><span class="nav-text">Kewangan patuh SAGA</span></summary>
                <div class="nav-sub">
                    <div class="nav-subheader">Kewangan Teras</div>
                    <?= nav_item('Ringkasan Kewangan', url('kewangan'), $page === 'kewangan', module_enabled('gl') || module_enabled('cash') || module_enabled('ar') || module_enabled('ap')) ?>
                    <?= nav_item('Lejar Am (Senarai Kerja)', url('gl/worklist'), starts_with($page, 'gl/') && !starts_with($page, 'gl/coa'), module_enabled('gl')) ?>
                    <?= nav_item('Carta Akaun (COA)', url('gl/coa'), starts_with($page, 'gl/coa'), module_enabled('gl')) ?>
                    <?= nav_item('Buku Tunai', url('cash/worklist'), starts_with($page, 'cash/'), module_enabled('cash')) ?>
                    <?= nav_item('AR — Akaun Belum Terima', url('ar/worklist'), starts_with($page, 'ar/'), module_enabled('ar')) ?>
                    <?= nav_item('AP — Akaun Belum Bayar', url('ap/worklist'), starts_with($page, 'ap/'), module_enabled('ap')) ?>
                    <?= nav_item('Rekonsiliasi Bank', url('bank/recon'), starts_with($page, 'bank/'), module_enabled('cash')) ?>

                    <div class="nav-divider"></div>
                    <div class="nav-subheader">Modul SAGA</div>
                    <?= nav_item('Perolehan', url('procurement/worklist'), starts_with($page, 'procurement'), module_enabled('procurement')) ?>
                    <?= nav_item('Aset', url('assets/register'), starts_with($page, 'assets') && !starts_with($page, 'inventory/'), module_enabled('assets')) ?>
                    <?= nav_item('Inventori', url('inventory/items'), starts_with($page, 'inventory/'), module_enabled('inventory')) ?>
                    <?= nav_item('Bajet (Kawalan Bajet)', url('budget/worklist'), starts_with($page, 'budget/'), module_enabled('budget')) ?>
                    <?= nav_item('Projek (Pengkosan)', url('projects/worklist'), starts_with($page, 'projects/'), module_enabled('projects')) ?>
                    <?= nav_item('Amanah & Deposit', url('trust/worklist'), starts_with($page, 'trust/'), module_enabled('trust_deposit')) ?>
                    <?= nav_item('Pinjaman & Pajakan', url('loan_lease/worklist'), starts_with($page, 'loan_lease/'), module_enabled('loans_taxes')) ?>
                    <?= nav_item('Gaji (Payroll)', url('payroll/worklist'), starts_with($page, 'payroll/'), module_enabled('payroll')) ?>
                </div>
            </details>

            <details class="nav-group" <?= $active === 'operasi' ? 'open' : '' ?>>
                <summary class="nav-summary" data-title="Operasi PBT"><span class="nav-icon">OP</span><span class="nav-text">Operasi PBT</span></summary>
                <div class="nav-sub">
                    <?= nav_item('Ringkasan Operasi', url('operasi/utama'), $page === 'operasi/utama', true) ?>

                    <?php
                      // Aktifkan highlight menu jabatan walaupun berada di halaman program (berdasarkan id program).
                      $curDept = strtoupper((string)($_GET['dept'] ?? ''));
                      if ($curDept === '' && (starts_with($page, 'operasi/program') || starts_with($page, 'operasi/kebenaran')) && isset($_GET['id'])) {
                        $p = operasi_program_get((string)($_GET['id'] ?? ''));
                        if (is_array($p) && isset($p['dept'])) {
                          $curDept = strtoupper((string)$p['dept']);
                        }
                      }
                    ?>
                    <?php foreach (operasi_accessible_groups() as $grp): ?>
                        <div class="nav-subheader"><?= h((string)($grp['group'] ?? '')) ?></div>
                        <?php foreach (($grp['depts'] ?? []) as $d): ?>
                            <?php
                                $dc = strtoupper((string)($d['code'] ?? ''));
                                $isDeptArea = starts_with($page, 'operasi/') && $curDept === $dc;
                                $isActiveDept = $isDeptArea;
                                $groupCode2 = operasi_group_code_for_dept($dc);
                                $supportsProg2 = operasi_supports_program_budget($groupCode2);
                                $deptObj2 = operasi_dept($dc);
                            ?>
                            <?= nav_item((string)($d['name'] ?? $dc), url('operasi/dept', ['dept' => $dc]), $isActiveDept, true) ?>

                            <?php if ($isActiveDept): ?>
                              <div class="nav-subsub">
                                <?= nav_item('Dashboard', url('operasi/dept', ['dept'=>$dc]), $page === 'operasi/dept' && $curDept === $dc, true) ?>

                                <?php if ($supportsProg2): ?>
                                  <?= nav_item('Program & Bajet', url('operasi/programs', ['dept'=>$dc]), starts_with($page, 'operasi/program') && $curDept === $dc, true) ?>
                                  <?= nav_item('Ringkasan Bajet', url('operasi/perb_budget', ['group'=>$groupCode2]), starts_with($page, 'operasi/perb_budget') && strtoupper((string)($_GET['group'] ?? '')) === $groupCode2, true) ?>
                                  <?= nav_item('Kebenaran Belanja', url('operasi/kebenaran_belanja', ['dept'=>$dc]), starts_with($page, 'operasi/kebenaran') && $curDept === $dc, true) ?>
                                <?php else: ?>
                                  <?= nav_item('Dokumen', url('operasi/dept_docs', ['dept'=>$dc]), $page === 'operasi/dept_docs' && $curDept === $dc, true) ?>
                                <?php endif; ?>

                                <?= nav_item('Tetapan Bahagian', url('operasi/dept_settings', ['dept'=>$dc]), $page === 'operasi/dept_settings' && $curDept === $dc, true) ?>

                                <?php
                                  $fxGrouped2 = operasi_dept_functions_grouped($dc, true);
                                  if (!empty($fxGrouped2)):
                                ?>
                                  <div class="nav-subsub-title">Fungsi</div>
                                  <?php foreach ($fxGrouped2 as $kat => $bySek): ?>
                                    <?php foreach ($bySek as $sek => $items): ?>
                                      <?php $head = trim((string)$kat) . (($sek !== '') ? (' • ' . $sek) : ''); ?>
                                      <div class="nav-subsub-group"><?= h($head) ?></div>
                                      <?php foreach ($items as $r): ?>
                                        <?php
                                          $rid = (string)($r['id'] ?? '');
                                          $lbl = operasi_dept_function_label($r);
                                          $href = '';
                                          $isFxActive = false;
                                          $legacyPage = trim((string)($r['legacy_page'] ?? ''));
                                          if ($legacyPage !== '') {
                                            $href = url($legacyPage);
                                            $isFxActive = starts_with($page, $legacyPage);
                                          } elseif ($supportsProg2) {
                                            $href = url('operasi/programs', ['dept'=>$dc, 'new'=>'1', 'fxid'=>$rid]) . '#form-program';
                                            $isFxActive = starts_with($page, 'operasi/programs') && (string)($_GET['fxid'] ?? '') === $rid;
                                          } else {
                                            $href = url('operasi/dept_docs', ['dept'=>$dc, 'new'=>'1', 'fxid'=>$rid]);
                                            $isFxActive = $page === 'operasi/dept_docs' && (string)($_GET['fxid'] ?? '') === $rid;
                                          }
                                        ?>
                                        <?= nav_item($lbl, $href, $isFxActive, true) ?>
                                      <?php endforeach; ?>
                                    <?php endforeach; ?>
                                  <?php endforeach; ?>
                                <?php endif; ?>
                              </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endforeach; ?>

                    <!-- Legacy modules dipindahkan ke jabatan berkaitan sebagai "Fungsi" (sementara). -->
                </div>
            </details>

            <details class="nav-group" <?= $active === 'pelaporan' ? 'open' : '' ?>>
                <summary class="nav-summary" data-title="Pelaporan"><span class="nav-icon">RP</span><span class="nav-text">Pelaporan</span></summary>
                <div class="nav-sub">
                    <?= nav_item('Pek Penyata', url('report/pack'), $page === 'report/pack', true) ?>
                    <?= nav_item('Trial Balance', url('report/trial_balance'), $page === 'report/trial_balance', true) ?>
                    <?= nav_item('Lejar Am', url('report/gl'), $page === 'report/gl', true) ?>
                    <?= nav_item('Buku Tunai', url('report/cashbook'), $page === 'report/cashbook', true) ?>
                    <?= nav_item('AR Aging', url('report/ar_aging'), $page === 'report/ar_aging', true) ?>
                    <?= nav_item('AP Aging', url('report/ap_aging'), $page === 'report/ap_aging', true) ?>
                </div>
            </details>

            <details class="nav-group" <?= $active === 'pentadbiran' ? 'open' : '' ?>>
                <summary class="nav-summary" data-title="Pentadbiran"><span class="nav-icon">AD</span><span class="nav-text">Pentadbiran</span></summary>
                <div class="nav-sub">
                    <?= nav_item('Onboarding Majlis', url('admin/majlis'), $page === 'admin/majlis', module_enabled('admin') && $isAdmin) ?>
                    <?= nav_item('Konfigurasi Modul', url('admin/modules'), $page === 'admin/modules', module_enabled('admin') && $isAdmin) ?>
                    <?= nav_item('Pengguna & Peranan', url('admin/users'), $page === 'admin/users', module_enabled('admin') && $isAdmin) ?>
                    <?= nav_item('Keselamatan & RBAC', url('admin/security'), $page === 'admin/security', module_enabled('admin') && $isAdmin) ?>
                    <?= nav_item('Log Audit', url('admin/audit'), $page === 'admin/audit', module_enabled('admin') && ($isAdmin || $isAuditor)) ?>
                    <?= nav_item('Log Sistem', url('admin/logs'), $page === 'admin/logs', module_enabled('admin') && $isAdmin) ?>
                    <?= nav_item('Hardening & Audit Readiness', url('admin/hardening'), starts_with($page, 'admin/hardening') || starts_with($page, 'admin/backup_drp') || starts_with($page, 'admin/pentest') || starts_with($page, 'admin/audit_extract'), module_enabled('admin') && ($isAdmin || $isAuditor)) ?>
                </div>
            </details>
        </nav>

        <div class="sidebar-footer">
            <form method="post" action="<?= h(url($page)) ?>">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                <input type="hidden" name="action" value="reset_demo" />
                <button class="btn btn-ghost btn-sm" type="submit">Reset demo</button>
            </form>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="topbar-toggle js-sidebar-toggle" type="button" id="sidebarToggle" title="Kecilkan / Besarkan menu">☰</button>
                <div class="page-title"><?= h($title) ?></div>
            </div>
            <div class="topbar-right">
                <button class="cmd-btn" type="button" id="cmdOpen" title="Carian global (Ctrl+K)">
                    <span class="cmd-icon">⌕</span>
                    <span class="cmd-text">Cari…</span>
                    <span class="cmd-kbd">Ctrl K</span>
                </button>

                <form method="post" action="<?= h(url($page)) ?>" class="profile-form" style="min-width:260px;">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                    <input type="hidden" name="action" value="switch_profile" />
                    <select name="profile_key" class="select select-topbar" onchange="this.form.submit()" style="width:100%">
                        <?php $profiles = ($_SESSION['profiles'] ?? []); ?>
                        <?php if (empty($profiles)): ?>
                            <option value="penyedia">Peranan: Penyedia</option>
                            <option value="penyemak">Peranan: Penyemak</option>
                            <option value="pelulus">Peranan: Pelulus</option>
                        <?php else: ?>
                            <?php foreach ($profiles as $pKey => $p): ?>
                                <?php
                                    $dept = (string)($p['dept'] ?? '');
                                    $deptTxt = $dept !== '' ? (' • ' . operasi_dept_label($dept)) : ' • Majlis (Semua Jabatan)';
                                ?>
                                <option value="<?= h((string)$pKey) ?>" <?= (string)$pKey === current_profile_key() ? 'selected' : '' ?>>Profil: <?= h(($p['nama'] ?? '')) ?> (<?= h(($p['peranan'] ?? '')) ?>)<?= h($deptTxt) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </form>

                <form method="post" action="<?= h(url($page)) ?>" class="tenant-form">
                    <input type="hidden" name="action" value="switch_tenant" />
                    <select name="tenant_id" class="select select-topbar" onchange="this.form.submit()">
                        <?php foreach ($tenantOptions as $tid => $t): ?>
                            <option value="<?= h($tid) ?>" <?= $tid === current_tenant_id() ? 'selected' : '' ?>>Majlis: <?= h($t['code']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <form method="post" action="<?= h(url($page)) ?>" class="logout-form">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                    <input type="hidden" name="action" value="logout" />
                    <button class="btn btn-ghost btn-sm" type="submit" title="Log keluar">Keluar</button>
                </form>
            </div>
        </header>

        <?php if (!empty($flash)): ?>
            <div class="flash-area">
                <?php foreach ($flash as $f): ?>
                    <div class="flash flash-<?= h($f['type']) ?>"><?= h($f['message']) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="content">
            <?= $contentHtml ?>
        </div>

        <footer class="footer">
            <div>Majlis aktif: <strong><?= h($tenant['code']) ?></strong> • Pengguna: <strong><?= h(current_user_name()) ?></strong> <span class="muted">(<?= h(current_user_role()) ?>)</span> • Tarikh: <span class="muted"><?= h(system_date()) ?></span></div>
            <div class="muted">Mockup UI v0.8.1 (tanpa pangkalan data)</div>
        </footer>
    </main>
</div>

<?php render_command_palette(); ?>
<!-- Vendor JS (CDN) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<script src="assets/app.js?v=0.8.1"></script>
</body>
</html>
<?php
}

function nav_abbr(string $label): string {
    // buang teks dalam kurungan untuk abbr yang lebih kemas
    $label = preg_replace('/\s*\(.*?\)\s*/', ' ', $label);
    $label = trim((string)$label);
    if ($label === '') return '•';

    $words = preg_split('/\s+/', $label) ?: [];
    $abbr = '';
    foreach ($words as $w) {
        $w = trim((string)$w);
        if ($w === '') continue;
        $abbr .= strtoupper(substr($w, 0, 1));
        if (strlen($abbr) >= 2) break;
    }
    return $abbr !== '' ? $abbr : '•';
}

function nav_item(string $label, string $href, bool $active, bool $enabled = true): string {
    $cls = 'nav-item' . ($active ? ' is-active' : '') . (!$enabled ? ' is-disabled' : '');
    $aria = $active ? 'aria-current="page"' : '';
    $tag = $enabled ? 'a' : 'span';
    $attrHref = $enabled ? 'href="' . h($href) . '"' : '';
    $titleAttr = 'data-title="' . h($label) . '"';

    $icon = nav_abbr($label);

    return "<{$tag} class=\"{$cls}\" {$attrHref} {$aria} {$titleAttr}>"
        . "<span class=\"nav-icon\">" . h($icon) . "</span>"
        . "<span class=\"nav-text\">" . h($label) . "</span>"
        . "</{$tag}>";
}

function has_any_operasi_module(): bool {
    return module_enabled('licensing') || module_enabled('enforcement') || module_enabled('quit_rent') || module_enabled('asset_rental') || module_enabled('asset_maintenance') || module_enabled('development_order');
}

function render_command_palette(): void {
    $links = [
        ['label' => 'Papan Pemuka', 'href' => url('dashboard')],
        ['label' => 'Kewangan patuh SAGA → Ringkasan Kewangan', 'href' => url('kewangan')],
        ['label' => 'Kewangan patuh SAGA → Lejar Am (Senarai Kerja)', 'href' => url('gl/worklist')],
        ['label' => 'Kewangan patuh SAGA → Jurnal Baharu', 'href' => url('gl/jurnal_baharu')],
        ['label' => 'Kewangan patuh SAGA → Carta Akaun (COA)', 'href' => url('gl/coa')],
        ['label' => 'Kewangan patuh SAGA → Buku Tunai', 'href' => url('cash/worklist')],
        ['label' => 'Kewangan patuh SAGA → AR (Akaun Belum Terima)', 'href' => url('ar/worklist')],
        ['label' => 'Kewangan patuh SAGA → AP (Akaun Belum Bayar)', 'href' => url('ap/worklist')],
        ['label' => 'Kewangan patuh SAGA → Rekonsiliasi Bank', 'href' => url('bank/recon')],
        ['label' => 'Kewangan patuh SAGA → Perolehan', 'href' => url('procurement/worklist')],
        ['label' => 'Kewangan patuh SAGA → Aset', 'href' => url('assets/register')],
        ['label' => 'Kewangan patuh SAGA → Inventori', 'href' => url('inventory/items')],
        ['label' => 'Kewangan patuh SAGA → Bajet (Kawalan Bajet)', 'href' => url('budget/worklist')],
        ['label' => 'Kewangan patuh SAGA → Projek (Pengkosan)', 'href' => url('projects/worklist')],
        ['label' => 'Kewangan patuh SAGA → Amanah & Deposit', 'href' => url('trust/worklist')],
        ['label' => 'Kewangan patuh SAGA → Pinjaman & Pajakan', 'href' => url('loan_lease/worklist')],
        ['label' => 'Kewangan patuh SAGA → Gaji (Payroll)', 'href' => url('payroll/worklist')],
        ['label' => 'Pelaporan → Pek Penyata', 'href' => url('report/pack')],
        ['label' => 'Pelaporan → Trial Balance', 'href' => url('report/trial_balance')],
        ['label' => 'Pelaporan → Lejar Am', 'href' => url('report/gl')],
        ['label' => 'Pelaporan → Buku Tunai', 'href' => url('report/cashbook')],
        ['label' => 'Pelaporan → AR Aging', 'href' => url('report/ar_aging')],
        ['label' => 'Pelaporan → AP Aging', 'href' => url('report/ap_aging')],
        ['label' => 'Pentadbiran → Modul', 'href' => url('admin/modules')],
        ['label' => 'Pentadbiran → Pengguna & Peranan', 'href' => url('admin/users')],
        ['label' => 'Pentadbiran → Log Audit', 'href' => url('admin/audit')],
        ['label' => 'Pentadbiran → Keselamatan & RBAC', 'href' => url('admin/security')],
        ['label' => 'Pentadbiran → Onboarding Majlis', 'href' => url('admin/majlis')],
        ['label' => 'Pentadbiran → Log Sistem (Pelayan/DB)', 'href' => url('admin/logs')],
        ['label' => 'Pentadbiran → Hardening & Audit Readiness', 'href' => url('admin/hardening')],
        ['label' => 'Hardening → Backup/Restore & DRP', 'href' => url('admin/backup_drp')],
        ['label' => 'Hardening → Penilaian Keselamatan (Pentest)', 'href' => url('admin/pentest')],
        ['label' => 'Hardening → Pakej Ekstrak Data Audit', 'href' => url('admin/audit_extract')],
        ['label' => 'Operasi PBT → Lesen & Permit', 'href' => url('operasi/lesen')],
        ['label' => 'Operasi PBT → Penguatkuasaan', 'href' => url('operasi/penguatkuasaan')],
        ['label' => 'Operasi PBT → Quit Rent', 'href' => url('operasi/cukai')],
        ['label' => 'Operasi PBT → Sewaan Aset', 'href' => url('operasi/sewaan_aset')],
        ['label' => 'Operasi PBT → Penyelenggaraan Aset', 'href' => url('operasi/penyelenggaraan_aset')],
        ['label' => 'Operasi PBT → Perintah Pembangunan', 'href' => url('operasi/perintah_pembangunan')],
    ];

    ?>
    <div class="cmd" id="cmd" aria-hidden="true">
        <div class="cmd-backdrop" data-cmd-close></div>
        <div class="cmd-dialog" role="dialog" aria-modal="true" aria-label="Carian global">
            <div class="cmd-input-row">
                <input id="cmdInput" class="input" type="text" placeholder="Cari modul, borang, laporan…" autocomplete="off" />
                <button class="btn btn-ghost btn-sm" type="button" data-cmd-close>Tutup</button>
            </div>
            <div class="cmd-hint muted">Tip: tekan <span class="kbd">Esc</span> untuk tutup.</div>
            <div class="cmd-list" id="cmdList">
                <?php foreach ($links as $l): ?>
                    <a class="cmd-item" href="<?= h($l['href']) ?>"><?= h($l['label']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
}
