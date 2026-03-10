<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/seed.php';
require_once __DIR__ . '/../app/actions.php';
require_once __DIR__ . '/../app/layout.php';

// Auto logoff (idle timeout) – Fasa 1
auto_logoff_check();

seed_if_needed();
handle_post_actions();

$page = (string)($_GET['page'] ?? 'dashboard');

// Login guard (demo) — jika belum login, paksa ke halaman login.
if (empty($_SESSION['user']) && $page !== 'login') {
    $page = 'login';
}

$routes = [
    'login' => ['title' => 'Log Masuk', 'file' => __DIR__ . '/../app/pages/login.php'],
    'dashboard' => ['title' => 'Papan Pemuka', 'file' => __DIR__ . '/../app/pages/dashboard.php'],

    'not_found' => ['title' => 'Halaman Tidak Ditemui', 'file' => __DIR__ . '/../app/pages/not_found.php'],

    // Data Induk (Master Data)
    'master/list' => ['title' => 'Data Induk', 'file' => __DIR__ . '/../app/pages/master_list.php'],
    'master/view' => ['title' => 'Data Induk — Lihat', 'file' => __DIR__ . '/../app/pages/master_view.php'],
    'master/dimensi' => ['title' => 'Data Induk — Dimensi', 'file' => __DIR__ . '/../app/pages/master_dimensi.php'],

    // Kewangan (landing)
    'kewangan' => ['title' => 'Kewangan', 'file' => __DIR__ . '/../app/pages/finance_home.php'],

    // Perakaunan (Lejar Am)
    'gl/worklist' => ['title' => 'Perakaunan — Lejar Am', 'file' => __DIR__ . '/../app/pages/gl_worklist.php'],
    'gl/jurnal_baharu' => ['title' => 'Perakaunan — Jurnal Baharu', 'file' => __DIR__ . '/../app/pages/gl_journal_new.php'],
    'gl/jurnal' => ['title' => 'Perakaunan — Lihat Jurnal', 'file' => __DIR__ . '/../app/pages/gl_journal_view.php'],
    'gl/coa' => ['title' => 'Perakaunan — Carta Akaun (COA)', 'file' => __DIR__ . '/../app/pages/gl_coa.php'],

    // Buku Tunai / AR / AP / Bank (Fasa 2)
    'cash/worklist' => ['title' => 'Kewangan — Buku Tunai', 'file' => __DIR__ . '/../app/pages/cash_worklist.php'],
    'ar/worklist' => ['title' => 'Kewangan — Akaun Belum Terima (AR)', 'file' => __DIR__ . '/../app/pages/ar_worklist.php'],
    'ap/worklist' => ['title' => 'Kewangan — Akaun Belum Bayar (AP)', 'file' => __DIR__ . '/../app/pages/ap_worklist.php'],
    'bank/recon' => ['title' => 'Kewangan — Rekonsiliasi Bank', 'file' => __DIR__ . '/../app/pages/bank_recon.php'],

    // Amanah/Deposit, Pinjaman/Pajakan, Payroll (Fasa 3 – di bawah Kewangan)
    'trust/worklist' => ['title' => 'Kewangan — Amanah & Deposit', 'file' => __DIR__ . '/../app/pages/trust_worklist.php'],
    'trust/view' => ['title' => 'Kewangan — Lihat Amanah/Deposit', 'file' => __DIR__ . '/../app/pages/trust_view.php'],
    'loan_lease/worklist' => ['title' => 'Kewangan — Pinjaman & Pajakan', 'file' => __DIR__ . '/../app/pages/loan_lease_worklist.php'],
    'loan_lease/view' => ['title' => 'Kewangan — Lihat Pinjaman/Pajakan', 'file' => __DIR__ . '/../app/pages/loan_lease_view.php'],
    'payroll/worklist' => ['title' => 'Kewangan — Gaji (Payroll)', 'file' => __DIR__ . '/../app/pages/payroll_worklist.php'],
    'payroll/view' => ['title' => 'Kewangan — Lihat Run Gaji', 'file' => __DIR__ . '/../app/pages/payroll_view.php'],

    // Bajet
    'budget/vs' => ['title' => 'Bajet — Bajet vs Sebenar', 'file' => __DIR__ . '/../app/pages/budget_vs_actual.php'],
    'budget/worklist' => ['title' => 'Bajet — Kawalan Bajet (Dokumen)', 'file' => __DIR__ . '/../app/pages/budget_worklist.php'],
    'budget/view' => ['title' => 'Bajet — Lihat Dokumen Bajet', 'file' => __DIR__ . '/../app/pages/budget_view.php'],

    // Projek (Pengkosan) – Fasa 3
    'projects/worklist' => ['title' => 'Bajet — Pengkosan Projek', 'file' => __DIR__ . '/../app/pages/projects_worklist.php'],
    'projects/view' => ['title' => 'Bajet — Lihat Dokumen Projek', 'file' => __DIR__ . '/../app/pages/projects_view.php'],

    // Pelaporan
    'report/pack' => ['title' => 'Pelaporan — Pek Penyata', 'file' => __DIR__ . '/../app/pages/report_pack.php'],
    'report/trial_balance' => ['title' => 'Pelaporan — Trial Balance', 'file' => __DIR__ . '/../app/pages/report_trial_balance.php'],
    'report/gl' => ['title' => 'Pelaporan — Lejar Am', 'file' => __DIR__ . '/../app/pages/report_gl.php'],
    'report/cashbook' => ['title' => 'Pelaporan — Buku Tunai', 'file' => __DIR__ . '/../app/pages/report_cashbook.php'],
    'report/ar_aging' => ['title' => 'Pelaporan — AR Aging', 'file' => __DIR__ . '/../app/pages/report_ar_aging.php'],
    'report/ap_aging' => ['title' => 'Pelaporan — AP Aging', 'file' => __DIR__ . '/../app/pages/report_ap_aging.php'],

    // Pentadbiran
    'admin/modules' => ['title' => 'Pentadbiran — Modul', 'file' => __DIR__ . '/../app/pages/admin_modules.php'],
    'admin/users' => ['title' => 'Pentadbiran — Pengguna & Peranan', 'file' => __DIR__ . '/../app/pages/admin_users.php'],
    'admin/audit' => ['title' => 'Log Audit', 'file' => __DIR__ . '/../app/pages/admin_audit.php'],
    'admin/logs' => ['title' => 'Log Sistem (Pelayan/DB)', 'file' => __DIR__ . '/../app/pages/admin_logs.php'],
    'admin/security' => ['title' => 'Pentadbiran — Keselamatan & RBAC', 'file' => __DIR__ . '/../app/pages/admin_security.php'],
    'admin/majlis' => ['title' => 'Pentadbiran — Onboarding Majlis', 'file' => __DIR__ . '/../app/pages/admin_tenants.php'],
    'admin/hardening' => ['title' => 'Pentadbiran — Hardening & Audit Readiness', 'file' => __DIR__ . '/../app/pages/admin_hardening.php'],
    'admin/backup_drp' => ['title' => 'Hardening — Backup/Restore & DRP', 'file' => __DIR__ . '/../app/pages/admin_backup_drp.php'],
    'admin/pentest' => ['title' => 'Hardening — Penilaian Keselamatan (Pentest)', 'file' => __DIR__ . '/../app/pages/admin_pentest.php'],
    'admin/audit_extract' => ['title' => 'Hardening — Pakej Ekstrak Data Audit', 'file' => __DIR__ . '/../app/pages/admin_audit_extract.php'],
    'admin/audit_extract_view' => ['title' => 'Hardening — Lihat Pakej Ekstrak Audit', 'file' => __DIR__ . '/../app/pages/admin_audit_extract_view.php'],

    // Perolehan (Fasa 3)
    'procurement' => ['title' => 'Perolehan', 'file' => __DIR__ . '/../app/pages/procurement_worklist.php'],
        'procurement/iklan' => ['title' => 'Perolehan — Iklan', 'file' => __DIR__ . '/../app/pages/procurement_adverts.php'],
    'procurement/iklan_view' => ['title' => 'Perolehan — Iklan', 'file' => __DIR__ . '/../app/pages/procurement_advert_view.php'],
    'procurement/pembida' => ['title' => 'Perolehan — Pembida', 'file' => __DIR__ . '/../app/pages/procurement_bidders.php'],
    'procurement/anugerah' => ['title' => 'Perolehan — Anugerah', 'file' => __DIR__ . '/../app/pages/procurement_awards.php'],
    'procurement/anugerah_view' => ['title' => 'Perolehan — Anugerah', 'file' => __DIR__ . '/../app/pages/procurement_award_view.php'],
'procurement/worklist' => ['title' => 'Perolehan — Senarai Kerja', 'file' => __DIR__ . '/../app/pages/procurement_worklist.php'],
    'procurement/view' => ['title' => 'Perolehan — Lihat Dokumen', 'file' => __DIR__ . '/../app/pages/procurement_view.php'],

    // Aset & Inventori (Fasa 3)
    'assets' => ['title' => 'Aset', 'file' => __DIR__ . '/../app/pages/assets_register.php'],
    'assets/register' => ['title' => 'Aset — Daftar Aset', 'file' => __DIR__ . '/../app/pages/assets_register.php'],
    'assets/view' => ['title' => 'Aset — Lihat Aset', 'file' => __DIR__ . '/../app/pages/assets_view.php'],
    'assets/depreciation' => ['title' => 'Aset — Susut Nilai', 'file' => __DIR__ . '/../app/pages/assets_depreciation.php'],
    'inventory/items' => ['title' => 'Aset — Inventori', 'file' => __DIR__ . '/../app/pages/inventory_items.php'],

    // Operasi PBT
        'operasi/cukai' => ['title' => 'Operasi PBT — Cukai Pintu/Bandar', 'file' => __DIR__ . '/../app/pages/operasi_quit_rent.php'],
    'operasi/cukai_bil' => ['title' => 'Operasi PBT — Bil Cukai', 'file' => __DIR__ . '/../app/pages/operasi_cukai_bil_view.php'],
'operasi/lesen' => ['title' => 'Operasi PBT — Lesen & Permit', 'file' => __DIR__ . '/../app/pages/operasi_lesen.php'],
    'operasi/lesen_view' => ['title' => 'Operasi PBT — Lihat Permohonan Lesen', 'file' => __DIR__ . '/../app/pages/operasi_lesen_view.php'],
    'operasi/penguatkuasaan' => ['title' => 'Operasi PBT — Penguatkuasaan', 'file' => __DIR__ . '/../app/pages/operasi_enforcement.php'],
    'operasi/quit_rent' => ['title' => 'Operasi PBT — Quit Rent', 'file' => __DIR__ . '/../app/pages/operasi_quit_rent.php'],
    'operasi/sewaan_aset' => ['title' => 'Operasi PBT — Sewaan Aset/Premis', 'file' => __DIR__ . '/../app/pages/operasi_asset_rental.php'],
    'operasi/penyelenggaraan_aset' => ['title' => 'Operasi PBT — Penyelenggaraan Aset', 'file' => __DIR__ . '/../app/pages/operasi_asset_maintenance.php'],
    'operasi/perintah_pembangunan' => ['title' => 'Operasi PBT — Perintah Pembangunan', 'file' => __DIR__ . '/../app/pages/operasi_development_order.php'],

    // Operasi PBT (Plugin Jabatan)
    'operasi/utama' => ['title' => 'Operasi PBT — Ringkasan', 'file' => __DIR__ . '/../app/pages/operasi_overview.php'],
    'operasi/dept' => ['title' => 'Operasi PBT — Dashboard Jabatan', 'file' => __DIR__ . '/../app/pages/operasi_dept_dashboard.php'],
    'operasi/dept_docs' => ['title' => 'Operasi PBT — Dokumen Jabatan', 'file' => __DIR__ . '/../app/pages/operasi_dept_docs.php'],
    'operasi/dept_view' => ['title' => 'Operasi PBT — Lihat Dokumen Jabatan', 'file' => __DIR__ . '/../app/pages/operasi_dept_view.php'],
    'operasi/dept_settings' => ['title' => 'Operasi PBT — Tetapan Bahagian', 'file' => __DIR__ . '/../app/pages/operasi_dept_settings.php'],
    'operasi/dept_perolehan' => ['title' => 'Operasi PBT — Perolehan Jabatan', 'file' => __DIR__ . '/../app/pages/operasi_dept_perolehan.php'],
    'operasi/dept_transaksi' => ['title' => 'Operasi PBT — Transaksi Jabatan', 'file' => __DIR__ . '/../app/pages/operasi_dept_transaksi.php'],
    'operasi/dept_laporan' => ['title' => 'Operasi PBT — Laporan Jabatan', 'file' => __DIR__ . '/../app/pages/operasi_dept_laporan.php'],


    // Operasi PBT — Program & Bajet (PERB demo)
    'operasi/programs' => ['title' => 'Operasi PBT — Program & Bajet', 'file' => __DIR__ . '/../app/pages/operasi_programs.php'],
    'operasi/program_view' => ['title' => 'Operasi PBT — Lihat Program', 'file' => __DIR__ . '/../app/pages/operasi_program_view.php'],
    'operasi/program_report' => ['title' => 'Operasi PBT — Laporan Program', 'file' => __DIR__ . '/../app/pages/operasi_program_report.php'],
    'operasi/perb_budget' => ['title' => 'Operasi PBT — Ringkasan Bajet Jabatan', 'file' => __DIR__ . '/../app/pages/operasi_perb_budget.php'],
    'operasi/kebenaran_belanja' => ['title' => 'Operasi PBT — Kebenaran Belanja', 'file' => __DIR__ . '/../app/pages/operasi_kebenaran_belanja.php'],
    'operasi/kebenaran_view' => ['title' => 'Operasi PBT — Kelulusan Kebenaran Belanja', 'file' => __DIR__ . '/../app/pages/operasi_kebenaran_view.php'],

    // Alias routing lama (Sokongan PBT → Operasi PBT)
    'support/lesen' => ['title' => 'Operasi PBT — Lesen & Permit', 'file' => __DIR__ . '/../app/pages/operasi_lesen.php'],
    'support/lesen_view' => ['title' => 'Operasi PBT — Lihat Permohonan Lesen', 'file' => __DIR__ . '/../app/pages/operasi_lesen_view.php'],
    'support/penguatkuasaan' => ['title' => 'Operasi PBT — Penguatkuasaan', 'file' => __DIR__ . '/../app/pages/operasi_enforcement.php'],
    'support/quit_rent' => ['title' => 'Operasi PBT — Quit Rent', 'file' => __DIR__ . '/../app/pages/operasi_quit_rent.php'],
    'support/sewaan_aset' => ['title' => 'Operasi PBT — Sewaan Aset/Premis', 'file' => __DIR__ . '/../app/pages/operasi_asset_rental.php'],
    'support/penyelenggaraan_aset' => ['title' => 'Operasi PBT — Penyelenggaraan Aset', 'file' => __DIR__ . '/../app/pages/operasi_asset_maintenance.php'],
    'support/perintah_pembangunan' => ['title' => 'Operasi PBT — Perintah Pembangunan', 'file' => __DIR__ . '/../app/pages/operasi_development_order.php'],
];

