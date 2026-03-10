<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function handle_post_actions(): void {
    if (!is_post()) {
        return;
    }

    $action = (string)($_POST['action'] ?? '');

    // Most POST endpoints change session state; protect with CSRF.
    if ($action !== 'switch_tenant') {
        require_csrf();
    }

    switch ($action) {
        case 'logout':
            // Logout demo – buang user semasa.
            $old = $_SESSION['current_profile'] ?? '';
            unset($_SESSION['user']);
            unset($_SESSION['current_profile']);
            unset($_SESSION['csrf']);
            flash('success', 'Anda telah log keluar.');
            audit_log('Log keluar', (string)$old);
            system_log('Log keluar', (string)$old);
            redirect(url('login'));

        case 'switch_tenant':
            $tid = (string)($_POST['tenant_id'] ?? '');
            if ($tid && isset($_SESSION['tenants'][$tid])) {
                $_SESSION['current_tenant'] = $tid;
                flash('success', 'Majlis ditukar kepada: ' . tenant_label());
                audit_log('Tukar majlis', $tid);
                system_log('Tukar majlis', $tid);
            } else {
                flash('danger', 'Majlis tidak sah.');
            }
            redirect(url($_GET['page'] ?? 'dashboard'));

        case 'switch_profile':
            $key = (string)($_POST['profile_key'] ?? 'penyedia');
            if (isset($_SESSION['profiles'][$key])) {
                $_SESSION['current_profile'] = $key;
                $_SESSION['user'] = $_SESSION['profiles'][$key];
                // Rotate CSRF token selepas log masuk / tukar profil untuk elak token lama.
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                flash('success', 'Profil ditukar: ' . current_user_name() . ' (' . current_user_role() . ')');
                audit_log('Tukar profil', $key);
                system_log('Tukar profil', $key);
            } else {
                flash('danger', 'Profil tidak sah.');
            }
            redirect(url($_GET['page'] ?? 'dashboard'));

        case 'toggle_module':
            ensure_module('admin');
            ensure_role(['Admin Sistem']);
            $key = (string)($_POST['module_key'] ?? '');
            $enabled = (bool)($_POST['enabled'] ?? false);
            $kuat = (string)($_POST['kuat_kuasa'] ?? '2025-01-01');
            $versi = (string)($_POST['versi'] ?? '2025.01');
            $t =& current_tenant();
            if (!isset($_SESSION['module_catalog'][$key])) {
                flash('danger', 'Modul tidak ditemui.');
                redirect(url('admin/modules'));
            }

            // Prevent lock-out in demo: keep admin module always enabled.
            if ($key === 'admin' && $enabled === false) {
                $enabled = true;
                flash('warning', 'Modul Pentadbiran tidak boleh dinyahaktif dalam mockup.');
            }
            // Simpan sebagai config berstruktur
            $t['modules'][$key] = [
                'enabled' => $enabled,
                'kuat_kuasa' => $kuat,
                'versi' => $versi,
            ];
            audit_log(($enabled ? 'Aktifkan modul' : 'Nyahaktif modul'), $key);
            system_log(($enabled ? 'Aktifkan modul' : 'Nyahaktif modul'), $key);
            flash('success', 'Kemaskini modul berjaya.');
            redirect(url('admin/modules'));

        case 'create_tenant':
            ensure_module('admin');
            ensure_role(['Admin Sistem']);
            $_SESSION['active_module'] = 'Pentadbiran';

            $code = strtoupper(trim((string)($_POST['code'] ?? '')));
            $name = trim((string)($_POST['name'] ?? ''));
            if ($code === '' || $name === '') {
                flash('danger', 'Sila isi Kod Majlis dan Nama Majlis.');
                redirect(url('admin/majlis'));
            }

            $tid = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '', $code));
            if ($tid === '') $tid = 'pbt' . rand(100, 999);
            if (isset($_SESSION['tenants'][$tid])) {
                flash('danger', 'Kod majlis sudah wujud.');
                redirect(url('admin/majlis'));
            }

            $coaTemplate = $_SESSION['coa_template'] ?? [];
            $defaultModules = (current_tenant()['modules'] ?? []);

            // Clone default module config
            $modules = [];
            foreach (($_SESSION['module_catalog'] ?? []) as $k => $m) {
                $modules[$k] = is_array($defaultModules[$k] ?? null)
                    ? $defaultModules[$k]
                    : ['enabled' => (bool)($defaultModules[$k] ?? false), 'kuat_kuasa' => '2025-01-01', 'versi' => '2025.01'];
            }

            $_SESSION['tenants'][$tid] = [
                'id' => $tid,
                'code' => $code,
                'name' => $name,
                'modules' => $modules,
                'coa' => $coaTemplate,
                'batches' => [],
                'journals' => [],
                'procurement_pr' => [],
                'assets_register' => [],
                'inventory_items' => [],
                'budget_docs' => [],
                'project_docs' => [],
                'trust_docs' => [],
                'loan_lease_docs' => [],
                'payroll_runs' => [],
                'cashbook' => ['bank_accounts' => [], 'transactions' => [], 'bank_statements' => []],
                'ar_invoices' => [],
                'ap_bills' => [],
                'budgets' => [],
                'report_pack' => [],
                'users' => [],
                'audit' => [],
                'licences' => [],
                'enforcement_cases' => [],
                'quit_rent_accounts' => [],
                'rentals' => [],
                'maintenance' => [],
                'development_orders' => [],
                // Operasi PBT — Program & Bajet (plugin jabatan; mula PERB)
                'operasi_programs' => [],
                'hardening' => [
                    'backup_drills' => [],
                    'drp_sims' => [],
                    'sop_docs' => [],
                    'pentest' => [],
                    'audit_extract_packages' => [],
                ],
            ];

            audit_log('Cipta majlis (tenant)', $code);
            system_log('Cipta majlis (tenant)', $code);
            flash('success', 'Majlis baharu berjaya diwujudkan: ' . $code);
            redirect(url('admin/majlis'));

        case 'update_security':
            ensure_module('admin');
            ensure_role(['Admin Sistem']);
            $_SESSION['active_module'] = 'Pentadbiran';

            $idle = (int)($_POST['idle_timeout_min'] ?? 20);
            if ($idle < 0) $idle = 0;
            $_SESSION['security']['idle_timeout_min'] = $idle;

            $sysDate = (string)($_POST['system_date'] ?? system_date());
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $sysDate)) {
                $_SESSION['system_date'] = $sysDate;
            }

            audit_log('Kemaskini tetapan keselamatan', 'idle=' . $idle);
            system_log('Kemaskini tetapan keselamatan', 'idle=' . $idle);
            flash('success', 'Tetapan keselamatan dikemaskini.');
            redirect(url('admin/security'));

        case 'add_coa':
            ensure_module('gl');
            $_SESSION['active_module'] = 'Lejar Am';

            $perihal = trim((string)($_POST['perihal'] ?? ''));
            $status = (string)($_POST['status'] ?? 'Aktif');
            $kuat = (string)($_POST['kuat_kuasa'] ?? date('Y-m-d'));

            // Input gaya SAGA: Jenis + Kelas + Sub Kelas + Siri
            $jenisKod = strtoupper(trim((string)($_POST['jenis_kod'] ?? '')));
            $kelas = trim((string)($_POST['kelas'] ?? ''));
            $sub = trim((string)($_POST['sub_kelas'] ?? ''));
            $siri = trim((string)($_POST['siri'] ?? ''));

            // Backward compatibility (jika form lama hantar 'kod')
            $kod = strtoupper(trim((string)($_POST['kod'] ?? '')));
            if ($kod === '' && $jenisKod !== '') {
                $kod = saga_build_kod($jenisKod, $kelas, $sub, $siri);
            }

            if ($kod === '' || $perihal === '') {
                flash('danger', 'Sila lengkapkan Kod/Segmen dan Perihal.');
                redirect(url('gl/coa'));
            }

            // Format SAGA: 1 huruf + 5 digit
            if (!preg_match('/^[A-Z][0-9]{5}$/', $kod)) {
                flash('danger', 'Format kod tidak sah. Contoh: A11000 (Jenis 1 huruf + 5 digit).');
                redirect(url('gl/coa'));
            }

            $seg = saga_parse_kod($kod);
            $jenis = saga_jenis_label($seg['jenis_kod']);

            $t =& current_tenant();
            foreach (($t['coa'] ?? []) as $row) {
                if (($row['kod'] ?? '') === $kod) {
                    flash('danger', 'Kod ini sudah wujud.');
                    redirect(url('gl/coa'));
                }
            }

            $t['coa'][] = [
                'kod' => $kod,
                'jenis_kod' => $seg['jenis_kod'],
                'kelas' => $seg['kelas'],
                'sub_kelas' => $seg['sub_kelas'],
                'siri' => $seg['siri'],
                'perihal' => $perihal,
                'jenis' => $jenis,
                'status' => $status,
                'kuat_kuasa' => $kuat,
            ];

            audit_log('Tambah carta akaun', $kod);
            flash('success', 'Carta akaun ditambah.');
            redirect(url('gl/coa'));

        case 'add_journal':
            ensure_module('gl');
            $_SESSION['active_module'] = 'Lejar Am';

            if (current_user_role() !== 'Penyedia' && current_user_role() !== 'Admin Sistem') {
                flash('warning', 'Untuk demo workflow: hanya Penyedia boleh cipta jurnal baharu. Tukar profil di bar atas.');
                redirect(url('gl/worklist'));
            }

            $tarikh = (string)($_POST['tarikh'] ?? date('Y-m-d'));
            $tempoh = (string)($_POST['tempoh'] ?? date('Y-m'));
            $rujukan = trim((string)($_POST['rujukan'] ?? ''));
            $keterangan = trim((string)($_POST['keterangan'] ?? ''));
            $mode = (string)($_POST['mode'] ?? 'draf'); // draf | hantar

            // Dimensi default (header)
            $dKw = trim((string)($_POST['dim_kw'] ?? 'KW1'));
            $dJab = trim((string)($_POST['dim_jabatan'] ?? 'KEW'));
            $dPrj = trim((string)($_POST['dim_projek'] ?? ''));
            $dLok = trim((string)($_POST['dim_lokasi'] ?? 'HQ'));

            $akaun = $_POST['akaun'] ?? [];
            $kw = $_POST['kw'] ?? [];
            $jabatan = $_POST['jabatan'] ?? [];
            $projek = $_POST['projek'] ?? [];
            $lokasi = $_POST['lokasi'] ?? [];
            $debit = $_POST['debit'] ?? [];
            $kredit = $_POST['kredit'] ?? [];

            $lines = [];
            $totalDr = 0.0;
            $totalCr = 0.0;

            for ($i = 0; $i < count($akaun); $i++) {
                $a = trim((string)($akaun[$i] ?? ''));
                $d = (float)str_replace(',', '', (string)($debit[$i] ?? '0'));
                $c = (float)str_replace(',', '', (string)($kredit[$i] ?? '0'));

                if ($a === '' && $d == 0.0 && $c == 0.0) {
                    continue;
                }

                $lineKw = trim((string)($kw[$i] ?? ''));
                $lineJab = trim((string)($jabatan[$i] ?? ''));
                $linePrj = trim((string)($projek[$i] ?? ''));
                $lineLok = trim((string)($lokasi[$i] ?? ''));

                // Jika baris kosong, gunakan dimensi default.
                if ($lineKw === '') $lineKw = $dKw;
                if ($lineJab === '') $lineJab = $dJab;
                if ($linePrj === '') $linePrj = $dPrj;
                if ($lineLok === '') $lineLok = $dLok;

                $lines[] = [
                    'akaun' => $a,
                    'kw' => $lineKw,
                    'jabatan' => $lineJab,
                    'projek' => $linePrj,
                    'lokasi' => $lineLok,
                    'debit' => $d,
                    'kredit' => $c,
                ];

                $totalDr += $d;
                $totalCr += $c;
            }

            if (count($lines) < 2) {
                flash('danger', 'Perlu sekurang-kurangnya 2 baris jurnal.');
                redirect(url('gl/jurnal_baharu'));
            }

            if (round($totalDr, 2) !== round($totalCr, 2)) {
                flash('danger', 'Jumlah Debit dan Kredit mesti seimbang. (Debit: ' . money($totalDr) . ', Kredit: ' . money($totalCr) . ')');
                redirect(url('gl/jurnal_baharu'));
            }

            $t =& current_tenant();
            $id = 'J-' . date('Ymd') . '-' . str_pad((string)(count($t['journals']) + 1), 4, '0', STR_PAD_LEFT);

            $status = ($mode === 'hantar') ? 'Untuk Semakan' : 'Draf';

            $journal = [
                'id' => $id,
                'tarikh' => $tarikh,
                'tempoh' => $tempoh,
                'rujukan' => $rujukan,
                'keterangan' => $keterangan,
                'jumlah' => $totalDr,
                'status' => $status,
                'dimensi' => [
                    'kw' => $dKw,
                    'jabatan' => $dJab,
                    'projek' => $dPrj,
                    'lokasi' => $dLok,
                ],
                'disedia_oleh' => current_user_name(),
                'disedia_pada' => now_iso(),
                'disemak_oleh' => '',
                'disemak_pada' => '',
                'dilulus_oleh' => '',
                'dilulus_pada' => '',
                'dipos_oleh' => '',
                'dipos_pada' => '',
                'ditolak_oleh' => '',
                'ditolak_pada' => '',
                'ditolak_sebab' => '',
                'lines' => $lines,
                'trail' => [],
            ];

            journal_add_trail($journal, 'Cipta jurnal', 'Jumlah ' . money($totalDr));

            if ($mode === 'hantar') {
                journal_add_trail($journal, 'Hantar untuk semakan', 'Status: Untuk Semakan');
                audit_log('Hantar jurnal untuk semakan', $id);
                flash('success', 'Jurnal dihantar untuk semakan (Penyemak).');
            } else {
                audit_log('Simpan draf jurnal', $id);
                flash('success', 'Draf jurnal disimpan.');
            }

            $t['journals'][] = $journal;
            redirect(url('gl/jurnal', ['id' => $id]));

        case 'journal_submit_review':
            ensure_module('gl');
            $_SESSION['active_module'] = 'Lejar Am';

            if (current_user_role() !== 'Penyedia' && current_user_role() !== 'Admin Sistem') {
                flash('danger', 'Hanya Penyedia boleh hantar dokumen untuk semakan.');
                redirect(url('gl/worklist'));
            }

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            foreach ($t['journals'] as &$j) {
                if (($j['id'] ?? '') === $id) {
                    if (!in_array($j['status'], ['Draf', 'Ditolak'], true)) {
                        flash('warning', 'Status semasa tidak membenarkan hantar semula.');
                        redirect(url('gl/jurnal', ['id' => $id]));
                    }
                    $j['status'] = 'Untuk Semakan';
                    $j['ditolak_oleh'] = '';
                    $j['ditolak_pada'] = '';
                    $j['ditolak_sebab'] = '';
                    journal_add_trail($j, 'Hantar untuk semakan');
                    audit_log('Hantar jurnal untuk semakan', $id);
                    flash('success', 'Jurnal dihantar untuk semakan.');
                    redirect(url('gl/jurnal', ['id' => $id]));
                }
            }
            flash('danger', 'Jurnal tidak ditemui.');
            redirect(url('gl/worklist'));

        case 'journal_submit_approval':
            ensure_module('gl');
            $_SESSION['active_module'] = 'Lejar Am';

            if (current_user_role() !== 'Penyemak' && current_user_role() !== 'Admin Sistem') {
                flash('danger', 'Hanya Penyemak boleh hantar dokumen untuk kelulusan.');
                redirect(url('gl/worklist'));
            }

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            foreach ($t['journals'] as &$j) {
                if (($j['id'] ?? '') === $id) {
                    if ($j['status'] !== 'Untuk Semakan') {
                        flash('warning', 'Jurnal ini bukan dalam status Untuk Semakan.');
                        redirect(url('gl/jurnal', ['id' => $id]));
                    }
                    $j['status'] = 'Untuk Kelulusan';
                    $j['disemak_oleh'] = current_user_name();
                    $j['disemak_pada'] = now_iso();
                    journal_add_trail($j, 'Sahkan & hantar untuk kelulusan');
                    audit_log('Sahkan jurnal', $id);
                    flash('success', 'Jurnal dihantar kepada Pelulus.');
                    redirect(url('gl/jurnal', ['id' => $id]));
                }
            }
            flash('danger', 'Jurnal tidak ditemui.');
            redirect(url('gl/worklist'));

        case 'journal_approve':
            ensure_module('gl');
            $_SESSION['active_module'] = 'Lejar Am';

            if (current_user_role() !== 'Pelulus' && current_user_role() !== 'Admin Sistem') {
                flash('danger', 'Hanya Pelulus boleh meluluskan dokumen.');
                redirect(url('gl/worklist'));
            }

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            foreach ($t['journals'] as &$j) {
                if (($j['id'] ?? '') === $id) {
                    if ($j['status'] !== 'Untuk Kelulusan') {
                        flash('warning', 'Jurnal ini bukan dalam status Untuk Kelulusan.');
                        redirect(url('gl/jurnal', ['id' => $id]));
                    }
                    $j['status'] = 'Diluluskan';
                    $j['dilulus_oleh'] = current_user_name();
                    $j['dilulus_pada'] = now_iso();
                    journal_add_trail($j, 'Lulus');
                    audit_log('Lulus jurnal', $id);
                    flash('success', 'Jurnal diluluskan.');
                    redirect(url('gl/jurnal', ['id' => $id]));
                }
            }
        case 'journal_post':
            ensure_module('gl');
            $_SESSION['active_module'] = 'Lejar Am';

            if (!in_array(current_user_role(), ['Pelulus', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Pelulus boleh pos jurnal.');
                redirect(url('gl/worklist'));
            }

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            foreach ($t['journals'] as &$j) {
                if (($j['id'] ?? '') === $id) {
                    if ($j['status'] !== 'Diluluskan') {
                        flash('warning', 'Hanya jurnal Diluluskan boleh dipos.');
                        redirect(url('gl/jurnal', ['id' => $id]));
                    }
                    $j['status'] = 'Dipost';
                    $j['dipos_oleh'] = current_user_name();
                    $j['dipos_pada'] = now_iso();
                    journal_add_trail($j, 'Pos ke lejar', 'Status: Dipost');
                    audit_log('Pos jurnal', $id);
                    flash('success', 'Jurnal dipos ke lejar (mock).');
                    redirect(url('gl/jurnal', ['id' => $id]));
                }
            }
            flash('danger', 'Jurnal tidak ditemui.');
            redirect(url('gl/worklist'));
            flash('danger', 'Jurnal tidak ditemui.');
            redirect(url('gl/worklist'));

        case 'journal_reject':
            ensure_module('gl');
            $_SESSION['active_module'] = 'Lejar Am';

            $role = current_user_role();
            if (!in_array($role, ['Penyemak', 'Pelulus', 'Admin Sistem'], true)) {
                flash('danger', 'Anda tiada kebenaran untuk menolak dokumen.');
                redirect(url('gl/worklist'));
            }

            $id = (string)($_POST['id'] ?? '');
            $sebab = trim((string)($_POST['sebab'] ?? ''));
            if ($sebab === '') $sebab = '—';

            $t =& current_tenant();
            foreach ($t['journals'] as &$j) {
                if (($j['id'] ?? '') === $id) {
                    if (!in_array($j['status'], ['Untuk Semakan', 'Untuk Kelulusan'], true)) {
                        flash('warning', 'Jurnal ini tidak berada dalam status yang boleh ditolak.');
                        redirect(url('gl/jurnal', ['id' => $id]));
                    }
                    $j['status'] = 'Ditolak';
                    $j['ditolak_oleh'] = current_user_name();
                    $j['ditolak_pada'] = now_iso();
                    $j['ditolak_sebab'] = $sebab;
                    journal_add_trail($j, 'Tolak', $sebab);
                    audit_log('Tolak jurnal', $id);
                    flash('success', 'Jurnal ditolak.');
                    redirect(url('gl/jurnal', ['id' => $id]));
                }
            }
            flash('danger', 'Jurnal tidak ditemui.');
            redirect(url('gl/worklist'));

        case 'journal_reopen':
            ensure_module('gl');
            $_SESSION['active_module'] = 'Lejar Am';

            if (current_user_role() !== 'Penyedia' && current_user_role() !== 'Admin Sistem') {
                flash('danger', 'Hanya Penyedia boleh buka semula dokumen ditolak.');
                redirect(url('gl/worklist'));
            }

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            foreach ($t['journals'] as &$j) {
                if (($j['id'] ?? '') === $id) {
                    if ($j['status'] !== 'Ditolak') {
                        flash('warning', 'Hanya status Ditolak boleh dibuka semula.');
                        redirect(url('gl/jurnal', ['id' => $id]));
                    }
                    $j['status'] = 'Draf';
                    journal_add_trail($j, 'Buka semula sebagai draf');
                    audit_log('Buka semula jurnal', $id);
                    flash('success', 'Jurnal dibuka semula sebagai draf.');
                    redirect(url('gl/jurnal', ['id' => $id]));
                }
            }
            flash('danger', 'Jurnal tidak ditemui.');
            redirect(url('gl/worklist'));

        case 'approve_batch':
            // Legacy demo batch approval (placeholder)
            ensure_module('gl');
            $_SESSION['active_module'] = 'Lejar Am';

            $batchId = (string)($_POST['batch_id'] ?? '');
            $t =& current_tenant();
            foreach ($t['batches'] as &$b) {
                if (($b['batch'] ?? '') === $batchId) {
                    $b['status'] = 'Diluluskan';
                    audit_log('Lulus batch', $batchId);
                    flash('success', 'Batch diluluskan: ' . $batchId);
                    redirect(url('gl/worklist'));
                }
            }
            flash('danger', 'Batch tidak ditemui.');
            redirect(url('gl/worklist'));

        // =========================================================
        // Operasi PBT (Plugin Jabatan) — workflow & posting ke modul kewangan
        // =========================================================

        case 'operasi_add_doc':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('create');

            $dept = strtoupper(trim((string)($_POST['dept'] ?? '')));
            if ($dept === '' || !operasi_dept($dept)) {
                flash('danger', 'Jabatan/Bahagian tidak sah.');
                redirect(url('operasi/utama'));
            }
            if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                flash('danger', 'Akses ditolak: jabatan tidak sepadan dengan profil anda.');
                redirect(url('operasi/utama'));
            }

            $t =& current_tenant();
            // Baru: fungsi_id (stabil). Serasi lama: fungsi_idx (index).
            $fxId = (string)($_POST['fungsi_id'] ?? ($_POST['fungsi_idx'] ?? ''));
            $fxCustom = trim((string)($_POST['fungsi_custom'] ?? ''));

            $fungsi = '';
            $fungsiId = '';
            if ($fxId !== '' && $fxId !== 'CUSTOM' && !is_numeric($fxId)) {
                $row = operasi_dept_function_find($dept, $fxId);
                if ($row) {
                    $fungsiId = (string)($row['id'] ?? '');
                    $fungsi = operasi_dept_function_label($row);
                }
            }
            // Backward compatible: kalau masih hantar index numeric
            if ($fungsi === '' && $fxId !== '' && $fxId !== 'CUSTOM' && is_numeric($fxId)) {
                $deptMeta = operasi_dept($dept);
                $fxList = $deptMeta['functions'] ?? [];
                if (isset($fxList[(int)$fxId])) $fungsi = (string)$fxList[(int)$fxId];
            }
            if ($fxId === 'CUSTOM') {
                $fungsi = $fxCustom;
                $fungsiId = '';
            }
            $fungsi = trim($fungsi);
            if ($fungsi === '') {
                flash('danger', 'Sila pilih fungsi jabatan (atau isi Custom).');
                redirect(url('operasi/dept_docs', ['dept' => $dept, 'new' => '1']));
            }

            $impak = trim((string)($_POST['impak'] ?? ''));
            if ($impak === '') $impak = operasi_infer_impact($fungsi);
            if (!in_array($impak, ['Tiada', 'Hasil', 'Belanja'], true)) $impak = 'Tiada';

            $jumlah = (float)str_replace(',', '', (string)($_POST['jumlah'] ?? '0'));
            if ($jumlah < 0) $jumlah = 0;

            $pelanggan = trim((string)($_POST['pelanggan'] ?? ''));
            $pembekal = trim((string)($_POST['pembekal'] ?? ''));
            $pihak = $impak === 'Belanja' ? ($pembekal !== '' ? $pembekal : 'Pembekal (tidak dinyatakan)') : ($pelanggan !== '' ? $pelanggan : 'Pihak (tidak dinyatakan)');

            $tarikh = (string)($_POST['tarikh'] ?? system_date());
            $catatan = trim((string)($_POST['catatan'] ?? ''));

            $kodHasil = trim((string)($_POST['kod_hasil'] ?? ''));
            $kodBelanja = trim((string)($_POST['kod_belanja'] ?? ''));
            if ($impak !== 'Hasil') $kodHasil = '';
            if ($impak !== 'Belanja') $kodBelanja = '';

            $kw = trim((string)($_POST['kw'] ?? ''));
            $jabatan = trim((string)($_POST['jabatan'] ?? ''));
            $projek = trim((string)($_POST['projek'] ?? ''));
            $lokasi = trim((string)($_POST['lokasi'] ?? ''));
            if ($lokasi === '') $lokasi = trim((string)($_POST['lokasi_ringkas'] ?? ''));

            // ID: OP-{DEPT}-{YYYY}-{####}
            $prefix = 'OP-' . $dept . '-' . date('Y') . '-';
            $n = 1;
            foreach (($t['operasi_docs'] ?? []) as $d) {
                $did = (string)($d['id'] ?? '');
                if (str_starts_with($did, $prefix)) $n++;
            }
            $id = $prefix . str_pad((string)$n, 4, '0', STR_PAD_LEFT);

            $doc = [
                'id' => $id,
                'dept' => $dept,
                'fungsi_id' => $fungsiId,
                'fungsi' => $fungsi,
                'tarikh' => $tarikh,
                'pihak' => $pihak,
                'impak' => $impak,
                'kod_hasil' => $kodHasil,
                'kod_belanja' => $kodBelanja,
                'jumlah' => $jumlah,
                'kw' => $kw,
                'jabatan' => $jabatan,
                'projek' => $projek,
                'lokasi' => $lokasi,
                'catatan' => $catatan,
                'status' => 'Draf',
                'disedia_oleh' => current_user_name(),
                'disedia_pada' => system_datetime(),
                'disemak_oleh' => '',
                'disemak_pada' => '',
                'dilulus_oleh' => '',
                'dilulus_pada' => '',
                'dipos_oleh' => '',
                'dipos_pada' => '',
                'ditolak_oleh' => '',
                'ditolak_pada' => '',
                'ditolak_sebab' => '',
                'ref_ar' => '',
                'ref_ap' => '',
                'trail' => [],
            ];
            doc_add_trail($doc, 'Cipta dokumen operasi', 'Jabatan: ' . operasi_dept_label($dept) . ' • Impak: ' . $impak);

            if (!isset($t['operasi_docs']) || !is_array($t['operasi_docs'])) $t['operasi_docs'] = [];
            $t['operasi_docs'][] = $doc;

            audit_log('Operasi: Cipta dokumen', $id);
            flash('success', 'Dokumen draf disimpan: ' . $id);
            redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));

        case 'operasi_submit_review':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('create');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_docs']) || !is_array($t['operasi_docs'])) $t['operasi_docs'] = [];
            foreach ($t['operasi_docs'] as &$d) {
                if (($d['id'] ?? '') === $id) {
                    $dept = strtoupper((string)($d['dept'] ?? ''));
                    if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                        flash('danger', 'Akses ditolak: jabatan tidak sepadan.');
                        redirect(url('operasi/utama'));
                    }
                    if (($d['status'] ?? 'Draf') !== 'Draf') {
                        flash('warning', 'Status semasa tidak membenarkan tindakan ini.');
                        redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                    }
                    $d['status'] = 'Untuk Semakan';
                    doc_add_trail($d, 'Hantar untuk semakan', 'Status: Untuk Semakan');
                    audit_log('Operasi: Hantar semakan', $id);
                    flash('success', 'Dihantar untuk semakan.');
                    redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                }
            }
            flash('danger', 'Dokumen tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_submit_approval':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('review');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_docs']) || !is_array($t['operasi_docs'])) $t['operasi_docs'] = [];
            foreach ($t['operasi_docs'] as &$d) {
                if (($d['id'] ?? '') === $id) {
                    $dept = strtoupper((string)($d['dept'] ?? ''));
                    if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                        flash('danger', 'Akses ditolak: jabatan tidak sepadan.');
                        redirect(url('operasi/utama'));
                    }
                    if (($d['status'] ?? '') !== 'Untuk Semakan') {
                        flash('warning', 'Status semasa tidak membenarkan tindakan ini.');
                        redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                    }
                    $d['status'] = 'Untuk Kelulusan';
                    $d['disemak_oleh'] = current_user_name();
                    $d['disemak_pada'] = system_datetime();
                    doc_add_trail($d, 'Sahkan & hantar pelulus', 'Status: Untuk Kelulusan');
                    audit_log('Operasi: Hantar kelulusan', $id);
                    flash('success', 'Dihantar kepada pelulus.');
                    redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                }
            }
            flash('danger', 'Dokumen tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_approve':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('approve');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_docs']) || !is_array($t['operasi_docs'])) $t['operasi_docs'] = [];
            foreach ($t['operasi_docs'] as &$d) {
                if (($d['id'] ?? '') === $id) {
                    $dept = strtoupper((string)($d['dept'] ?? ''));
                    if (($d['status'] ?? '') !== 'Untuk Kelulusan') {
                        flash('warning', 'Status semasa tidak membenarkan tindakan ini.');
                        redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                    }
                    $d['status'] = 'Diluluskan';
                    $d['dilulus_oleh'] = current_user_name();
                    $d['dilulus_pada'] = system_datetime();
                    doc_add_trail($d, 'Lulus', 'Status: Diluluskan');
                    audit_log('Operasi: Lulus', $id);
                    flash('success', 'Dokumen diluluskan.');
                    redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                }
            }
            flash('danger', 'Dokumen tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_post':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('post');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_docs']) || !is_array($t['operasi_docs'])) $t['operasi_docs'] = [];
            foreach ($t['operasi_docs'] as &$d) {
                if (($d['id'] ?? '') === $id) {
                    $dept = strtoupper((string)($d['dept'] ?? ''));
                    if (($d['status'] ?? '') !== 'Diluluskan') {
                        flash('warning', 'Status semasa tidak membenarkan tindakan ini.');
                        redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                    }

                    // Jana transaksi kewangan (mock)
                    $impak = (string)($d['impak'] ?? 'Tiada');
                    $amt = (float)($d['jumlah'] ?? 0);
                    $ref = '';

                    if ($impak === 'Hasil' && $amt > 0) {
                        $ar = [
                            'id' => 'AR-' . date('Y') . '-' . str_pad((string)(count($t['ar_invoices']) + 1), 4, '0', STR_PAD_LEFT),
                            'tarikh' => system_date(),
                            'pelanggan' => (string)($d['pihak'] ?? 'Pelanggan'),
                            'perihal' => 'Operasi (' . operasi_dept_label($dept) . '): ' . (string)($d['fungsi'] ?? ''),
                            'jumlah' => $amt,
                            'baki' => $amt,
                            'due' => date('Y-m-d', strtotime('+30 days')),
                            'status' => 'Belum Bayar',
                            'sumber' => $id,
                        ];
                        $t['ar_invoices'][] = $ar;
                        $d['ref_ar'] = (string)$ar['id'];
                        $ref = 'AR ' . (string)$ar['id'];
                    }

                    if ($impak === 'Belanja' && $amt > 0) {
                        $ap = [
                            'id' => 'AP-' . date('Y') . '-' . str_pad((string)(count($t['ap_bills']) + 1), 4, '0', STR_PAD_LEFT),
                            'tarikh' => system_date(),
                            'pembekal' => (string)($d['pihak'] ?? 'Pembekal'),
                            'perihal' => 'Operasi (' . operasi_dept_label($dept) . '): ' . (string)($d['fungsi'] ?? ''),
                            'jumlah' => $amt,
                            'baki' => $amt,
                            'due' => date('Y-m-d', strtotime('+30 days')),
                            'status' => 'Belum Bayar',
                            'sumber' => $id,
                        ];
                        $t['ap_bills'][] = $ap;
                        $d['ref_ap'] = (string)$ap['id'];
                        $ref = 'AP ' . (string)$ap['id'];
                    }

                    $d['status'] = 'Dipost';
                    $d['dipos_oleh'] = current_user_name();
                    $d['dipos_pada'] = system_datetime();
                    doc_add_trail($d, 'Pos', $ref !== '' ? ('Jana transaksi: ' . $ref) : 'Tiada transaksi dijana');
                    audit_log('Operasi: Pos', $id);
                    flash('success', 'Dokumen dipos. ' . ($ref !== '' ? ('Rujukan: ' . $ref) : ''));
                    redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                }
            }
            flash('danger', 'Dokumen tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_reject':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('reject');

            $id = (string)($_POST['id'] ?? '');
            $sebab = trim((string)($_POST['sebab'] ?? ''));
            if ($sebab === '') {
                flash('danger', 'Sebab tolak diperlukan.');
                redirect(url('operasi/utama'));
            }

            $t =& current_tenant();
            if (!isset($t['operasi_docs']) || !is_array($t['operasi_docs'])) $t['operasi_docs'] = [];
            foreach ($t['operasi_docs'] as &$d) {
                if (($d['id'] ?? '') === $id) {
                    $dept = strtoupper((string)($d['dept'] ?? ''));
                    $st = (string)($d['status'] ?? '');
                    if ($st !== 'Untuk Semakan' && $st !== 'Untuk Kelulusan') {
                        flash('warning', 'Status semasa tidak membenarkan tindakan ini.');
                        redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                    }

                    // Ketatkan peranan mengikut peringkat
                    if ($st === 'Untuk Semakan' && current_user_role() !== 'Penyemak' && current_user_role() !== 'Admin Sistem') {
                        flash('danger', 'Hanya Penyemak boleh menolak pada peringkat semakan.');
                        redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                    }
                    if ($st === 'Untuk Kelulusan' && current_user_role() !== 'Pelulus' && current_user_role() !== 'Admin Sistem') {
                        flash('danger', 'Hanya Pelulus boleh menolak pada peringkat kelulusan.');
                        redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                    }

                    if (!user_can_access_dept($dept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
                        flash('danger', 'Akses ditolak.');
                        redirect(url('operasi/utama'));
                    }

                    $d['status'] = 'Ditolak';
                    $d['ditolak_oleh'] = current_user_name();
                    $d['ditolak_pada'] = system_datetime();
                    $d['ditolak_sebab'] = $sebab;
                    doc_add_trail($d, 'Tolak', 'Sebab: ' . $sebab);
                    audit_log('Operasi: Tolak', $id);
                    flash('success', 'Dokumen ditolak.');
                    redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                }
            }
            flash('danger', 'Dokumen tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_reopen':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('create');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_docs']) || !is_array($t['operasi_docs'])) $t['operasi_docs'] = [];
            foreach ($t['operasi_docs'] as &$d) {
                if (($d['id'] ?? '') === $id) {
                    $dept = strtoupper((string)($d['dept'] ?? ''));
                    if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                        flash('danger', 'Akses ditolak.');
                        redirect(url('operasi/utama'));
                    }
                    if (($d['status'] ?? '') !== 'Ditolak') {
                        flash('warning', 'Hanya dokumen Ditolak boleh dibuka semula.');
                        redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                    }
                    $d['status'] = 'Draf';
                    doc_add_trail($d, 'Buka semula', 'Kembali ke Draf');
                    audit_log('Operasi: Buka semula', $id);
                    flash('success', 'Dokumen dibuka semula sebagai draf.');
                    redirect(url('operasi/dept_view', ['dept' => $dept, 'id' => $id]));
                }
            }
            flash('danger', 'Dokumen tidak ditemui.');
            redirect(url('operasi/utama'));

        // =========================================================
        // Operasi PBT — Tetapan Bahagian (Kategori/Seksyen/Fungsi)
        // =========================================================

        case 'operasi_dept_function_save':
            $_SESSION['active_module'] = 'Operasi PBT';

            // Hanya Penyemak (jabatan) / Admin Sistem
            if (!(current_user_role() === 'Admin Sistem' || can_do('review'))) {
                flash('danger', 'Hanya Penyemak atau Admin Sistem boleh kemaskini tetapan bahagian.');
                redirect(url('dashboard'));
            }

            $dept = strtoupper(trim((string)($_POST['dept'] ?? '')));
            if ($dept === '' || !operasi_dept($dept)) {
                flash('danger', 'Bahagian tidak sah.');
                redirect(url('operasi/utama'));
            }
            if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                flash('danger', 'Akses ditolak.');
                redirect(url('operasi/utama'));
            }

            $kategori = trim((string)($_POST['kategori'] ?? ''));
            $seksyen = trim((string)($_POST['seksyen'] ?? ''));
            $fungsi = trim((string)($_POST['fungsi'] ?? ''));
            $aktif = (int)($_POST['aktif'] ?? 0) === 1;

            if ($fungsi === '') {
                flash('danger', 'Sila isi Fungsi.');
                redirect(url('operasi/dept_settings', ['dept' => $dept]));
            }
            if ($kategori === '') $kategori = 'Umum';

            $rows =& operasi_dept_functions_ref($dept);
            $id = trim((string)($_POST['id'] ?? ''));

            if ($id === '') {
                $id = next_running_id('FX-' . $dept . '-', $rows, 'id', 3);
                $rows[] = [
                    'id' => $id,
                    'kategori' => $kategori,
                    'seksyen' => $seksyen,
                    'fungsi' => $fungsi,
                    'aktif' => $aktif,
                ];
                audit_log('Operasi: Tambah fungsi bahagian', $dept . ' ' . $id);
                system_log('Operasi: Tambah fungsi bahagian', $dept . ' ' . $id);
                flash('success', 'Fungsi baharu ditambah: ' . $id);
                redirect(url('operasi/dept_settings', ['dept' => $dept]));
            }

            // Kemaskini
            $found = false;
            foreach ($rows as &$r) {
                if ((string)($r['id'] ?? '') !== $id) continue;
                $r['kategori'] = $kategori;
                $r['seksyen'] = $seksyen;
                $r['fungsi'] = $fungsi;
                $r['aktif'] = $aktif;
                $found = true;
                break;
            }
            if (!$found) {
                flash('danger', 'Rekod fungsi tidak ditemui.');
                redirect(url('operasi/dept_settings', ['dept' => $dept]));
            }

            // Sync label ke program/dokumen yang menyimpan fungsi_id (jika ada)
            $t =& current_tenant();
            if (isset($t['operasi_programs']) && is_array($t['operasi_programs'])) {
                foreach ($t['operasi_programs'] as &$p) {
                    if ((string)($p['dept'] ?? '') !== $dept) continue;
                    if ((string)($p['fungsi_id'] ?? '') === $id) {
                        $p['fungsi'] = $fungsi;
                    }
                }
            }
            if (isset($t['operasi_docs']) && is_array($t['operasi_docs'])) {
                foreach ($t['operasi_docs'] as &$d) {
                    if ((string)($d['dept'] ?? '') !== $dept) continue;
                    if ((string)($d['fungsi_id'] ?? '') === $id) {
                        $d['fungsi'] = $fungsi;
                    }
                }
            }

            audit_log('Operasi: Kemaskini fungsi bahagian', $dept . ' ' . $id);
            system_log('Operasi: Kemaskini fungsi bahagian', $dept . ' ' . $id);
            flash('success', 'Fungsi dikemaskini: ' . $id);
            redirect(url('operasi/dept_settings', ['dept' => $dept]));

        case 'operasi_dept_function_delete':
            $_SESSION['active_module'] = 'Operasi PBT';
            if (!(current_user_role() === 'Admin Sistem' || can_do('review'))) {
                flash('danger', 'Hanya Penyemak atau Admin Sistem boleh padam tetapan bahagian.');
                redirect(url('dashboard'));
            }
            $dept = strtoupper(trim((string)($_POST['dept'] ?? '')));
            $id = trim((string)($_POST['id'] ?? ''));
            if ($dept === '' || $id === '' || !operasi_dept($dept)) {
                flash('danger', 'Input tidak sah.');
                redirect(url('operasi/utama'));
            }
            if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                flash('danger', 'Akses ditolak.');
                redirect(url('operasi/utama'));
            }
            $rows =& operasi_dept_functions_ref($dept);
            $before = count($rows);
            $rows = array_values(array_filter($rows, function($r) use ($id){
                return (string)($r['id'] ?? '') !== $id;
            }));
            $after = count($rows);
            audit_log('Operasi: Padam fungsi bahagian', $dept . ' ' . $id);
            system_log('Operasi: Padam fungsi bahagian', $dept . ' ' . $id);
            flash('success', ($before !== $after) ? ('Fungsi dipadam: ' . $id) : 'Tiada perubahan.');
            redirect(url('operasi/dept_settings', ['dept' => $dept]));

        // =========================================================
        // Operasi PBT — Program & Bajet (PERB dahulu)
        // Workflow: Draf → Semak → Lulus → Pos
        // =========================================================

        case 'operasi_program_create':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('create');

            $dept = strtoupper(trim((string)($_POST['dept'] ?? '')));
            if ($dept === '') {
                flash('danger', 'Bahagian tidak sah.');
                redirect(url('operasi/utama'));
            }
            if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                flash('danger', 'Akses ditolak: jabatan tidak sepadan dengan profil anda.');
                redirect(url('operasi/utama'));
            }

            $deptMeta = operasi_dept($dept);
            if (!$deptMeta) {
                flash('danger', 'Bahagian tidak ditemui.');
                redirect(url('operasi/utama'));
            }

            $groupCode = operasi_group_code_for_dept($dept);
    if (!operasi_supports_program_budget($groupCode)) {
        flash('warning', 'Modul Program & Bajet (mock) belum diaktifkan untuk jabatan ini.');
        redirect(url('operasi/dept', ['dept' => $dept]));
    }

            $tajuk = trim((string)($_POST['tajuk'] ?? ''));
            $jenis = trim((string)($_POST['jenis'] ?? 'Program'));
            $mula = (string)($_POST['mula'] ?? system_date());
            $tamat = (string)($_POST['tamat'] ?? system_date());
            $catatan = trim((string)($_POST['catatan'] ?? ''));

            // Fungsi (dari tetapan bahagian) + implikasi kewangan
            // Baru: fungsi_id (stabil). Serasi lama: fungsi_idx (index).
            $fxId = (string)($_POST['fungsi_id'] ?? ($_POST['fungsi_idx'] ?? ''));
            $fxCustom = trim((string)($_POST['fungsi_custom'] ?? ''));

            $fungsi = '';
            $fungsiId = '';
            if ($fxId !== '' && $fxId !== 'CUSTOM' && !is_numeric($fxId)) {
                $row = operasi_dept_function_find($dept, $fxId);
                if ($row) {
                    $fungsiId = (string)($row['id'] ?? '');
                    $fungsi = operasi_dept_function_label($row);
                }
            }
            // Backward compatible: kalau masih hantar index numeric
            if ($fungsi === '' && $fxId !== '' && $fxId !== 'CUSTOM' && is_numeric($fxId)) {
                $i = (int)$fxId;
                $fxList = is_array($deptMeta) ? ($deptMeta['functions'] ?? []) : [];
                if (isset($fxList[$i])) $fungsi = (string)$fxList[$i];
            }
            if (($fxId === 'CUSTOM' || $fungsi === '') && $fxCustom !== '') {
                $fungsi = $fxCustom;
                $fungsiId = '';
            }

            $implikasi = trim((string)($_POST['implikasi'] ?? 'Ada'));
            if (!in_array($implikasi, ['Tiada','Ada'], true)) $implikasi = 'Ada';

            $jangkaanHasil = (float)($_POST['jangkaan_hasil'] ?? 0);

    $dim = [
        'kw' => (string)($_POST['kw'] ?? ''),
        'jabatan' => (string)($_POST['jabatan'] ?? $groupCode),
        'projek' => (string)($_POST['projek'] ?? ''),
        'lokasi' => (string)($_POST['lokasi'] ?? ''),
    ];

    // Jika Projek tidak dipilih, sistem auto-jana Projek berdasarkan tajuk program.
    if (trim((string)$dim['projek']) === '') {
        $newPrj = next_running_id('PRJ-', dimensi_list('projek'), 'kod', 3);
        $_SESSION['dimensi']['projek'][] = ['kod' => $newPrj, 'nama' => ($tajuk !== '' ? $tajuk : 'Program (Auto)')];
        $dim['projek'] = $newPrj;
    }

            if ($tajuk === '') {
                flash('danger', 'Sila isi Tajuk Program.');
                redirect(url('operasi/programs', ['dept' => $dept]));
            }

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $mula) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tamat)) {
                flash('danger', 'Tarikh Mula/Tamat tidak sah.');
                redirect(url('operasi/programs', ['dept' => $dept]));
            }
            if ($mula > $tamat) {
                flash('danger', 'Tarikh Tamat mesti selepas/ sama dengan Tarikh Mula.');
                redirect(url('operasi/programs', ['dept' => $dept]));
            }

            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];

            $year = substr(system_date(), 0, 4);
            $prefix = 'PRG-' . $year . '-';
            $id = next_running_id($prefix, $t['operasi_programs'], 4);

            $p = [
                'id' => $id,
                'group_code' => $groupCode,
                'dept' => $dept,
                'jenis' => $jenis,
                'tajuk' => $tajuk,
                'mula' => $mula,
                'tamat' => $tamat,
                'fungsi_id' => $fungsiId,
                'fungsi' => $fungsi,
                'implikasi_kewangan' => $implikasi,
                'jangkaan_hasil' => $jangkaanHasil,
                'dimensi' => $dim,
                'status' => 'Draf',
                'catatan' => $catatan,
                'bajet_lines' => [],
                'hasil_lines' => [],
                'advances' => [],
                'trail' => [],
            ];
            doc_add_trail($p, 'Draf program dicipta', $id);

            // Bajet awal (jika implikasi kewangan = Ada)
            $bKod = trim((string)($_POST['bajet_kod_belanja'] ?? ''));
            $bJum = (float)($_POST['bajet_jumlah'] ?? 0);
            $bPer = trim((string)($_POST['bajet_perihal'] ?? ''));
            if ($implikasi === 'Ada' && $bKod !== '' && $bJum > 0) {
                $autoNama = '';
                foreach (master_list_ref('kod_belanja') as $r) {
                    if ((string)($r['kod'] ?? '') === $bKod) { $autoNama = (string)($r['nama'] ?? ''); break; }
                }
                $p['bajet_lines'][] = [
                    'id' => 'L1',
                    'kod_belanja' => $bKod,
                    'perihal' => ($bPer !== '' ? $bPer : ($autoNama !== '' ? $autoNama : $bKod)),
                    'jumlah' => $bJum,
                    'approved' => false,
                    'approved_by' => '',
                    'approved_at' => '',
                ];
                doc_add_trail($p, 'Tambah item bajet awal', $bKod . ' ' . money($bJum));
            }
            $t['operasi_programs'][] = $p;

            audit_log('Operasi: Cipta program', $id);
            system_log('Operasi: Cipta program', $id);
            flash('success', 'Program dicipta: ' . $id);
            redirect(url('operasi/program_view', ['id' => $id]));

        case 'operasi_program_add_line':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('create');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];

            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;
                $dept = strtoupper((string)($p['dept'] ?? ''));
                if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                    flash('danger', 'Akses ditolak.');
                    redirect(url('operasi/utama'));
                }
                if (!in_array((string)($p['status'] ?? 'Draf'), ['Draf', 'Ditolak'], true)) {
                    flash('warning', 'Bajet hanya boleh dikemaskini ketika Draf/ Ditolak.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }

                if ((string)($p['implikasi_kewangan'] ?? 'Ada') === 'Tiada') {
                    flash('warning', 'Program ini ditanda sebagai Tiada implikasi kewangan. Bajet tidak dibenarkan.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }

                $kod = trim((string)($_POST['kod_belanja'] ?? ''));
                $jumlah = (float)str_replace(',', '', (string)($_POST['jumlah'] ?? '0'));
                $perihal = trim((string)($_POST['perihal'] ?? ''));

                if ($kod === '' || $jumlah <= 0) {
                    flash('danger', 'Sila pilih Kod Belanja dan isi jumlah.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }
                if ($perihal === '') {
                    // Auto perihal dari master Kod Belanja (jika ada)
                    $m = master_list_ref('kod_belanja');
                    foreach ($m as $r) {
                        if ((string)($r['kod'] ?? '') === $kod) {
                            $perihal = (string)($r['nama'] ?? '');
                            break;
                        }
                    }
                }

                if (!isset($p['bajet_lines']) || !is_array($p['bajet_lines'])) $p['bajet_lines'] = [];
                $lineNo = count($p['bajet_lines']) + 1;
                $p['bajet_lines'][] = [
                    'id' => 'L' . (string)$lineNo,
                    'kod_belanja' => $kod,
                    'perihal' => $perihal,
                    'jumlah' => $jumlah,
                    'approved' => false,
                    'approved_by' => '',
                    'approved_at' => '',
                ];
                doc_add_trail($p, 'Tambah item bajet', $kod . ' ' . money($jumlah));
                audit_log('Operasi: Tambah bajet program', $id);
                flash('success', 'Item bajet ditambah.');
                redirect(url('operasi/program_view', ['id' => $id]));
            }
            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_program_add_hasil_line':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('create');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];

            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;
                $dept = strtoupper((string)($p['dept'] ?? ''));
                if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                    flash('danger', 'Akses ditolak.');
                    redirect(url('operasi/utama'));
                }
                if (!in_array((string)($p['status'] ?? 'Draf'), ['Draf', 'Ditolak'], true)) {
                    flash('warning', 'Hasil hanya boleh dikemaskini ketika Draf/ Ditolak.');
                    redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
                }
                if ((string)($p['implikasi_kewangan'] ?? 'Ada') === 'Tiada') {
                    flash('warning', 'Program ini ditanda sebagai Tiada implikasi kewangan. Hasil tidak dibenarkan.');
                    redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
                }

                $kod = trim((string)($_POST['kod_hasil'] ?? ''));
                $jumlah = (float)str_replace(',', '', (string)($_POST['jumlah'] ?? '0'));
                $perihal = trim((string)($_POST['perihal'] ?? ''));

                if ($kod === '' || $jumlah <= 0) {
                    flash('danger', 'Sila pilih Kod Hasil dan isi jumlah.');
                    redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
                }
                if ($perihal === '') {
                    foreach (master_list_ref('kod_hasil') as $r) {
                        if ((string)($r['kod'] ?? '') === $kod) {
                            $perihal = (string)($r['nama'] ?? '');
                            break;
                        }
                    }
                }

                if (!isset($p['hasil_lines']) || !is_array($p['hasil_lines'])) $p['hasil_lines'] = [];
                $lineNo = count($p['hasil_lines']) + 1;
                $p['hasil_lines'][] = [
                    'id' => 'H' . (string)$lineNo,
                    'kod_hasil' => $kod,
                    'perihal' => $perihal,
                    'jumlah' => $jumlah,
                    'approved' => false,
                    'approved_by' => '',
                    'approved_at' => '',
                ];
                doc_add_trail($p, 'Tambah item hasil', $kod . ' ' . money($jumlah));
                audit_log('Operasi: Tambah hasil program', $id);
                flash('success', 'Item hasil ditambah.');
                redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
            }
            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_program_approve_line':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('review');

            $id = (string)($_POST['id'] ?? '');
            $lineId = (string)($_POST['line_id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;
                $dept = strtoupper((string)($p['dept'] ?? ''));
                if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                    flash('danger', 'Akses ditolak.');
                    redirect(url('operasi/utama'));
                }
                if ((string)($p['status'] ?? '') !== 'Untuk Semakan') {
                    flash('warning', 'Kelulusan item bajet hanya ketika status Untuk Semakan.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }
                if (!isset($p['bajet_lines']) || !is_array($p['bajet_lines'])) $p['bajet_lines'] = [];
                foreach ($p['bajet_lines'] as &$ln) {
                    if ((string)($ln['id'] ?? '') !== $lineId) continue;
                    $ln['approved'] = true;
                    $ln['approved_by'] = current_user_name();
                    $ln['approved_at'] = system_datetime();
                    doc_add_trail($p, 'Sahkan item bajet', (string)($ln['kod_belanja'] ?? '') . ' (' . $lineId . ')');
                    audit_log('Operasi: Sahkan item bajet', $id . ':' . $lineId);
                    flash('success', 'Item bajet disahkan.');
                    redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
                }
                flash('danger', 'Item bajet tidak ditemui.');
                redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
            }
            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_program_approve_hasil_line':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('review');

            $id = (string)($_POST['id'] ?? '');
            $lineId = (string)($_POST['line_id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;
                $dept = strtoupper((string)($p['dept'] ?? ''));
                if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                    flash('danger', 'Akses ditolak.');
                    redirect(url('operasi/utama'));
                }
                if ((string)($p['status'] ?? '') !== 'Untuk Semakan') {
                    flash('warning', 'Kelulusan item hasil hanya ketika status Untuk Semakan.');
                    redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
                }
                if (!isset($p['hasil_lines']) || !is_array($p['hasil_lines'])) $p['hasil_lines'] = [];
                foreach ($p['hasil_lines'] as &$ln) {
                    if ((string)($ln['id'] ?? '') !== $lineId) continue;
                    $ln['approved'] = true;
                    $ln['approved_by'] = current_user_name();
                    $ln['approved_at'] = system_datetime();
                    doc_add_trail($p, 'Sahkan item hasil', (string)($ln['kod_hasil'] ?? '') . ' (' . $lineId . ')');
                    audit_log('Operasi: Sahkan item hasil', $id . ':' . $lineId);
                    flash('success', 'Item hasil disahkan.');
                    redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
                }
                flash('danger', 'Item hasil tidak ditemui.');
                redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
            }
            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_program_update_jangkaan':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('create');

            $id = (string)($_POST['id'] ?? '');
            $val = (float)($_POST['jangkaan_hasil'] ?? 0);
            if ($val < 0) $val = 0;
            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;
                $dept = strtoupper((string)($p['dept'] ?? ''));
                if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                    flash('danger', 'Akses ditolak.');
                    redirect(url('operasi/utama'));
                }
                if (!in_array((string)($p['status'] ?? 'Draf'), ['Draf','Ditolak'], true)) {
                    flash('warning', 'Jangkaan hasil hanya boleh dikemaskini ketika Draf/ Ditolak.');
                    redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
                }
                $p['jangkaan_hasil'] = $val;
                doc_add_trail($p, 'Kemaskini jangkaan hasil', 'RM' . money($val));
                audit_log('Operasi: Kemaskini jangkaan hasil', $id);
                flash('success', 'Jangkaan hasil dikemaskini.');
                redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
            }
            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_program_submit_review':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('create');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;
                $dept = strtoupper((string)($p['dept'] ?? ''));
                if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                    flash('danger', 'Akses ditolak.');
                    redirect(url('operasi/utama'));
                }
                if ((string)($p['status'] ?? '') !== 'Draf') {
                    flash('warning', 'Hanya program Draf boleh dihantar untuk semakan.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }
                $impl = (string)($p['implikasi_kewangan'] ?? 'Ada');
                if ($impl === 'Ada' && operasi_program_budget_total($p) <= 0) {
                    flash('danger', 'Sila tambah sekurang-kurangnya 1 item bajet sebelum hantar semakan (Implikasi: Ada).');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }
                $p['status'] = 'Untuk Semakan';
                doc_add_trail($p, 'Hantar untuk semakan', 'Draf → Untuk Semakan');
                audit_log('Operasi: Program hantar semakan', $id);
                flash('success', 'Program dihantar untuk semakan.');
                redirect(url('operasi/program_view', ['id' => $id]));
            }
            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_program_submit_approval':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('review');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;
                $dept = strtoupper((string)($p['dept'] ?? ''));
                if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                    flash('danger', 'Akses ditolak.');
                    redirect(url('operasi/utama'));
                }
                if ((string)($p['status'] ?? '') !== 'Untuk Semakan') {
                    flash('warning', 'Hanya program Untuk Semakan boleh dihantar untuk kelulusan.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }

                $impl = (string)($p['implikasi_kewangan'] ?? 'Ada');
                if ($impl === 'Ada') {
                    $lines = $p['bajet_lines'] ?? [];
                    if (!is_array($lines) || count($lines) === 0) {
                        flash('danger', 'Tiada item bajet. Sila tambah item bajet sebelum hantar kelulusan.');
                        redirect(url('operasi/program_view', ['id' => $id]));
                    }
                    foreach ($lines as $ln) {
                        if (empty($ln['approved'])) {
                            flash('danger', 'Sila sahkan semua item bajet (per item/line) sebelum hantar kelulusan.');
                            redirect(url('operasi/program_view', ['id' => $id]));
                        }
                    }

                    // Jika ada item hasil, ia juga perlu disahkan.
                    $hLines = $p['hasil_lines'] ?? [];
                    if (is_array($hLines) && count($hLines) > 0) {
                        foreach ($hLines as $ln) {
                            if (empty($ln['approved'])) {
                                flash('danger', 'Sila sahkan semua item hasil (per item/line) sebelum hantar kelulusan.');
                                redirect(url('operasi/program_view', ['id' => $id, 'tab' => 'bajet']));
                            }
                        }
                    }
                }
                $p['status'] = 'Untuk Kelulusan';
                $p['disemak_oleh'] = current_user_name();
                $p['disemak_pada'] = system_datetime();
                doc_add_trail($p, 'Disemak', 'Untuk Semakan → Untuk Kelulusan');
                audit_log('Operasi: Program disemak', $id);
                flash('success', 'Program disemak & dihantar kepada pelulus.');
                redirect(url('operasi/program_view', ['id' => $id]));
            }
            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_program_approve':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('approve');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;
                if ((string)($p['status'] ?? '') !== 'Untuk Kelulusan') {
                    flash('warning', 'Hanya program Untuk Kelulusan boleh diluluskan.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }
                $p['status'] = 'Diluluskan';
                $p['dilulus_oleh'] = current_user_name();
                $p['dilulus_pada'] = system_datetime();
                doc_add_trail($p, 'Diluluskan', 'Untuk Kelulusan → Diluluskan');
                audit_log('Operasi: Program diluluskan', $id);
                flash('success', 'Program diluluskan. Menunggu pos (Pegawai Pos).');
                redirect(url('operasi/program_view', ['id' => $id]));
            }
            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_program_post':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('post');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;
                if ((string)($p['status'] ?? '') !== 'Diluluskan') {
                    flash('warning', 'Hanya program Diluluskan boleh dipos.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }
                $p['status'] = 'Dipost';
                $p['dipos_oleh'] = current_user_name();
                $p['dipos_pada'] = system_datetime();
                doc_add_trail($p, 'Dipost', 'Diluluskan → Dipost');
                audit_log('Operasi: Program dipost', $id);
                system_log('Operasi: Program dipost', $id);
                flash('success', 'Program dipost. Bajet kini aktif untuk kawalan (mock).');
                redirect(url('operasi/program_view', ['id' => $id]));
            }
            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_program_reject':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('reject');

            $id = (string)($_POST['id'] ?? '');
            $sebab = trim((string)($_POST['sebab'] ?? ''));
            if ($sebab === '') {
                flash('danger', 'Sebab tolak diperlukan.');
                redirect(url('operasi/program_view', ['id' => $id]));
            }
            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;
                $st = (string)($p['status'] ?? '');
                if (!in_array($st, ['Untuk Semakan', 'Untuk Kelulusan'], true)) {
                    flash('warning', 'Hanya program Untuk Semakan/Untuk Kelulusan boleh ditolak.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }
                // Ketat ikut peringkat
                if ($st === 'Untuk Semakan' && current_user_role() !== 'Penyemak' && current_user_role() !== 'Admin Sistem') {
                    flash('danger', 'Hanya Penyemak boleh menolak pada peringkat semakan.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }
                if ($st === 'Untuk Kelulusan' && current_user_role() !== 'Pelulus' && current_user_role() !== 'Admin Sistem') {
                    flash('danger', 'Hanya Pelulus boleh menolak pada peringkat kelulusan.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }
                $p['status'] = 'Ditolak';
                $p['ditolak_oleh'] = current_user_name();
                $p['ditolak_pada'] = system_datetime();
                $p['ditolak_sebab'] = $sebab;
                doc_add_trail($p, 'Ditolak', 'Sebab: ' . $sebab);
                audit_log('Operasi: Program ditolak', $id);
                flash('success', 'Program ditolak.');
                redirect(url('operasi/program_view', ['id' => $id]));
            }
            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_program_reopen':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('create');

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;
                $dept = strtoupper((string)($p['dept'] ?? ''));
                if (!user_can_access_dept($dept) && current_user_role() !== 'Admin Sistem') {
                    flash('danger', 'Akses ditolak.');
                    redirect(url('operasi/utama'));
                }
                if ((string)($p['status'] ?? '') !== 'Ditolak') {
                    flash('warning', 'Hanya program Ditolak boleh dibuka semula.');
                    redirect(url('operasi/program_view', ['id' => $id]));
                }
                $p['status'] = 'Draf';
                doc_add_trail($p, 'Buka semula', 'Ditolak → Draf');
                audit_log('Operasi: Program buka semula', $id);
                flash('success', 'Program dibuka semula sebagai draf.');
                redirect(url('operasi/program_view', ['id' => $id]));
            }
            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));


        // =========================================================
        // Operasi PBT — Kebenaran Belanja (pra-Perolehan)
        // =========================================================
        case 'operasi_kb_submit':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('review'); // Penyemak (jabatan)

            $id = (string)($_POST['id'] ?? '');
            if ($id === '') {
                flash('danger', 'ID program tidak sah.');
                redirect(url('operasi/utama'));
            }

            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;

                $dept = strtoupper((string)($p['dept'] ?? ''));
                if (!user_can_access_dept($dept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
                    flash('danger', 'Akses ditolak.');
                    redirect(url('operasi/utama'));
                }

                if (!operasi_program_budget_ready($p)) {
                    flash('warning', 'Program belum layak untuk mohon kebenaran belanja. Pastikan bajet diluluskan & program sudah Dipost.');
                    redirect(url('operasi/kebenaran_belanja', ['dept' => $dept]));
                }

                $kb = operasi_program_kebenaran_status($p);
                if ($kb === 'Diluluskan' || $kb === 'Untuk Kelulusan') {
                    flash('info', 'Permohonan kebenaran belanja sudah wujud untuk program ini.');
                    redirect(url('operasi/kebenaran_belanja', ['dept' => $dept]));
                }

                $p['kb_status'] = 'Untuk Kelulusan';
                $p['kb_dimohon_oleh'] = current_user_name();
                $p['kb_dimohon_pada'] = system_datetime();
                $p['kb_oleh'] = '';
                $p['kb_catatan'] = '';
                $p['kb_dilulus_oleh'] = '';
                $p['kb_dilulus_pada'] = '';

                doc_add_trail($p, 'Mohon kebenaran belanja', 'Belum dimohon → Untuk Kelulusan');
                audit_log('Operasi: Mohon kebenaran belanja', $id);
                flash('success', 'Permohonan kebenaran belanja dihantar kepada pelulus (Majlis).');
                redirect(url('operasi/kebenaran_belanja', ['dept' => $dept]));
            }

            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_kb_approve':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('approve'); // Pelulus (majlis)

            $id = (string)($_POST['id'] ?? '');
            $oleh = trim((string)($_POST['oleh'] ?? ''));
            $catatan = trim((string)($_POST['catatan'] ?? ''));

            if ($id === '') {
                flash('danger', 'ID program tidak sah.');
                redirect(url('operasi/utama'));
            }
            if ($oleh === '') {
                flash('danger', 'Sila pilih "Kelulusan belanja oleh".');
                redirect(url('operasi/kebenaran_view', ['id' => $id]));
            }

            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;

                if (!operasi_program_budget_ready($p)) {
                    flash('warning', 'Program belum layak untuk kelulusan kebenaran belanja.');
                    redirect(url('operasi/kebenaran_view', ['id' => $id]));
                }

                $kb = operasi_program_kebenaran_status($p);
                if ($kb !== 'Untuk Kelulusan') {
                    flash('warning', 'Permohonan kebenaran belanja tidak berada pada status "Untuk Kelulusan".');
                    redirect(url('operasi/kebenaran_view', ['id' => $id]));
                }

                $p['kb_status'] = 'Diluluskan';
                $p['kb_oleh'] = $oleh;
                $p['kb_catatan'] = $catatan;
                $p['kb_dilulus_oleh'] = current_user_name();
                $p['kb_dilulus_pada'] = system_datetime();

                doc_add_trail($p, 'Kebenaran belanja diluluskan', 'Oleh: ' . $oleh);
                audit_log('Operasi: Kebenaran belanja diluluskan', $id);
                flash('success', 'Kebenaran belanja diluluskan. Tab Perolehan kini dibuka.');
                redirect(url('operasi/kebenaran_view', ['id' => $id]));
            }

            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'operasi_kb_reject':
            $_SESSION['active_module'] = 'Operasi PBT';
            ensure_can('approve'); // Pelulus (majlis)

            $id = (string)($_POST['id'] ?? '');
            $catatan = trim((string)($_POST['catatan'] ?? ''));

            if ($id === '') {
                flash('danger', 'ID program tidak sah.');
                redirect(url('operasi/utama'));
            }
            if ($catatan === '') {
                flash('danger', 'Catatan penolakan adalah wajib.');
                redirect(url('operasi/kebenaran_view', ['id' => $id]));
            }

            $t =& current_tenant();
            if (!isset($t['operasi_programs']) || !is_array($t['operasi_programs'])) $t['operasi_programs'] = [];
            foreach ($t['operasi_programs'] as &$p) {
                if ((string)($p['id'] ?? '') !== $id) continue;

                $kb = operasi_program_kebenaran_status($p);
                if ($kb !== 'Untuk Kelulusan') {
                    flash('warning', 'Permohonan kebenaran belanja tidak berada pada status "Untuk Kelulusan".');
                    redirect(url('operasi/kebenaran_view', ['id' => $id]));
                }

                $p['kb_status'] = 'Ditolak';
                $p['kb_catatan'] = $catatan;
                $p['kb_dilulus_oleh'] = current_user_name();
                $p['kb_dilulus_pada'] = system_datetime();

                doc_add_trail($p, 'Kebenaran belanja ditolak', 'Catatan: ' . $catatan);
                audit_log('Operasi: Kebenaran belanja ditolak', $id);
                flash('success', 'Kebenaran belanja ditolak.');
                redirect(url('operasi/kebenaran_view', ['id' => $id]));
            }

            flash('danger', 'Program tidak ditemui.');
            redirect(url('operasi/utama'));

        case 'add_licence':
            ensure_module('licensing');
            $_SESSION['active_module'] = 'Lesen & Permit';

            $pemohon = trim((string)($_POST['pemohon'] ?? ''));
            $jenis = trim((string)($_POST['jenis'] ?? ''));
            if ($pemohon === '' || $jenis === '') {
                flash('danger', 'Sila isi Pemohon dan Jenis Lesen.');
                redirect(url('operasi/lesen'));
            }

            if (current_user_role() !== 'Penyedia' && current_user_role() !== 'Admin Sistem') {
                flash('warning', 'Untuk demo workflow: hanya Penyedia boleh daftar permohonan. Tukar profil di bar atas.');
                redirect(url('operasi/lesen'));
            }

            $t =& current_tenant();
            $ruj = 'L-' . date('Y') . '-' . str_pad((string)(count($t['licences']) + 1), 4, '0', STR_PAD_LEFT);

            $jumlah = (float)str_replace(',', '', (string)($_POST['jumlah'] ?? '250'));
            if ($jumlah <= 0) $jumlah = 250.00;

            $doc = [
                'ruj' => $ruj,
                'pemohon' => $pemohon,
                'jenis' => $jenis,
                'tarikh' => (string)($_POST['tarikh'] ?? system_date()),
                'jabatan' => (string)($_POST['jabatan'] ?? 'LIS'),
                'lokasi' => (string)($_POST['lokasi'] ?? 'HQ'),
                'jumlah' => $jumlah,
                'status' => 'Draf',
                'disedia_oleh' => current_user_name(),
                'disedia_pada' => now_iso(),
                'disemak_oleh' => '',
                'disemak_pada' => '',
                'dilulus_oleh' => '',
                'dilulus_pada' => '',
                'dipos_oleh' => '',
                'dipos_pada' => '',
                'ditolak_oleh' => '',
                'ditolak_pada' => '',
                'ditolak_sebab' => '',
                'trail' => [],
            ];
            doc_add_trail($doc, 'Cipta permohonan', 'Jenis: ' . $jenis);

            $t['licences'][] = $doc;

            audit_log('Tambah permohonan lesen', $ruj);
            flash('success', 'Permohonan lesen ditambah.');
            redirect(url('operasi/lesen_view', ['id' => $ruj]));

        case 'licence_submit_review':
            ensure_module('licensing');
            $_SESSION['active_module'] = 'Lesen & Permit';

            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh hantar untuk semakan.');
                redirect(url('operasi/lesen'));
            }

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            foreach ($t['licences'] as &$l) {
                if (($l['ruj'] ?? '') === $id) {
                    if (!in_array($l['status'], ['Draf', 'Ditolak'], true)) {
                        flash('warning', 'Status semasa tidak membenarkan hantar semula.');
                        redirect(url('operasi/lesen_view', ['id' => $id]));
                    }
                    $l['status'] = 'Untuk Semakan';
                    $l['ditolak_oleh'] = '';
                    $l['ditolak_pada'] = '';
                    $l['ditolak_sebab'] = '';
                    doc_add_trail($l, 'Hantar untuk semakan', 'Status: Untuk Semakan');
                    audit_log('Hantar permohonan lesen untuk semakan', $id);
                    flash('success', 'Permohonan dihantar untuk semakan.');
                    redirect(url('operasi/lesen_view', ['id' => $id]));
                }
            }
            flash('danger', 'Rekod tidak ditemui.');
            redirect(url('operasi/lesen'));

        case 'licence_submit_approval':
            ensure_module('licensing');
            $_SESSION['active_module'] = 'Lesen & Permit';

            if (!in_array(current_user_role(), ['Penyemak', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyemak boleh hantar untuk kelulusan.');
                redirect(url('operasi/lesen'));
            }

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            foreach ($t['licences'] as &$l) {
                if (($l['ruj'] ?? '') === $id) {
                    if (($l['status'] ?? '') !== 'Untuk Semakan') {
                        flash('warning', 'Permohonan ini bukan dalam status Untuk Semakan.');
                        redirect(url('operasi/lesen_view', ['id' => $id]));
                    }
                    $l['status'] = 'Untuk Kelulusan';
                    $l['disemak_oleh'] = current_user_name();
                    $l['disemak_pada'] = now_iso();
                    doc_add_trail($l, 'Sahkan & hantar untuk kelulusan', 'Status: Untuk Kelulusan');
                    audit_log('Sahkan permohonan lesen', $id);
                    flash('success', 'Permohonan dihantar kepada Pelulus.');
                    redirect(url('operasi/lesen_view', ['id' => $id]));
                }
            }
            flash('danger', 'Rekod tidak ditemui.');
            redirect(url('operasi/lesen'));

        case 'licence_approve':
            ensure_module('licensing');
            $_SESSION['active_module'] = 'Lesen & Permit';

            if (!in_array(current_user_role(), ['Pelulus', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Pelulus boleh meluluskan.');
                redirect(url('operasi/lesen'));
            }

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            foreach ($t['licences'] as &$l) {
                if (($l['ruj'] ?? '') === $id) {
                    if (($l['status'] ?? '') !== 'Untuk Kelulusan') {
                        flash('warning', 'Permohonan ini bukan dalam status Untuk Kelulusan.');
                        redirect(url('operasi/lesen_view', ['id' => $id]));
                    }
                    $l['status'] = 'Diluluskan';
                    $l['dilulus_oleh'] = current_user_name();
                    $l['dilulus_pada'] = now_iso();
                    doc_add_trail($l, 'Lulus', 'Status: Diluluskan');
                    audit_log('Lulus permohonan lesen', $id);
                    flash('success', 'Permohonan diluluskan.');
                    redirect(url('operasi/lesen_view', ['id' => $id]));
                }
            }
            flash('danger', 'Rekod tidak ditemui.');
            redirect(url('operasi/lesen'));

        case 'licence_post':
            ensure_module('licensing');
            $_SESSION['active_module'] = 'Lesen & Permit';

            if (!in_array(current_user_role(), ['Pelulus', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Pelulus boleh pos rekod.');
                redirect(url('operasi/lesen'));
            }

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            foreach ($t['licences'] as &$l) {
                if (($l['ruj'] ?? '') === $id) {
                    if (($l['status'] ?? '') !== 'Diluluskan') {
                        flash('warning', 'Hanya rekod Diluluskan boleh dipos.');
                        redirect(url('operasi/lesen_view', ['id' => $id]));
                    }
                    $l['status'] = 'Dipost';
                    $l['dipos_oleh'] = current_user_name();
                    $l['dipos_pada'] = now_iso();
                    doc_add_trail($l, 'Pos (jana AR)', 'Status: Dipost');

                    // Mock: auto-jana invois AR
                    $arId = 'AR-' . date('Y') . '-' . str_pad((string)(count($t['ar_invoices'] ?? []) + 1), 4, '0', STR_PAD_LEFT);
                    $t['ar_invoices'][] = [
                        'id' => $arId,
                        'tarikh' => system_date(),
                        'penghutang' => $l['pemohon'] ?? '-',
                        'perihal' => 'Fi ' . ($l['jenis'] ?? 'Lesen'),
                        'jumlah' => (float)($l['jumlah'] ?? 0),
                        'baki' => (float)($l['jumlah'] ?? 0),
                        'due' => date('Y-m-d', strtotime(system_date() . ' +30 days')),
                        'status' => 'Terbuka',
                        'sumber' => $id,
                    ];

                    audit_log('Pos permohonan lesen', $id);
                    flash('success', 'Rekod dipos. Invois AR dijana (mock): ' . $arId);
                    redirect(url('operasi/lesen_view', ['id' => $id]));
                }
            }
            flash('danger', 'Rekod tidak ditemui.');
            redirect(url('operasi/lesen'));

        case 'licence_reject':
            ensure_module('licensing');
            $_SESSION['active_module'] = 'Lesen & Permit';

            $role = current_user_role();
            if (!in_array($role, ['Penyemak', 'Pelulus', 'Admin Sistem'], true)) {
                flash('danger', 'Anda tiada kebenaran untuk menolak rekod.');
                redirect(url('operasi/lesen'));
            }

            $id = (string)($_POST['id'] ?? '');
            $sebab = trim((string)($_POST['sebab'] ?? ''));
            if ($sebab === '') $sebab = '—';

            $t =& current_tenant();
            foreach ($t['licences'] as &$l) {
                if (($l['ruj'] ?? '') === $id) {
                    if (!in_array($l['status'], ['Untuk Semakan', 'Untuk Kelulusan'], true)) {
                        flash('warning', 'Rekod ini tidak berada dalam status yang boleh ditolak.');
                        redirect(url('operasi/lesen_view', ['id' => $id]));
                    }
                    $l['status'] = 'Ditolak';
                    $l['ditolak_oleh'] = current_user_name();
                    $l['ditolak_pada'] = now_iso();
                    $l['ditolak_sebab'] = $sebab;
                    doc_add_trail($l, 'Tolak', $sebab);
                    audit_log('Tolak permohonan lesen', $id);
                    flash('success', 'Permohonan ditolak.');
                    redirect(url('operasi/lesen_view', ['id' => $id]));
                }
            }
            flash('danger', 'Rekod tidak ditemui.');
            redirect(url('operasi/lesen'));

        case 'licence_reopen':
            ensure_module('licensing');
            $_SESSION['active_module'] = 'Lesen & Permit';

            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh buka semula rekod ditolak.');
                redirect(url('operasi/lesen'));
            }

            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            foreach ($t['licences'] as &$l) {
                if (($l['ruj'] ?? '') === $id) {
                    if (($l['status'] ?? '') !== 'Ditolak') {
                        flash('warning', 'Hanya status Ditolak boleh dibuka semula.');
                        redirect(url('operasi/lesen_view', ['id' => $id]));
                    }
                    $l['status'] = 'Draf';
                    doc_add_trail($l, 'Buka semula sebagai draf');
                    audit_log('Buka semula permohonan lesen', $id);
                    flash('success', 'Rekod dibuka semula sebagai draf.');
                    redirect(url('operasi/lesen_view', ['id' => $id]));
                }
            }
            flash('danger', 'Rekod tidak ditemui.');
            redirect(url('operasi/lesen'));

        case 'add_enforcement':
            ensure_module('enforcement');
            $_SESSION['active_module'] = 'Penguatkuasaan';

            $lokasi = trim((string)($_POST['lokasi'] ?? ''));
            $jenis = trim((string)($_POST['jenis'] ?? ''));
            if ($lokasi === '' || $jenis === '') {
                flash('danger', 'Sila isi Lokasi dan Jenis Tindakan.');
                redirect(url('operasi/penguatkuasaan'));
            }
            $t =& current_tenant();
            $ruj = 'E-' . date('Y') . '-' . str_pad((string)(count($t['enforcement_cases']) + 1), 4, '0', STR_PAD_LEFT);
            $t['enforcement_cases'][] = ['ruj' => $ruj, 'lokasi' => $lokasi, 'jenis' => $jenis, 'status' => 'Dibuka'];
            audit_log('Tambah kes penguatkuasaan', $ruj);
            flash('success', 'Kes penguatkuasaan ditambah.');
            redirect(url('operasi/penguatkuasaan'));

        // =============================
        // Fasa 2 – Kewangan Teras (mock)
        // =============================

        case 'cash_add_receipt':
            ensure_module('cash');
            $_SESSION['active_module'] = 'Buku Tunai';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh daftar resit.');
                redirect(url('cash/worklist'));
            }
            $tarikh = (string)($_POST['tarikh'] ?? system_date());
            $pembayar = trim((string)($_POST['pembayar'] ?? ''));
            $kaedah = (string)($_POST['kaedah'] ?? 'EFT');
            $jumlah = (float)str_replace(',', '', (string)($_POST['jumlah'] ?? '0'));
            $programId = trim((string)($_POST['program_id'] ?? ''));
            $programTitle = '';
            if ($programId !== '') {
                $p = operasi_program_get($programId);
                if ($p) {
                    $pDept = strtoupper((string)($p['dept'] ?? ''));
                    if (!user_can_access_dept($pDept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
                        flash('danger', 'Akses ditolak: program di luar jabatan anda.');
                        redirect(url('cash/worklist'));
                    }
                    $programTitle = (string)($p['tajuk'] ?? '');
                    // Gating: transaksi program hanya selepas perolehan/anugerah dipost.
                    guard_program_transaksi($programId);
                }
            }
            if ($pembayar === '' || $jumlah <= 0) {
                flash('danger', 'Sila isi Pembayar dan Jumlah.');
                redirect(url('cash/worklist'));
            }
            $t =& current_tenant();
            $id = 'RC-' . date('Y') . '-' . str_pad((string)(count($t['cashbook']['transactions'] ?? []) + 1), 4, '0', STR_PAD_LEFT);
            $t['cashbook']['transactions'][] = [
                'id' => $id,
                'tarikh' => $tarikh,
                'jenis' => 'Resit',
                'pembayar' => $pembayar,
                'kaedah' => $kaedah,
                'jumlah' => $jumlah,
                'status' => 'Draf',
                'program_id' => $programId,
                'program_title' => $programTitle,
            ];
            audit_log('Tambah resit', $id);
            flash('success', 'Resit ditambah: ' . $id);
            $ret = (string)($_POST['return_to'] ?? '');
            if ($ret !== '' && strpos($ret, 'index.php') === 0) redirect($ret);
            redirect(url('cash/worklist'));

        case 'cash_add_payment':
            ensure_module('cash');
            $_SESSION['active_module'] = 'Buku Tunai';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh daftar pembayaran.');
                redirect(url('cash/worklist'));
            }
            $tarikh = (string)($_POST['tarikh'] ?? system_date());
            $pembekal = trim((string)($_POST['pembekal'] ?? ''));
            $kaedah = (string)($_POST['kaedah'] ?? 'EFT');
            $jumlah = (float)str_replace(',', '', (string)($_POST['jumlah'] ?? '0'));
            $programId = trim((string)($_POST['program_id'] ?? ''));
            $programTitle = '';
            if ($programId !== '') {
                $p = operasi_program_get($programId);
                if ($p) {
                    $pDept = strtoupper((string)($p['dept'] ?? ''));
                    if (!user_can_access_dept($pDept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
                        flash('danger', 'Akses ditolak: program di luar jabatan anda.');
                        redirect(url('cash/worklist'));
                    }
                    $programTitle = (string)($p['tajuk'] ?? '');
                    // Gating: transaksi program hanya selepas perolehan/anugerah dipost.
                    guard_program_transaksi($programId);
                }
            }
            if ($pembekal === '' || $jumlah <= 0) {
                flash('danger', 'Sila isi Pembekal dan Jumlah.');
                redirect(url('cash/worklist'));
            }
            $t =& current_tenant();
            $id = 'PY-' . date('Y') . '-' . str_pad((string)(count($t['cashbook']['transactions'] ?? []) + 1), 4, '0', STR_PAD_LEFT);
            $t['cashbook']['transactions'][] = [
                'id' => $id,
                'tarikh' => $tarikh,
                'jenis' => 'Pembayaran',
                'pembayar' => $pembekal,
                'kaedah' => $kaedah,
                'jumlah' => $jumlah,
                'status' => 'Draf',
                'program_id' => $programId,
                'program_title' => $programTitle,
            ];
            audit_log('Tambah pembayaran', $id);
            flash('success', 'Pembayaran ditambah: ' . $id);
            $ret = (string)($_POST['return_to'] ?? '');
            if ($ret !== '' && strpos($ret, 'index.php') === 0) redirect($ret);
            redirect(url('cash/worklist'));

        case 'cash_post_tx':
            ensure_module('cash');
            $_SESSION['active_module'] = 'Buku Tunai';
            if (!in_array(current_user_role(), ['Pelulus', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Pelulus boleh pos transaksi buku tunai.');
                redirect(url('cash/worklist'));
            }
            $id = (string)($_POST['id'] ?? '');
            $t =& current_tenant();
            foreach (($t['cashbook']['transactions'] ?? []) as &$tx) {
                if (($tx['id'] ?? '') === $id) {
                    $tx['status'] = 'Dipost';
                    audit_log('Pos transaksi buku tunai', $id);
                    flash('success', 'Transaksi dipos: ' . $id);
                    redirect(url('cash/worklist'));
                }
            }
            flash('danger', 'Transaksi tidak ditemui.');
            redirect(url('cash/worklist'));

        case 'ar_add_invoice':
            ensure_module('ar');
            $_SESSION['active_module'] = 'Akaun Belum Terima';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh tambah invois AR.');
                redirect(url('ar/worklist'));
            }
            $tarikh = (string)($_POST['tarikh'] ?? system_date());
            $penghutang = trim((string)($_POST['penghutang'] ?? ''));
            $perihal = trim((string)($_POST['perihal'] ?? ''));
            $jumlah = (float)str_replace(',', '', (string)($_POST['jumlah'] ?? '0'));
            $due = (string)($_POST['due'] ?? date('Y-m-d', strtotime(system_date() . ' +30 days')));
            if ($penghutang === '' || $perihal === '' || $jumlah <= 0) {
                flash('danger', 'Sila lengkapkan Penghutang/Perihal/Jumlah.');
                redirect(url('ar/worklist'));
            }
            $t =& current_tenant();
            $id = 'AR-' . date('Y') . '-' . str_pad((string)(count($t['ar_invoices'] ?? []) + 1), 4, '0', STR_PAD_LEFT);
            $t['ar_invoices'][] = ['id' => $id, 'tarikh' => $tarikh, 'penghutang' => $penghutang, 'perihal' => $perihal, 'jumlah' => $jumlah, 'baki' => $jumlah, 'due' => $due, 'status' => 'Terbuka'];
            audit_log('Tambah invois AR', $id);
            flash('success', 'Invois AR ditambah: ' . $id);
            redirect(url('ar/worklist'));

        case 'ap_add_bill':
            ensure_module('ap');
            $_SESSION['active_module'] = 'Akaun Belum Bayar';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh tambah bil AP.');
                redirect(url('ap/worklist'));
            }
            $tarikh = (string)($_POST['tarikh'] ?? system_date());
            $pembekal = trim((string)($_POST['pembekal'] ?? ''));
            $perihal = trim((string)($_POST['perihal'] ?? ''));
            $jumlah = (float)str_replace(',', '', (string)($_POST['jumlah'] ?? '0'));
            $due = (string)($_POST['due'] ?? date('Y-m-d', strtotime(system_date() . ' +14 days')));
            if ($pembekal === '' || $perihal === '' || $jumlah <= 0) {
                flash('danger', 'Sila lengkapkan Pembekal/Perihal/Jumlah.');
                redirect(url('ap/worklist'));
            }
            $t =& current_tenant();
            $id = 'AP-' . date('Y') . '-' . str_pad((string)(count($t['ap_bills'] ?? []) + 1), 4, '0', STR_PAD_LEFT);
            $t['ap_bills'][] = ['id' => $id, 'tarikh' => $tarikh, 'pembekal' => $pembekal, 'perihal' => $perihal, 'jumlah' => $jumlah, 'baki' => $jumlah, 'due' => $due, 'status' => 'Terbuka'];
            audit_log('Tambah bil AP', $id);
            flash('success', 'Bil AP ditambah: ' . $id);
            redirect(url('ap/worklist'));

        
case 'bank_upload_statement':
            ensure_module('bank');
            $_SESSION['active_module'] = 'Bank';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh muat naik penyata bank.');
                redirect(url('bank/recon'));
            }

            $filename = trim((string)($_POST['filename'] ?? ''));
            $dateFrom = (string)($_POST['date_from'] ?? date('Y-m-01'));
            $dateTo = (string)($_POST['date_to'] ?? date('Y-m-t'));

            $t =& current_tenant();
            if (!isset($t['bank_statements']) || !is_array($t['bank_statements'])) $t['bank_statements'] = [];

            $rows = [];

            // Jika ada fail sebenar, parse CSV; jika tiada, jana data mock.
            if (isset($_FILES['statement']) && ($_FILES['statement']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $tmp = (string)($_FILES['statement']['tmp_name'] ?? '');
                $filename = $filename !== '' ? $filename : (string)($_FILES['statement']['name'] ?? 'statement.csv');

                if ($tmp !== '' && is_uploaded_file($tmp)) {
                    if (($fh = fopen($tmp, 'r')) !== false) {
                        $head = fgetcsv($fh); // header
                        while (($r = fgetcsv($fh)) !== false) {
                            // expects: date, desc, amount
                            $rows[] = [
                                'date' => (string)($r[0] ?? ''),
                                'desc' => (string)($r[1] ?? ''),
                                'amount' => (float)($r[2] ?? 0),
                            ];
                        }
                        fclose($fh);
                    }
                }
            }

            if (empty($rows)) {
                $filename = $filename !== '' ? $filename : 'statement_mock.csv';
                $fromTs = strtotime($dateFrom) ?: strtotime(date('Y-m-01'));
                $toTs = strtotime($dateTo) ?: strtotime(date('Y-m-t'));
                if ($toTs < $fromTs) { $tmp = $fromTs; $fromTs = $toTs; $toTs = $tmp; }

                $descPool = ['JomPAY', 'FPX', 'Cek', 'EFT In', 'EFT Out', 'Auto Debit', 'Bank Charges', 'Tunai'];
                for ($i=0; $i<20; $i++) {
                    $d = date('Y-m-d', rand($fromTs, $toTs));
                    $desc = $descPool[array_rand($descPool)] . ' #' . rand(1000,9999);
                    $amt = round(rand(50, 5000) + (rand(0,99) / 100), 2);
                    if (rand(0,1) === 0) $amt = -$amt;
                    $rows[] = ['date' => $d, 'desc' => $desc, 'amount' => $amt];
                }
            }

            $id = next_running_id('BSTMT-', $t['bank_statements'], 4);
            $stmt = [
                'id' => $id,
                'filename' => $filename,
                'from' => $dateFrom,
                'to' => $dateTo,
                'rows' => $rows,
                'created_at' => system_date(),
            ];

            $t['bank_statements'][] = $stmt;
            audit_log('Bank: muat naik penyata', $id);
            flash('success', 'Penyata diterima (mock): ' . $id);
            redirect(url('bank/recon', ['id' => $id]));

        case 'bank_match_row':
            ensure_module('bank');
            $_SESSION['active_module'] = 'Bank';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh padankan transaksi.');
                redirect(url('bank/recon'));
            }

            $stmtId = (string)($_POST['statement_id'] ?? '');
            $rowIndex = (int)($_POST['row_index'] ?? -1);
            $txId = (string)($_POST['tx_id'] ?? '');

            $t =& current_tenant();
            if (!isset($t['bank_statements']) || !is_array($t['bank_statements'])) $t['bank_statements'] = [];

            // validate tx exists
            $txList = $t['cashbook']['transactions'] ?? [];
            $tx = null;
            foreach ($txList as $x) {
                if ((string)($x['id'] ?? '') === $txId) { $tx = $x; break; }
            }
            if (!$tx || (string)($tx['status'] ?? '') !== 'Dipost') {
                flash('danger', 'Transaksi Cashbook tidak sah / belum Dipost.');
                redirect(url('bank/recon', ['id' => $stmtId]));
            }

            foreach ($t['bank_statements'] as $si => $s) {
                if ((string)($s['id'] ?? '') !== $stmtId) continue;
                $rows = $s['rows'] ?? [];
                if (!is_array($rows) || !isset($rows[$rowIndex])) {
                    flash('danger', 'Baris penyata tidak sah.');
                    redirect(url('bank/recon', ['id' => $stmtId]));
                }

                $rows[$rowIndex]['matched_tx'] = $txId;
                $rows[$rowIndex]['matched_at'] = system_date();
                $rows[$rowIndex]['matched_by'] = current_user_name();

                $s['rows'] = $rows;
                $t['bank_statements'][$si] = $s;

                audit_log('Bank: padan manual', $stmtId . ' row ' . $rowIndex . ' → ' . $txId);
                flash('success', 'Padanan disimpan.');
                redirect(url('bank/recon', ['id' => $stmtId]));
            }

            flash('danger', 'Penyata tidak ditemui.');
            redirect(url('bank/recon'));

        case 'bank_unmatch_row':
            ensure_module('bank');
            $_SESSION['active_module'] = 'Bank';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh nyahpadan.');
                redirect(url('bank/recon'));
            }

            $stmtId = (string)($_POST['statement_id'] ?? '');
            $rowIndex = (int)($_POST['row_index'] ?? -1);

            $t =& current_tenant();
            if (!isset($t['bank_statements']) || !is_array($t['bank_statements'])) $t['bank_statements'] = [];

            foreach ($t['bank_statements'] as $si => $s) {
                if ((string)($s['id'] ?? '') !== $stmtId) continue;
                $rows = $s['rows'] ?? [];
                if (!is_array($rows) || !isset($rows[$rowIndex])) {
                    flash('danger', 'Baris penyata tidak sah.');
                    redirect(url('bank/recon', ['id' => $stmtId]));
                }

                unset($rows[$rowIndex]['matched_tx'], $rows[$rowIndex]['matched_at'], $rows[$rowIndex]['matched_by']);
                $s['rows'] = $rows;
                $t['bank_statements'][$si] = $s;

                audit_log('Bank: nyahpadan', $stmtId . ' row ' . $rowIndex);
                flash('success', 'Padanan dibuang.');
                redirect(url('bank/recon', ['id' => $stmtId]));
            }

            flash('danger', 'Penyata tidak ditemui.');
            redirect(url('bank/recon'));

        case 'bank_auto_match':
            ensure_module('bank');
            $_SESSION['active_module'] = 'Bank';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh auto-match.');
                redirect(url('bank/recon'));
            }

            $stmtId = (string)($_POST['statement_id'] ?? '');
            $t =& current_tenant();
            if (!isset($t['bank_statements']) || !is_array($t['bank_statements'])) $t['bank_statements'] = [];

            $txList = $t['cashbook']['transactions'] ?? [];
            $txList = array_values(array_filter($txList, fn($x) => (string)($x['status'] ?? '') === 'Dipost'));

            $matchedCount = 0;

            foreach ($t['bank_statements'] as $si => $s) {
                if ((string)($s['id'] ?? '') !== $stmtId) continue;

                $rows = $s['rows'] ?? [];
                if (!is_array($rows)) $rows = [];

                $usedTx = [];
                foreach ($rows as $r) {
                    if (!empty($r['matched_tx'])) $usedTx[(string)$r['matched_tx']] = true;
                }

                foreach ($rows as $ri => $r) {
                    if (!empty($r['matched_tx'])) continue;

                    $amt = (float)($r['amount'] ?? 0);
                    if (abs($amt) < 0.005) continue;

                    $wantJenis = $amt >= 0 ? 'Resit' : 'Pembayaran';
                    $wantAmt = abs($amt);
                    $rDate = (string)($r['date'] ?? '');

                    $best = null;
                    $bestScore = 999999;

                    foreach ($txList as $tx) {
                        $txId = (string)($tx['id'] ?? '');
                        if (isset($usedTx[$txId])) continue;

                        $jenis = (string)($tx['jenis'] ?? '');
                        if ($jenis !== $wantJenis) continue;

                        $txAmt = (float)($tx['jumlah'] ?? 0);
                        if (abs($txAmt - $wantAmt) > 0.01) continue;

                        $txDate = (string)($tx['tarikh'] ?? '');
                        $d1 = strtotime($rDate) ?: 0;
                        $d2 = strtotime($txDate) ?: 0;
                        $dayDiff = $d1 && $d2 ? abs((int)(($d1 - $d2) / 86400)) : 999;
                        if ($dayDiff > 2) continue;

                        // score: date diff first, then lex id
                        $score = $dayDiff * 1000;
                        if ($score < $bestScore) { $bestScore = $score; $best = $tx; }
                    }

                    if ($best) {
                        $txId = (string)($best['id'] ?? '');
                        $rows[$ri]['matched_tx'] = $txId;
                        $rows[$ri]['matched_at'] = system_date();
                        $rows[$ri]['matched_by'] = current_user_name();
                        $usedTx[$txId] = true;
                        $matchedCount++;
                    }
                }

                $s['rows'] = $rows;
                $t['bank_statements'][$si] = $s;

                audit_log('Bank: auto-match', $stmtId . ' matched ' . $matchedCount);
                flash('success', 'Auto-match siap. Bil padan: ' . $matchedCount);
                redirect(url('bank/recon', ['id' => $stmtId]));
            }

            flash('danger', 'Penyata tidak ditemui.');
            redirect(url('bank/recon'));

case 'procurement_add_pr':
    ensure_module('procurement');
    ensure_can('create');
    $_SESSION['active_module'] = 'Perolehan';

    $t =& current_tenant();
    if (!isset($t['procurement_pr']) || !is_array($t['procurement_pr'])) $t['procurement_pr'] = [];

    $year = substr(system_date(), 0, 4);
    $prefix = 'PR-' . $year . '-';
    $id = next_running_id($prefix, $t['procurement_pr']);

    $tarikh = (string)($_POST['tarikh'] ?? system_date());
    $jenis = trim((string)($_POST['jenis'] ?? 'Bekalan'));
    $perihal = trim((string)($_POST['perihal'] ?? ''));
    $jumlah = (float)($_POST['jumlah'] ?? 0);

    // Jenis Perolehan (auto-suggest ikut ambang master)
    $jenisPerolehan = trim((string)($_POST['jenis_perolehan'] ?? ''));

    // Dimensi PR (KW/Jabatan/Projek/Lokasi).
    // Jika PR dipautkan kepada Program Operasi, dimensi akan dibawa terus daripada program.
    $dim = [
        'kw' => (string)($_POST['kw'] ?? ''),
        'jabatan' => (string)($_POST['jabatan'] ?? ''),
        'projek' => (string)($_POST['projek'] ?? ''),
        'lokasi' => (string)($_POST['lokasi'] ?? ''),
    ];

    // Opsyenal: pautkan PR kepada Program Operasi (PERB)
    $programId = trim((string)($_POST['program_id'] ?? ''));
    $budgetCheck = ['flag' => false, 'baki' => null, 'lebihan' => null, 'mesej' => ''];
    $programTitle = '';
    $dimSource = 'manual';
    if ($programId !== '') {
        $p = operasi_program_get($programId);
        if (!$p) {
            flash('danger', 'Program tidak ditemui.');
            redirect(url('procurement/worklist'));
        }
        $pDept = strtoupper((string)($p['dept'] ?? ''));
        if (!user_can_access_dept($pDept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
            flash('danger', 'Akses ditolak: program di luar jabatan anda.');
            redirect(url('procurement/worklist'));
        }
        $programTitle = (string)($p['tajuk'] ?? '');

        // Gating: PR Program hanya selepas bajet disahkan (per line) + Kebenaran Belanja Diluluskan.
        guard_program_perolehan($programId);

        // Bawa dimensi terus dari program (ikut permintaan: dimensi tidak perlu diisi semula).
        $pDim = $p['dimensi'] ?? [];
        if (is_array($pDim)) {
            $dim = array_merge($dim, [
                'kw' => (string)($pDim['kw'] ?? ''),
                'jabatan' => (string)($pDim['jabatan'] ?? ''),
                'projek' => (string)($pDim['projek'] ?? ''),
                'lokasi' => (string)($pDim['lokasi'] ?? ''),
            ]);
            $dimSource = 'program';
        }

        $baki = (float)operasi_program_remaining($programId);
        if ($jumlah > $baki) {
            $budgetCheck['flag'] = true;
            $budgetCheck['baki'] = $baki;
            $budgetCheck['lebihan'] = $jumlah - $baki;
            $budgetCheck['mesej'] = 'Jumlah PR melebihi baki bajet program.';
        }
    }

    if ($perihal === '' || $jumlah <= 0) {
        flash('danger', 'Sila lengkapkan Perihal dan Jumlah.');
        redirect(url('procurement/worklist'));
    }

    // Auto-cadang jika kosong
    $saran = suggest_jenis_perolehan($jumlah);
    if ($jenisPerolehan === '' && $saran !== '') {
        $jenisPerolehan = $saran;
    }

    $doc = [
        'id' => $id,
        'tarikh' => $tarikh,
        'jenis' => $jenis,
        'jenis_perolehan' => $jenisPerolehan,
        'jenis_perolehan_saranan' => $saran,
        'perihal' => $perihal,
        'jumlah' => $jumlah,
        'dimensi' => $dim,
        'dimensi_source' => $dimSource,
        'program_id' => $programId,
        'program_title' => $programTitle,
        'budget_check' => $budgetCheck,
        'status' => 'Draf',
        'disedia_oleh' => current_user_name(),
        'disedia_pada' => now_iso(),
        'trail' => [],
    ];
    doc_add_trail($doc, 'Draf dicipta', $id);

    if ($programId !== '') {
        $note = 'Program: ' . $programId . ($programTitle !== '' ? (' • ' . $programTitle) : '');
        if ($budgetCheck['flag']) {
            $note .= ' • OVER BAJET (baki: RM' . money((float)$budgetCheck['baki']) . ')';
        }
        doc_add_trail($doc, 'Paut ke program', $note);

        if ($dimSource === 'program') {
            $dmsg = 'KW=' . ($dim['kw'] ?? '-') . ', Jab=' . ($dim['jabatan'] ?? '-') . ', Projek=' . ($dim['projek'] ?? '-') . ', Lokasi=' . ($dim['lokasi'] ?? '-');
            doc_add_trail($doc, 'Dimensi dibawa dari program', $dmsg);
        }
    }
    $t['procurement_pr'][] = $doc;

    audit_log('Cipta PR (Draf)', $id);
    system_log('Cipta PR', $id);
    if ($budgetCheck['flag']) {
        flash('warning', 'PR dicipta tetapi melebihi baki bajet program. Anda tidak boleh hantar untuk semakan sehingga bajet mencukupi.');
    } else {
        flash('success', 'PR dicipta: ' . $id);
    }
    redirect(url('procurement/view', ['id' => $id]));

case 'procurement_submit_review':
    ensure_module('procurement');
    ensure_can('create');
    $_SESSION['active_module'] = 'Perolehan';

    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['procurement_pr'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Draf') {
                flash('warning', 'Hanya PR berstatus Draf boleh dihantar untuk semakan.');
                redirect(url('procurement/view', ['id' => $id]));
            }

            // Kawalan bajet program (mock): semak semula baki semasa.
            $programId = (string)($d['program_id'] ?? '');
            if ($programId !== '') {
                $bakiNow = (float)operasi_program_remaining($programId);
                if ($bakiNow < 0) {
                    $d['budget_check'] = [
                        'flag' => true,
                        'baki' => $bakiNow,
                        'lebihan' => abs($bakiNow),
                        'mesej' => 'Jumlah PR melebihi baki bajet program (selepas komitmen).',
                    ];
                    flash('danger', 'Tidak boleh hantar semakan: PR melebihi baki bajet program.');
                    redirect(url('procurement/view', ['id' => $id]));
                }
                // clear flag jika sudah ok
                $d['budget_check'] = ['flag' => false, 'baki' => $bakiNow, 'lebihan' => null, 'mesej' => ''];
            }

            $d['status'] = 'Untuk Semakan';
            doc_add_trail($d, 'Hantar untuk semakan', 'Draf → Untuk Semakan');
            audit_log('PR dihantar untuk semakan', $id);
            flash('success', 'PR dihantar untuk semakan.');
            redirect(url('procurement/view', ['id' => $id]));
        }
    }
    flash('danger', 'PR tidak ditemui.');
    redirect(url('procurement/worklist'));

case 'procurement_submit_approval':
    ensure_module('procurement');
    ensure_can('review');
    $_SESSION['active_module'] = 'Perolehan';

    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['procurement_pr'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Semakan') {
                flash('warning', 'Hanya PR Untuk Semakan boleh dihantar untuk kelulusan.');
                redirect(url('procurement/view', ['id' => $id]));
            }
            $d['status'] = 'Untuk Kelulusan';
            $d['disemak_oleh'] = current_user_name();
            $d['disemak_pada'] = now_iso();
            doc_add_trail($d, 'Disemak', 'Untuk Semakan → Untuk Kelulusan');
            audit_log('PR disemak', $id);
            flash('success', 'PR disemak & dihantar kepada Pelulus.');
            redirect(url('procurement/view', ['id' => $id]));
        }
    }
    flash('danger', 'PR tidak ditemui.');
    redirect(url('procurement/worklist'));

case 'procurement_approve':
    ensure_module('procurement');
    ensure_can('approve');
    $_SESSION['active_module'] = 'Perolehan';

    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['procurement_pr'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Kelulusan') {
                flash('warning', 'Hanya PR Untuk Kelulusan boleh diluluskan.');
                redirect(url('procurement/view', ['id' => $id]));
            }
            $d['status'] = 'Diluluskan';
            $d['dilulus_oleh'] = current_user_name();
            $d['dilulus_pada'] = now_iso();
            doc_add_trail($d, 'Diluluskan', 'Untuk Kelulusan → Diluluskan');
            audit_log('PR diluluskan', $id);
            flash('success', 'PR diluluskan.');
            redirect(url('procurement/view', ['id' => $id]));
        }
    }
    flash('danger', 'PR tidak ditemui.');
    redirect(url('procurement/worklist'));

case 'procurement_post':
    ensure_module('procurement');
    ensure_can('post');
    $_SESSION['active_module'] = 'Perolehan';

    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['procurement_pr'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Diluluskan') {
                flash('warning', 'Hanya PR Diluluskan boleh dipos.');
                redirect(url('procurement/view', ['id' => $id]));
            }

            // Kawalan bajet program (mock) – pos juga diblok jika over bajet.
            $programId = (string)($d['program_id'] ?? '');
            if ($programId !== '') {
                $bakiNow = (float)operasi_program_remaining($programId);
                if ($bakiNow < 0) {
                    flash('danger', 'Tidak boleh pos PR: komitmen melebihi baki bajet program.');
                    redirect(url('procurement/view', ['id' => $id]));
                }
            }

            // Mock integrasi: jana bil AP ringkas
            $year = substr(system_date(), 0, 4);
            $apPrefix = 'AP-' . $year . '-';
            $apId = next_running_id($apPrefix, ($t['ap_bills'] ?? []));
            $bill = [
                'id' => $apId,
                'tarikh' => system_date(),
                'pembekal' => 'Pembekal (mock)',
                'perihal' => 'Dari ' . $id . ': ' . ($d['perihal'] ?? ''),
                'jumlah' => (float)($d['jumlah'] ?? 0),
                'baki' => (float)($d['jumlah'] ?? 0),
                'due' => date('Y-m-d', strtotime(system_date() . ' +14 days')),
                'status' => 'Terbuka',
                'sumber' => $id,
                'program_id' => (string)($d['program_id'] ?? ''),
                'dimensi' => $d['dimensi'] ?? ['kw'=>'','jabatan'=>'','projek'=>'','lokasi'=>''],
            ];
            if (!isset($t['ap_bills']) || !is_array($t['ap_bills'])) $t['ap_bills'] = [];
            $t['ap_bills'][] = $bill;
            $d['ap_bill_id'] = $apId;

            $d['status'] = 'Dipost';
            $d['dipos_oleh'] = current_user_name();
            $d['dipos_pada'] = now_iso();
            doc_add_trail($d, 'Dipost', 'Diluluskan → Dipost (jana AP: ' . $apId . ')');
            audit_log('PR dipost', $id);
            system_log('PR dipost', $id);
            flash('success', 'PR dipost. Bil AP dijana: ' . $apId);
            redirect(url('procurement/view', ['id' => $id]));
        }
    }
    flash('danger', 'PR tidak ditemui.');
    redirect(url('procurement/worklist'));

