<?php
/**
 * Helper utilities for the PHP session-based mockup.
 */

declare(strict_types=1);

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function url(string $page, array $params = []): string {
    $params = array_merge(['page' => $page], $params);
    return 'index.php?' . http_build_query($params);
}

function redirect(string $to): void {
    header('Location: ' . $to);
    exit;
}

/**
 * PHP 7.4 compatible starts-with helper.
 */
function starts_with(string $haystack, string $needle): bool {
    return $needle === '' || substr($haystack, 0, strlen($needle)) === $needle;
}

function is_post(): bool {
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function consume_flash(): array {
    $items = $_SESSION['flash'] ?? [];
    $_SESSION['flash'] = [];
    return $items;
}

function now_iso(): string {
    return date('Y-m-d H:i:s');
}

function system_date(): string {
    return (string)($_SESSION['system_date'] ?? date('Y-m-d'));
}

// Alias untuk keserasian kod sedia ada
function system_datetime(): string {
    return now_iso();
}

function current_tenant_id(): string {
    return $_SESSION['current_tenant'] ?? 'mbpj';
}

function &current_tenant(): array {
    $tid = current_tenant_id();
    if (!isset($_SESSION['tenants'][$tid])) {
        $tid = array_key_first($_SESSION['tenants']);
        $_SESSION['current_tenant'] = $tid;
    }
    return $_SESSION['tenants'][$tid];
}

function tenant_label(): string {
    $t = current_tenant();
    return $t['code'] . ' — ' . $t['name'];
}

function module_enabled(string $moduleKey): bool {
    $t = current_tenant();
    $cfg = $t['modules'][$moduleKey] ?? false;

    // Backward compatible: boolean lama
    if (is_bool($cfg)) {
        return $cfg;
    }

    if (is_array($cfg)) {
        $enabled = (bool)($cfg['enabled'] ?? false);
        $kuat = (string)($cfg['kuat_kuasa'] ?? '');
        if ($kuat !== '' && $kuat > system_date()) {
            return false; // belum kuat kuasa
        }
        return $enabled;
    }

    return false;
}

function module_config(string $moduleKey): array {
    $t = current_tenant();
    $cfg = $t['modules'][$moduleKey] ?? false;
    if (is_array($cfg)) {
        return array_merge(['enabled' => false, 'kuat_kuasa' => '2025-01-01', 'versi' => '2025.01'], $cfg);
    }
    // fallback
    return ['enabled' => (bool)$cfg, 'kuat_kuasa' => '2025-01-01', 'versi' => '2025.01'];
}

function ensure_module(string $moduleKey): void {
    if (!module_enabled($moduleKey)) {
        flash('warning', 'Modul ini belum diaktifkan untuk majlis ini.');
        redirect(url('admin/modules'));
    }
}

function ensure_role(array $allowedRoles): void {
    $role = current_user_role();
    if ($role === 'Admin Sistem') {
        return;
    }
    if (!in_array($role, $allowedRoles, true)) {
        flash('danger', 'Anda tiada kebenaran untuk akses fungsi ini.');
        redirect(url('dashboard'));
    }
}
// ---- RBAC ringkas (mockup) ----
// Nota: Untuk demo aliran kerja & kawalan UI. Sistem sebenar perlu polisi lebih terperinci (scope data, delegasi, dsb.)

/**
 * Semak hak akses berdasarkan "capability" ringkas.
 * Capabilities digunakan merentas modul (dokumen workflow) untuk demo:
 * - create  : cipta/draf
 * - review  : semak & hantar untuk kelulusan
 * - approve : lulus
 * - post    : pos
 * - reject  : tolak
 * - audit   : baca log audit
 * - admin   : fungsi pentadbiran
 */
function can_do(string $cap): bool {
    $cap = strtolower(trim($cap));
    $role = current_user_role();

    // Admin Sistem: semua akses
    if ($role === 'Admin Sistem') {
        return true;
    }

    $matrix = [
        'view'   => ['Penyedia', 'Penyemak', 'Pelulus', 'Pegawai Pos', 'Juruaudit'],
        'create' => ['Penyedia'],
        'review' => ['Penyemak'],
        'approve'=> ['Pelulus'],
        // Pos: majlis-wide (asing daripada pelulus)
        'post'   => ['Pegawai Pos'],
        'reject' => ['Penyemak', 'Pelulus'],
        'audit'  => ['Juruaudit'],
        'admin'  => [], // hanya Admin Sistem (handled above)
    ];

    $allowed = $matrix[$cap] ?? [];
    return in_array($role, $allowed, true);
}

function ensure_can(string $cap): void {
    if (!can_do($cap)) {
        flash('danger', 'Anda tiada kebenaran untuk tindakan ini.');
        redirect(url($_GET['page'] ?? 'dashboard'));
    }
}


function audit_log(string $event, string $object = ''): void {
    $t =& current_tenant();
    $t['audit'][] = [
        'masa' => now_iso(),
        'pengguna' => current_user_name() . ' (' . current_user_role() . ')',
        'modul' => $_SESSION['active_module'] ?? '-',
        'peristiwa' => $event,
        'objek' => $object,
        'keputusan' => 'OK',
    ];
}

function system_log(string $event, string $object = ''): void {
    if (!isset($_SESSION['system_logs']) || !is_array($_SESSION['system_logs'])) {
        $_SESSION['system_logs'] = [];
    }
    $_SESSION['system_logs'][] = [
        'masa' => now_iso(),
        'majlis' => current_tenant_id(),
        'pengguna' => current_user_name() . ' (' . current_user_role() . ')',
        'peristiwa' => $event,
        'objek' => $object,
        'ip' => (string)($_SERVER['REMOTE_ADDR'] ?? '-'),
    ];
}

function auto_logoff_check(): void {
    $sec = $_SESSION['security'] ?? ['idle_timeout_min' => 20];
    $timeoutMin = (int)($sec['idle_timeout_min'] ?? 20);
    if ($timeoutMin <= 0) {
        $_SESSION['last_activity'] = time();
        return;
    }

    $now = time();
    $last = (int)($_SESSION['last_activity'] ?? $now);
    $idle = $now - $last;
    $_SESSION['last_activity'] = $now;

    if ($idle > ($timeoutMin * 60)) {
        // Simpan sebab dalam temp variable sebelum destroy
        $msg = 'Sesi tamat (auto logoff) kerana tidak aktif melebihi ' . $timeoutMin . ' minit.';
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['flash'][] = ['type' => 'warning', 'message' => $msg];
        redirect(url('dashboard'));
    }
}

function money(float $amount): string {
    return 'RM ' . number_format($amount, 2);
}

function csrf_token(): string {
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function require_csrf(): void {
    // Hanya POST yang mengubah session/state perlu semakan CSRF.
    if (!is_post()) {
        return;
    }

    $sessionToken = (string)($_SESSION['csrf'] ?? '');
    $token = (string)($_POST['csrf'] ?? '');
    if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        flash('danger', 'Permintaan tidak sah (CSRF).');
        redirect(url($_GET['page'] ?? 'login'));
    }
}

// ---- Demo user/profile helpers ----

function current_user(): array {
    return $_SESSION['user'] ?? ['id' => 'demo', 'nama' => 'Demo', 'peranan' => 'Penyedia', 'emel' => 'demo@demo.gov.my'];
}

function current_user_name(): string {
    return (string)(current_user()['nama'] ?? 'Demo');
}

function current_user_role(): string {
    return (string)(current_user()['peranan'] ?? 'Penyedia');
}

function current_user_dept(): string {
    return (string)(current_user()['dept'] ?? '');
}

/**
 * Peranan "majlis-wide" (boleh akses semua jabatan) –
 * selari dengan keperluan: Pelulus & Pos adalah peringkat majlis.
 */
function is_council_wide_role(?string $role = null): bool {
    $r = $role ?? current_user_role();
    return in_array($r, ['Pelulus', 'Pegawai Pos', 'Juruaudit', 'Admin Sistem'], true);
}

/**
 * Peranan terhad jabatan (Penyedia/Penyemak) – tindakan hanya dalam jabatan sendiri.
 */
function is_dept_scoped_role(?string $role = null): bool {
    $r = $role ?? current_user_role();
    return in_array($r, ['Penyedia', 'Penyemak'], true);
}

function user_can_access_dept(string $deptCode): bool {
    $deptCode = strtoupper(trim($deptCode));
    if ($deptCode === '') return false;
    if (is_council_wide_role()) return true;
    // Untuk role dept-scoped, akses adalah pada tahap "jabatan" (kumpulan) –
    // contohnya Bahagian Kebersihan & Bahagian Kesihatan Awam adalah dalam jabatan PERB.
    return in_array($deptCode, operasi_accessible_dept_codes(), true);
}

function current_profile_key(): string {
    return (string)($_SESSION['current_profile'] ?? 'penyedia');
}

// ---- Dimensi helpers ----

function dimensi_list(string $key): array {
    return $_SESSION['dimensi'][$key] ?? [];
}

function dimensi_label(string $key, string $kod): string {
    foreach (dimensi_list($key) as $row) {
        if (($row['kod'] ?? '') === $kod) {
            return $kod . ' — ' . ($row['nama'] ?? '');
        }
    }
    return $kod;
}

// ---- SAGA COA helpers (mock) ----

/**
 * Parse kod COA format: 1 huruf + 5 digit (contoh: A11000)
 * Segment: Jenis Akaun (1) + Kelas (1) + Sub Kelas (1) + Siri (3)
 */
function saga_parse_kod(string $kod): array {
    $kod = strtoupper(trim($kod));
    $m = [];

    if (preg_match('/^([A-Z])([0-9])([0-9])([0-9]{3})$/', $kod, $m)) {
        return [
            'jenis_kod' => $m[1],
            'kelas' => $m[2],
            'sub_kelas' => $m[3],
            'siri' => $m[4],
        ];
    }

    if (preg_match('/^([A-Z])([0-9]{5})$/', $kod, $m)) {
        $digits = $m[2];
        return [
            'jenis_kod' => $m[1],
            'kelas' => $digits[0],
            'sub_kelas' => $digits[1],
            'siri' => substr($digits, 2, 3),
        ];
    }

    // Fallback
    return [
        'jenis_kod' => $kod !== '' ? $kod[0] : '-',
        'kelas' => '0',
        'sub_kelas' => '0',
        'siri' => '000',
    ];
}

function saga_build_kod(string $jenisKod, string $kelas, string $subKelas, string $siri): string {
    $jenisKod = strtoupper(substr(trim($jenisKod), 0, 1));
    $kelas = preg_replace('/\D/', '', $kelas);
    $subKelas = preg_replace('/\D/', '', $subKelas);
    $siri = preg_replace('/\D/', '', $siri);

    if ($kelas === '') $kelas = '0';
    if ($subKelas === '') $subKelas = '0';
    $siri = str_pad(substr($siri, 0, 3), 3, '0', STR_PAD_LEFT);

    return $jenisKod . $kelas . $subKelas . $siri;
}

function saga_jenis_label(string $jenisKod): string {
    $map = [
        'A' => 'Aset',
        'L' => 'Liabiliti',
        'E' => 'Ekuiti',
        'H' => 'Hasil',
        'B' => 'Belanja',
    ];
    $jenisKod = strtoupper($jenisKod);
    return $map[$jenisKod] ?? $jenisKod;
}

function saga_jenis_kod_from_jenis(string $jenis): string {
    $jenis = strtolower(trim($jenis));
    $map = [
        'aset' => 'A',
        'liabiliti' => 'L',
        'ekuiti' => 'E',
        'hasil' => 'H',
        'belanja' => 'B',
    ];
    return $map[$jenis] ?? 'A';
}

/**
 * Jana ID berlari (running number) berasaskan prefix.
 *
 * Serasi dengan panggilan lama:
 *   next_running_id('PR-2026-', $rows, 4)
 * di mana argumen ke-3 dimaksudkan sebagai $pad.
 */
function next_running_id(string $prefix, array $rows, $field = 'id', int $pad = 4): string {
    // Backward compatibility: jika $field diberi sebagai int, anggap itu ialah $pad.
    if (is_int($field)) {
        $pad = $field;
        $field = 'id';
    }
    if (!is_string($field) || $field === '') {
        $field = 'id';
    }
    $max = 0;
    foreach ($rows as $r) {
        $id = (string)($r[$field] ?? '');
        if (str_starts_with($id, $prefix)) {
            // Cari nombor terakhir selepas prefix
            $tail = substr($id, strlen($prefix));
            $tail = preg_replace('/[^0-9]/', '', (string)$tail);
            if ($tail !== '') {
                $n = (int)$tail;
                if ($n > $max) $max = $n;
            }
        }
    }
    $next = $max + 1;
    return $prefix . str_pad((string)$next, $pad, '0', STR_PAD_LEFT);
}

// ---- Workflow (mock) ----

function workflow_label(string $status): string {
    $map = [
        'Draf' => 'Draf',
        'Untuk Semakan' => 'Untuk Semakan',
        'Untuk Kelulusan' => 'Untuk Kelulusan',
        'Diluluskan' => 'Diluluskan',
        'Dipost' => 'Dipost',
        'Ditolak' => 'Ditolak',
    ];
    return $map[$status] ?? $status;
}

function workflow_badge(string $status): string {
    $cls = workflow_badge_class($status);
    $lbl = workflow_label($status);
    return '<span class="badge ' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') . '</span>';
}

// ---------------------------------------------------------
// Compatibility helpers
// Beberapa page lama guna badge() + status_class().
// Untuk elak fatal error, kita sediakan wrapper ringkas.
// ---------------------------------------------------------

function status_class(string $status): string {
    return workflow_badge_class($status);
}

function badge(string $text, string $cls = 'info'): string {
    $cls = trim($cls) !== '' ? trim($cls) : 'info';
    return '<span class="badge ' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</span>';
}

function workflow_badge_class(string $status): string {
    if ($status === 'Dipost') return 'ok';
    if ($status === 'Diluluskan') return 'ok';
    if ($status === 'Ditolak') return 'danger';
    if ($status === 'Untuk Semakan' || $status === 'Untuk Kelulusan') return 'warn';
    return 'info';
}

function journal_add_trail(array &$journal, string $event, string $note = ''): void {
    if (!isset($journal['trail']) || !is_array($journal['trail'])) {
        $journal['trail'] = [];
    }
    $journal['trail'][] = [
        'masa' => now_iso(),
        'pengguna' => current_user_name() . ' (' . current_user_role() . ')',
        'peristiwa' => $event,
        'catatan' => $note,
    ];
}

function doc_add_trail(array &$doc, string $event, string $note = ''): void {
    if (!isset($doc['trail']) || !is_array($doc['trail'])) {
        $doc['trail'] = [];
    }
    $doc['trail'][] = [
        'masa' => now_iso(),
        'pengguna' => current_user_name() . ' (' . current_user_role() . ')',
        'peristiwa' => $event,
        'catatan' => $note,
    ];
}




// ---- Master Data (tenant-based) ----

function master_catalog(): array {
    return [
        'pembekal' => ['key' => 'suppliers', 'title' => 'Pembekal', 'id_prefix' => 'SUP-'],
        'pelanggan' => ['key' => 'customers', 'title' => 'Pelanggan/Pembayar', 'id_prefix' => 'CUST-'],
        'item' => ['key' => 'items', 'title' => 'Item/Servis', 'id_prefix' => 'ITEM-'],
        'bank' => ['key' => 'banks', 'title' => 'Bank', 'id_prefix' => 'BANK-'],
        'kaedah_bayaran' => ['key' => 'payment_methods', 'title' => 'Kaedah Bayaran', 'id_prefix' => 'PAYM-'],
        'kod_hasil' => ['key' => 'rev_codes', 'title' => 'Kod Hasil', 'id_prefix' => 'REV-'],
        'kod_belanja' => ['key' => 'exp_codes', 'title' => 'Kod Belanja', 'id_prefix' => 'EXP-'],
        'zon_cukai' => ['key' => 'tax_zones', 'title' => 'Zon/Kadar Cukai', 'id_prefix' => 'ZONE-'],
        'jenis_perolehan' => ['key' => 'proc_types', 'title' => 'Jenis Perolehan', 'id_prefix' => 'PROC-'],
        'jenis_resit' => ['key' => 'receipt_types', 'title' => 'Jenis Resit', 'id_prefix' => 'RCT-'],
        'jenis_bayaran' => ['key' => 'payment_types', 'title' => 'Jenis Bayaran (PV)', 'id_prefix' => 'PVT-'],
        'jenis_lesen' => ['key' => 'license_types', 'title' => 'Jenis Lesen/Permit', 'id_prefix' => 'LIC-'],
    ];
}

// ---- Operasi PBT (Plugin Jabatan) ----

/**
 * Katalog organisasi Operasi PBT.
 * Struktur:
 * [
 *   ['group' => 'Jabatan X', 'code' => 'JX', 'depts' => [
 *      ['code'=>'ABC', 'name'=>'Bahagian ...', 'short'=>'...', 'functions'=>['...', ...]],
 *   ]],
 * ]
 */
function operasi_catalog(): array {
    return $_SESSION['operasi_catalog'] ?? [];
}

function operasi_dept_map(): array {
    static $cache = null;
    if ($cache !== null) return $cache;

    $m = [];
    foreach (operasi_catalog() as $grp) {
        $gName = (string)($grp['group'] ?? '');
        $gCode = strtoupper((string)($grp['code'] ?? ''));
        foreach (($grp['depts'] ?? []) as $d) {
            $code = strtoupper((string)($d['code'] ?? ''));
            if ($code === '') continue;
            // Tambah metadata kumpulan untuk kegunaan akses (dept-scoped) & UI.
            $d['group'] = $gName;
            $d['group_code'] = $gCode;
            $m[$code] = $d;
        }
    }
    $cache = $m;
    return $cache;
}

function operasi_dept(string $deptCode): ?array {
    $deptCode = strtoupper(trim($deptCode));
    $m = operasi_dept_map();
    return $m[$deptCode] ?? null;
}

function operasi_dept_label(string $deptCode): string {
    $d = operasi_dept($deptCode);
    if ($d) return (string)($d['name'] ?? $deptCode);
    return $deptCode;
}

function operasi_group_code_for_dept(string $deptCode): string {
    $d = operasi_dept($deptCode);
    return strtoupper((string)($d['group_code'] ?? ''));
}

function operasi_group_name_for_dept(string $deptCode): string {
    $d = operasi_dept($deptCode);
    return (string)($d['group'] ?? '');
}

function operasi_dept_codes_in_group(string $groupCode): array {
    $groupCode = strtoupper(trim($groupCode));
    if ($groupCode === '') return [];
    $out = [];
    foreach (operasi_dept_map() as $code => $d) {
        if (strtoupper((string)($d['group_code'] ?? '')) === $groupCode) {
            $out[] = strtoupper((string)$code);
        }
    }
    sort($out);
    return $out;
}

function operasi_accessible_dept_codes(): array {
    $all = array_keys(operasi_dept_map());
    if (is_council_wide_role()) return $all;
    $d = strtoupper(current_user_dept());
    if ($d === '') return [];

    // Keperluan terkini: Penyedia & Penyemak adalah dalam jabatan/bahagian yang sama.
    // Jadi role dept-scoped hanya nampak & akses jabatan mereka sendiri (lebih clean).
    return in_array($d, $all, true) ? [$d] : [];
}

function operasi_accessible_groups(): array {
    $allowed = array_flip(operasi_accessible_dept_codes());
    $out = [];
    foreach (operasi_catalog() as $grp) {
        $depts = [];
        foreach (($grp['depts'] ?? []) as $d) {
            $code = strtoupper((string)($d['code'] ?? ''));
            if ($code !== '' && isset($allowed[$code])) {
                $depts[] = $d;
            }
        }
        if (!empty($depts)) {
            $grp2 = $grp;
            $grp2['depts'] = $depts;
            $out[] = $grp2;
        }
    }
    return $out;
}

/**
 * Infer impak kewangan berdasarkan kata kunci ringkas.
 * (Mock sahaja – dalam sistem sebenar, ini patut datang dari konfigurasi jabatan/fungsi.)
 */
function operasi_infer_impact(string $fungsi): string {
    $t = strtolower($fungsi);

    // Hasil / AR
    $hasilKeys = ['bil', 'cukai', 'tiket', 'pas bulanan', 'sewaan', 'pajakan', 'lesen', 'permit', 'notis saman', 'notis kompaun', 'kompaun', 'fi', 'kutipan', 'bayaran'];
    foreach ($hasilKeys as $k) {
        if (str_contains($t, $k)) return 'Hasil';
    }

    // Belanja / AP
    $belanjaKeys = ['pembelian', 'bekalan', 'perkhidmatan', 'pembaikan', 'penyelenggaraan', 'sewaan bas', 'alat ganti', 'projek'];
    foreach ($belanjaKeys as $k) {
        if (str_contains($t, $k)) return 'Belanja';
    }

    return 'Tiada';
}

/**
 * Legacy modules (sementara)
 * Keperluan: modul legacy masih boleh dicapai, tetapi lebih "clean" —
 * diletakkan sebagai satu Fungsi di bawah jabatan/bahagian yang relevan.
 */
function operasi_legacy_functions_for_dept(string $deptCode): array {
    $deptCode = strtoupper(trim($deptCode));
    $map = [
        // Pelesenan
        'LIS' => [
            ['label' => 'Lesen & Permit (Legacy)', 'page' => 'operasi/lesen', 'module' => 'licensing'],
        ],
        'PAS' => [
            ['label' => 'Lesen & Permit (Legacy)', 'page' => 'operasi/lesen', 'module' => 'licensing'],
        ],

        // Penguatkuasaan
        'PKS' => [
            ['label' => 'Penguatkuasaan (Legacy)', 'page' => 'operasi/penguatkuasaan', 'module' => 'enforcement'],
        ],

        // Penilaian / Harta
        'PEN' => [
            ['label' => 'Cukai Pintu/Bandar (Legacy)', 'page' => 'operasi/cukai', 'module' => 'quit_rent'],
        ],
        'HRT' => [
            ['label' => 'Sewaan Aset/Premis (Legacy)', 'page' => 'operasi/sewaan_aset', 'module' => 'asset_rental'],
        ],

        // Kejuruteraan (contoh)
        'BGE' => [
            ['label' => 'Penyelenggaraan Aset (Legacy)', 'page' => 'operasi/penyelenggaraan_aset', 'module' => 'asset_maintenance'],
        ],
        'MEK' => [
            ['label' => 'Penyelenggaraan Aset (Legacy)', 'page' => 'operasi/penyelenggaraan_aset', 'module' => 'asset_maintenance'],
        ],

        // Perancang Bandar
        'PRB' => [
            ['label' => 'Perintah Pembangunan (Legacy)', 'page' => 'operasi/perintah_pembangunan', 'module' => 'development_order'],
        ],
    ];
    return $map[$deptCode] ?? [];
}

// =========================================================
// Operasi PBT — Ketetapan Fungsi Bahagian (boleh ubah per PBT)
// Struktur per-tenant:
//   $t['operasi_dept_functions'][DEPT] = [
//      ['id'=>'FX-KEB-001','kategori'=>'...','seksyen'=>'...','fungsi'=>'...','aktif'=>true],
//   ]
// =========================================================

function &operasi_dept_functions_ref(string $deptCode): array {
    $deptCode = strtoupper(trim($deptCode));
    $t =& current_tenant();
    if (!isset($t['operasi_dept_functions']) || !is_array($t['operasi_dept_functions'])) {
        $t['operasi_dept_functions'] = [];
    }
    if (!isset($t['operasi_dept_functions'][$deptCode]) || !is_array($t['operasi_dept_functions'][$deptCode])) {
        // Lazy init: ambil dari katalog asal (seed) sebagai default.
        $dept = operasi_dept($deptCode);
        $rows = [];
        $i = 1;
        foreach (($dept['functions'] ?? []) as $fx) {
            $fx = trim((string)$fx);
            if ($fx === '') continue;
            $rows[] = [
                'id' => 'FX-' . $deptCode . '-' . str_pad((string)$i, 3, '0', STR_PAD_LEFT),
                'kategori' => 'Umum',
                'seksyen' => '',
                'fungsi' => $fx,
                'aktif' => true,
            ];
            $i++;
        }

        $t['operasi_dept_functions'][$deptCode] = $rows;

        // Attach fungsi_id untuk seed data lama (program/dokumen) supaya demo nampak kemas.
        $map = [];
        foreach ($rows as $r) {
            $map[operasi_dept_function_label($r)] = (string)($r['id'] ?? '');
        }
        if (isset($t['operasi_programs']) && is_array($t['operasi_programs'])) {
            foreach ($t['operasi_programs'] as &$p) {
                if (strtoupper((string)($p['dept'] ?? '')) !== $deptCode) continue;
                if (!empty($p['fungsi_id'])) continue;
                $fx = trim((string)($p['fungsi'] ?? ''));
                if ($fx !== '' && isset($map[$fx])) {
                    $p['fungsi_id'] = $map[$fx];
                }
            }
        }
        if (isset($t['operasi_docs']) && is_array($t['operasi_docs'])) {
            foreach ($t['operasi_docs'] as &$d) {
                if (strtoupper((string)($d['dept'] ?? '')) !== $deptCode) continue;
                if (!empty($d['fungsi_id'])) continue;
                $fx = trim((string)($d['fungsi'] ?? ''));
                if ($fx !== '' && isset($map[$fx])) {
                    $d['fungsi_id'] = $map[$fx];
                }
            }
        }
    }

    // Inject legacy modules (sementara) sebagai "Fungsi" jabatan berkaitan.
    // Supaya legacy masih accessible tetapi sidebar kekal clean.
    $rows =& $t['operasi_dept_functions'][$deptCode];
    $hasLegacy = false;
    foreach ($rows as $rr) {
        if (!empty($rr['legacy_page'])) { $hasLegacy = true; break; }
    }
    if (!$hasLegacy) {
        $tpl = operasi_legacy_functions_for_dept($deptCode);
        if (!empty($tpl)) {
            $n = 1;
            foreach ($tpl as $it) {
                $modKey = (string)($it['module'] ?? '');
                if ($modKey !== '' && !module_enabled($modKey)) continue;
                $rows[] = [
                    'id' => 'LEG-' . $deptCode . '-' . str_pad((string)$n, 3, '0', STR_PAD_LEFT),
                    'kategori' => 'Legacy Modules',
                    'seksyen' => 'Sementara',
                    'fungsi' => (string)($it['label'] ?? 'Modul Legacy'),
                    'aktif' => true,
                    'legacy_page' => (string)($it['page'] ?? ''),
                ];
                $n++;
            }
        }
    }
    return $t['operasi_dept_functions'][$deptCode];
}

function operasi_dept_functions(string $deptCode): array {
    $ref =& operasi_dept_functions_ref($deptCode);
    return $ref;
}

function operasi_dept_functions_active(string $deptCode): array {
    $rows = operasi_dept_functions($deptCode);
    $out = [];
    foreach ($rows as $r) {
        $aktif = $r['aktif'] ?? true;
        if ($aktif === false || $aktif === 0 || $aktif === '0') continue;
        $out[] = $r;
    }
    return $out;
}

function operasi_dept_function_find(string $deptCode, string $id): ?array {
    $id = trim($id);
    if ($id === '') return null;
    foreach (operasi_dept_functions($deptCode) as $r) {
        if ((string)($r['id'] ?? '') === $id) return $r;
    }
    return null;
}

function operasi_dept_function_label(array $row): string {
    // Label utama (untuk dropdown/menu). Kategori/Seksyen digunakan untuk grouping.
    $fx = trim((string)($row['fungsi'] ?? ''));
    if ($fx === '') $fx = '(Tanpa nama)';
    return $fx;
}

function operasi_dept_functions_grouped(string $deptCode, bool $onlyActive = true): array {
    $rows = $onlyActive ? operasi_dept_functions_active($deptCode) : operasi_dept_functions($deptCode);
    $grp = [];
    foreach ($rows as $r) {
        $kat = trim((string)($r['kategori'] ?? ''));
        $sek = trim((string)($r['seksyen'] ?? ''));
        if ($kat === '') $kat = 'Umum';
        if (!isset($grp[$kat])) $grp[$kat] = [];
        $key = $sek;
        if (!isset($grp[$kat][$key])) $grp[$kat][$key] = [];
        $grp[$kat][$key][] = $r;
    }
    // sort kategori & seksyen
    ksort($grp);
    foreach ($grp as $kat => $bySek) {
        ksort($bySek);
        $grp[$kat] = $bySek;
    }
    return $grp;
}


// =========================================================
// Operasi PBT — Program & Bajet (khusus PERB dahulu)
// Nota: Masih session-based (mock). Struktur ini boleh dijadikan plugin per jabatan.
// =========================================================

function &operasi_programs_ref(): array {
    $t =& current_tenant();
    if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) {
        $t['operasi_programs'] = [];
    }
    return $t['operasi_programs'];
}

