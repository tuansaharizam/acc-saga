<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function seed_if_needed(): void {
    if (!empty($_SESSION['seeded'])) {
        return;
    }

    $_SESSION['seeded'] = true;

    // Tarikh sistem (untuk demo config "kuat kuasa" modul, laporan, dll.)
    // Dalam sistem sebenar: guna tarikh server + tempoh kewangan.
    $_SESSION['system_date'] = $_SESSION['system_date'] ?? '2026-03-05';

    // Tetapan keselamatan demo (auto logoff, dll.)
    $_SESSION['security'] = $_SESSION['security'] ?? [
        'idle_timeout_min' => 20, // auto logoff selepas 20 min tidak aktif
        'session_name' => 'PBT-SaaS-Mockup',
    ];

    /**
     * Demo profiles (mock login).
     * Digunakan untuk demo aliran kerja: Penyedia → Penyemak → Pelulus.
     */
    $_SESSION['profiles'] = [
        // =====================================================
        // Jabatan Perkhidmatan Perbandaran (PERB) – demo fokus dahulu
        // Penyedia/Penyemak adalah dalam jabatan yang sama.
        // =====================================================
        'keb_penyedia' => ['id' => 'u1', 'nama' => 'Aina', 'peranan' => 'Penyedia', 'dept' => 'KEB', 'emel' => 'aina@demo.gov.my'],
        'keb_penyemak' => ['id' => 'u2', 'nama' => 'Siti', 'peranan' => 'Penyemak', 'dept' => 'KEB', 'emel' => 'siti@demo.gov.my'],
        'kes_penyedia' => ['id' => 'u7', 'nama' => 'Azman', 'peranan' => 'Penyedia', 'dept' => 'KES', 'emel' => 'azman@demo.gov.my'],
        'kes_penyemak' => ['id' => 'u8', 'nama' => 'Nadia', 'peranan' => 'Penyemak', 'dept' => 'KES', 'emel' => 'nadia@demo.gov.my'],

        // =====================================================
        // Jabatan Kejuruteraan (KEJ) – contoh (BGE/MEK/INF)
        // =====================================================
        'bge_penyedia' => ['id' => 'u11', 'nama' => 'Haziq', 'peranan' => 'Penyedia', 'dept' => 'BGE', 'emel' => 'haziq@demo.gov.my'],
        'bge_penyemak' => ['id' => 'u12', 'nama' => 'Lina', 'peranan' => 'Penyemak', 'dept' => 'BGE', 'emel' => 'lina@demo.gov.my'],
        'mek_penyedia' => ['id' => 'u13', 'nama' => 'Hakim', 'peranan' => 'Penyedia', 'dept' => 'MEK', 'emel' => 'hakim@demo.gov.my'],
        'mek_penyemak' => ['id' => 'u14', 'nama' => 'Anis', 'peranan' => 'Penyemak', 'dept' => 'MEK', 'emel' => 'anis@demo.gov.my'],
        'inf_penyedia' => ['id' => 'u15', 'nama' => 'Syafiq', 'peranan' => 'Penyedia', 'dept' => 'INF', 'emel' => 'syafiq@demo.gov.my'],
        'inf_penyemak' => ['id' => 'u16', 'nama' => 'Mira', 'peranan' => 'Penyemak', 'dept' => 'INF', 'emel' => 'mira@demo.gov.my'],

        // =====================================================
        // Contoh jabatan lain (Legacy / rujukan demo)
        // =====================================================
        'lis_penyedia' => ['id' => 'u9', 'nama' => 'Farah', 'peranan' => 'Penyedia', 'dept' => 'LIS', 'emel' => 'farah@demo.gov.my'],
        'lis_penyemak' => ['id' => 'u10', 'nama' => 'Rizal', 'peranan' => 'Penyemak', 'dept' => 'LIS', 'emel' => 'rizal@demo.gov.my'],

        // Pelulus & Pos adalah majlis-wide
        'pelulus' => ['id' => 'u3', 'nama' => 'Nora', 'peranan' => 'Pelulus', 'dept' => '', 'emel' => 'nora@demo.gov.my'],
        'pos' => ['id' => 'u6', 'nama' => 'Hafiz', 'peranan' => 'Pegawai Pos', 'dept' => '', 'emel' => 'hafiz@demo.gov.my'],

        'audit' => ['id' => 'u4', 'nama' => 'Audit (Read-only)', 'peranan' => 'Juruaudit', 'dept' => '', 'emel' => 'audit@demo.gov.my'],
        'admin' => ['id' => 'u5', 'nama' => 'Admin Sistem', 'peranan' => 'Admin Sistem', 'dept' => '', 'emel' => 'admin@demo.gov.my'],
    ];

    // Default: fokus PERB (Bahagian Kebersihan)
    // Nota: kita set profile default, tetapi TIDAK auto-login.
    // User akan login melalui halaman Log Masuk (demo).
    $_SESSION['current_profile'] = 'keb_penyedia';

    /**
     * Dimensi (master) – untuk demo sahaja.
     * Nota: Dalam sistem sebenar, dimensi biasanya ditadbir oleh pentadbir dan boleh berbeza mengikut PBT.
     */
    $_SESSION['dimensi'] = [
        'kw' => [
            ['kod' => 'KW1', 'nama' => 'Kumpulan Wang Mengurus'],
            ['kod' => 'KW2', 'nama' => 'Kumpulan Wang Pembangunan'],
            ['kod' => 'KW3', 'nama' => 'Amanah / Deposit'],
        ],
        'jabatan' => [
            ['kod' => 'KEW', 'nama' => 'Jabatan Kewangan'],
            ['kod' => 'KEJ', 'nama' => 'Jabatan Kejuruteraan'],
            ['kod' => 'PERB', 'nama' => 'Jabatan Perkhidmatan Perbandaran'],
            ['kod' => 'KPP', 'nama' => 'Kesihatan & Persekitaran'],
            ['kod' => 'LDS', 'nama' => 'Jabatan Landskap'],
            ['kod' => 'PKT', 'nama' => 'Penguatkuasaan'],
            ['kod' => 'LIS', 'nama' => 'Perlesenan'],
        ],
        'projek' => [
            ['kod' => 'PRJ-001', 'nama' => 'Naik Taraf Jalan & Longkang'],
            ['kod' => 'PRJ-002', 'nama' => 'Pembaikan Dewan Komuniti'],
            ['kod' => 'PRJ-003', 'nama' => 'Program Kebersihan Bandar'],
        ],
        'lokasi' => [
            ['kod' => 'HQ', 'nama' => 'Ibu Pejabat'],
            ['kod' => 'Z14', 'nama' => 'Zon Seksyen 14'],
            ['kod' => 'Z7', 'nama' => 'Zon Seksyen 7'],
            ['kod' => 'PPR', 'nama' => 'Kuarters / PPR'],
        ],
    ];

    // Master module catalog (keys used across tenants)
    $_SESSION['module_catalog'] = [
        // SAGA core modules
        'gl' => ['label' => 'Lejar Am', 'group' => 'Perakaunan'],
        'cash' => ['label' => 'Buku Tunai', 'group' => 'Perakaunan'],
        'ap' => ['label' => 'Akaun Belum Bayar', 'group' => 'Perakaunan'],
        'ar' => ['label' => 'Akaun Belum Terima', 'group' => 'Perakaunan'],
        'procurement' => ['label' => 'Perolehan', 'group' => 'Perolehan'],
        'assets' => ['label' => 'Pengurusan Aset', 'group' => 'Aset'],
        'inventory' => ['label' => 'Inventori', 'group' => 'Aset'],
        'payroll' => ['label' => 'Gaji', 'group' => 'Perakaunan'],
        'investment' => ['label' => 'Pelaburan', 'group' => 'Perakaunan'],
        'loans_taxes' => ['label' => 'Pinjaman & Pajakan', 'group' => 'Perakaunan'],
        'staff_loans' => ['label' => 'Pinjaman Kakitangan', 'group' => 'Perakaunan'],
        'advances_claims' => ['label' => 'Pendahuluan & Tuntutan Kakitangan', 'group' => 'Perakaunan'],
        'trust_deposit' => ['label' => 'Amanah & Deposit', 'group' => 'Perakaunan'],
        'budget' => ['label' => 'Kawalan Bajet', 'group' => 'Bajet'],
        'projects' => ['label' => 'Pengkosan Projek', 'group' => 'Bajet'],
        'mis' => ['label' => 'Sistem Maklumat Pengurusan', 'group' => 'Pentadbiran'],
        'admin' => ['label' => 'Pentadbiran Pengguna & Keselamatan', 'group' => 'Pentadbiran'],

        // Modul Operasi PBT
        'licensing' => ['label' => 'Lesen & Permit', 'group' => 'Operasi PBT'],
        'enforcement' => ['label' => 'Penguatkuasaan', 'group' => 'Operasi PBT'],
        'quit_rent' => ['label' => 'Cukai Taksiran / Cukai Pintu & Quit Rent', 'group' => 'Operasi PBT'],
        'asset_rental' => ['label' => 'Sewaan Aset/Premis', 'group' => 'Operasi PBT'],
        'asset_maintenance' => ['label' => 'Penyelenggaraan Aset', 'group' => 'Operasi PBT'],
        'development_order' => ['label' => 'Perintah Pembangunan', 'group' => 'Operasi PBT'],
    ];

    // =========================================================
    // Operasi PBT: Katalog Jabatan/Bahagian (template untuk semua PBT)
    // Nota: Ini contoh berdasarkan struktur PBT lazim. Dalam sistem sebenar,
    //       katalog ini perlu boleh dikonfigurasi per-tenant.
    // =========================================================
    $_SESSION['operasi_catalog'] = [
        [
            'code' => 'PERB',
            'group' => 'Jabatan Perkhidmatan Perbandaran',
            'depts' => [
                ['code' => 'KES', 'name' => 'Bahagian Kesihatan Awam', 'short' => 'Kesihatan', 'functions' => [
                    'Kawalan penyakit berjangkit, vektor dan operasi kawalan semasa wabak',
                    'Pemeriksaan & penggredan premis makanan',
                    'Pengurusan pengendali makanan & kawalan mutu',
                    'Pemeriksaan & penggredan tandas awam',
                    'Operasi kebersihan bulan Ramadan',
                    'Ceramah/pendidikan kesihatan awam',
                    'Operasi kawalan premis makanan dan penutupan premis',
                ]],
                ['code' => 'KEB', 'name' => 'Bahagian Kebersihan', 'short' => 'Kebersihan', 'functions' => [
                    'Pengurusan & pemantauan pembersihan jalan/tanah lapang/tempat awam & kutipan sampah',
                    'Pengurusan aktiviti memotong rumput (bahu jalan/kawasan perumahan/tanah lapang)',
                    'Pemantauan operasi tapak pelupusan sampah',
                    'Operasi tangkapan haiwan rayau',
                    'Penguatkuasaan undang-undang kecil mencegah kekotoran',
                    'Pemantauan perjalanan kenderaan angkut sampah',
                    'Gotong-royong & kempen kebersihan',
                    'Pengurusan & pemantauan pembersihan longkang',
                    'Penyediaan tempat, pemasangan khemah & kerusi',
                ]],
            ],
        ],
        [
            'code' => 'KEJ',
            'group' => 'Jabatan Kejuruteraan',
            'depts' => [
                ['code' => 'BGE', 'name' => 'Bahagian Bangunan & Elektrikal', 'short' => 'Bangunan', 'functions' => [
                    'Pengurusan kerja penyelenggaraan harta/premis Majlis',
                    'Penyelenggaraan bekalan elektrik (premis Majlis/kemudahan awam/perayaan/lampu isyarat/hiasan bandar)',
                    'Penyelenggaraan & pemantauan lifting station',
                    'Penyelenggaraan sistem telefon pejabat Majlis',
                    'Pengurusan & penyelenggaraan alat mencegah kebakaran',
                    'Pelaksanaan projek Majlis & penyelarasan projek Persekutuan/Negeri',
                    'Pengurusan pendaftaran pemborong',
                ]],
                ['code' => 'MEK', 'name' => 'Bahagian Mekanikal', 'short' => 'Mekanikal', 'functions' => [
                    'Penyelenggaraan/membaikpulih enjin kenderaan/jentera & mesin rumput Majlis',
                    'Kerja kimpalan/ketuk badan/mengecat kenderaan, papan tanda & tong sampah',
                    'Spesifikasi pembelian kenderaan/jentera baharu & pengesahan penerimaan',
                    'Penyelenggaraan alat permainan & pagar taman kawasan perumahan',
                    'Pengurusan pembelian alat ganti kenderaan',
                    'Sewaan bas coaster dan bas penumpang',
                ]],
                ['code' => 'INF', 'name' => 'Bahagian Infrastruktur', 'short' => 'Infrastruktur', 'functions' => [
                    'Siasatan, perancangan & pelaksanaan projek jalan & longkang',
                    'Penyelenggaraan jalan/longkang',
                    'Semakan & kelulusan pelan infrastruktur & kerja tanah',
                    'Tugasan berkaitan sistem kawalan lalu lintas',
                    'Pengeluaran permit gali mengali',
                    'Melengkapkan data MARRIS',
                    'Pengurusan sebut harga/tender projek jalan & longkang',
                    'Pembekalan batu kerikil bagi kerja penyelenggaraan jalan',
                ]],
            ],
        ],
        [
            'code' => 'PPH',
            'group' => 'Jabatan Penilaian & Pengurusan Harta',
            'depts' => [
                ['code' => 'PEN', 'name' => 'Bahagian Penilaian', 'short' => 'Penilaian', 'functions' => [
                    'Mengekalkan & mengemaskini senarai nilaian Majlis',
                    'Mengemaskini rekod maklumat harta yang dicukai',
                    'Menilai & menyediakan laporan penilaian semula (kitaran 5 tahun)',
                    'Semakan caruman membantu kadar (harta kerajaan/badan berkanun)',
                    'Pemeriksaan harta runtuh/roboh/terbakar untuk penghapusan cukai',
                    'Urusan tuntutan pulangan balik hasil bagi bangunan tidak diduduki',
                ]],
                ['code' => 'HRT', 'name' => 'Bahagian Pengurusan Harta', 'short' => 'Harta', 'functions' => [
                    'Pengurusan penukaran hak sewaan harta Majlis',
                    'Penyediaan bil sewaan & notis tunggakan serta tindakan kepada penyewa ingkar',
                    'Pengurusan kerja pencucian bangunan Majlis',
                    'Kemaskini rekod pajakan & semakan tunggakan',
                    'Semakan penyata bulanan pemajak harta',
                    'Pengurusan dewan/kompleks sukan milik Majlis',
                    'Penyediaan perjanjian penyewaan/pajakan harta Majlis',
                ]],
            ],
        ],
        [
            'code' => 'KBB',
            'group' => 'Jabatan Kawalan Bangunan',
            'depts' => [
                ['code' => 'KBB', 'name' => 'Bahagian Kawalan Bangunan', 'short' => 'Kawalan', 'functions' => [
                    'Pendaftaran permohonan & semakan dokumen/pelan (bangunan/papan iklan/permit kerja kecil/premis sementara)',
                    'Lawatan tapak & pemeriksaan kerja pembinaan tangki najis (septik tank)',
                    'Penyediaan laporan/kertas kerja untuk kelulusan mesyuarat teknikal',
                    'Pemantauan kerja pembinaan (sebelum/semasa/selepas)',
                    'Semakan pelan struktur (RC plan)',
                    'Pengeluaran surat/dokumen kelulusan & bil bayaran',
                    'Edaran dokumen ke Bahagian Penilaian untuk taksiran cukai bandar',
                ]],
            ],
        ],
        [
            'code' => 'PBL',
            'group' => 'Jabatan Perancang Bandar & Landskap',
            'depts' => [
                ['code' => 'LDS', 'name' => 'Bahagian Landskap', 'short' => 'Landskap', 'functions' => [
                    'Penyelenggaraan softscape/hardscape',
                    'Tebang pokok/penyiraman/potong rumput/membaja/meracun/bersih kawasan/menggembur',
                    'Penyelenggaraan taman & kemudahan (alat permainan, taman awam/taman tema air/taman rusa)',
                    'Bekalan input pertanian & peralatan kerja',
                    'Rekabentuk & cadangan landskap kawasan Majlis',
                    'Semaian anak pokok',
                    'Proses permohonan pelan landskap',
                    'Hiasan bunga berpasu untuk majlis rasmi/kawasan pejabat',
                ]],
                ['code' => 'PRB', 'name' => 'Bahagian Perancang Bandar', 'short' => 'Perancang', 'functions' => [
                    'Kebenaran merancang (pecah sempadan/bahagian/serah tanah/beri milik)',
                    'K.M perintah pembangunan (PP)',
                    'Perancangan (jalan baharu/nodus baharu/dasar baharu/best practice)',
                    'Rancangan Tempatan',
                    'Rancangan pemaju (penyediaan RT)',
                    'Khidmat nasihat perancangan',
                    'Pengurusan kes binaan tanpa izin (lot persendirian/rezab kerajaan)',
                    'Penjanaan & pemantauan sistem permohonan berkomputer (contoh: SIMPER)',
                ]],
            ],
        ],
        [
            'code' => 'KEW',
            'group' => 'Jabatan Kewangan',
            'depts' => [
                ['code' => 'KEW', 'name' => 'Bahagian Kewangan & Akaun', 'short' => 'Kewangan', 'functions' => [
                    'Pengurusan gaji/elaun/potongan gaji/KWSP/cukai pendapatan kakitangan',
                    'Pengakaunan hasil/perbelanjaan termasuk waran',
                    'Penerimaan hasil Majlis',
                    'Penyediaan penyata kutipan',
                    'Penyelenggaraan sistem buku vot/buku tunai berkomputer',
                    'Kawalan perbelanjaan tahunan',
                    'Penyediaan baucer/cek bayaran',
                    'Kemaskini rekod akaun cukai bandar & operasi cukai bandar',
                    'Penyediaan bil cukai bandar & pengeluaran notis cukai bandar',
                ]],
                ['code' => 'LOT', 'name' => 'Bahagian Letak Kereta', 'short' => 'Letak Kereta', 'functions' => [
                    'Memastikan meter letak kereta beroperasi & membaiki kerosakan meter',
                    'Mengenalpasti kenderaan disenaraihitam & tindakan/notis saman bagi tunggakan',
                    'Penyelenggaraan papan tanda dan notis',
                    'Pengeluaran tiket bayaran letak kereta/pas bulanan/kad pintar',
                    'Bantuan cara penggunaan meter kepada orang awam',
                    'Kutipan dari meter setiap hari',
                    'Rondaan & kawalan meter di kawasan terlibat',
                ]],
                ['code' => 'PRO', 'name' => 'Bahagian Perolehan', 'short' => 'Perolehan', 'functions' => [
                    'Pengurusan perolehan bekalan & perkhidmatan',
                    'Mendapatkan sebutharga bagi bekalan & perkhidmatan',
                    'Rekod harta modal & inventori ke dalam sistem aset (cetak & lekat label)',
                    'Mengeluarkan sebutharga bagi bekalan/perkhidmatan',
                    'Urusan stok peralatan pejabat (penerimaan & keluaran)',
                    'Membuat laporan untuk pelupusan',
                    'Rekod urusan pembelian ke dalam sistem e-Procurement',
                ]],
            ],
        ],
        [
            'code' => 'LIS',
            'group' => 'Jabatan Pelesenan',
            'depts' => [
                ['code' => 'LIS', 'name' => 'Bahagian Pelesenan', 'short' => 'Pelesenan', 'functions' => [
                    'Permohonan lesen premis/iklan/penambahan aktiviti & penamatan perniagaan',
                    'Kemaskini maklumat permohonan lesen baharu & rekod ke dalam sistem',
                    'Pengurusan bil-bil bayaran',
                    'Semakan senarai premis yang tidak membaharui lesen perniagaan',
                    'Lawatan tapak & kajian kesesuaian premis',
                    'Pengeluaran notis kompaun bagi peniaga tanpa lesen / melanggar syarat',
                    'Pengeluaran surat kelulusan lesen perniagaan selepas diluluskan',
                ]],
                ['code' => 'PAS', 'name' => 'Bahagian Pengurusan Pasar & Penjaja', 'short' => 'Pasar/Penjaja', 'functions' => [
                    'Memproses permohonan lesen gerai statik/menjaja/pasar malam/bermusim/lesen bergerak',
                    'Mengawal rekabentuk gerai, aktiviti perniagaan dan lokasi',
                    'Mengenalpasti penjaja bermasalah/tanpa lesen',
                    'Penguatkuasaan undang-undang berkaitan penjaja/pasar',
                    'Penyediaan bil bayaran & notis kompaun',
                    'Rekod bayaran ke dalam sistem lejar',
                    'Penyediaan laporan aduan mahkamah kepada Jabatan Undang-Undang',
                ]],
            ],
        ],
        [
            'code' => 'PKS',
            'group' => 'Bahagian Penguatkuasaan',
            'depts' => [
                ['code' => 'PKS', 'name' => 'Bahagian Penguatkuasaan', 'short' => 'Penguatkuasaan', 'functions' => [
                    'Kuatkuasa undang-undang kecil Majlis',
                    'Kawalan penjaja/penjual dalam kawasan Majlis',
                    'Operasi hiburan dan maksiat secara berkala',
                    'Operasi bersama agensi kerajaan lain',
                    'Kawalan aliran keluar/masuk kenderaan terkawal',
                    'Kawalan keselamatan pejabat/majlis rasmi/harta benda Majlis',
                    'Kawalan penggunaan/keselamatan aset keselamatan Majlis',
                    'Pemeriksaan permit/kebenaran kerja gali mengali',
                    'Pengeluaran notis saman bagi pelanggaran peraturan Majlis (letak kereta/niaga/dll)',
                ]],
            ],
        ],
        [
            'code' => 'PEL',
            'group' => 'Bahagian Pembangunan & Pelaburan',
            'depts' => [
                ['code' => 'PEL', 'name' => 'Bahagian Pembangunan & Pelaburan', 'short' => 'Pelaburan', 'functions' => [
                    'Kenalpasti & merancang projek/perkhidmatan yang boleh dilaksanakan',
                    'Urus tawaran/cadangan projek kepada pelabur',
                    'Kajian cadangan projek yang dikemukakan',
                    'Kumpul & selaras maklumat projek Majlis dengan agensi lain',
                ]],
            ],
        ],
        [
            'code' => 'UND',
            'group' => 'Jabatan Undang-Undang',
            'depts' => [
                ['code' => 'UND', 'name' => 'Bahagian Nasihat Perundangan', 'short' => 'Perundangan', 'functions' => [
                    'Semak & gubal undang-undang yang digunapakai mengikut keperluan',
                    'Kemaskini koleksi undang-undang untuk rujukan Majlis',
                    'Sedia/semak dokumen kontrak & perjanjian',
                    'Urus bahan untuk bengkel undang-undang',
                ]],
                ['code' => 'PDK', 'name' => 'Bahagian Pendakwaan', 'short' => 'Pendakwaan', 'functions' => [
                    'Menyempurnakan waran tangkap',
                    'Penyediaan kertas pengaduan/pertuduhan/saman',
                    'Pengurusan notis tindakan mahkamah',
                    'Pengurusan tarikh sebutan fail kes',
                    'Pendakwaan kes yang didaftar di mahkamah',
                ]],
            ],
        ],
        [
            'code' => 'ISL',
            'group' => 'Jabatan Pembangunan (Komuniti/Islam)',
            'depts' => [
                ['code' => 'INS', 'name' => 'Bahagian Pembangunan Insan', 'short' => 'Insan', 'functions' => [
                    'Operasi pematuhan undang-undang kecil berkaitan kesopanan/ketenteraman awam',
                    'Operasi bersepadu berkaitan gangguan/tidak senonoh (bersama agensi)',
                    'Pemantauan waktu berhenti solat maghrib di pasar malam',
                    'Program ceramah & motivasi di pasar raya/kilang/hotel',
                    'Program kaunseling & dakwah',
                ]],
                ['code' => 'MAS', 'name' => 'Bahagian Pembangunan Masyarakat', 'short' => 'Masyarakat', 'functions' => [
                    'Program belia (rekreasi/ekspedisi dll)',
                    'Program masyarakat bersama agensi kerajaan lain',
                    'Pengurusan perjalanan masjid/surau/tandas ceria',
                    'Pengurusan dana tabung & kebajikan Majlis',
                    'Agihan bantuan kewangan kepada mangsa bencana',
                    'Salur sumbangan kepada fakir miskin',
                    'Kawalan program kemasyarakatan (LA21)',
                    'Perancangan & pemantauan program matlamat bandar',
                    'Urusan pelan strategi bandar',
                ]],
            ],
        ],
        [
            'code' => 'OSC',
            'group' => 'Unit Pusat Sehenti (OSC)',
            'depts' => [
                ['code' => 'OSC', 'name' => 'Unit Pusat Setempat', 'short' => 'OSC', 'functions' => [
                    'Pusat sehenti permohonan pembinaan bangunan dalam kawasan Majlis',
                    'Seragamkan prosedur/proses permohonan kebenaran merancang/pelan bangunan/pembangunan tanah (rujuk Kanun/Akta berkaitan)',
                ]],
            ],
        ],
        [
            'code' => 'AUD',
            'group' => 'Unit Audit Dalam',
            'depts' => [
                ['code' => 'AUD', 'name' => 'Unit Audit Dalam', 'short' => 'Audit', 'functions' => [
                    'Semak sistem perakaunan/pengurusan/operasi kewangan, rekod dan dokumentasi mengikut peraturan',
                    'Menjalankan penyiasatan khas',
                    'Mengulang kaji & menilai fungsi kawalan (bukan kewangan) secara sistematik',
                    'Semakan pelaksanaan projek perancangan & peraturan korporat',
                    'Mengesyorkan langkah penambahbaikan operasi Majlis',
                    'Kerjasama dengan juruaudit luar (program/laporan audit dll)',
                    'Pastikan aktiviti berkaitan pengurusan kualiti diaudit mengikut perancangan',
                ]],
            ],
        ],
        [
            'code' => 'KPP',
            'group' => 'Jabatan Khidmat Pengurusan (Pentadbiran/HR/ICT)',
            'depts' => [
                // ICT (ringkaskan kepada unit teras)
                ['code' => 'ICT', 'name' => 'Bahagian Teknologi Maklumat', 'short' => 'ICT', 'functions' => [
                    'Pengurusan fail & surat, kebersihan ruang pejabat dan bilik server',
                    'Perancangan dan pembangunan sistem-sistem aplikasi',
                    'Penyelenggaraan peralatan ICT dan laporan semakan berkala',
                    'Pengoperasian rangkaian (LAN/WAN), radio online, portal & keselamatan',
                    'Helpdesk/khidmat nasihat teknikal ICT',
                    'Backup data berkala & keselamatan storan',
                    'Pengurusan CCTV Majlis',
                ]],
                // Pentadbiran (ringkas)
                ['code' => 'ADM', 'name' => 'Bahagian Pentadbiran', 'short' => 'Pentadbiran', 'functions' => [
                    'Urusan mesyuarat Majlis/jawatan kuasa (agenda/minit/keputusan)',
                    'Pengurusan pekeliling dan arahan pentadbiran',
                    'Pengurusan surat menyurat dan sistem fail',
                    'Pengurusan cuti kakitangan',
                    'Urusan tender/peti tender (pentadbiran)',
                    'Pengurusan aduan & permohonan kemudahan perubatan',
                ]],
                // HR/Perkhidmatan (ringkas)
                ['code' => 'HR', 'name' => 'Bahagian Perkhidmatan', 'short' => 'Perkhidmatan', 'functions' => [
                    'Urusan perjawatan (jawatan, pengesahan, penempatan)',
                    'Urusan gaji & elaun (pergerakan gaji, kelulusan elaun)',
                    'Urusan cuti kakitangan',
                    'Tatatertib/persaraan/prestasi kakitangan',
                    'Pelaksanaan HRMIS (data, kemaskini, latihan)',
                    'Latihan & kompetensi (kursus, rekod, penilaian)',
                ]],
            ],
        ],
    ];

    // Sample COA (lebih hampir format SAGA: 1 huruf + 5 digit)
    // Jenis Akaun: A (Aset), L (Liabiliti), E (Ekuiti), H (Hasil), B (Belanja)
    $coaBase = [
        // ASET
        ['kod' => 'A10000', 'perihal' => 'ASET SEMASA', 'jenis' => 'Aset'],
        ['kod' => 'A11000', 'perihal' => 'WANG TUNAI DAN BAKI BANK', 'jenis' => 'Aset'],
        ['kod' => 'A12000', 'perihal' => 'PELABURAN JANGKA PENDEK', 'jenis' => 'Aset'],
        ['kod' => 'A13000', 'perihal' => 'SIMPANAN TETAP', 'jenis' => 'Aset'],
        ['kod' => 'A14000', 'perihal' => 'DEPOSIT DAN PRABAYAR', 'jenis' => 'Aset'],
        ['kod' => 'A15000', 'perihal' => 'PENGHUTANG PELBAGAI', 'jenis' => 'Aset'],
        ['kod' => 'A16000', 'perihal' => 'PENGHUTANG PERNIAGAAN', 'jenis' => 'Aset'],
        ['kod' => 'A17000', 'perihal' => 'INVENTORI', 'jenis' => 'Aset'],
        ['kod' => 'A18000', 'perihal' => 'ASET SEMASA LAIN', 'jenis' => 'Aset'],

        ['kod' => 'A30000', 'perihal' => 'HARTANAH, LOJI & PERALATAN (HLP)', 'jenis' => 'Aset'],
        ['kod' => 'A31000', 'perihal' => 'TANAH', 'jenis' => 'Aset'],
        ['kod' => 'A32000', 'perihal' => 'BANGUNAN', 'jenis' => 'Aset'],
        ['kod' => 'A33000', 'perihal' => 'KENDERAAN', 'jenis' => 'Aset'],
        ['kod' => 'A34000', 'perihal' => 'JENTERA & PERALATAN', 'jenis' => 'Aset'],
        ['kod' => 'A35000', 'perihal' => 'PERABOT & KELENGKAPAN', 'jenis' => 'Aset'],
        ['kod' => 'A36000', 'perihal' => 'SUSUT NILAI TERKUMPUL (HLP)', 'jenis' => 'Aset'],

        ['kod' => 'A91000', 'perihal' => 'TANAH DIPEGANG UNTUK PEMBANGUNAN', 'jenis' => 'Aset'],

        // LIABILITI
        ['kod' => 'L10000', 'perihal' => 'LIABILITI SEMASA', 'jenis' => 'Liabiliti'],
        ['kod' => 'L11000', 'perihal' => 'PINJAMAN JANGKA PENDEK', 'jenis' => 'Liabiliti'],
        ['kod' => 'L12000', 'perihal' => 'PEMIUTANG PERNIAGAAN', 'jenis' => 'Liabiliti'],
        ['kod' => 'L13000', 'perihal' => 'PEMIUTANG PELBAGAI', 'jenis' => 'Liabiliti'],
        ['kod' => 'L14000', 'perihal' => 'PERBELANJAAN TERAKRU', 'jenis' => 'Liabiliti'],
        ['kod' => 'L15000', 'perihal' => 'HASIL TERAKRU / BELUM TERIMA', 'jenis' => 'Liabiliti'],
        ['kod' => 'L19000', 'perihal' => 'OVERDRAF', 'jenis' => 'Liabiliti'],

        ['kod' => 'L20000', 'perihal' => 'LIABILITI JANGKA PANJANG', 'jenis' => 'Liabiliti'],
        ['kod' => 'L21000', 'perihal' => 'PINJAMAN', 'jenis' => 'Liabiliti'],

        ['kod' => 'L31000', 'perihal' => 'AMANAH & DEPOSIT', 'jenis' => 'Liabiliti'],

        // EKUITI
        ['kod' => 'E10000', 'perihal' => 'EKUITI', 'jenis' => 'Ekuiti'],
        ['kod' => 'E11000', 'perihal' => 'GERAN', 'jenis' => 'Ekuiti'],
        ['kod' => 'E12000', 'perihal' => 'REZAB', 'jenis' => 'Ekuiti'],
        ['kod' => 'E13000', 'perihal' => 'LEBIHAN TERKUMPUL', 'jenis' => 'Ekuiti'],
        ['kod' => 'E14000', 'perihal' => 'KUMPULAN WANG', 'jenis' => 'Ekuiti'],

        // HASIL (PBT)
        ['kod' => 'H10000', 'perihal' => 'HASIL – CUKAI & CAJ', 'jenis' => 'Hasil'],
        ['kod' => 'H11000', 'perihal' => 'CUKAI TAKSIRAN (CUKAI PINTU)', 'jenis' => 'Hasil'],
        ['kod' => 'H12000', 'perihal' => 'QUIT RENT / CUKAI TANAH (JIKA BERKAITAN)', 'jenis' => 'Hasil'],
        ['kod' => 'H21000', 'perihal' => 'LESEN PERNIAGAAN', 'jenis' => 'Hasil'],
        ['kod' => 'H22000', 'perihal' => 'PERMIT IKLAN', 'jenis' => 'Hasil'],
        ['kod' => 'H23000', 'perihal' => 'LESEN PENJAJA', 'jenis' => 'Hasil'],
        ['kod' => 'H31000', 'perihal' => 'FI PERKHIDMATAN / CAJ PROSES', 'jenis' => 'Hasil'],
        ['kod' => 'H74000', 'perihal' => 'SEWAAN & PAJAKAN (PREMIS/ASET)', 'jenis' => 'Hasil'],
        ['kod' => 'H76000', 'perihal' => 'DENDA, KOMPAUN & HUKUMAN', 'jenis' => 'Hasil'],
        ['kod' => 'H83000', 'perihal' => 'GERAN', 'jenis' => 'Hasil'],
        ['kod' => 'H85000', 'perihal' => 'CAJ PEMBANGUNAN / FI PERINTAH PEMBANGUNAN', 'jenis' => 'Hasil'],

        // BELANJA
        ['kod' => 'B10000', 'perihal' => 'EMOLUMEN', 'jenis' => 'Belanja'],
        ['kod' => 'B11000', 'perihal' => 'GAJI & UPAHAN', 'jenis' => 'Belanja'],
        ['kod' => 'B12000', 'perihal' => 'ELAUN/IMBUHAN TETAP', 'jenis' => 'Belanja'],
        ['kod' => 'B13000', 'perihal' => 'SUMBANGAN BERKANUN UNTUK KAKITANGAN', 'jenis' => 'Belanja'],
        ['kod' => 'B14000', 'perihal' => 'BAYARAN LEBIH MASA', 'jenis' => 'Belanja'],

        ['kod' => 'B20000', 'perihal' => 'PERKHIDMATAN DAN BEKALAN', 'jenis' => 'Belanja'],
        ['kod' => 'B23000', 'perihal' => 'PERHUBUNGAN DAN UTILITI', 'jenis' => 'Belanja'],
        ['kod' => 'B24000', 'perihal' => 'SEWAAN', 'jenis' => 'Belanja'],
        ['kod' => 'B26000', 'perihal' => 'BEKALAN BAHAN MENTAH & BAHAN PENYELENGGARAAN', 'jenis' => 'Belanja'],
        ['kod' => 'B28000', 'perihal' => 'PENYELENGGARAAN & PEMBAIKAN KECIL (DIBELI)', 'jenis' => 'Belanja'],
        ['kod' => 'B28100', 'perihal' => 'PENYELENGGARAAN ASET — PENCEGAHAN (PM)', 'jenis' => 'Belanja'],
        ['kod' => 'B28200', 'perihal' => 'PENYELENGGARAAN ASET — PEMBAIKAN (WO)', 'jenis' => 'Belanja'],
    ];

    $coaBase = array_map(function (array $a): array {
        $kod = strtoupper(trim((string)$a['kod']));
        $seg = saga_parse_kod($kod);
        $a['kod'] = $kod;
        $a['jenis_kod'] = $seg['jenis_kod'];
        $a['kelas'] = $seg['kelas'];
        $a['sub_kelas'] = $seg['sub_kelas'];
        $a['siri'] = $seg['siri'];
        $a['status'] = 'Aktif';
        $a['kuat_kuasa'] = '2025-01-01';
        return $a;
    }, $coaBase);

    // Simpan template untuk onboarding majlis baharu (Fasa 1)
    $_SESSION['coa_template'] = $_SESSION['coa_template'] ?? $coaBase;

    // Modul per tenant sekarang ada struktur: enabled + kuat_kuasa + versi
    $mk = function (bool $enabled, string $kuat = '2025-01-01', string $versi = '2025.01'): array {
        return ['enabled' => $enabled, 'kuat_kuasa' => $kuat, 'versi' => $versi];
    };

    $defaultModules = [
        'gl' => $mk(true),
        'cash' => $mk(true),
        'ap' => $mk(true),
        'ar' => $mk(true),
        'procurement' => $mk(true),
        'assets' => $mk(true),
        'budget' => $mk(true),
        'projects' => $mk(true),
        'inventory' => $mk(true),
        'trust_deposit' => $mk(true),
        'loans_taxes' => $mk(true),
        'payroll' => $mk(true),
        'admin' => $mk(true),
        'mis' => $mk(false),
        // Operasi PBT (optional)
        'licensing' => $mk(true),
        'enforcement' => $mk(true),
        'quit_rent' => $mk(true),
        'asset_rental' => $mk(true),
        'asset_maintenance' => $mk(true),
        'development_order' => $mk(true),
    ];

    
    // Master Data (tenant-based) – demo
    $mastersTemplate = [
        'suppliers' => [
            ['id' => 'SUP-0001', 'kod' => 'SUP001', 'nama' => 'Syarikat Maju Jaya Sdn. Bhd.', 'ssm' => '123456-A', 'telefon' => '03-1234 5678', 'emel' => 'akaun@majujaya.my', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'SUP-0002', 'kod' => 'SUP002', 'nama' => 'Pembekal Teknikal Z', 'ssm' => '789101-B', 'telefon' => '03-2222 1111', 'emel' => 'sales@teknikalz.my', 'status' => 'Dipost', 'trail' => []],
        ],
        'customers' => [
            ['id' => 'CUST-0001', 'jenis' => 'Individu', 'nama' => 'Ahmad Ali', 'no_id' => '900101-10-1234', 'telefon' => '012-345 6789', 'emel' => 'ahmad@example.com', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'CUST-0002', 'jenis' => 'Syarikat/Organisasi', 'nama' => 'Restoran Sedap Sdn. Bhd.', 'no_id' => '201001234567', 'telefon' => '03-8888 9999', 'emel' => 'admin@sedap.my', 'status' => 'Dipost', 'trail' => []],
        ],
        'items' => [
            ['id' => 'ITEM-0001', 'kod' => 'SVC001', 'nama' => 'Perkhidmatan Pembersihan', 'unit' => 'Bulan', 'harga' => 1500.00, 'status' => 'Dipost', 'trail' => []],
            ['id' => 'ITEM-0002', 'kod' => 'WRK001', 'nama' => 'Kerja Pembinaan Longkang', 'unit' => 'Lot', 'harga' => 50000.00, 'status' => 'Dipost', 'trail' => []],
        ],
        'banks' => [
            ['id' => 'BANK-0001', 'kod' => 'MBB', 'nama' => 'Maybank', 'no_akaun' => '1234567890', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'BANK-0002', 'kod' => 'CIMB', 'nama' => 'CIMB Bank', 'no_akaun' => '9876543210', 'status' => 'Dipost', 'trail' => []],
        ],
        'payment_methods' => [
            ['id' => 'PAYM-0001', 'kod' => 'TUNAI', 'nama' => 'Tunai', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'PAYM-0002', 'kod' => 'EFT', 'nama' => 'EFT', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'PAYM-0003', 'kod' => 'JOMPAY', 'nama' => 'JomPAY', 'status' => 'Dipost', 'trail' => []],
        ],
        'rev_codes' => [
            ['id' => 'REV-0001', 'kod' => 'H001', 'nama' => 'Cukai Pintu', 'coa' => 'H11000', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'REV-0002', 'kod' => 'H002', 'nama' => 'Lesen & Permit', 'coa' => 'H12000', 'status' => 'Dipost', 'trail' => []],
        ],
        'exp_codes' => [
            ['id' => 'EXP-0001', 'kod' => 'B001', 'nama' => 'Bekalan & Perkhidmatan', 'coa' => 'B21000', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'EXP-0002', 'kod' => 'B002', 'nama' => 'Penyelenggaraan', 'coa' => 'B22000', 'status' => 'Dipost', 'trail' => []],
        ],
        'tax_zones' => [
            ['id' => 'ZONE-0001', 'kod' => 'ZA', 'nama' => 'Zon A (Bandar)', 'asas' => 'Keluasan', 'kadar_pintu' => 0.35, 'kadar_bandar' => 0.10, 'status' => 'Dipost', 'trail' => []],
            ['id' => 'ZONE-0002', 'kod' => 'ZB', 'nama' => 'Zon B (Pinggir)', 'asas' => 'Keluasan', 'kadar_pintu' => 0.25, 'kadar_bandar' => 0.08, 'status' => 'Dipost', 'trail' => []],
        ],
        'proc_types' => [
            ['id' => 'PROC-0001', 'kod' => 'SHB', 'nama' => 'Sebut Harga (Bekalan)', 'ambang' => 50000.00, 'status' => 'Dipost', 'trail' => []],
            ['id' => 'PROC-0002', 'kod' => 'TDK', 'nama' => 'Tender (Kerja)', 'ambang' => 200000.00, 'status' => 'Dipost', 'trail' => []],
            ['id' => 'PROC-0003', 'kod' => 'RDT', 'nama' => 'Rundingan Terus', 'ambang' => 20000.00, 'status' => 'Dipost', 'trail' => []],
        ],
        'receipt_types' => [
            ['id' => 'RCT-0001', 'kod' => 'INV', 'nama' => 'Invois', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'RCT-0002', 'kod' => 'CP', 'nama' => 'Cukai Pintu', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'RCT-0003', 'kod' => 'CB', 'nama' => 'Cukai Bandar', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'RCT-0004', 'kod' => 'DND', 'nama' => 'Denda', 'status' => 'Dipost', 'trail' => []],
        ],
        'payment_types' => [
            ['id' => 'PVT-0001', 'kod' => 'APINV', 'nama' => 'Bayaran Invois (AP)', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'PVT-0002', 'kod' => 'DND', 'nama' => 'Bayaran Denda', 'status' => 'Dipost', 'trail' => []],
            ['id' => 'PVT-0003', 'kod' => 'LAIN', 'nama' => 'Bayaran Lain-lain', 'status' => 'Dipost', 'trail' => []],
        ],
        'license_types' => [
            ['id' => 'LIC-0001', 'kod' => 'L001', 'nama' => 'Lesen Perniagaan', 'fi' => 200.00, 'status' => 'Dipost', 'trail' => []],
            ['id' => 'LIC-0002', 'kod' => 'L002', 'nama' => 'Permit Penjaja', 'fi' => 50.00, 'status' => 'Dipost', 'trail' => []],
        ],
    ];

$_SESSION['tenants'] = [
        'mbpj' => [
            'id' => 'mbpj',
            'code' => 'MBPJ',
            'name' => 'Majlis Bandaraya Petaling Jaya',
            'modules' => $defaultModules,
            'coa' => $coaBase,
            'masters' => $mastersTemplate,
            'batches' => [
                ['batch' => 'AP-2026-03-002', 'jenis' => 'Invois Pembekal', 'disedia_oleh' => 'Farid', 'jumlah' => 8420.50, 'status' => 'Menunggu kelulusan'],
            ],
            'journals' => [],

// Fasa 3 – Perolehan (mock)
'procurement_pr' => [
    [
        'id' => 'PR-2026-0001',
        'tarikh' => '2026-03-01',
        'jenis' => 'Bekalan',
        'perihal' => 'Pembelian alat tulis (stok pejabat)',
        'jumlah' => 1250.00,
        'dimensi' => ['kw' => 'KW1', 'jabatan' => 'KEW', 'projek' => '', 'lokasi' => 'HQ'],
        'status' => 'Untuk Semakan',
        'disedia_oleh' => 'Aina',
        'disedia_pada' => '2026-03-01 09:10',
        'trail' => [
            ['masa' => '2026-03-01 09:10', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Draf dicipta', 'catatan' => 'PR-2026-0001'],
        ],
    ],
],

// Fasa 3 – Aset/Inventori (mock)
'assets_register' => [
    ['kod' => 'FA-0007', 'perihal' => 'Lori Sampah #12', 'kategori' => 'Kenderaan', 'tarikh_peroleh' => '2024-08-15', 'kos' => 185000.00, 'lokasi' => 'HQ', 'jabatan' => 'KPP', 'kw' => 'KW1', 'status' => 'Aktif'],
    ['kod' => 'FA-0012', 'perihal' => 'Komputer Riba (Unit Kewangan)', 'kategori' => 'Jentera & Peralatan', 'tarikh_peroleh' => '2025-02-10', 'kos' => 5200.00, 'lokasi' => 'HQ', 'jabatan' => 'KEW', 'kw' => 'KW1', 'status' => 'Aktif'],
],
'inventory_items' => [
    ['kod' => 'INV-1001', 'perihal' => 'Kertas A4', 'uom' => 'Rim', 'stok' => 32, 'lokasi' => 'HQ', 'jabatan' => 'KEW'],
    ['kod' => 'INV-1002', 'perihal' => 'Tonner Printer', 'uom' => 'Unit', 'stok' => 6, 'lokasi' => 'HQ', 'jabatan' => 'KEW'],
],

// Fasa 3 – Bajet (dokumen) & Projek (mock)
'budget_docs' => [
    [
        'id' => 'BDG-2026-0002',
        'tarikh' => '2026-03-02',
        'jenis' => 'Virement',
        'perihal' => 'Pindahan peruntukan utiliti → penyelenggaraan kecil',
        'jumlah' => 5000.00,
        'dimensi' => ['kw' => 'KW1', 'jabatan' => 'KEW', 'projek' => '', 'lokasi' => 'HQ'],
        'dari_akaun' => 'B23000',
        'ke_akaun' => 'B28000',
        'status' => 'Untuk Kelulusan',
        'disedia_oleh' => 'Aina',
        'disedia_pada' => '2026-03-02 11:22',
        'disemak_oleh' => 'Siti',
        'disemak_pada' => '2026-03-02 14:05',
        'trail' => [
            ['masa' => '2026-03-02 11:22', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Draf dicipta', 'catatan' => 'BDG-2026-0002'],
            ['masa' => '2026-03-02 14:05', 'pengguna' => 'Siti (Penyemak)', 'peristiwa' => 'Disemak', 'catatan' => 'Hantar kepada Pelulus'],
        ],
    ],
],
'project_docs' => [
    [
        'id' => 'PRJ-TRX-2026-0001',
        'tarikh' => '2026-03-03',
        'projek' => 'PRJ-001',
        'perihal' => 'Kerja naik taraf longkang (progress payment 1)',
        'jumlah' => 12000.00,
        'akaun_belanja' => 'B28000',
        'dimensi' => ['kw' => 'KW2', 'jabatan' => 'KEJ', 'projek' => 'PRJ-001', 'lokasi' => 'Z14'],
        'status' => 'Draf',
        'disedia_oleh' => 'Aina',
        'disedia_pada' => '2026-03-03 10:10',
        'trail' => [
            ['masa' => '2026-03-03 10:10', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Draf dicipta', 'catatan' => 'PRJ-TRX-2026-0001'],
        ],
    ],
],

// Fasa 3 – Amanah/Deposit (mock)
'trust_docs' => [
    [
        'id' => 'DEP-2026-0004',
        'tarikh' => '2026-03-01',
        'jenis' => 'Deposit',
        'pembayar' => 'Pemohon Lesen ABC',
        'perihal' => 'Deposit lesen sementara',
        'jumlah' => 300.00,
        'dimensi' => ['kw' => 'KW3', 'jabatan' => 'LIS', 'projek' => '', 'lokasi' => 'HQ'],
        'status' => 'Diluluskan',
        'disedia_oleh' => 'Aina',
        'disedia_pada' => '2026-03-01 12:00',
        'disemak_oleh' => 'Siti',
        'disemak_pada' => '2026-03-01 15:00',
        'dilulus_oleh' => 'Nora',
        'dilulus_pada' => '2026-03-01 16:30',
        'trail' => [
            ['masa' => '2026-03-01 12:00', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Draf dicipta', 'catatan' => 'DEP-2026-0004'],
            ['masa' => '2026-03-01 15:00', 'pengguna' => 'Siti (Penyemak)', 'peristiwa' => 'Disemak', 'catatan' => 'Hantar kepada Pelulus'],
            ['masa' => '2026-03-01 16:30', 'pengguna' => 'Nora (Pelulus)', 'peristiwa' => 'Diluluskan', 'catatan' => 'Menunggu pos'],
        ],
    ],
],

// Fasa 3 – Pinjaman/Pajakan (mock)
'loan_lease_docs' => [
    [
        'id' => 'LL-2026-0001',
        'tarikh' => '2026-03-02',
        'jenis' => 'Pajakan',
        'pihak' => 'Syarikat Kenderaan Berhad',
        'perihal' => 'Pajakan mesin pemotong rumput (12 bulan)',
        'jumlah' => 18000.00,
        'dimensi' => ['kw' => 'KW1', 'jabatan' => 'LDS', 'projek' => '', 'lokasi' => 'HQ'],
        'status' => 'Untuk Semakan',
        'disedia_oleh' => 'Aina',
        'disedia_pada' => '2026-03-02 09:30',
        'trail' => [
            ['masa' => '2026-03-02 09:30', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Draf dicipta', 'catatan' => 'LL-2026-0001'],
        ],
    ],
],

// Fasa 3 – Payroll (mock)
'payroll_runs' => [
    [
        'id' => 'PAY-2026-02',
        'tempoh' => '2026-02',
        'tarikh' => '2026-02-28',
        'jumlah_kasar' => 480000.00,
        'potongan' => 75000.00,
        'jumlah_bersih' => 405000.00,
        'dimensi' => ['kw' => 'KW1', 'jabatan' => 'KEW', 'projek' => '', 'lokasi' => 'HQ'],
        'status' => 'Dipost',
        'disedia_oleh' => 'Aina',
        'disedia_pada' => '2026-02-27 10:00',
        'dipos_oleh' => 'Nora',
        'dipos_pada' => '2026-02-28 12:00',
        'trail' => [
            ['masa' => '2026-02-27 10:00', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Draf dicipta', 'catatan' => 'PAY-2026-02'],
            ['masa' => '2026-02-28 12:00', 'pengguna' => 'Nora (Pelulus)', 'peristiwa' => 'Dipost', 'catatan' => 'Pos ke Lejar (mock)'],
        ],
    ],
],
            // Buku Tunai (Fasa 2 – mock)
            'cashbook' => [
                'bank_accounts' => [
                    ['kod' => 'BANK1', 'nama' => 'Maybank • Akaun Semasa', 'no' => '111-222-333', 'status' => 'Aktif'],
                ],
                'transactions' => [
                    ['id' => 'RC-2026-0003', 'tarikh' => '2026-03-02', 'jenis' => 'Resit', 'pembayar' => 'Syarikat ABC', 'kaedah' => 'EFT', 'jumlah' => 250.00, 'status' => 'Dipost'],
                    ['id' => 'PY-2026-0001', 'tarikh' => '2026-03-03', 'jenis' => 'Pembayaran', 'pembayar' => 'Pembekal XYZ', 'kaedah' => 'EFT', 'jumlah' => 8420.50, 'status' => 'Draf'],
                ],
                'bank_statements' => [],
            ],
            // AR/AP ringkas (Fasa 2 – mock)
            'ar_invoices' => [
                ['id' => 'AR-2026-0007', 'tarikh' => '2026-03-01', 'penghutang' => 'Syarikat ABC', 'perihal' => 'Lesen Perniagaan', 'jumlah' => 250.00, 'baki' => 250.00, 'due' => '2026-03-31', 'status' => 'Terbuka'],
            ],
            'ap_bills' => [
                ['id' => 'AP-2026-0012', 'tarikh' => '2026-03-01', 'pembekal' => 'Pembekal XYZ', 'perihal' => 'Servis penyelenggaraan', 'jumlah' => 8420.50, 'baki' => 8420.50, 'due' => '2026-03-15', 'status' => 'Terbuka'],
            ],
            'budgets' => [
                ['jabatan' => 'Jabatan Kewangan', 'bajet' => 1500000, 'sebenar' => 820000],
                ['jabatan' => 'Jabatan Kejuruteraan', 'bajet' => 6200000, 'sebenar' => 4100000],
                ['jabatan' => 'Kesihatan & Persekitaran', 'bajet' => 2800000, 'sebenar' => 2150000],
                ['jabatan' => 'Jabatan Landskap', 'bajet' => 1900000, 'sebenar' => 1200000],
            ],
            'report_pack' => [
                ['seksyen' => 'Penyata Kedudukan Kewangan', 'status' => 'Sedia', 'kemaskini' => '2026-03-01', 'catatan' => 'Tarik data GL'],
                ['seksyen' => 'Penyata Prestasi', 'status' => 'Sedia', 'kemaskini' => '2026-03-01', 'catatan' => 'Termasuk pelarasan akruan'],
                ['seksyen' => 'Perubahan Aset Bersih/Ekuiti', 'status' => 'Semakan', 'kemaskini' => '2026-03-02', 'catatan' => 'Semak rezab'],
                ['seksyen' => 'Aliran Tunai', 'status' => 'Sedia', 'kemaskini' => '2026-03-01', 'catatan' => 'Dari buku tunai'],
                ['seksyen' => 'Nota & Pendedahan', 'status' => 'Draf', 'kemaskini' => '2026-03-03', 'catatan' => 'Isi nota manual'],
            ],
            'users' => [
                ['nama' => 'Aina', 'emel' => 'aina@mbpj.gov.my', 'peranan' => 'Penyedia', 'modul' => 'Perakaunan', 'status' => 'Aktif'],
                ['nama' => 'Siti', 'emel' => 'siti@mbpj.gov.my', 'peranan' => 'Penyemak', 'modul' => 'Perakaunan', 'status' => 'Aktif'],
                ['nama' => 'Nora', 'emel' => 'nora@mbpj.gov.my', 'peranan' => 'Pelulus', 'modul' => 'Perakaunan', 'status' => 'Aktif'],
                ['nama' => 'Audit (Read-only)', 'emel' => 'audit@mbpj.gov.my', 'peranan' => 'Juruaudit', 'modul' => 'Semua', 'status' => 'Aktif'],
            ],
            'audit' => [
                ['masa' => '2026-03-04 09:15:10', 'pengguna' => 'Aina', 'modul' => 'Lejar Am', 'peristiwa' => 'Log masuk', 'objek' => '-', 'keputusan' => 'OK'],
                ['masa' => '2026-03-04 10:02:21', 'pengguna' => 'Farid', 'modul' => 'Perolehan', 'peristiwa' => 'Cipta PO', 'objek' => 'PO-2026-0007', 'keputusan' => 'OK'],
            ],
            // Support modules data (placeholder)
            // Operasi PBT: Lesen (dengan workflow) – demo
            'licences' => [
                [
                    'ruj' => 'L-2026-0001',
                    'pemohon' => 'Syarikat ABC',
                    'jenis' => 'Lesen Perniagaan',
                    'tarikh' => '2026-03-01',
                    'jabatan' => 'LIS',
                    'lokasi' => 'HQ',
                    'jumlah' => 250.00,
                    'status' => 'Untuk Semakan',
                    'disedia_oleh' => 'Aina',
                    'disedia_pada' => '2026-03-01 09:10:00',
                    'disemak_oleh' => '',
                    'disemak_pada' => '',
                    'dilulus_oleh' => '',
                    'dilulus_pada' => '',
                    'dipos_oleh' => '',
                    'dipos_pada' => '',
                    'ditolak_oleh' => '',
                    'ditolak_pada' => '',
                    'ditolak_sebab' => '',
                    'trail' => [
                        ['masa' => '2026-03-01 09:10:00', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Cipta permohonan', 'catatan' => 'Jenis: Lesen Perniagaan'],
                        ['masa' => '2026-03-01 09:30:00', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Hantar untuk semakan', 'catatan' => 'Status: Untuk Semakan'],
                    ],
                ],
            ],

            // Operasi PBT (Plugin Jabatan) – dokumen generik yang akan menjana transaksi kewangan bila dipos
            'operasi_docs' => [
                [
                    'id' => 'OP-LIS-2026-0001',
                    'dept' => 'LIS',
                    'fungsi' => 'Permohonan lesen premis/iklan/penambahan aktiviti & penamatan perniagaan',
                    'tarikh' => '2026-03-01',
                    'pihak' => 'Syarikat ABC',
                    'impak' => 'Hasil',
                    'kod_hasil' => 'H002',
                    'kod_belanja' => '',
                    'jumlah' => 200.00,
                    'kw' => 'KW1',
                    'jabatan' => 'LIS',
                    'projek' => '',
                    'lokasi' => 'HQ',
                    'status' => 'Untuk Semakan',
                    'disedia_oleh' => 'Aina',
                    'disedia_pada' => '2026-03-01 09:10:00',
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
                    'trail' => [
                        ['masa' => '2026-03-01 09:10:00', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Cipta dokumen operasi', 'catatan' => 'Bahagian: Pelesenan'],
                        ['masa' => '2026-03-01 09:30:00', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Hantar untuk semakan', 'catatan' => 'Status: Untuk Semakan'],
                    ],
                ],
                [
                    'id' => 'OP-PKS-2026-0001',
                    'dept' => 'PKS',
                    'fungsi' => 'Pengeluaran notis saman bagi pelanggaran peraturan Majlis (letak kereta/niaga/dll)',
                    'tarikh' => '2026-03-02',
                    'pihak' => 'Individu: 901010-10-1010',
                    'impak' => 'Hasil',
                    'kod_hasil' => 'H002',
                    'kod_belanja' => '',
                    'jumlah' => 50.00,
                    'kw' => 'KW1',
                    'jabatan' => 'PKT',
                    'projek' => '',
                    'lokasi' => 'Z14',
                    'status' => 'Untuk Kelulusan',
                    'disedia_oleh' => 'Aina',
                    'disedia_pada' => '2026-03-02 10:00:00',
                    'disemak_oleh' => 'Siti',
                    'disemak_pada' => '2026-03-02 10:20:00',
                    'dilulus_oleh' => '',
                    'dilulus_pada' => '',
                    'dipos_oleh' => '',
                    'dipos_pada' => '',
                    'ditolak_oleh' => '',
                    'ditolak_pada' => '',
                    'ditolak_sebab' => '',
                    'ref_ar' => '',
                    'ref_ap' => '',
                    'trail' => [
                        ['masa' => '2026-03-02 10:00:00', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Cipta dokumen operasi', 'catatan' => 'Bahagian: Penguatkuasaan'],
                        ['masa' => '2026-03-02 10:20:00', 'pengguna' => 'Siti (Penyemak)', 'peristiwa' => 'Sahkan & hantar pelulus', 'catatan' => 'Status: Untuk Kelulusan'],
                    ],
                ],
                [
                    'id' => 'OP-HRT-2026-0001',
                    'dept' => 'HRT',
                    'fungsi' => 'Penyediaan bil sewaan & notis tunggakan serta tindakan kepada penyewa ingkar',
                    'tarikh' => '2026-03-03',
                    'pihak' => 'Penyewa: Koperasi Maju',
                    'impak' => 'Hasil',
                    'kod_hasil' => 'H002',
                    'kod_belanja' => '',
                    'jumlah' => 1500.00,
                    'kw' => 'KW1',
                    'jabatan' => 'KEW',
                    'projek' => '',
                    'lokasi' => 'HQ',
                    'status' => 'Diluluskan',
                    'disedia_oleh' => 'Aina',
                    'disedia_pada' => '2026-03-03 09:00:00',
                    'disemak_oleh' => 'Siti',
                    'disemak_pada' => '2026-03-03 09:20:00',
                    'dilulus_oleh' => 'Nora',
                    'dilulus_pada' => '2026-03-03 10:10:00',
                    'dipos_oleh' => '',
                    'dipos_pada' => '',
                    'ditolak_oleh' => '',
                    'ditolak_pada' => '',
                    'ditolak_sebab' => '',
                    'ref_ar' => '',
                    'ref_ap' => '',
                    'trail' => [
                        ['masa' => '2026-03-03 09:00:00', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Cipta dokumen operasi', 'catatan' => 'Bahagian: Pengurusan Harta'],
                        ['masa' => '2026-03-03 09:20:00', 'pengguna' => 'Siti (Penyemak)', 'peristiwa' => 'Sahkan & hantar pelulus', 'catatan' => 'Status: Untuk Kelulusan'],
                        ['masa' => '2026-03-03 10:10:00', 'pengguna' => 'Nora (Pelulus)', 'peristiwa' => 'Lulus', 'catatan' => 'Status: Diluluskan'],
                    ],
                ],
            ],

            'enforcement_cases' => [
                ['ruj' => 'E-2026-0012', 'lokasi' => 'Seksyen 14', 'jenis' => 'Notis', 'status' => 'Dibuka'],
            ],
            'quit_rent_accounts' => [
                ['akaun' => 'QR-100233', 'pemilik' => 'Ahmad', 'status' => 'Aktif', 'tunggakan' => 0.00],
            ],
            'rentals' => [
                ['ruj' => 'R-2026-0031', 'aset' => 'Dewan Komuniti', 'penyewa' => 'Persatuan XYZ', 'status' => 'Aktif'],
            ],
            'maintenance' => [
                ['ruj' => 'WO-2026-0020', 'aset' => 'Lori Sampah #12', 'jenis' => 'Pembaikan', 'status' => 'Dalam tindakan'],
            ],
            'development_orders' => [
                ['ruj' => 'DO-2026-0005', 'pemohon' => 'Pemaju Maju', 'status' => 'Semakan'],
            ],

            // Operasi PBT — Program & Bajet (PERB demo)
            'operasi_programs' => [
                [
                    'id' => 'PRG-2026-0001',
                    'group_code' => 'PERB',
                    'dept' => 'KEB',
                    'jenis' => 'Program',
                    'tajuk' => 'Program Kebersihan Bandar (Mac 2026)',
                    'mula' => '2026-03-10',
                    'tamat' => '2026-03-20',
                    'fungsi' => 'Gotong-royong & kempen kebersihan',
                    'implikasi_kewangan' => 'Ada',
                    'jangkaan_hasil' => 0.00,
                    'dimensi' => ['kw' => 'KW1', 'jabatan' => 'PERB', 'projek' => 'PRJ-003', 'lokasi' => 'HQ'],
                    'status' => 'Draf',
                    'catatan' => 'Permohonan bajet untuk aktiviti gotong-royong & pembersihan kawasan tumpuan.',
                    'bajet_lines' => [
                        ['id' => 'L1', 'kod_belanja' => 'B001', 'perihal' => 'Bekalan & Perkhidmatan', 'jumlah' => 2000.00, 'approved' => false, 'approved_by' => '', 'approved_at' => ''],
                        ['id' => 'L2', 'kod_belanja' => 'B002', 'perihal' => 'Penyelenggaraan', 'jumlah' => 1500.00, 'approved' => false, 'approved_by' => '', 'approved_at' => ''],
                    ],
                    'advances' => [],
                    'trail' => [
                        ['masa' => '2026-03-05 09:10:00', 'pengguna' => 'Aina (Penyedia)', 'peristiwa' => 'Draf program dicipta', 'catatan' => 'PRG-2026-0001'],
                    ],
                ],
                [
                    'id' => 'PRG-2026-0002',
                    'group_code' => 'PERB',
                    'dept' => 'KES',
                    'jenis' => 'Program',
                    'tajuk' => 'Operasi Pemeriksaan Premis Makanan (S1 2026)',
                    'mula' => '2026-03-01',
                    'tamat' => '2026-06-30',
                    'fungsi' => 'Pemeriksaan & penggredan premis makanan',
                    'implikasi_kewangan' => 'Ada',
                    'jangkaan_hasil' => 1200.00,
                    'dimensi' => ['kw' => 'KW1', 'jabatan' => 'PERB', 'projek' => '', 'lokasi' => 'HQ'],
                    'status' => 'Untuk Semakan',
                    'catatan' => 'Program pemeriksaan & penggredan premis makanan mengikut jadual.',
                    'bajet_lines' => [
                        ['id' => 'L1', 'kod_belanja' => 'B001', 'perihal' => 'Bekalan & Perkhidmatan', 'jumlah' => 1800.00, 'approved' => false, 'approved_by' => '', 'approved_at' => ''],
                    ],
                    'advances' => [],
                    'trail' => [
                        ['masa' => '2026-03-04 10:00:00', 'pengguna' => 'Azman (Penyedia)', 'peristiwa' => 'Draf program dicipta', 'catatan' => 'PRG-2026-0002'],
                        ['masa' => '2026-03-04 11:00:00', 'pengguna' => 'Azman (Penyedia)', 'peristiwa' => 'Hantar untuk semakan', 'catatan' => 'Draf → Untuk Semakan'],
                    ],
                ],
            ],

            // Fasa 5 — Hardening & audit readiness (mock)
            'hardening' => [
                'backup_drills' => [
                    ['id' => 'BD-0001', 'tarikh' => '2026-02-15', 'jenis' => 'Backup+Restore', 'keputusan' => 'Berjaya', 'catatan' => 'Restore test: DB + lampiran', 'direkod_oleh' => 'Admin (Admin Sistem)', 'masa' => '2026-02-15 16:10:00'],
                ],
                'drp_sims' => [
                    ['id' => 'DRP-0001', 'tarikh' => '2026-02-20', 'skop' => 'Aplikasi + DB', 'keputusan' => 'Isu', 'catatan' => 'RTO 6 jam (sasaran 4 jam)', 'direkod_oleh' => 'Admin (Admin Sistem)', 'masa' => '2026-02-20 14:30:00'],
                ],
                'sop_docs' => [
                    ['id' => 'SOP-001', 'tajuk' => 'SOP Backup & Restore', 'versi' => '1.0', 'tarikh_semak' => '2026-01-10', 'status' => 'Aktif', 'catatan' => 'Semak setiap 12 bulan', 'kemaskini_oleh' => 'Admin (Admin Sistem)', 'masa' => '2026-01-10 10:00:00'],
                    ['id' => 'SOP-002', 'tajuk' => 'SOP DRP Simulation', 'versi' => '1.0', 'tarikh_semak' => '2026-01-10', 'status' => 'Aktif', 'catatan' => 'Termasuk senarai kontak kecemasan', 'kemaskini_oleh' => 'Admin (Admin Sistem)', 'masa' => '2026-01-10 10:05:00'],
                ],
                'pentest' => [
                    ['id' => 'PT-0001', 'tarikh' => '2026-02-05', 'skop' => 'Web app + API', 'oleh' => 'Vendor ABC', 'tahap' => 'Sederhana', 'status' => 'Selesai', 'catatan' => 'Tiada isu kritikal', 'direkod_oleh' => 'Admin (Admin Sistem)', 'masa' => '2026-02-05 18:00:00'],
                ],
                'audit_extract_packages' => [],
            ],
        ],

        'mbsa' => [
            'id' => 'mbsa',
            'code' => 'MBSA',
            'name' => 'Majlis Bandaraya Shah Alam',
            'modules' => array_merge($defaultModules, [
                'asset_maintenance' => $mk(false),
                'development_order' => $mk(false),
            ]),
            'coa' => $coaBase,
            'masters' => $mastersTemplate,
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
            'cashbook' => [
                'bank_accounts' => [
                    ['kod' => 'BANK1', 'nama' => 'CIMB • Akaun Semasa', 'no' => '444-555-666', 'status' => 'Aktif'],
                ],
                'transactions' => [],
                'bank_statements' => [],
            ],
            'ar_invoices' => [],
            'ap_bills' => [],
            'budgets' => [],
            'report_pack' => [],
            'users' => [],
            'audit' => [],
            'licences' => [],
            'operasi_docs' => [],
            'operasi_programs' => [],
            'enforcement_cases' => [],
            'quit_rent_accounts' => [],
            'rentals' => [],
            'maintenance' => [],
            'development_orders' => [],
            'hardening' => [
                'backup_drills' => [],
                'drp_sims' => [],
                'sop_docs' => [],
                'pentest' => [],
                'audit_extract_packages' => [],
            ],
        ],
    ];

    $_SESSION['current_tenant'] = 'mbpj';

    if (!isset($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }
}