case 'procurement_reject':
    ensure_module('procurement');
    ensure_can('reject');
    $_SESSION['active_module'] = 'Perolehan';

    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    $sebab = trim((string)($_POST['sebab'] ?? ''));

    foreach ($t['procurement_pr'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            $st = (string)($d['status'] ?? '');
            if (!in_array($st, ['Untuk Semakan', 'Untuk Kelulusan'], true)) {
                flash('warning', 'Hanya PR Untuk Semakan/Untuk Kelulusan boleh ditolak.');
                redirect(url('procurement/view', ['id' => $id]));
            }
            $d['status'] = 'Ditolak';
            $d['ditolak_oleh'] = current_user_name();
            $d['ditolak_pada'] = now_iso();
            $d['ditolak_sebab'] = $sebab;
            doc_add_trail($d, 'Ditolak', $sebab);
            audit_log('PR ditolak', $id);
            flash('success', 'PR ditolak.');
            redirect(url('procurement/view', ['id' => $id]));
        }
    }
    flash('danger', 'PR tidak ditemui.');
    redirect(url('procurement/worklist'));

case 'procurement_reopen':
    ensure_module('procurement');
    ensure_can('create');
    $_SESSION['active_module'] = 'Perolehan';

    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['procurement_pr'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Ditolak') {
                flash('warning', 'Hanya PR Ditolak boleh dibuka semula.');
                redirect(url('procurement/view', ['id' => $id]));
            }
            $d['status'] = 'Draf';
            doc_add_trail($d, 'Buka semula', 'Ditolak → Draf');
            audit_log('PR buka semula', $id);
            flash('success', 'PR dibuka semula.');
            redirect(url('procurement/view', ['id' => $id]));
        }
    }
    flash('danger', 'PR tidak ditemui.');
    redirect(url('procurement/worklist'));


        // ======================================================
        // Perolehan — Iklan / Pembida / Anugerah (mock)
        // ======================================================
        case 'procurement_add_advert':
            ensure_module('procurement');
            $_SESSION['active_module'] = 'Perolehan';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh tambah iklan.');
                redirect(url('procurement/iklan'));
            }

            $prId = trim((string)($_POST['pr_id'] ?? ''));
            $returnProgram = trim((string)($_POST['return_program'] ?? ''));
            $tajuk = trim((string)($_POST['tajuk'] ?? ''));
            $jenis = trim((string)($_POST['jenis'] ?? ''));
            $mula = (string)($_POST['tarikh_mula'] ?? system_date());
            $tutup = (string)($_POST['tarikh_tutup'] ?? date('Y-m-d', strtotime(system_date().' +14 days')));
            $catatan = trim((string)($_POST['catatan'] ?? ''));

            if ($prId === '' || $tajuk === '') {
                flash('danger', 'Sila pilih PR dan isi Tajuk.');
                redirect(url('procurement/iklan', $returnProgram !== '' ? ['program'=>$returnProgram] : []));
            }

            $t =& current_tenant();
            if (!isset($t['procurement_adverts']) || !is_array($t['procurement_adverts'])) $t['procurement_adverts'] = [];

            // Lock ke Program jika PR dipautkan
            $prObj = null;
            foreach (($t['procurement_pr'] ?? []) as $pr) {
                if ((string)($pr['id'] ?? '') === $prId) { $prObj = $pr; break; }
            }
            $programId = is_array($prObj) ? (string)($prObj['program_id'] ?? '') : '';
            if ($returnProgram !== '' && $programId !== '' && $returnProgram !== $programId) {
                flash('danger', 'PR tidak sepadan dengan Program yang dipilih.');
                redirect(url('procurement/iklan', ['program'=>$returnProgram]));
            }

            if ($programId !== '') { guard_program_perolehan($programId); }

            // Auto ikut Jenis Perolehan PR jika kosong
            if ($jenis === '' && is_array($prObj)) {
                $jp = (string)($prObj['jenis_perolehan'] ?? '');
                if ($jp !== '') $jenis = $jp;
            }

            $id = next_running_id('ADV-', $t['procurement_adverts'], 4);
            $row = [
                'id' => $id,
                'pr_id' => $prId,
                'program_id' => $programId,
                'tajuk' => $tajuk,
                'jenis' => $jenis,
                'tarikh_mula' => $mula,
                'tarikh_tutup' => $tutup,
                'catatan' => $catatan,
                'status' => 'Draf',
                'trail' => [],
            ];
            doc_add_trail($row, 'Cipta', 'Iklan perolehan disimpan (Draf).');
            $t['procurement_adverts'][] = $row;

            audit_log('Perolehan: tambah iklan', $id);
            flash('success', 'Iklan berjaya disimpan: ' . $id);
            redirect(url('procurement/iklan', ($returnProgram !== '' ? ['program'=>$returnProgram] : ($programId !== '' ? ['program'=>$programId] : []))));

        case 'procurement_add_bidder':
            ensure_module('procurement');
            $_SESSION['active_module'] = 'Perolehan';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh tambah pembida.');
                redirect(url('procurement/pembida'));
            }

            $advertId = trim((string)($_POST['advert_id'] ?? ''));
            $supplierId = trim((string)($_POST['supplier_id'] ?? ''));
            $returnProgram = trim((string)($_POST['return_program'] ?? ''));
            $amaun = (float)str_replace(',', '', (string)($_POST['amaun'] ?? '0'));
            $tarikhHantar = (string)($_POST['tarikh_hantar'] ?? system_date());
            $short = (int)($_POST['shortlisted'] ?? 0) === 1;

            if ($advertId === '' || $supplierId === '' || $amaun <= 0) {
                flash('danger', 'Sila lengkapkan Iklan/Pembekal/Amaun.');
                redirect(url('procurement/pembida', $returnProgram !== '' ? ['program'=>$returnProgram] : []));
            }

            $t =& current_tenant();
            if (!isset($t['procurement_bidders']) || !is_array($t['procurement_bidders'])) $t['procurement_bidders'] = [];

            // Lock program ikut Iklan
            $advObj = null;
            foreach (($t['procurement_adverts'] ?? []) as $a) {
                if ((string)($a['id'] ?? '') === $advertId) { $advObj = $a; break; }
            }
            $programId = is_array($advObj) ? (string)($advObj['program_id'] ?? '') : '';
            if ($returnProgram !== '' && $programId !== '' && $returnProgram !== $programId) {
                flash('danger', 'Iklan tidak sepadan dengan Program yang dipilih.');
                redirect(url('procurement/pembida', ['program'=>$returnProgram]));
            }

            if ($programId !== '') { guard_program_perolehan($programId); }

            $id = next_running_id('BID-', $t['procurement_bidders'], 4);
            $row = [
                'id' => $id,
                'advert_id' => $advertId,
                'program_id' => $programId,
                'supplier_id' => $supplierId,
                'amaun' => $amaun,
                'tarikh_hantar' => $tarikhHantar,
                'shortlisted' => $short ? 1 : 0,
            ];
            $t['procurement_bidders'][] = $row;

            audit_log('Perolehan: tambah pembida', $id);
            flash('success', 'Pembida ditambah: ' . $id);
            redirect(url('procurement/pembida', ($returnProgram !== '' ? ['program'=>$returnProgram] : ($programId !== '' ? ['program'=>$programId] : []))));

        case 'procurement_toggle_shortlist':
            ensure_module('procurement');
            $_SESSION['active_module'] = 'Perolehan';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh kemaskini shortlist.');
                redirect(url('procurement/pembida'));
            }

            $id = (string)($_POST['id'] ?? '');
            $returnProgram = trim((string)($_POST['return_program'] ?? ''));
            $t =& current_tenant();
            if (!isset($t['procurement_bidders']) || !is_array($t['procurement_bidders'])) $t['procurement_bidders'] = [];

            foreach ($t['procurement_bidders'] as $i => $b) {
                if ((string)($b['id'] ?? '') !== $id) continue;
                $b['shortlisted'] = empty($b['shortlisted']) ? 1 : 0;
                $t['procurement_bidders'][$i] = $b;
                audit_log('Perolehan: toggle shortlist', $id);
                flash('success', 'Shortlist dikemaskini.');
                redirect(url('procurement/pembida', $returnProgram !== '' ? ['program'=>$returnProgram] : []));
            }
            flash('danger', 'Rekod pembida tidak ditemui.');
            redirect(url('procurement/pembida', $returnProgram !== '' ? ['program'=>$returnProgram] : []));

        case 'procurement_add_award':
            ensure_module('procurement');
            $_SESSION['active_module'] = 'Perolehan';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh cipta anugerah.');
                redirect(url('procurement/anugerah'));
            }

            $advertId = trim((string)($_POST['advert_id'] ?? ''));
            $returnProgram = trim((string)($_POST['return_program'] ?? ''));
            $bidderId = trim((string)($_POST['bidder_id'] ?? ''));
            $amaun = (float)str_replace(',', '', (string)($_POST['amaun'] ?? '0'));
            $tarikh = (string)($_POST['tarikh'] ?? system_date());
            $catatan = trim((string)($_POST['catatan'] ?? ''));

            if ($advertId === '' || $bidderId === '' || $amaun <= 0) {
                flash('danger', 'Sila lengkapkan Iklan/Pemenang/Amaun.');
                redirect(url('procurement/anugerah', $returnProgram !== '' ? ['program'=>$returnProgram] : []));
            }

            $t =& current_tenant();
            if (!isset($t['procurement_awards']) || !is_array($t['procurement_awards'])) $t['procurement_awards'] = [];
            if (!isset($t['procurement_bidders']) || !is_array($t['procurement_bidders'])) $t['procurement_bidders'] = [];

            $supplierId = '';
            foreach ($t['procurement_bidders'] as $b) {
                if ((string)($b['id'] ?? '') === $bidderId) { $supplierId = (string)($b['supplier_id'] ?? ''); break; }
            }

            // Lock program ikut Iklan
            $advObj = null;
            foreach (($t['procurement_adverts'] ?? []) as $a) {
                if ((string)($a['id'] ?? '') === $advertId) { $advObj = $a; break; }
            }
            $programId = is_array($advObj) ? (string)($advObj['program_id'] ?? '') : '';
            if ($returnProgram !== '' && $programId !== '' && $returnProgram !== $programId) {
                flash('danger', 'Iklan tidak sepadan dengan Program yang dipilih.');
                redirect(url('procurement/anugerah', ['program'=>$returnProgram]));
            }

            if ($programId !== '') { guard_program_perolehan($programId); }

            $id = next_running_id('AWD-', $t['procurement_awards'], 4);
            $row = [
                'id' => $id,
                'advert_id' => $advertId,
                'bidder_id' => $bidderId,
                'program_id' => $programId,
                'supplier_id' => $supplierId,
                'amaun' => $amaun,
                'tarikh' => $tarikh,
                'catatan' => $catatan,
                'status' => 'Draf',
                'ap_bill_id' => '',
                'trail' => [],
            ];
            doc_add_trail($row, 'Cipta', 'Anugerah disimpan (Draf).');
            $t['procurement_awards'][] = $row;

            audit_log('Perolehan: tambah anugerah', $id);
            flash('success', 'Anugerah berjaya disimpan: ' . $id);
            redirect(url('procurement/anugerah', ($returnProgram !== '' ? ['program'=>$returnProgram] : ($programId !== '' ? ['program'=>$programId] : []))));

        case 'procurement_doc_workflow':
            ensure_module('procurement');
            $_SESSION['active_module'] = 'Perolehan';

            $docType = (string)($_POST['doc_type'] ?? '');
            $id = (string)($_POST['id'] ?? '');
            $step = (string)($_POST['step'] ?? '');

            $t =& current_tenant();

            $listKey = null;
            $redirect = 'procurement/worklist';
            if ($docType === 'advert') { $listKey = 'procurement_adverts'; $redirect = 'procurement/iklan_view'; }
            if ($docType === 'award') { $listKey = 'procurement_awards'; $redirect = 'procurement/anugerah_view'; }

            if ($listKey === null) {
                flash('danger', 'Dokumen tidak sah.');
                redirect(url('procurement/worklist'));
            }
            if (!isset($t[$listKey]) || !is_array($t[$listKey])) $t[$listKey] = [];

            foreach ($t[$listKey] as $i => $doc) {
                if ((string)($doc['id'] ?? '') !== $id) continue;

                // Gating: jika dokumen dipautkan kepada Program Operasi, pastikan Kebenaran Belanja telah diluluskan.
                $pId = (string)($doc['program_id'] ?? '');
                if ($pId !== '') { guard_program_perolehan($pId); }

                $status = (string)($doc['status'] ?? 'Draf');
                $next = null;

                // standard flow
                if ($step === 'submit_review' && $status === 'Draf' && can_do('create')) $next = 'Untuk Semakan';
                if ($step === 'submit_approval' && $status === 'Untuk Semakan' && can_do('review')) $next = 'Untuk Kelulusan';
                if ($step === 'approve' && $status === 'Untuk Kelulusan' && can_do('approve')) $next = 'Diluluskan';
                if ($step === 'post' && $status === 'Diluluskan' && can_do('post')) $next = 'Dipost';
                if ($step === 'reject' && in_array($status, ['Untuk Semakan','Untuk Kelulusan'], true) && can_do('reject')) $next = 'Ditolak';
                if ($step === 'reopen' && $status === 'Ditolak' && can_do('create')) $next = 'Draf';

                // Admin override
                if (current_user_role() === 'Admin Sistem') {
                    if ($step === 'submit_review') $next = 'Untuk Semakan';
                    if ($step === 'submit_approval') $next = 'Untuk Kelulusan';
                    if ($step === 'approve') $next = 'Diluluskan';
                    if ($step === 'post') $next = 'Dipost';
                    if ($step === 'reject') $next = 'Ditolak';
                    if ($step === 'reopen') $next = 'Draf';
                }

                if ($next === null) {
                    flash('danger', 'Tindakan tidak dibenarkan untuk status semasa.');
                    redirect(url($redirect, ['id' => $id]));
                }

                $doc['status'] = $next;
                doc_add_trail($doc, 'Workflow', $status . ' → ' . $next);

                // Posting award => create AP Bill
                if ($docType === 'award' && $step === 'post') {
                    if (!isset($t['ap_bills']) || !is_array($t['ap_bills'])) $t['ap_bills'] = [];

                    // Paut Program/Dimensi (jika award datang dari PR yang dipautkan program)
                    $programId = (string)($doc['program_id'] ?? '');
                    $dimensi = ['kw'=>'','jabatan'=>'','projek'=>'','lokasi'=>''];
                    $prId = '';
                    // award -> advert -> pr
                    foreach (($t['procurement_adverts'] ?? []) as $a) {
                        if ((string)($a['id'] ?? '') === (string)($doc['advert_id'] ?? '')) {
                            $prId = (string)($a['pr_id'] ?? '');
                            if ($programId === '') $programId = (string)($a['program_id'] ?? '');
                            break;
                        }
                    }
                    if ($prId !== '') {
                        foreach (($t['procurement_pr'] ?? []) as $pr) {
                            if ((string)($pr['id'] ?? '') === $prId) {
                                if ($programId === '') $programId = (string)($pr['program_id'] ?? '');
                                $pd = $pr['dimensi'] ?? null;
                                if (is_array($pd)) {
                                    $dimensi = array_merge($dimensi, [
                                        'kw' => (string)($pd['kw'] ?? ''),
                                        'jabatan' => (string)($pd['jabatan'] ?? ''),
                                        'projek' => (string)($pd['projek'] ?? ''),
                                        'lokasi' => (string)($pd['lokasi'] ?? ''),
                                    ]);
                                }
                                break;
                            }
                        }
                    }

                    $tarikh = system_date();
                    $pembekal = (string)($doc['supplier_id'] ?? '');
                    $perihal = 'Anugerah Perolehan ' . (string)($doc['id'] ?? '');
                    $jumlah = (float)($doc['amaun'] ?? 0);
                    $due = date('Y-m-d', strtotime($tarikh . ' +14 days'));
                    $apId = 'AP-' . date('Y') . '-' . str_pad((string)(count($t['ap_bills']) + 1), 4, '0', STR_PAD_LEFT);
                    $t['ap_bills'][] = [
                        'id' => $apId,
                        'tarikh' => $tarikh,
                        'pembekal' => $pembekal,
                        'perihal' => $perihal,
                        'jumlah' => $jumlah,
                        'baki' => $jumlah,
                        'due' => $due,
                        'status' => 'Terbuka',
                        'program_id' => $programId,
                        'dimensi' => $dimensi,
                        'sumber' => 'AWARD',
                        'sumber_id' => (string)($doc['id'] ?? ''),
                    ];
                    $doc['ap_bill_id'] = $apId;
                    doc_add_trail($doc, 'Posting', 'AP Bill dijana: ' . $apId);
                    audit_log('Perolehan: post anugerah', (string)($doc['id'] ?? '') . ' → ' . $apId);
                }

                $t[$listKey][$i] = $doc;
                flash('success', 'Dokumen dikemaskini.');
                redirect(url($redirect, ['id' => $id]));
            }

            flash('danger', 'Dokumen tidak ditemui.');
            redirect(url('procurement/worklist'));