function operasi_program_index(string $id): ?int {
    $id = trim($id);
    $t = current_tenant();
    $list = $t['operasi_programs'] ?? [];
    foreach ($list as $i => $p) {
        if ((string)($p['id'] ?? '') === $id) return (int)$i;
    }
    return null;
}

function operasi_program_get(string $id): ?array {
    $t = current_tenant();
    foreach (($t['operasi_programs'] ?? []) as $p) {
        if ((string)($p['id'] ?? '') === $id) return $p;
    }
    return null;
}

function operasi_program_budget_total(array $program): float {
    $sum = 0.0;
    foreach (($program['bajet_lines'] ?? []) as $ln) {
        $sum += (float)($ln['jumlah'] ?? 0);
    }
    return $sum;
}

// Jumlah item hasil (jika ada) untuk program.
function operasi_program_hasil_total(array $program): float {
    $sum = 0.0;
    foreach (($program['hasil_lines'] ?? []) as $ln) {
        $sum += (float)($ln['jumlah'] ?? 0);
    }
    return $sum;
}

function operasi_program_commitment(string $programId): float {
    $t = current_tenant();
    $sum = 0.0;
    foreach (($t['procurement_pr'] ?? []) as $pr) {
        if ((string)($pr['program_id'] ?? '') !== $programId) continue;
        $st = (string)($pr['status'] ?? '');
        if ($st === 'Ditolak') continue;
        $sum += (float)($pr['jumlah'] ?? 0);
    }
    return $sum;
}

