# PBT Malaysia – SAGA Compliance UI Mockup (PHP + Session)

Ini adalah **working UI mockup** untuk sistem SaaS perakaunan PBT (rujukan SAGA/MPSAS), dibina secara **minimalis** menggunakan **PHP + session** sahaja (tanpa MySQL).

## Cara run

### Pilihan 1: PHP built-in server (paling mudah)

```bash
cd pbt_saas_mockup_php
php -S 127.0.0.1:8000 -t public
```

Buka di browser:

- `http://127.0.0.1:8000/index.php`

### Pilihan 2: Letak dalam Apache/Nginx

Pastikan folder `public/` jadi document root.

## Nota penting

- **Tiada DB**: semua data demo disimpan di `$_SESSION`.
- Tekan butang **Reset demo** (di sidebar) untuk reset data sesi.
- UI sengaja **minimalis** + **small buttons**.
- Shortcut carian global: **Ctrl + K**.

## Struktur ringkas

- `public/index.php` – router ringkas
- `app/pages/*` – halaman UI
- `app/seed.php` – data demo per tenant
- `app/actions.php` – handler POST (CRUD mockup)
- `public/assets/app.css` – styling minimal
- `public/assets/app.js` – command palette / carian global

## Halaman yang ada (v0.8.1)

- Papan Pemuka
- Kewangan (MVP)
  - Ringkasan
  - Lejar Am (Senarai Kerja, Jurnal Baharu, COA) + workflow **draft → semak → lulus → pos**
  - Buku Tunai (Resit/Pembayaran) + pos (mock)
  - AR ringkas
  - AP ringkas
  - Rekonsiliasi Bank (upload penyata CSV)
- Bajet (Bajet vs Sebenar)
- Pelaporan
  - Pek Penyata
  - Trial Balance
  - Lejar Am (GL lines)
  - Buku Tunai
  - AR Aging
  - AP Aging
- Pentadbiran
  - Onboarding Majlis (create tenant)
  - Modul (aktif/nyahaktif + versi + tarikh kuat kuasa)
  - Keselamatan & RBAC (idle timeout + tarikh sistem demo)
  - Log Audit
  - Log Sistem (simulasi log pelayan/db)
- Operasi PBT
  - Lesen & Permit (tambah + senarai)
    - Workflow **draft → semak → lulus → pos** + auto-jana invois AR (mock)
  - Penguatkuasaan (tambah + senarai)
  - Quit Rent (paparan)
  - Sewaan Aset (paparan)
  - Penyelenggaraan Aset (paparan)
  - Perintah Pembangunan (paparan)

## Next step cadangan

- Wire to MySQL (multi-tenant schema)
- Full RBAC per modul & per tindakan (data scope)
- Workflow engine generic (template per dokumen)
- Report engine & export audit pack
- Integrasi EFT/bank (jika diperlukan)
- DRP/backup/restore test