// ----------------------------
// Fasa 3 — Aset & Inventori (mock)
// ----------------------------

case 'asset_add':
    ensure_module('assets');
    ensure_can('create');
    $_SESSION['active_module'] = 'Pengurusan Aset';

    $t =& current_tenant();
    if (!isset($t['assets_register']) || !is_array($t['assets_register'])) $t['assets_register'] = [];

    $kod = trim((string)($_POST['kod'] ?? ''));
    if ($kod === '') {
        // Auto generate: FA-0001
        $kod = next_running_id('FA-', $t['assets_register'], 'kod', 4);
    }

    $perihal = trim((string)($_POST['perihal'] ?? ''));
    $kategori = trim((string)($_POST['kategori'] ?? ''));
    $tarikh = (string)($_POST['tarikh_peroleh'] ?? system_date());
    $kos = (float)($_POST['kos'] ?? 0);
    $lokasi = (string)($_POST['lokasi'] ?? '');
    $jabatan = (string)($_POST['jabatan'] ?? '');
    $kw = (string)($_POST['kw'] ?? '');

    if ($perihal === '' || $kos <= 0) {
        flash('danger', 'Sila lengkapkan Perihal dan Kos Perolehan.');
        redirect(url('assets/register'));
    }

    $t['assets_register'][] = [
        'kod' => $kod,
        'perihal' => $perihal,
        'kategori' => $kategori,
        'tarikh_peroleh' => $tarikh,
        'kos' => $kos,
        'lokasi' => $lokasi,
        'jabatan' => $jabatan,
        'kw' => $kw,
        'status' => 'Aktif',
    ];

    audit_log('Tambah aset', $kod);
    system_log('Tambah aset', $kod);
    flash('success', 'Aset ditambah: ' . $kod);
    redirect(url('assets/view', ['id' => $kod]));