function operasi_program_spent(string $programId): float {
    $t = current_tenant();
    $sum = 0.0;
    foreach (($t['cashbook']['transactions'] ?? []) as $tx) {
        if ((string)($tx['program_id'] ?? '') !== $programId) continue;
        if ((string)($tx['status'] ?? '') !== 'Dipost') continue;
        if ((string)($tx['jenis'] ?? '') !== 'Pembayaran') continue;
        $sum += (float)($tx['jumlah'] ?? 0);
    }
    return $sum;
}

function operasi_program_received(string $programId): float {
    $t = current_tenant();
    $sum = 0.0;
    foreach (($t['cashbook']['transactions'] ?? []) as $tx) {
        if ((string)($tx['program_id'] ?? '') !== $programId) continue;
        if ((string)($tx['status'] ?? '') !== 'Dipost') continue;
        if ((string)($tx['jenis'] ?? '') !== 'Resit') continue;
        $sum += (float)($tx['jumlah'] ?? 0);
    }
    return $sum;
}

function operasi_program_totals(array $program): array {
    $budget = operasi_program_budget_total($program);
    // Bajet "available" hanya selepas dipos (mock kawalan bajet).
    $st = (string)($program['status'] ?? '');
    $available = ($st === 'Dipost') ? $budget : 0.0;
    $commit = operasi_program_commitment((string)($program['id'] ?? ''));
    $spent = operasi_program_spent((string)($program['id'] ?? ''));
    $recv = operasi_program_received((string)($program['id'] ?? ''));
    $remaining = $available - $commit - $spent;
    return [
        'bajet' => $budget,
        'available' => $available,
        'komitmen' => $commit,
        'belanja' => $spent,
        'terima' => $recv,
        'baki' => $remaining,
    ];
}