if (!isset($routes[$page])) {
    $_SESSION['last_missing_page'] = $page;
    $page = 'not_found';
}

$title = $routes[$page]['title'];
$file = $routes[$page]['file'];

render_layout($title, $page, function () use ($file, $page) {
    // Let pages know which module is active for audit display.
    if ($page === 'kewangan') $_SESSION['active_module'] = 'Kewangan';
    if (starts_with($page, 'gl/')) $_SESSION['active_module'] = 'Lejar Am';
    if (starts_with($page, 'cash/')) $_SESSION['active_module'] = 'Buku Tunai';
    if (starts_with($page, 'ar/')) $_SESSION['active_module'] = 'Akaun Belum Terima';
    if (starts_with($page, 'ap/')) $_SESSION['active_module'] = 'Akaun Belum Bayar';
    if (starts_with($page, 'bank/')) $_SESSION['active_module'] = 'Rekonsiliasi Bank';
    if (starts_with($page, 'budget/')) $_SESSION['active_module'] = 'Kawalan Bajet';
    if (starts_with($page, 'projects/')) $_SESSION['active_module'] = 'Pengkosan Projek';
    if (starts_with($page, 'procurement')) $_SESSION['active_module'] = 'Perolehan';
    if (starts_with($page, 'assets/')) $_SESSION['active_module'] = 'Pengurusan Aset';
    if (starts_with($page, 'inventory/')) $_SESSION['active_module'] = 'Inventori';
    if (starts_with($page, 'trust/')) $_SESSION['active_module'] = 'Amanah & Deposit';
    if (starts_with($page, 'loan_lease/')) $_SESSION['active_module'] = 'Pinjaman & Pajakan';
    if (starts_with($page, 'payroll/')) $_SESSION['active_module'] = 'Gaji';
    if ($page === 'not_found') $_SESSION['active_module'] = 'Sistem';
    if (starts_with($page, 'report/')) $_SESSION['active_module'] = 'Pelaporan';
    if (starts_with($page, 'admin/hardening') || starts_with($page, 'admin/backup_drp') || starts_with($page, 'admin/pentest') || starts_with($page, 'admin/audit_extract')) {
        $_SESSION['active_module'] = 'Hardening & Audit Readiness';
    } elseif (starts_with($page, 'admin/')) {
        $_SESSION['active_module'] = 'Pentadbiran';
    }
    if (starts_with($page, 'operasi/')) $_SESSION['active_module'] = 'Operasi PBT';

    // Sistem log (server/db) – ringkas
    system_log('Akses halaman', $page);

    require $file;
});