case 'inventory_add_item':
    ensure_module('inventory');
    ensure_can('create');
    $_SESSION['active_module'] = 'Inventori';

    $t =& current_tenant();
    if (!isset($t['inventory_items']) || !is_array($t['inventory_items'])) $t['inventory_items'] = [];

    $kod = trim((string)($_POST['kod'] ?? ''));
    if ($kod === '') {
        $kod = next_running_id('INV-', $t['inventory_items'], 'kod', 4);
    }
    $perihal = trim((string)($_POST['perihal'] ?? ''));
    $uom = (string)($_POST['uom'] ?? 'Unit');
    $stok = (int)($_POST['stok'] ?? 0);
    $lokasi = (string)($_POST['lokasi'] ?? '');
    $jabatan = (string)($_POST['jabatan'] ?? '');

    if ($perihal === '') {
        flash('danger', 'Sila isi Perihal item inventori.');
        redirect(url('inventory/items'));
    }

    $t['inventory_items'][] = [
        'kod' => $kod,
        'perihal' => $perihal,
        'uom' => $uom,
        'stok' => $stok,
        'lokasi' => $lokasi,
        'jabatan' => $jabatan,
    ];

    audit_log('Tambah item inventori', $kod);
    system_log('Tambah item inventori', $kod);
    flash('success', 'Item inventori ditambah: ' . $kod);
    redirect(url('inventory/items'));