function operasi_program_remaining(string $programId): float {
    $p = operasi_program_get($programId);
    if (!$p) return 0.0;
    $tot = operasi_program_totals($p);
    return (float)($tot['baki'] ?? 0.0);
}

// =========================================================
// Program & Bajet — Kebenaran Belanja (pra-Perolehan)
// =========================================================

/**
 * Semak sama ada semua item bajet (belanja) & item hasil telah disahkan (per line).
 * Untuk program implikasi "Tiada", ia dianggap lulus.
 */
function operasi_program_all_lines_approved(array $program): bool {
    $impl = (string)($program['implikasi_kewangan'] ?? 'Ada');
    if ($impl === 'Tiada') return true;

    foreach (($program['bajet_lines'] ?? []) as $ln) {
        if (empty($ln['approved'])) return false;
    }
    foreach (($program['hasil_lines'] ?? []) as $ln) {
        if (empty($ln['approved'])) return false;
    }
    return true;
}

/**
 * Program layak untuk mohon kebenaran belanja apabila:
 * - Implikasi: Ada
 * - Status program: Dipost (bajet sudah diaktifkan)
 * - Ada sekurang-kurangnya 1 item bajet belanja
 * - Semua item bajet/hasil telah disahkan (per line)
 */
function operasi_program_budget_ready(array $program): bool {
    $impl = (string)($program['implikasi_kewangan'] ?? 'Ada');
    if ($impl !== 'Ada') return false;
    if ((string)($program['status'] ?? '') !== 'Dipost') return false;

    $budgetTotal = operasi_program_budget_total($program);
    if ($budgetTotal <= 0) return false;

    return operasi_program_all_lines_approved($program);
}