// ----------------------------
// Fasa 3 — Bajet (dokumen kawalan bajet) workflow (mock)
// ----------------------------

case 'budget_add_doc':
    ensure_module('budget');
    ensure_can('create');
    $_SESSION['active_module'] = 'Kawalan Bajet';

    $t =& current_tenant();
    if (!isset($t['budget_docs']) || !is_array($t['budget_docs'])) $t['budget_docs'] = [];

    $year = substr(system_date(), 0, 4);
    $prefix = 'BDG-' . $year . '-';
    $id = next_running_id($prefix, $t['budget_docs']);

    $tarikh = (string)($_POST['tarikh'] ?? system_date());
    $jenis = trim((string)($_POST['jenis'] ?? 'Virement'));
    $perihal = trim((string)($_POST['perihal'] ?? ''));
    $jumlah = (float)($_POST['jumlah'] ?? 0);
    $dari = (string)($_POST['dari_akaun'] ?? '');
    $ke = (string)($_POST['ke_akaun'] ?? '');

    $dim = [
        'kw' => (string)($_POST['kw'] ?? ''),
        'jabatan' => (string)($_POST['jabatan'] ?? ''),
        'projek' => (string)($_POST['projek'] ?? ''),
        'lokasi' => (string)($_POST['lokasi'] ?? ''),
    ];

    if ($perihal === '' || $jumlah <= 0 || $dari === '' || $ke === '') {
        flash('danger', 'Sila lengkapkan Perihal, Jumlah, Dari Akaun dan Ke Akaun.');
        redirect(url('budget/worklist'));
    }

    $doc = [
        'id' => $id,
        'tarikh' => $tarikh,
        'jenis' => $jenis,
        'perihal' => $perihal,
        'jumlah' => $jumlah,
        'dari_akaun' => $dari,
        'ke_akaun' => $ke,
        'dimensi' => $dim,
        'status' => 'Draf',
        'disedia_oleh' => current_user_name(),
        'disedia_pada' => now_iso(),
        'trail' => [],
    ];
    doc_add_trail($doc, 'Draf dicipta', $id);
    $t['budget_docs'][] = $doc;

    audit_log('Cipta dokumen bajet (Draf)', $id);
    flash('success', 'Dokumen bajet dicipta: ' . $id);
    redirect(url('budget/view', ['id' => $id]));