function operasi_program_kebenaran_status(array $program): string {
    $st = trim((string)($program['kb_status'] ?? ''));
    if ($st === '') $st = 'Belum Dimohon';
    return $st;
}

function operasi_program_kebenaran_ready(array $program): bool {
    return operasi_program_kebenaran_status($program) === 'Diluluskan';
}

function operasi_program_perolehan_ready(array $program): bool {
    return operasi_program_budget_ready($program) && operasi_program_kebenaran_ready($program);
}

/**
 * Guard (redirect) untuk semua halaman Perolehan yang dipautkan ke Program Operasi.
 * Jika program belum "perolehan-ready", pengguna akan dibawa ke halaman Kebenaran Belanja.
 */
function guard_program_perolehan(string $programId): void {
    $programId = trim($programId);
    if ($programId === '') return;
    $p = operasi_program_get($programId);
    if (!$p) return;

    // Akses: dept-scoped hanya bahagian sendiri; majlis-wide boleh akses semua.
    $dept = strtoupper((string)($p['dept'] ?? ''));
    if (!user_can_access_dept($dept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
        flash('danger', 'Akses ditolak.');
        redirect(url('operasi/utama'));
    }

    if (!operasi_program_perolehan_ready($p)) {
        flash('warning', 'Perolehan di bawah Program terkunci. Sila pastikan Kebenaran Belanja telah diluluskan.');
        redirect(url('operasi/kebenaran_belanja', ['dept' => $dept]));
    }
}


/**
 * True jika sekurang-kurangnya satu Anugerah (AWD) di bawah Program telah DIPOST.
 * Digunakan sebagai gating sebelum transaksi (Buku Tunai) dibenarkan.
 */
function operasi_program_has_posted_award(string $programId): bool {
    $programId = trim($programId);
    if ($programId === '') return false;
    $t = current_tenant();
    foreach (($t['procurement_awards'] ?? []) as $aw) {
        if ((string)($aw['program_id'] ?? '') !== $programId) continue;
        if ((string)($aw['status'] ?? '') === 'Dipost') return true;
    }
    return false;
}

function operasi_program_transaksi_ready(array $program): bool {
    $id = (string)($program['id'] ?? '');
    if ($id === '') return false;
    // Minimum: sudah perolehan-ready + sekurang-kurangnya 1 anugerah dipost
    if (!operasi_program_perolehan_ready($program)) return false;
    return operasi_program_has_posted_award($id);
}

/**
 * Guard (redirect) untuk transaksi program (Buku Tunai) – elak bypass.
 * Transaksi hanya dibuka selepas:
 * - Program perolehan-ready (bajet disahkan + KB diluluskan)
 * - Sekurang-kurangnya satu Anugerah telah DIPOST
 */
function guard_program_transaksi(string $programId): void {
    $programId = trim($programId);
    if ($programId === '') return;
    $p = operasi_program_get($programId);
    if (!$p) return;

    $dept = strtoupper((string)($p['dept'] ?? ''));
    if (!user_can_access_dept($dept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
        flash('danger', 'Akses ditolak.');
        redirect(url('operasi/utama'));
    }

    if (!operasi_program_transaksi_ready($p)) {
        flash('warning', 'Transaksi program terkunci. Sila pastikan Kebenaran Belanja telah diluluskan dan sekurang-kurangnya satu Anugerah telah dipost.');
        redirect(url('operasi/program_view', ['id' => $programId, 'tab' => 'perolehan']));
    }
}


function operasi_kebenaran_label(string $status): string {
    $status = trim($status);
    if ($status === '') $status = 'Belum Dimohon';
    $map = [
        'Belum Dimohon' => 'Belum dimohon',
        'Untuk Kelulusan' => 'Menunggu kelulusan',
        'Diluluskan' => 'Diluluskan',
        'Ditolak' => 'Ditolak',
        'Belum Layak' => 'Belum layak',
    ];
    return $map[$status] ?? $status;
}

function operasi_kebenaran_badge_class(string $status): string {
    $status = trim($status);
    if ($status === '') $status = 'Belum Dimohon';
    if ($status === 'Diluluskan') return 'ok';
    if ($status === 'Ditolak') return 'danger';
    if ($status === 'Untuk Kelulusan') return 'warn';
    if ($status === 'Belum Layak') return 'info';
    return 'info';
}

function operasi_programs_for_group(string $groupCode): array {
    $groupCode = strtoupper(trim($groupCode));
    $t = current_tenant();
    $out = [];
    foreach (($t['operasi_programs'] ?? []) as $p) {
        $g = strtoupper((string)($p['group_code'] ?? ''));
        if ($g !== '' && $g === $groupCode) $out[] = $p;
    }
    return $out;
}

/**
 * Semak sama ada kumpulan jabatan ini menyokong modul Program & Bajet (plugin).
 * (Mock: PERB + KEJ dahulu)
 */
function operasi_supports_program_budget(string $groupCode): bool {
    // Kini: semua jabatan/bahagian menggunakan aliran Program & Bajet sebagai plugin utama.
    // Dokumen operasi kekal sebagai legacy (sementara) jika perlu.
    return true;
}

/**
 * Cadangan automatik Jenis Perolehan berdasarkan ambang (RM) dalam master "Jenis Perolehan".
 *
 * Logik (ringkas): susun mengikut ambang menaik, pilih ambang pertama yang >= amaun.
 * Jika amaun lebih besar dari semua ambang, pilih ambang terbesar.
 */
function suggest_jenis_perolehan(float $amaun, ?array $procTypes = null): string {
    if ($amaun <= 0) return '';
    $t = current_tenant();
    if ($procTypes === null) {
        $procTypes = $t['masters']['proc_types'] ?? [];
    }
    if (!is_array($procTypes) || empty($procTypes)) return '';

    $rows = [];
    foreach ($procTypes as $r) {
        if (!is_array($r)) continue;
        $kod = (string)($r['kod'] ?? '');
        $ambang = (float)($r['ambang'] ?? 0);
        if ($kod === '' || $ambang <= 0) continue;
        // Hanya yang Dipost dianggap aktif
        if (isset($r['status']) && (string)$r['status'] !== 'Dipost') continue;
        $rows[] = ['kod' => $kod, 'ambang' => $ambang, 'nama' => (string)($r['nama'] ?? '')];
    }
    if (empty($rows)) return '';

    usort($rows, fn($a, $b) => ($a['ambang'] <=> $b['ambang']));
    foreach ($rows as $r) {
        if ($amaun <= (float)$r['ambang']) return (string)$r['kod'];
    }
    return (string)($rows[count($rows) - 1]['kod'] ?? '');
}


function master_def(string $type): ?array {
    $cat = master_catalog();
    return $cat[$type] ?? null;
}

function &master_list_ref(string $type): array {
    $t =& current_tenant();
    if (!isset($t['masters']) || !is_array($t['masters'])) {
        $t['masters'] = [];
    }
    $def = master_def($type);
    if (!$def) {
        if (!isset($_SESSION['__master_empty']) || !is_array($_SESSION['__master_empty'])) {
            $_SESSION['__master_empty'] = [];
        }
        return $_SESSION['__master_empty']; // fallback
    }
    $key = (string)$def['key'];
    if (!isset($t['masters'][$key]) || !is_array($t['masters'][$key])) {
        $t['masters'][$key] = [];
    }
    return $t['masters'][$key];
}

function master_find(string $type, string $id): ?array {
    $list = master_list_ref($type);
    foreach ($list as $row) {
        if ((string)($row['id'] ?? '') === $id) return $row;
    }
    return null;
}

function master_update(string $type, string $id, callable $mutate): bool {
    $list =& master_list_ref($type);
    foreach ($list as $i => $row) {
        if ((string)($row['id'] ?? '') === $id) {
            $mutate($row);
            $list[$i] = $row;
            return true;
        }
    }
    return false;
}


/**
 * table_toolbar(): config helper untuk DataTables toolbar (filters + quick actions).
 * Ia akan meletakkan konfigurasi sebagai <script type="application/json"> sebelum jadual,
 * kemudian JS akan attach config ke jadual yang berikutnya.
 *
 * Contoh:
 *   table_toolbar([
 *     'filters' => [
 *       ['label'=>'Status','name'=>'status','type'=>'select','options'=>['','Draf','Dipost']],
 *     ],
 *     'quick' => [
 *       ['text'=>'Tambah','href'=>url('...'),'class'=>'primary'],
 *     ],
 *   ]);
 */
function table_toolbar(array $cfg = []): void {
    $payload = [
        'filters' => $cfg['filters'] ?? [],
        'quick'   => $cfg['quick'] ?? ($cfg['quick_actions'] ?? []),
    ];

    // Legacy key support
    if (empty($payload['quick']) && !empty($cfg['actions']) && is_array($cfg['actions'])) {
        // Map legacy actions => quick actions (best effort)
        $mapped = [];
        foreach ($cfg['actions'] as $a) {
            if (!is_array($a)) continue;
            $mapped[] = [
                'text' => (string)($a['label'] ?? 'Aksi'),
                'href' => (string)($a['href'] ?? ''),
                'class'=> (string)($a['class'] ?? 'ghost'),
            ];
        }
        $payload['quick'] = $mapped;
    }

    $tableId = (string)($cfg['table_id'] ?? '');
    // Jangan HTML-escape JSON (akan rosakkan JSON.parse). Guna JSON_HEX_* untuk selamatkan tag/quotes.
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if ($json === false) $json = '{}';

    echo '<script type="application/json" class="tt-config" data-table-id="' . h($tableId) . '">' . $json . '</script>';
}