case 'budget_submit_review':
    ensure_module('budget');
    ensure_can('create');
    $_SESSION['active_module'] = 'Kawalan Bajet';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['budget_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Draf') {
                flash('warning', 'Hanya dokumen bajet Draf boleh dihantar untuk semakan.');
                redirect(url('budget/view', ['id' => $id]));
            }
            $d['status'] = 'Untuk Semakan';
            doc_add_trail($d, 'Hantar untuk semakan', 'Draf → Untuk Semakan');
            audit_log('Dokumen bajet dihantar untuk semakan', $id);
            flash('success', 'Dihantar untuk semakan.');
            redirect(url('budget/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen bajet tidak ditemui.');
    redirect(url('budget/worklist'));

case 'budget_submit_approval':
    ensure_module('budget');
    ensure_can('review');
    $_SESSION['active_module'] = 'Kawalan Bajet';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['budget_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Semakan') {
                flash('warning', 'Hanya dokumen bajet Untuk Semakan boleh dihantar untuk kelulusan.');
                redirect(url('budget/view', ['id' => $id]));
            }
            $d['status'] = 'Untuk Kelulusan';
            $d['disemak_oleh'] = current_user_name();
            $d['disemak_pada'] = now_iso();
            doc_add_trail($d, 'Disemak', 'Untuk Semakan → Untuk Kelulusan');
            audit_log('Dokumen bajet disemak', $id);
            flash('success', 'Disemak & dihantar kepada Pelulus.');
            redirect(url('budget/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen bajet tidak ditemui.');
    redirect(url('budget/worklist'));

case 'budget_approve':
    ensure_module('budget');
    ensure_can('approve');
    $_SESSION['active_module'] = 'Kawalan Bajet';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['budget_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Kelulusan') {
                flash('warning', 'Hanya dokumen bajet Untuk Kelulusan boleh diluluskan.');
                redirect(url('budget/view', ['id' => $id]));
            }
            $d['status'] = 'Diluluskan';
            $d['dilulus_oleh'] = current_user_name();
            $d['dilulus_pada'] = now_iso();
            doc_add_trail($d, 'Diluluskan', 'Untuk Kelulusan → Diluluskan');
            audit_log('Dokumen bajet diluluskan', $id);
            flash('success', 'Dokumen bajet diluluskan.');
            redirect(url('budget/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen bajet tidak ditemui.');
    redirect(url('budget/worklist'));

case 'budget_post':
    ensure_module('budget');
    ensure_can('post');
    $_SESSION['active_module'] = 'Kawalan Bajet';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['budget_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Diluluskan') {
                flash('warning', 'Hanya dokumen bajet Diluluskan boleh dipos.');
                redirect(url('budget/view', ['id' => $id]));
            }
            $d['status'] = 'Dipost';
            $d['dipos_oleh'] = current_user_name();
            $d['dipos_pada'] = now_iso();
            doc_add_trail($d, 'Dipost', 'Diluluskan → Dipost');
            audit_log('Dokumen bajet dipost', $id);
            system_log('Dokumen bajet dipost', $id);
            flash('success', 'Dokumen bajet dipost.');
            redirect(url('budget/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen bajet tidak ditemui.');
    redirect(url('budget/worklist'));

case 'budget_reject':
    ensure_module('budget');
    ensure_can('reject');
    $_SESSION['active_module'] = 'Kawalan Bajet';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    $sebab = trim((string)($_POST['sebab'] ?? ''));
    foreach ($t['budget_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            $st = (string)($d['status'] ?? '');
            if (!in_array($st, ['Untuk Semakan', 'Untuk Kelulusan'], true)) {
                flash('warning', 'Hanya dokumen bajet Untuk Semakan/Untuk Kelulusan boleh ditolak.');
                redirect(url('budget/view', ['id' => $id]));
            }
            $d['status'] = 'Ditolak';
            $d['ditolak_oleh'] = current_user_name();
            $d['ditolak_pada'] = now_iso();
            $d['ditolak_sebab'] = $sebab;
            doc_add_trail($d, 'Ditolak', $sebab);
            audit_log('Dokumen bajet ditolak', $id);
            flash('success', 'Dokumen bajet ditolak.');
            redirect(url('budget/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen bajet tidak ditemui.');
    redirect(url('budget/worklist'));

case 'budget_reopen':
    ensure_module('budget');
    ensure_can('create');
    $_SESSION['active_module'] = 'Kawalan Bajet';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['budget_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Ditolak') {
                flash('warning', 'Hanya dokumen bajet Ditolak boleh dibuka semula.');
                redirect(url('budget/view', ['id' => $id]));
            }
            $d['status'] = 'Draf';
            doc_add_trail($d, 'Buka semula', 'Ditolak → Draf');
            audit_log('Dokumen bajet buka semula', $id);
            flash('success', 'Dokumen bajet dibuka semula.');
            redirect(url('budget/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen bajet tidak ditemui.');
    redirect(url('budget/worklist'));

// ----------------------------
// Fasa 3 — Projek (Pengkosan) workflow (mock)
// ----------------------------

case 'projects_add_doc':
    ensure_module('projects');
    ensure_can('create');
    $_SESSION['active_module'] = 'Pengkosan Projek';

    $t =& current_tenant();
    if (!isset($t['project_docs']) || !is_array($t['project_docs'])) $t['project_docs'] = [];

    $year = substr(system_date(), 0, 4);
    $prefix = 'PRJ-TRX-' . $year . '-';
    $id = next_running_id($prefix, $t['project_docs']);

    $tarikh = (string)($_POST['tarikh'] ?? system_date());
    $projek = (string)($_POST['projek'] ?? '');
    $perihal = trim((string)($_POST['perihal'] ?? ''));
    $jumlah = (float)($_POST['jumlah'] ?? 0);
    $akaun = (string)($_POST['akaun_belanja'] ?? '');

    $dim = [
        'kw' => (string)($_POST['kw'] ?? ''),
        'jabatan' => (string)($_POST['jabatan'] ?? ''),
        'projek' => $projek,
        'lokasi' => (string)($_POST['lokasi'] ?? ''),
    ];

    if ($projek === '' || $perihal === '' || $jumlah <= 0 || $akaun === '') {
        flash('danger', 'Sila lengkapkan Projek, Perihal, Akaun Belanja dan Jumlah.');
        redirect(url('projects/worklist'));
    }

    $doc = [
        'id' => $id,
        'tarikh' => $tarikh,
        'projek' => $projek,
        'perihal' => $perihal,
        'jumlah' => $jumlah,
        'akaun_belanja' => $akaun,
        'dimensi' => $dim,
        'status' => 'Draf',
        'disedia_oleh' => current_user_name(),
        'disedia_pada' => now_iso(),
        'trail' => [],
    ];
    doc_add_trail($doc, 'Draf dicipta', $id);
    $t['project_docs'][] = $doc;

    audit_log('Cipta dokumen projek (Draf)', $id);
    flash('success', 'Dokumen projek dicipta: ' . $id);
    redirect(url('projects/view', ['id' => $id]));

case 'projects_submit_review':
    ensure_module('projects');
    ensure_can('create');
    $_SESSION['active_module'] = 'Pengkosan Projek';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['project_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Draf') {
                flash('warning', 'Hanya dokumen projek Draf boleh dihantar untuk semakan.');
                redirect(url('projects/view', ['id' => $id]));
            }
            $d['status'] = 'Untuk Semakan';
            doc_add_trail($d, 'Hantar untuk semakan', 'Draf → Untuk Semakan');
            audit_log('Dokumen projek dihantar untuk semakan', $id);
            flash('success', 'Dihantar untuk semakan.');
            redirect(url('projects/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen projek tidak ditemui.');
    redirect(url('projects/worklist'));

case 'projects_submit_approval':
    ensure_module('projects');
    ensure_can('review');
    $_SESSION['active_module'] = 'Pengkosan Projek';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['project_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Semakan') {
                flash('warning', 'Hanya dokumen projek Untuk Semakan boleh dihantar untuk kelulusan.');
                redirect(url('projects/view', ['id' => $id]));
            }
            $d['status'] = 'Untuk Kelulusan';
            $d['disemak_oleh'] = current_user_name();
            $d['disemak_pada'] = now_iso();
            doc_add_trail($d, 'Disemak', 'Untuk Semakan → Untuk Kelulusan');
            audit_log('Dokumen projek disemak', $id);
            flash('success', 'Disemak & dihantar kepada Pelulus.');
            redirect(url('projects/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen projek tidak ditemui.');
    redirect(url('projects/worklist'));

case 'projects_approve':
    ensure_module('projects');
    ensure_can('approve');
    $_SESSION['active_module'] = 'Pengkosan Projek';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['project_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Kelulusan') {
                flash('warning', 'Hanya dokumen projek Untuk Kelulusan boleh diluluskan.');
                redirect(url('projects/view', ['id' => $id]));
            }
            $d['status'] = 'Diluluskan';
            $d['dilulus_oleh'] = current_user_name();
            $d['dilulus_pada'] = now_iso();
            doc_add_trail($d, 'Diluluskan', 'Untuk Kelulusan → Diluluskan');
            audit_log('Dokumen projek diluluskan', $id);
            flash('success', 'Dokumen projek diluluskan.');
            redirect(url('projects/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen projek tidak ditemui.');
    redirect(url('projects/worklist'));

case 'projects_post':
    ensure_module('projects');
    ensure_can('post');
    $_SESSION['active_module'] = 'Pengkosan Projek';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['project_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Diluluskan') {
                flash('warning', 'Hanya dokumen projek Diluluskan boleh dipos.');
                redirect(url('projects/view', ['id' => $id]));
            }

            // Mock integrasi: jana jurnal GL ringkas (jika modul GL aktif)
            if (module_enabled('gl')) {
                if (!isset($t['journals']) || !is_array($t['journals'])) $t['journals'] = [];
                $year = substr(system_date(), 0, 4);
                $jPrefix = 'J-' . $year . '-';
                $jid = next_running_id($jPrefix, $t['journals']);
                $amount = (float)($d['jumlah'] ?? 0);
                $exp = (string)($d['akaun_belanja'] ?? 'B28000');
                $cash = 'A11000';
                $j = [
                    'id' => $jid,
                    'tarikh' => system_date(),
                    'rujukan' => $id,
                    'keterangan' => 'Pos kos projek: ' . ($d['projek'] ?? ''),
                    'status' => 'Dipost',
                    'dimensi' => $d['dimensi'] ?? [],
                    'baris' => [
                        ['akaun' => $exp, 'debit' => $amount, 'kredit' => 0.00, 'catatan' => 'Kos projek'],
                        ['akaun' => $cash, 'debit' => 0.00, 'kredit' => $amount, 'catatan' => 'Tunai/Bank (mock)'],
                    ],
                    'trail' => [],
                ];
                journal_add_trail($j, 'Auto jurnal', 'Dijana dari ' . $id);
                $t['journals'][] = $j;
                $d['gl_journal_id'] = $jid;
            }

            $d['status'] = 'Dipost';
            $d['dipos_oleh'] = current_user_name();
            $d['dipos_pada'] = now_iso();
            doc_add_trail($d, 'Dipost', 'Diluluskan → Dipost');
            audit_log('Dokumen projek dipost', $id);
            system_log('Dokumen projek dipost', $id);
            flash('success', 'Dokumen projek dipost.');
            redirect(url('projects/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen projek tidak ditemui.');
    redirect(url('projects/worklist'));

case 'projects_reject':
    ensure_module('projects');
    ensure_can('reject');
    $_SESSION['active_module'] = 'Pengkosan Projek';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    $sebab = trim((string)($_POST['sebab'] ?? ''));
    foreach ($t['project_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            $st = (string)($d['status'] ?? '');
            if (!in_array($st, ['Untuk Semakan', 'Untuk Kelulusan'], true)) {
                flash('warning', 'Hanya dokumen projek Untuk Semakan/Untuk Kelulusan boleh ditolak.');
                redirect(url('projects/view', ['id' => $id]));
            }
            $d['status'] = 'Ditolak';
            $d['ditolak_oleh'] = current_user_name();
            $d['ditolak_pada'] = now_iso();
            $d['ditolak_sebab'] = $sebab;
            doc_add_trail($d, 'Ditolak', $sebab);
            audit_log('Dokumen projek ditolak', $id);
            flash('success', 'Dokumen projek ditolak.');
            redirect(url('projects/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen projek tidak ditemui.');
    redirect(url('projects/worklist'));

case 'projects_reopen':
    ensure_module('projects');
    ensure_can('create');
    $_SESSION['active_module'] = 'Pengkosan Projek';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['project_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Ditolak') {
                flash('warning', 'Hanya dokumen projek Ditolak boleh dibuka semula.');
                redirect(url('projects/view', ['id' => $id]));
            }
            $d['status'] = 'Draf';
            doc_add_trail($d, 'Buka semula', 'Ditolak → Draf');
            audit_log('Dokumen projek buka semula', $id);
            flash('success', 'Dokumen projek dibuka semula.');
            redirect(url('projects/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen projek tidak ditemui.');
    redirect(url('projects/worklist'));

// ----------------------------
// Fasa 3 — Amanah/Deposit workflow (mock)
// ----------------------------

case 'trust_add_doc':
    ensure_module('trust_deposit');
    ensure_can('create');
    $_SESSION['active_module'] = 'Amanah & Deposit';

    $t =& current_tenant();
    if (!isset($t['trust_docs']) || !is_array($t['trust_docs'])) $t['trust_docs'] = [];

    $year = substr(system_date(), 0, 4);
    $prefix = 'DEP-' . $year . '-';
    $id = next_running_id($prefix, $t['trust_docs']);

    $tarikh = (string)($_POST['tarikh'] ?? system_date());
    $jenis = trim((string)($_POST['jenis'] ?? 'Deposit'));
    $pembayar = trim((string)($_POST['pembayar'] ?? ''));
    $perihal = trim((string)($_POST['perihal'] ?? ''));
    $jumlah = (float)($_POST['jumlah'] ?? 0);

    $dim = [
        'kw' => (string)($_POST['kw'] ?? 'KW3'),
        'jabatan' => (string)($_POST['jabatan'] ?? ''),
        'projek' => (string)($_POST['projek'] ?? ''),
        'lokasi' => (string)($_POST['lokasi'] ?? ''),
    ];

    if ($pembayar === '' || $perihal === '' || $jumlah <= 0) {
        flash('danger', 'Sila lengkapkan Pembayar, Perihal dan Jumlah.');
        redirect(url('trust/worklist'));
    }

    $doc = [
        'id' => $id,
        'tarikh' => $tarikh,
        'jenis' => $jenis,
        'pembayar' => $pembayar,
        'perihal' => $perihal,
        'jumlah' => $jumlah,
        'dimensi' => $dim,
        'status' => 'Draf',
        'disedia_oleh' => current_user_name(),
        'disedia_pada' => now_iso(),
        'trail' => [],
    ];
    doc_add_trail($doc, 'Draf dicipta', $id);
    $t['trust_docs'][] = $doc;

    audit_log('Cipta dokumen amanah/deposit (Draf)', $id);
    flash('success', 'Dokumen amanah/deposit dicipta: ' . $id);
    redirect(url('trust/view', ['id' => $id]));

case 'trust_submit_review':
    ensure_module('trust_deposit');
    ensure_can('create');
    $_SESSION['active_module'] = 'Amanah & Deposit';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['trust_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Draf') {
                flash('warning', 'Hanya dokumen Draf boleh dihantar untuk semakan.');
                redirect(url('trust/view', ['id' => $id]));
            }
            $d['status'] = 'Untuk Semakan';
            doc_add_trail($d, 'Hantar untuk semakan', 'Draf → Untuk Semakan');
            audit_log('Dokumen amanah/deposit dihantar untuk semakan', $id);
            flash('success', 'Dihantar untuk semakan.');
            redirect(url('trust/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen amanah/deposit tidak ditemui.');
    redirect(url('trust/worklist'));

case 'trust_submit_approval':
    ensure_module('trust_deposit');
    ensure_can('review');
    $_SESSION['active_module'] = 'Amanah & Deposit';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['trust_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Semakan') {
                flash('warning', 'Hanya dokumen Untuk Semakan boleh dihantar untuk kelulusan.');
                redirect(url('trust/view', ['id' => $id]));
            }
            $d['status'] = 'Untuk Kelulusan';
            $d['disemak_oleh'] = current_user_name();
            $d['disemak_pada'] = now_iso();
            doc_add_trail($d, 'Disemak', 'Untuk Semakan → Untuk Kelulusan');
            audit_log('Dokumen amanah/deposit disemak', $id);
            flash('success', 'Disemak & dihantar kepada Pelulus.');
            redirect(url('trust/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen amanah/deposit tidak ditemui.');
    redirect(url('trust/worklist'));

case 'trust_approve':
    ensure_module('trust_deposit');
    ensure_can('approve');
    $_SESSION['active_module'] = 'Amanah & Deposit';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['trust_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Kelulusan') {
                flash('warning', 'Hanya dokumen Untuk Kelulusan boleh diluluskan.');
                redirect(url('trust/view', ['id' => $id]));
            }
            $d['status'] = 'Diluluskan';
            $d['dilulus_oleh'] = current_user_name();
            $d['dilulus_pada'] = now_iso();
            doc_add_trail($d, 'Diluluskan', 'Untuk Kelulusan → Diluluskan');
            audit_log('Dokumen amanah/deposit diluluskan', $id);
            flash('success', 'Dokumen diluluskan.');
            redirect(url('trust/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen amanah/deposit tidak ditemui.');
    redirect(url('trust/worklist'));

case 'trust_post':
    ensure_module('trust_deposit');
    ensure_can('post');
    $_SESSION['active_module'] = 'Amanah & Deposit';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['trust_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Diluluskan') {
                flash('warning', 'Hanya dokumen Diluluskan boleh dipos.');
                redirect(url('trust/view', ['id' => $id]));
            }

            // Mock integrasi: jana Resit Buku Tunai (jika modul cash aktif)
            if (module_enabled('cash')) {
                $cash =& $t['cashbook'];
                if (!isset($cash['transactions']) || !is_array($cash['transactions'])) $cash['transactions'] = [];
                $year = substr(system_date(), 0, 4);
                $rcPrefix = 'RC-' . $year . '-';
                $rcId = next_running_id($rcPrefix, $cash['transactions']);
                $cash['transactions'][] = [
                    'id' => $rcId,
                    'tarikh' => system_date(),
                    'jenis' => 'Resit',
                    'pembayar' => (string)($d['pembayar'] ?? '-'),
                    'kaedah' => 'EFT',
                    'jumlah' => (float)($d['jumlah'] ?? 0),
                    'status' => 'Dipost',
                    'sumber' => $id,
                ];
                $d['cash_tx_id'] = $rcId;
            }

            $d['status'] = 'Dipost';
            $d['dipos_oleh'] = current_user_name();
            $d['dipos_pada'] = now_iso();
            doc_add_trail($d, 'Dipost', 'Diluluskan → Dipost');
            audit_log('Dokumen amanah/deposit dipost', $id);
            system_log('Dokumen amanah/deposit dipost', $id);
            flash('success', 'Dokumen dipost.');
            redirect(url('trust/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen amanah/deposit tidak ditemui.');
    redirect(url('trust/worklist'));

case 'trust_reject':
    ensure_module('trust_deposit');
    ensure_can('reject');
    $_SESSION['active_module'] = 'Amanah & Deposit';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    $sebab = trim((string)($_POST['sebab'] ?? ''));
    foreach ($t['trust_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            $st = (string)($d['status'] ?? '');
            if (!in_array($st, ['Untuk Semakan', 'Untuk Kelulusan'], true)) {
                flash('warning', 'Hanya dokumen Untuk Semakan/Untuk Kelulusan boleh ditolak.');
                redirect(url('trust/view', ['id' => $id]));
            }
            $d['status'] = 'Ditolak';
            $d['ditolak_oleh'] = current_user_name();
            $d['ditolak_pada'] = now_iso();
            $d['ditolak_sebab'] = $sebab;
            doc_add_trail($d, 'Ditolak', $sebab);
            audit_log('Dokumen amanah/deposit ditolak', $id);
            flash('success', 'Dokumen ditolak.');
            redirect(url('trust/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen amanah/deposit tidak ditemui.');
    redirect(url('trust/worklist'));

case 'trust_reopen':
    ensure_module('trust_deposit');
    ensure_can('create');
    $_SESSION['active_module'] = 'Amanah & Deposit';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['trust_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Ditolak') {
                flash('warning', 'Hanya dokumen Ditolak boleh dibuka semula.');
                redirect(url('trust/view', ['id' => $id]));
            }
            $d['status'] = 'Draf';
            doc_add_trail($d, 'Buka semula', 'Ditolak → Draf');
            audit_log('Dokumen amanah/deposit buka semula', $id);
            flash('success', 'Dokumen dibuka semula.');
            redirect(url('trust/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen amanah/deposit tidak ditemui.');
    redirect(url('trust/worklist'));

// ----------------------------
// Fasa 3 — Pinjaman/Pajakan workflow (mock)
// ----------------------------

case 'loan_lease_add_doc':
    ensure_module('loans_taxes');
    ensure_can('create');
    $_SESSION['active_module'] = 'Pinjaman & Pajakan';

    $t =& current_tenant();
    if (!isset($t['loan_lease_docs']) || !is_array($t['loan_lease_docs'])) $t['loan_lease_docs'] = [];

    $year = substr(system_date(), 0, 4);
    $prefix = 'LL-' . $year . '-';
    $id = next_running_id($prefix, $t['loan_lease_docs']);

    $tarikh = (string)($_POST['tarikh'] ?? system_date());
    $jenis = trim((string)($_POST['jenis'] ?? 'Pinjaman'));
    $pihak = trim((string)($_POST['pihak'] ?? ''));
    $perihal = trim((string)($_POST['perihal'] ?? ''));
    $jumlah = (float)($_POST['jumlah'] ?? 0);

    $dim = [
        'kw' => (string)($_POST['kw'] ?? ''),
        'jabatan' => (string)($_POST['jabatan'] ?? ''),
        'projek' => (string)($_POST['projek'] ?? ''),
        'lokasi' => (string)($_POST['lokasi'] ?? ''),
    ];

    if ($pihak === '' || $perihal === '' || $jumlah <= 0) {
        flash('danger', 'Sila lengkapkan Pihak, Perihal dan Jumlah.');
        redirect(url('loan_lease/worklist'));
    }

    $doc = [
        'id' => $id,
        'tarikh' => $tarikh,
        'jenis' => $jenis,
        'pihak' => $pihak,
        'perihal' => $perihal,
        'jumlah' => $jumlah,
        'dimensi' => $dim,
        'status' => 'Draf',
        'disedia_oleh' => current_user_name(),
        'disedia_pada' => now_iso(),
        'trail' => [],
    ];
    doc_add_trail($doc, 'Draf dicipta', $id);
    $t['loan_lease_docs'][] = $doc;

    audit_log('Cipta dokumen pinjaman/pajakan (Draf)', $id);
    flash('success', 'Dokumen pinjaman/pajakan dicipta: ' . $id);
    redirect(url('loan_lease/view', ['id' => $id]));

case 'loan_lease_submit_review':
    ensure_module('loans_taxes');
    ensure_can('create');
    $_SESSION['active_module'] = 'Pinjaman & Pajakan';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['loan_lease_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Draf') {
                flash('warning', 'Hanya dokumen Draf boleh dihantar untuk semakan.');
                redirect(url('loan_lease/view', ['id' => $id]));
            }
            $d['status'] = 'Untuk Semakan';
            doc_add_trail($d, 'Hantar untuk semakan', 'Draf → Untuk Semakan');
            audit_log('Dokumen pinjaman/pajakan dihantar untuk semakan', $id);
            flash('success', 'Dihantar untuk semakan.');
            redirect(url('loan_lease/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen pinjaman/pajakan tidak ditemui.');
    redirect(url('loan_lease/worklist'));

case 'loan_lease_submit_approval':
    ensure_module('loans_taxes');
    ensure_can('review');
    $_SESSION['active_module'] = 'Pinjaman & Pajakan';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['loan_lease_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Semakan') {
                flash('warning', 'Hanya dokumen Untuk Semakan boleh dihantar untuk kelulusan.');
                redirect(url('loan_lease/view', ['id' => $id]));
            }
            $d['status'] = 'Untuk Kelulusan';
            $d['disemak_oleh'] = current_user_name();
            $d['disemak_pada'] = now_iso();
            doc_add_trail($d, 'Disemak', 'Untuk Semakan → Untuk Kelulusan');
            audit_log('Dokumen pinjaman/pajakan disemak', $id);
            flash('success', 'Disemak & dihantar kepada Pelulus.');
            redirect(url('loan_lease/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen pinjaman/pajakan tidak ditemui.');
    redirect(url('loan_lease/worklist'));

case 'loan_lease_approve':
    ensure_module('loans_taxes');
    ensure_can('approve');
    $_SESSION['active_module'] = 'Pinjaman & Pajakan';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['loan_lease_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Kelulusan') {
                flash('warning', 'Hanya dokumen Untuk Kelulusan boleh diluluskan.');
                redirect(url('loan_lease/view', ['id' => $id]));
            }
            $d['status'] = 'Diluluskan';
            $d['dilulus_oleh'] = current_user_name();
            $d['dilulus_pada'] = now_iso();
            doc_add_trail($d, 'Diluluskan', 'Untuk Kelulusan → Diluluskan');
            audit_log('Dokumen pinjaman/pajakan diluluskan', $id);
            flash('success', 'Dokumen diluluskan.');
            redirect(url('loan_lease/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen pinjaman/pajakan tidak ditemui.');
    redirect(url('loan_lease/worklist'));

case 'loan_lease_post':
    ensure_module('loans_taxes');
    ensure_can('post');
    $_SESSION['active_module'] = 'Pinjaman & Pajakan';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['loan_lease_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Diluluskan') {
                flash('warning', 'Hanya dokumen Diluluskan boleh dipos.');
                redirect(url('loan_lease/view', ['id' => $id]));
            }
            $d['status'] = 'Dipost';
            $d['dipos_oleh'] = current_user_name();
            $d['dipos_pada'] = now_iso();
            doc_add_trail($d, 'Dipost', 'Diluluskan → Dipost');
            audit_log('Dokumen pinjaman/pajakan dipost', $id);
            system_log('Dokumen pinjaman/pajakan dipost', $id);
            flash('success', 'Dokumen dipost.');
            redirect(url('loan_lease/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen pinjaman/pajakan tidak ditemui.');
    redirect(url('loan_lease/worklist'));

case 'loan_lease_reject':
    ensure_module('loans_taxes');
    ensure_can('reject');
    $_SESSION['active_module'] = 'Pinjaman & Pajakan';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    $sebab = trim((string)($_POST['sebab'] ?? ''));
    foreach ($t['loan_lease_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            $st = (string)($d['status'] ?? '');
            if (!in_array($st, ['Untuk Semakan', 'Untuk Kelulusan'], true)) {
                flash('warning', 'Hanya dokumen Untuk Semakan/Untuk Kelulusan boleh ditolak.');
                redirect(url('loan_lease/view', ['id' => $id]));
            }
            $d['status'] = 'Ditolak';
            $d['ditolak_oleh'] = current_user_name();
            $d['ditolak_pada'] = now_iso();
            $d['ditolak_sebab'] = $sebab;
            doc_add_trail($d, 'Ditolak', $sebab);
            audit_log('Dokumen pinjaman/pajakan ditolak', $id);
            flash('success', 'Dokumen ditolak.');
            redirect(url('loan_lease/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen pinjaman/pajakan tidak ditemui.');
    redirect(url('loan_lease/worklist'));

case 'loan_lease_reopen':
    ensure_module('loans_taxes');
    ensure_can('create');
    $_SESSION['active_module'] = 'Pinjaman & Pajakan';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['loan_lease_docs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Ditolak') {
                flash('warning', 'Hanya dokumen Ditolak boleh dibuka semula.');
                redirect(url('loan_lease/view', ['id' => $id]));
            }
            $d['status'] = 'Draf';
            doc_add_trail($d, 'Buka semula', 'Ditolak → Draf');
            audit_log('Dokumen pinjaman/pajakan buka semula', $id);
            flash('success', 'Dokumen dibuka semula.');
            redirect(url('loan_lease/view', ['id' => $id]));
        }
    }
    flash('danger', 'Dokumen pinjaman/pajakan tidak ditemui.');
    redirect(url('loan_lease/worklist'));

// ----------------------------
// Fasa 3 — Payroll workflow (mock)
// ----------------------------

case 'payroll_add_run':
    ensure_module('payroll');
    ensure_can('create');
    $_SESSION['active_module'] = 'Gaji';

    $t =& current_tenant();
    if (!isset($t['payroll_runs']) || !is_array($t['payroll_runs'])) $t['payroll_runs'] = [];

    $tempoh = trim((string)($_POST['tempoh'] ?? ''));
    if ($tempoh === '') $tempoh = substr(system_date(), 0, 7);
    $id = 'PAY-' . str_replace('-', '', $tempoh);

    $tarikh = (string)($_POST['tarikh'] ?? system_date());
    $kasar = (float)($_POST['jumlah_kasar'] ?? 0);
    $potong = (float)($_POST['potongan'] ?? 0);
    $bersih = (float)($_POST['jumlah_bersih'] ?? 0);

    $dim = [
        'kw' => (string)($_POST['kw'] ?? ''),
        'jabatan' => (string)($_POST['jabatan'] ?? ''),
        'projek' => (string)($_POST['projek'] ?? ''),
        'lokasi' => (string)($_POST['lokasi'] ?? ''),
    ];

    if ($kasar <= 0 || $bersih <= 0) {
        flash('danger', 'Sila lengkapkan jumlah gaji.');
        redirect(url('payroll/worklist'));
    }

    // Elak duplicate ID
    foreach ($t['payroll_runs'] as $r) {
        if (($r['id'] ?? '') === $id) {
            flash('warning', 'Run gaji untuk tempoh ini sudah wujud: ' . $id);
            redirect(url('payroll/view', ['id' => $id]));
        }
    }

    $doc = [
        'id' => $id,
        'tempoh' => $tempoh,
        'tarikh' => $tarikh,
        'jumlah_kasar' => $kasar,
        'potongan' => $potong,
        'jumlah_bersih' => $bersih,
        'dimensi' => $dim,
        'status' => 'Draf',
        'disedia_oleh' => current_user_name(),
        'disedia_pada' => now_iso(),
        'trail' => [],
    ];
    doc_add_trail($doc, 'Draf dicipta', $id);
    $t['payroll_runs'][] = $doc;

    audit_log('Cipta run gaji (Draf)', $id);
    flash('success', 'Run gaji dicipta: ' . $id);
    redirect(url('payroll/view', ['id' => $id]));

case 'payroll_submit_review':
    ensure_module('payroll');
    ensure_can('create');
    $_SESSION['active_module'] = 'Gaji';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['payroll_runs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Draf') {
                flash('warning', 'Hanya run gaji Draf boleh dihantar untuk semakan.');
                redirect(url('payroll/view', ['id' => $id]));
            }
            $d['status'] = 'Untuk Semakan';
            doc_add_trail($d, 'Hantar untuk semakan', 'Draf → Untuk Semakan');
            audit_log('Run gaji dihantar untuk semakan', $id);
            flash('success', 'Dihantar untuk semakan.');
            redirect(url('payroll/view', ['id' => $id]));
        }
    }
    flash('danger', 'Run gaji tidak ditemui.');
    redirect(url('payroll/worklist'));

case 'payroll_submit_approval':
    ensure_module('payroll');
    ensure_can('review');
    $_SESSION['active_module'] = 'Gaji';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['payroll_runs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Semakan') {
                flash('warning', 'Hanya run gaji Untuk Semakan boleh dihantar untuk kelulusan.');
                redirect(url('payroll/view', ['id' => $id]));
            }
            $d['status'] = 'Untuk Kelulusan';
            $d['disemak_oleh'] = current_user_name();
            $d['disemak_pada'] = now_iso();
            doc_add_trail($d, 'Disemak', 'Untuk Semakan → Untuk Kelulusan');
            audit_log('Run gaji disemak', $id);
            flash('success', 'Disemak & dihantar kepada Pelulus.');
            redirect(url('payroll/view', ['id' => $id]));
        }
    }
    flash('danger', 'Run gaji tidak ditemui.');
    redirect(url('payroll/worklist'));

case 'payroll_approve':
    ensure_module('payroll');
    ensure_can('approve');
    $_SESSION['active_module'] = 'Gaji';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['payroll_runs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Untuk Kelulusan') {
                flash('warning', 'Hanya run gaji Untuk Kelulusan boleh diluluskan.');
                redirect(url('payroll/view', ['id' => $id]));
            }
            $d['status'] = 'Diluluskan';
            $d['dilulus_oleh'] = current_user_name();
            $d['dilulus_pada'] = now_iso();
            doc_add_trail($d, 'Diluluskan', 'Untuk Kelulusan → Diluluskan');
            audit_log('Run gaji diluluskan', $id);
            flash('success', 'Run gaji diluluskan.');
            redirect(url('payroll/view', ['id' => $id]));
        }
    }
    flash('danger', 'Run gaji tidak ditemui.');
    redirect(url('payroll/worklist'));

case 'payroll_post':
    ensure_module('payroll');
    ensure_can('post');
    $_SESSION['active_module'] = 'Gaji';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['payroll_runs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Diluluskan') {
                flash('warning', 'Hanya run gaji Diluluskan boleh dipos.');
                redirect(url('payroll/view', ['id' => $id]));
            }

            // Mock integrasi: jana jurnal GL ringkas (jika modul GL aktif)
            if (module_enabled('gl')) {
                if (!isset($t['journals']) || !is_array($t['journals'])) $t['journals'] = [];
                $year = substr(system_date(), 0, 4);
                $jPrefix = 'J-' . $year . '-';
                $jid = next_running_id($jPrefix, $t['journals']);
                $net = (float)($d['jumlah_bersih'] ?? 0);
                $gross = (float)($d['jumlah_kasar'] ?? 0);
                $ded = (float)($d['potongan'] ?? 0);
                $salaryExp = 'B11000';
                $cash = 'A11000';
                $liab = 'L12000';
                $baris = [
                    ['akaun' => $salaryExp, 'debit' => $gross, 'kredit' => 0.00, 'catatan' => 'Belanja gaji'],
                ];
                if ($ded > 0) {
                    $baris[] = ['akaun' => $liab, 'debit' => 0.00, 'kredit' => $ded, 'catatan' => 'Potongan (liabiliti)'];
                }
                $baris[] = ['akaun' => $cash, 'debit' => 0.00, 'kredit' => $net, 'catatan' => 'Bayaran bersih (mock)'];

                $j = [
                    'id' => $jid,
                    'tarikh' => system_date(),
                    'rujukan' => $id,
                    'keterangan' => 'Pos gaji tempoh ' . ($d['tempoh'] ?? ''),
                    'status' => 'Dipost',
                    'dimensi' => $d['dimensi'] ?? [],
                    'baris' => $baris,
                    'trail' => [],
                ];
                journal_add_trail($j, 'Auto jurnal', 'Dijana dari ' . $id);
                $t['journals'][] = $j;
                $d['gl_journal_id'] = $jid;
            }

            $d['status'] = 'Dipost';
            $d['dipos_oleh'] = current_user_name();
            $d['dipos_pada'] = now_iso();
            doc_add_trail($d, 'Dipost', 'Diluluskan → Dipost');
            audit_log('Run gaji dipost', $id);
            system_log('Run gaji dipost', $id);
            flash('success', 'Run gaji dipost.');
            redirect(url('payroll/view', ['id' => $id]));
        }
    }
    flash('danger', 'Run gaji tidak ditemui.');
    redirect(url('payroll/worklist'));

case 'payroll_reject':
    ensure_module('payroll');
    ensure_can('reject');
    $_SESSION['active_module'] = 'Gaji';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    $sebab = trim((string)($_POST['sebab'] ?? ''));
    foreach ($t['payroll_runs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            $st = (string)($d['status'] ?? '');
            if (!in_array($st, ['Untuk Semakan', 'Untuk Kelulusan'], true)) {
                flash('warning', 'Hanya run gaji Untuk Semakan/Untuk Kelulusan boleh ditolak.');
                redirect(url('payroll/view', ['id' => $id]));
            }
            $d['status'] = 'Ditolak';
            $d['ditolak_oleh'] = current_user_name();
            $d['ditolak_pada'] = now_iso();
            $d['ditolak_sebab'] = $sebab;
            doc_add_trail($d, 'Ditolak', $sebab);
            audit_log('Run gaji ditolak', $id);
            flash('success', 'Run gaji ditolak.');
            redirect(url('payroll/view', ['id' => $id]));
        }
    }
    flash('danger', 'Run gaji tidak ditemui.');
    redirect(url('payroll/worklist'));

case 'payroll_reopen':
    ensure_module('payroll');
    ensure_can('create');
    $_SESSION['active_module'] = 'Gaji';
    $t =& current_tenant();
    $id = (string)($_POST['id'] ?? '');
    foreach ($t['payroll_runs'] as &$d) {
        if (($d['id'] ?? '') === $id) {
            if (($d['status'] ?? '') !== 'Ditolak') {
                flash('warning', 'Hanya run gaji Ditolak boleh dibuka semula.');
                redirect(url('payroll/view', ['id' => $id]));
            }
            $d['status'] = 'Draf';
            doc_add_trail($d, 'Buka semula', 'Ditolak → Draf');
            audit_log('Run gaji buka semula', $id);
            flash('success', 'Run gaji dibuka semula.');
            redirect(url('payroll/view', ['id' => $id]));
        }
    }
    flash('danger', 'Run gaji tidak ditemui.');
    redirect(url('payroll/worklist'));

        case 'reset_demo':
            session_destroy();
            session_start();
            flash('success', 'Demo direset.');
            redirect(url('dashboard'));

        
        
        // ======================================================
        // Operasi PBT — Cukai Pintu/Bandar
        // ======================================================
        case 'tax_add_premises':
            ensure_module('quit_rent');
            $_SESSION['active_module'] = 'Operasi PBT';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh tambah premis.');
                redirect(url('operasi/cukai'));
            }

            $akaun = trim((string)($_POST['akaun'] ?? ''));
            $customerId = trim((string)($_POST['customer_id'] ?? ''));
            $alamat = trim((string)($_POST['alamat'] ?? ''));
            $zon = trim((string)($_POST['zon'] ?? ''));
            $keluasan = (float)str_replace(',', '', (string)($_POST['keluasan'] ?? '0'));
            $tempohHari = (int)($_POST['tempoh_hari'] ?? 30);
            $kitaran = (string)($_POST['kitaran'] ?? 'Suku Tahun');
            $recurring = (int)($_POST['recurring'] ?? 1) === 1;

            $amaunPintu = (float)str_replace(',', '', (string)($_POST['amaun_pintu'] ?? '0'));
            $amaunBandar = (float)str_replace(',', '', (string)($_POST['amaun_bandar'] ?? '0'));

            if ($akaun === '' || $alamat === '') {
                flash('danger', 'Sila lengkapkan No Akaun & Alamat.');
                redirect(url('operasi/cukai'));
            }

            $t =& current_tenant();
            if (!isset($t['tax']) || !is_array($t['tax'])) $t['tax'] = ['premises' => [], 'bills' => []];

            $zones = $t['masters']['tax_zones'] ?? [];
            $zone = null;
            foreach ($zones as $z) {
                if ((string)($z['kod'] ?? '') === $zon) { $zone = $z; break; }
            }

            if (($amaunPintu <= 0 || $amaunBandar <= 0) && $zone && ((string)($zone['asas'] ?? '') === 'Keluasan') && $keluasan > 0) {
                if ($amaunPintu <= 0) $amaunPintu = $keluasan * (float)($zone['kadar_pintu'] ?? 0);
                if ($amaunBandar <= 0) $amaunBandar = $keluasan * (float)($zone['kadar_bandar'] ?? 0);
            }

            $id = next_running_id('PRM-', $t['tax']['premises'], 4);
            $row = [
                'id' => $id,
                'akaun' => $akaun,
                'customer_id' => $customerId,
                'alamat' => $alamat,
                'zon' => $zon,
                'keluasan' => $keluasan,
                'tempoh_hari' => $tempohHari,
                'kitaran' => $kitaran,
                'recurring' => $recurring ? 1 : 0,
                'amaun_pintu' => $amaunPintu,
                'amaun_bandar' => $amaunBandar,
                'status' => 'Dipost',
                'trail' => [],
            ];
            doc_add_trail($row, 'Cipta', 'Premis cukai disimpan.');
            $t['tax']['premises'][] = $row;

            audit_log('Cukai: tambah premis', $id);
            flash('success', 'Premis berjaya ditambah: ' . $id);
            redirect(url('operasi/cukai'));

        case 'tax_generate_bills':
            ensure_module('quit_rent');
            $_SESSION['active_module'] = 'Operasi PBT';
            if (!in_array(current_user_role(), ['Penyedia', 'Admin Sistem'], true)) {
                flash('danger', 'Hanya Penyedia boleh jana bil.');
                redirect(url('operasi/cukai'));
            }

            $tahun = (int)($_POST['tahun'] ?? (int)date('Y'));
            $premisId = trim((string)($_POST['premis_id'] ?? ''));

            $t =& current_tenant();
            if (!isset($t['tax']) || !is_array($t['tax'])) $t['tax'] = ['premises' => [], 'bills' => []];

            $zones = $t['masters']['tax_zones'] ?? [];
            $bills =& $t['tax']['bills'];

            $premises = $t['tax']['premises'] ?? [];
            $targets = [];
            foreach ($premises as $p) {
                if ($premisId !== '' && (string)($p['id'] ?? '') !== $premisId) continue;
                $targets[] = $p;
            }

            $created = 0;
            $today = system_date();

            foreach ($targets as $p) {
                $pid = (string)($p['id'] ?? '');
                $kitaran = (string)($p['kitaran'] ?? 'Tahunan');
                $tempohHari = (int)($p['tempoh_hari'] ?? 30);
                $keluasan = (float)($p['keluasan'] ?? 0);
                $zon = (string)($p['zon'] ?? '');

                $zone = null;
                foreach ($zones as $z) { if ((string)($z['kod'] ?? '') === $zon) { $zone = $z; break; } }

                $annualPintu = (float)($p['amaun_pintu'] ?? 0);
                $annualBandar = (float)($p['amaun_bandar'] ?? 0);

                if (($annualPintu <= 0 || $annualBandar <= 0) && $zone && ((string)($zone['asas'] ?? '') === 'Keluasan') && $keluasan > 0) {
                    if ($annualPintu <= 0) $annualPintu = $keluasan * (float)($zone['kadar_pintu'] ?? 0);
                    if ($annualBandar <= 0) $annualBandar = $keluasan * (float)($zone['kadar_bandar'] ?? 0);
                }

                $periods = 1;
                if ($kitaran === 'Separuh Tahun') $periods = 2;
                if ($kitaran === 'Suku Tahun') $periods = 4;
                if ($kitaran === 'Bulanan') $periods = 12;

                $labels = [];
                if ($periods === 1) $labels = ['TAHUN'];
                if ($periods === 2) $labels = ['H1','H2'];
                if ($periods === 4) $labels = ['Q1','Q2','Q3','Q4'];
                if ($periods === 12) $labels = ['Jan','Feb','Mac','Apr','Mei','Jun','Jul','Ogos','Sep','Okt','Nov','Dis'];

                // helper create per period amount with rounding and adjust last
                $makeAmounts = function(float $annual) use ($periods) {
                    $arr = [];
                    if ($annual <= 0) return $arr;
                    $base = round($annual / $periods, 2);
                    for ($i=1; $i<=$periods; $i++) $arr[] = $base;
                    $sum = round(array_sum($arr), 2);
                    $diff = round($annual - $sum, 2);
                    if (abs($diff) > 0.0001) $arr[$periods-1] = round($arr[$periods-1] + $diff, 2);
                    return $arr;
                };

                $pintuArr = $makeAmounts($annualPintu);
                $bandarArr = $makeAmounts($annualBandar);

                for ($i=0; $i<$periods; $i++) {
                    $tempoh = (string)($labels[$i] ?? ('P' . ($i+1)));

                    foreach ([['jenis'=>'Cukai Pintu','arr'=>$pintuArr], ['jenis'=>'Cukai Bandar','arr'=>$bandarArr]] as $set) {
                        $jenis = $set['jenis'];
                        $arr = $set['arr'];
                        if (!isset($arr[$i]) || (float)$arr[$i] <= 0) continue;

                        // prevent duplicate for same premis+jenis+tahun+tempoh
                        $exists = false;
                        foreach ($bills as $bb) {
                            if ((string)($bb['premis_id'] ?? '') === $pid
                              && (string)($bb['jenis_cukai'] ?? '') === $jenis
                              && (int)($bb['tahun'] ?? 0) === $tahun
                              && (string)($bb['tempoh'] ?? '') === $tempoh) { $exists = true; break; }
                        }
                        if ($exists) continue;

                        $bid = next_running_id('BIL-', $bills, 5);
                        $due = date('Y-m-d', strtotime($today . ' +' . $tempohHari . ' days'));

                        $row = [
                            'id' => $bid,
                            'premis_id' => $pid,
                            'jenis_cukai' => $jenis,
                            'tahun' => $tahun,
                            'tempoh' => $tempoh,
                            'tarikh_bil' => $today,
                            'tarikh_tamat' => $due,
                            'amaun' => (float)$arr[$i],
                            'status' => 'Draf',
                            'ar_invoice_id' => '',
                            'trail' => [],
                        ];
                        doc_add_trail($row, 'Jana Bil', 'Bil dijana automatik.');
                        $bills[] = $row;
                        $created++;
                    }
                }
            }

            audit_log('Cukai: jana bil', 'Tahun ' . $tahun . ' • Bil baharu: ' . $created);
            flash('success', 'Bil dijana: ' . $created . ' rekod (jika tiada duplikasi).');
            redirect(url('operasi/cukai', ['tahun' => (string)$tahun]));

        case 'tax_bill_workflow':
            ensure_module('quit_rent');
            $_SESSION['active_module'] = 'Operasi PBT';

            $id = (string)($_POST['id'] ?? '');
            $step = (string)($_POST['step'] ?? '');

            $t =& current_tenant();
            if (!isset($t['tax']) || !is_array($t['tax'])) $t['tax'] = ['premises' => [], 'bills' => []];

            $bills =& $t['tax']['bills'];
            $found = false;

            foreach ($bills as $i => $b) {
                if ((string)($b['id'] ?? '') !== $id) continue;
                $found = true;

                $status = (string)($b['status'] ?? 'Draf');
                $next = null;

                if ($step === 'submit_review' && $status === 'Draf' && can_do('create')) $next = 'Untuk Semakan';
                if ($step === 'submit_approval' && $status === 'Untuk Semakan' && can_do('review')) $next = 'Untuk Kelulusan';
                if ($step === 'approve' && $status === 'Untuk Kelulusan' && can_do('approve')) $next = 'Diluluskan';
                if ($step === 'post' && $status === 'Diluluskan' && can_do('post')) $next = 'Dipost';
                if ($step === 'reject' && in_array($status, ['Untuk Semakan','Untuk Kelulusan'], true) && can_do('reject')) $next = 'Ditolak';
                if ($step === 'reopen' && $status === 'Ditolak' && can_do('create')) $next = 'Draf';

                // Admin override
                if (current_user_role() === 'Admin Sistem') {
                    if ($step === 'submit_review') $next = 'Untuk Semakan';
                    if ($step === 'submit_approval') $next = 'Untuk Kelulusan';
                    if ($step === 'approve') $next = 'Diluluskan';
                    if ($step === 'post') $next = 'Dipost';
                    if ($step === 'reject') $next = 'Ditolak';
                    if ($step === 'reopen') $next = 'Draf';
                }

                if ($next === null) {
                    flash('danger', 'Tindakan tidak dibenarkan untuk status semasa.');
                    redirect(url('operasi/cukai_bil', ['id' => $id]));
                }

                $b['status'] = $next;
                doc_add_trail($b, 'Workflow', $status . ' → ' . $next);

                // Posting creates AR invoice (mock)
                if ($step === 'post') {
                    $penghutang = (string)($b['premis_id'] ?? '');
                    // try get customer id from premises
                    foreach (($t['tax']['premises'] ?? []) as $p) {
                        if ((string)($p['id'] ?? '') === (string)($b['premis_id'] ?? '')) {
                            $penghutang = (string)($p['customer_id'] ?? $penghutang);
                            break;
                        }
                    }

                    $tarikh = system_date();
                    $perihal = 'Bil ' . (string)($b['jenis_cukai'] ?? 'Cukai') . ' (' . (string)($b['tahun'] ?? '') . ' ' . (string)($b['tempoh'] ?? '') . ')';
                    $jumlah = (float)($b['amaun'] ?? 0);
                    $due = (string)($b['tarikh_tamat'] ?? date('Y-m-d', strtotime($tarikh . ' +30 days')));

                    $arId = 'AR-' . date('Y') . '-' . str_pad((string)(count($t['ar_invoices'] ?? []) + 1), 4, '0', STR_PAD_LEFT);
                    $t['ar_invoices'][] = ['id' => $arId, 'tarikh' => $tarikh, 'penghutang' => $penghutang, 'perihal' => $perihal, 'jumlah' => $jumlah, 'baki' => $jumlah, 'due' => $due, 'status' => 'Terbuka'];

                    $b['ar_invoice_id'] = $arId;
                    doc_add_trail($b, 'Posting', 'AR Invois dijana: ' . $arId);
                    audit_log('Cukai: post bil', $id . ' → ' . $arId);
                }

                $bills[$i] = $b;
                flash('success', 'Bil dikemaskini.');
                redirect(url('operasi/cukai_bil', ['id' => $id]));
            }

            if (!$found) {
                flash('danger', 'Bil tidak ditemui.');
                redirect(url('operasi/cukai'));
            }
            break;

// ======================================================
        // Data Induk (Master Data)
        // ======================================================
        case 'master_add':
            ensure_can('view');
            ensure_role(['Admin Sistem']);
            $_SESSION['active_module'] = 'Data Induk';

            $type = (string)($_POST['master_type'] ?? '');
            $def = master_def($type);
            if (!$def) {
                flash('danger', 'Jenis master data tidak sah.');
                redirect(url('master/list', ['type' => 'pembekal']));
            }

            $kod = trim((string)($_POST['kod'] ?? ''));
            $nama = trim((string)($_POST['nama'] ?? ''));
            $jenis = trim((string)($_POST['jenis'] ?? ''));
            $noId = trim((string)($_POST['no_id'] ?? ''));
            $ssm = trim((string)($_POST['ssm'] ?? ''));
            $telefon = trim((string)($_POST['telefon'] ?? ''));
            $emel = trim((string)($_POST['emel'] ?? ''));
            $unit = trim((string)($_POST['unit'] ?? ''));
            $noAkaun = trim((string)($_POST['no_akaun'] ?? ''));
            $coa = trim((string)($_POST['coa'] ?? ''));
            $asas = trim((string)($_POST['asas'] ?? ''));
            $kadarPintu = (float)($_POST['kadar_pintu'] ?? 0);
            $kadarBandar = (float)($_POST['kadar_bandar'] ?? 0);
            $ambang = (float)($_POST['ambang'] ?? 0);
            $harga = (float)($_POST['harga'] ?? 0);
            $fi = (float)($_POST['fi'] ?? 0);

            if ($type !== 'pelanggan' && $nama === '') {
                flash('danger', 'Sila isi Nama.');
                redirect(url('master/list', ['type' => $type]));
            }
            if ($type === 'pelanggan' && $nama === '') {
                flash('danger', 'Sila isi Nama pelanggan.');
                redirect(url('master/list', ['type' => $type]));
            }

            $list =& master_list_ref($type);
            $prefix = (string)($def['id_prefix'] ?? 'M-');
            $id = next_running_id($prefix, $list, 4);

            $row = [
                'id' => $id,
                'kod' => $kod,
                'nama' => $nama,
                'status' => 'Draf',
                'trail' => [],
            ];

            if ($type === 'pelanggan') {
                $row['jenis'] = $jenis !== '' ? $jenis : 'Individu';
                $row['no_id'] = $noId;
            }
            if ($type === 'pembekal') {
                $row['ssm'] = $ssm;
                $row['telefon'] = $telefon;
                $row['emel'] = $emel;
            }
            if ($type === 'item') {
                $row['unit'] = $unit;
                $row['harga'] = $harga;
            }
            if ($type === 'bank') {
                $row['no_akaun'] = $noAkaun;
            }
            if ($type === 'kod_hasil' || $type === 'kod_belanja') {
                $row['coa'] = $coa;
            }
            if ($type === 'zon_cukai') {
                $row['asas'] = $asas !== '' ? $asas : 'Keluasan';
                $row['kadar_pintu'] = $kadarPintu;
                $row['kadar_bandar'] = $kadarBandar;
            }
            if ($type === 'jenis_perolehan') {
                $row['ambang'] = $ambang;
            }
            if ($type === 'jenis_lesen') {
                $row['fi'] = $fi;
            }

            doc_add_trail($row, 'Cipta', 'Rekod draf master data.');
            $list[] = $row;

            audit_log('MASTER: CIPTA', $type . ' ' . $id);
            flash('success', 'Rekod master data berjaya disimpan (Draf).');
            redirect(url('master/list', ['type' => $type]));

        case 'master_workflow':
            ensure_can('view');
            ensure_role(['Admin Sistem']);
            $_SESSION['active_module'] = 'Data Induk';

            $type = (string)($_POST['master_type'] ?? '');
            $id = (string)($_POST['id'] ?? '');
            $step = (string)($_POST['step'] ?? '');

            $def = master_def($type);
            if (!$def || $id === '') {
                flash('danger', 'Rekod tidak sah.');
                redirect(url('master/list', ['type' => 'pembekal']));
            }

            $ok = master_update($type, $id, function(array &$row) use ($step) {
                $status = (string)($row['status'] ?? 'Draf');

                $next = null;
                if ($step === 'submit_review' && ($status === 'Draf' || $status === 'Ditolak')) $next = 'Untuk Semakan';
                if ($step === 'submit_approval' && $status === 'Untuk Semakan') $next = 'Untuk Kelulusan';
                if ($step === 'approve' && $status === 'Untuk Kelulusan') $next = 'Diluluskan';
                if ($step === 'post' && $status === 'Diluluskan') $next = 'Dipost';
                if ($step === 'reject' && ($status === 'Untuk Semakan' || $status === 'Untuk Kelulusan')) $next = 'Ditolak';
                if ($step === 'reopen' && $status === 'Ditolak') $next = 'Draf';

                if ($next === null) return;

                $row['status'] = $next;
                doc_add_trail($row, 'Workflow', $status . ' → ' . $next);
            });

            if ($ok) {
                audit_log('MASTER: WORKFLOW', $type . ' ' . $id . ' (' . $step . ')');
                flash('success', 'Status dikemaskini.');
            } else {
                flash('danger', 'Rekod tidak ditemui.');
            }

            redirect(url('master/view', ['type' => $type, 'id' => $id]));

        case 'dimensi_add':
            ensure_can('view');
            ensure_role(['Admin Sistem']);
            $_SESSION['active_module'] = 'Data Induk';

            $dim = (string)($_POST['dimensi'] ?? '');
            $kod = strtoupper(trim((string)($_POST['kod'] ?? '')));
            $nama = trim((string)($_POST['nama'] ?? ''));

            if (!isset($_SESSION['dimensi'][$dim]) || !is_array($_SESSION['dimensi'][$dim])) {
                flash('danger', 'Dimensi tidak sah.');
                redirect(url('master/dimensi'));
            }
            if ($kod === '' || $nama === '') {
                flash('danger', 'Sila isi Kod dan Nama.');
                redirect(url('master/dimensi', ['tab' => $dim]));
            }

            // elak duplicate kod
            foreach ($_SESSION['dimensi'][$dim] as $row) {
                if (strtoupper((string)($row['kod'] ?? '')) === $kod) {
                    flash('danger', 'Kod sudah wujud.');
                    redirect(url('master/dimensi', ['tab' => $dim]));
                }
            }

            $_SESSION['dimensi'][$dim][] = ['kod' => $kod, 'nama' => $nama];
            audit_log('DIMENSI: TAMBAH', $dim . ' ' . $kod);
            flash('success', 'Dimensi ditambah.');
            redirect(url('master/dimensi', ['tab' => $dim]));

        case 'dimensi_delete':
            ensure_can('view');
            ensure_role(['Admin Sistem']);
            $_SESSION['active_module'] = 'Data Induk';

            $dim = (string)($_POST['dimensi'] ?? '');
            $kod = strtoupper(trim((string)($_POST['kod'] ?? '')));

            if (!isset($_SESSION['dimensi'][$dim]) || !is_array($_SESSION['dimensi'][$dim])) {
                flash('danger', 'Dimensi tidak sah.');
                redirect(url('master/dimensi'));
            }

            $_SESSION['dimensi'][$dim] = array_values(array_filter($_SESSION['dimensi'][$dim], fn($r) => strtoupper((string)($r['kod'] ?? '')) !== $kod));
            audit_log('DIMENSI: PADAM', $dim . ' ' . $kod);
            flash('success', 'Dimensi dipadam.');
            redirect(url('master/dimensi', ['tab' => $dim]));

default:
            flash('danger', 'Tindakan tidak disokong.');
            redirect(url('dashboard'));
    }
}
