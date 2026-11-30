# Planning Deployment & Hosting Prevanta (DomaiNesia Nimbus One + Domain `.my.id`) — Version 1.0

> [!IMPORTANT]
> **Versi Dokumen:** `version 1.0`  
> **Cakupan:** End-to-End Deployment **Web & Backend API Laravel (`prevanta`)** serta **Aplikasi Mobile Flutter (`prevanta_mobile`)** untuk **Prevanta — Posyandu Jambu 77**.  
> **Target Infrastruktur:** DomaiNesia **Nimbus One** (Server Jakarta ID, Siklus 1 Bulan, SSD NVMe 2 GB) + Domain **`.my.id`** (1 Tahun + DNS Management Gratis).  
> **Status:** Tahap *Planning* — belum ada file kode proyek atau konfigurasi produksi yang diubah.

---

## 1. Ringkasan Eksekutif, Paket Hosting, & Analisis Kelayakan

### 1.1. Rincian Pesanan DomaiNesia (Sesuai Checkout)

| Item Layanan | Spesifikasi / Siklus | Biaya |
| :--- | :--- | ---: |
| **Web Hosting — Nimbus One** | Server Jakarta (ID), SSD NVMe 2 GB, Siklus **1 Bulan** | Rp 30.000 |
| **Domain `.MY.ID`** | Registrasi domain baru, Siklus **1 Tahun** | Rp 9.900 |
| **Addon Domain — DNS Management** | Pengelolaan DNS Record, Siklus **1 Tahun** | GRATIS |
| **Subtotal** | — | Rp 39.900 |
| **PPN (11%)** | — | Rp 4.389 |
| **Total Awal** | *(Perpanjangan hosting berikutnya: Rp 30.000 / bulan)* | **Rp 44.289** |

> [!TIP]
> **Addon Opsional (Speed Booster Rp 8.000/bln & Daily Backup Premium Rp 4.500/bln):** Tidak wajib dibeli di bulan pertama untuk menghemat biaya. Optimasi performa dapat ditangani via `php artisan optimize` + NGINX Cache bawaan cPanel, sedangkan backup dapat dilakukan berkala via phpMyAdmin & File Manager.

### 1.2. Matriks Spesifikasi & Batasan Teknis Nimbus One vs Kebutuhan Prevanta

| Aspek Infrastruktur | Spesifikasi DomaiNesia Nimbus One | Kebutuhan Aktual Prevanta (`prevanta` + `prevanta_mobile`) | Status & Strategi Mitigasi |
| :--- | :--- | :--- | :--- |
| **Storage** | **2 GB SSD NVMe** (inodes *fair usage*) | Kode inti + `vendor` (`--no-dev`) + aset Vite `public/build` ≈ **55–75 MB** (tanpa `node_modules` & `.git`). Sisa ruang > **1,9 GB** untuk foto balita, edukasi, & profil orang tua. | **Aman.** Wajib `LOG_CHANNEL=daily` (`LOG_DAYS=7`) & jangan simpan banyak APK di hosting. |
| **CPU & RAM** | **CPU 75%**, **RAM 512 MB** | Trafik Posyandu Jambu 77 (~25–50 pengguna). Ekspor PDF (`barryvdh/laravel-dompdf`) & Excel (`phpoffice/phpspreadsheet`) memicu lonjakan RAM 128–256 MB. | **Cukup dengan tuning.** Set `memory_limit=256M` di cPanel *Select PHP Version* & pastikan tidak ada query N+1. |
| **Entry Process (EP)** | **8 proses PHP bersamaan** | Pengisian data kader/bidan & akses mobile orang tua saat hari kegiatan Posyandu. | **Cukup untuk skala ≤ 50 user aktif.** Hindari operasi berat berulang bersamaan. |
| **Control Panel** | **cPanel** (File Manager, phpMyAdmin, Select PHP Version, Cron Jobs, AutoSSL) | Dibutuhkan untuk upload file, impor DB, pengaturan PHP, SSL, dan jadwal reminder. | **Tersedia penuh.** |
| **Akses SSH / Terminal / Git Deploy** | **TIDAK TERSEDIA** *(hanya mulai Nimbus Go ke atas)* | Biasanya dipakai untuk `composer install`, `npm run build`, `artisan migrate`, `storage:link`, `optimize`. | **Mitigasi Khusus:** Build `vendor/` & `public/build/` di lokal (Windows PHP 8.3), upload `.zip` via File Manager, lalu jalankan perintah Artisan/Symlink via **One-Shot Cron Job** & **phpMyAdmin**. |
| **Cron Jobs** | **Tersedia**, tetapi **ToS DomaiNesia melarang interval < 6 menit** | `routes/console.php` menjadwalkan pengingat FCM pada `06:30`, `08:00`, `19:00` WIB + `model:prune` `00:00`. | **Aman & Patuh ToS:** Gunakan interval `*/10 * * * *` (tiap 10 menit) atau `0,30 * * * *` — tetap tepat mengenai menit `:00` dan `:30`! |
| **Background Queue Worker (Supervisor)** | **TIDAK TERSEDIA** | Push notifikasi FCM (`SendJadwalPushJob`) saat ini memakai `FCM_QUEUE_CONNECTION=sync`. | **Pertahankan `FCM_QUEUE_CONNECTION=sync`** untuk ~25–50 perangkat agar push real-time instan tanpa delay 10 menit. |
| **Database** | **2 Database MySQL** | Prevanta membutuhkan **1 Database MySQL** (32 migrasi sudah terverifikasi). | **Tersedia (sisa 1 DB cadangan).** |
| **Akun Email** | **3 Akun Email domain** | Fitur *Lupa Kata Sandi OTP* (`PasswordResetOtpService`) memakai SMTP. | **Tersedia:** Opsi utama Gmail SMTP (`posyandujambu77@gmail.com`), fallback resmi `noreply@<domain>.my.id` (cPanel SMTP). |
| **Keamanan & SSL** | **AutoSSL (Gratis)**, Imunify360, WAF, CageFS, NGINX Cache, HTTP/3 | Mobile Android & Web memerlukan **HTTPS penuh** untuk Bearer Token Sanctum, Cookie Session, & keamanan data medis balita. | **Tersedia penuh.** Wajib aktifkan AutoSSL sebelum build APK rilis. |

---

## 2. Arsitektur Produksi End-to-End

```mermaid
flowchart TD
    subgraph Clients["Klien Pengguna (Posyandu Jambu 77)"]
        Web["Browser Web\n(Kader, Bidan, Orang Tua)"]
        Mobile["Prevanta Mobile APK\n(Flutter Android — HTTPS API)"]
    end

    subgraph Edge["DomaiNesia Jakarta — Edge & Web Server"]
        DNS["Domain .my.id + DNS Management\n(PANDI Verified)"]
        SSL["AutoSSL / Let's Encrypt\n(Force HTTPS + HTTP/3)"]
        Proxy["NGINX Cache / Reverse Proxy\n+ Imunify360 WAF"]
    end

    subgraph CPanel["Akun cPanel Nimbus One (/home/cpanel_user/)"]
        PubHtml["public_html/\n(index.php, .htaccess, build/, uploads/, symlink storage)"]
        Core["prevanta_core/\n(app/, config/, routes/, vendor/, .env, storage/)"]
        DB[("MySQL cPanel\n(1 DB Produksi)")]
        Cron["cPanel Cron Job\n(*/10 * * * * — Patuh ToS >= 6 mnt)"]
        MailLocal["cPanel Email SMTP\n(Fallback: noreply@domain.my.id)"]
    end

    subgraph External["Layanan Eksternal"]
        FCM["Google Firebase\nFCM HTTP v1 API (Port 443)"]
        Gmail["Gmail SMTP\n(smtp.gmail.com:587 TLS)"]
    end

    Web --> DNS
    Mobile --> DNS
    DNS --> SSL
    SSL --> Proxy
    Proxy --> PubHtml
    PubHtml -->|"usePublicPath(__DIR__)"| Core
    Core --> DB
    Core -->|"OAuth2 JWT + service-account.json"| FCM
    FCM -->|"Push Notif + Suara Kustom"| Mobile
    Core -->|"OTP Reset Sandi (Utama)"| Gmail
    Core -.->|"OTP Reset Sandi (Fallback)"| MailLocal
    Cron -->|"artisan schedule:run\n(06:30, 08:00, 19:00 WIB & prune)"| Core
```

### 2.1. Struktur Direktori Aman di Server cPanel

Inti aplikasi Laravel **WAJIB diletakkan di luar `public_html`** agar file `.env`, `storage/app/firebase/service-account.json`, dan seluruh source code PHP tidak pernah dapat diakses langsung melalui URL publik:

```text
/home/<cpanel_user>/
├── prevanta_core/                        <-- Di LUAR public_html (tidak bisa diakses via HTTP)
│   ├── app/
│   ├── bootstrap/
│   │   └── cache/                        <-- Kosong saat upload, digenerate ulang di server
│   ├── config/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   │   ├── app/
│   │   │   ├── firebase/
│   │   │   │   └── service-account.json  <-- Upload manual via File Manager (chmod 600)
│   │   │   ├── private/
│   │   │   └── public/
│   │   │       └── profil-orangtua/      <-- Target symlink dari public_html/storage
│   │   ├── framework/
│   │   └── logs/                         <-- Rotasi harian (LOG_CHANNEL=daily, 7 hari)
│   ├── vendor/                           <-- Dibuild lokal dgn PHP 8.3 (--no-dev)
│   ├── .env                              <-- Dibuat langsung di server (chmod 600)
│   ├── artisan
│   └── composer.json
│
└── public_html/                          <-- Document Root domain https://<domain>.my.id
    ├── .htaccess                         <-- Force HTTPS (kecuali AutoSSL) + Authorization header
    ├── index.php                         <-- Diarahkan ke ../prevanta_core + usePublicPath(__DIR__)
    ├── favicon.ico
    ├── robots.txt
    ├── build/                            <-- Hasil npm run build (Vite + Tailwind v4)
    ├── images/                           <-- Aset gambar statis
    ├── uploads/                          <-- Foto balita & gambar edukasi (chmod 755)
    │   ├── balita/
    │   └── edukasi/
    └── storage -> ../prevanta_core/storage/app/public   <-- Symlink via One-Shot Cron
```

---

## 3. Audit Kesiapan Kode & Perbaikan Wajib Pra-Deploy

### 3.1. Status Temuan Audit Sebelumnya (Sudah Terverifikasi Aman)

Berdasarkan verifikasi langsung pada kode terkini di `prevanta`, seluruh temuan kritis dari [Laporan Audit Menyeluruh Project Laravel Prevanta.md](file:///d:/laragon/www/prevanta/docs/Laporan%20Audit%20Menyeluruh%20Project%20Laravel%20Prevanta.md) **telah diperbaiki**:

- Otorisasi kepemilikan balita (anti-IDOR) di [BalitaKmsController.php](file:///d:/laragon/www/prevanta/app/Http/Controllers/BalitaKmsController.php#L19-L23) sudah aktif.
- Fallback privasi `OrangTua::first()` di `Api/AnakkuController.php` dan hardcoded `Auth::id() ?? 8` di `BidanController` sudah dihapus.
- Rate limiter `throttle:10,1` pada login & registrasi ([routes/web.php](file:///d:/laragon/www/prevanta/routes/web.php#L27-L36), [routes/api.php](file:///d:/laragon/www/prevanta/routes/api.php#L40-L45)) dan rate limiter OTP berlapis ([AppServiceProvider.php](file:///d:/laragon/www/prevanta/app/Providers/AppServiceProvider.php#L34-L120)) sudah aktif.
- Masa berlaku token Sanctum sudah dibatasi 30 hari di [config/sanctum.php](file:///d:/laragon/www/prevanta/config/sanctum.php#L53).
- Index performa database sudah tersedia di [2026_11_29_111959_add_performance_indexes_to_tables.php](file:///d:/laragon/www/prevanta/database/migrations/2026_11_29_111959_add_performance_indexes_to_tables.php).
- Halaman landing [welcome.blade.php](file:///d:/laragon/www/prevanta/resources/views/welcome.blade.php#L32) sudah menggunakan `@vite`.

### 3.2. Temuan Kritis Baru Spesifik Hosting DomaiNesia & Rilis Mobile (Wajib Ditangani Sebelum Upload)

| No | Prioritas | Proyek & Lokasi File | Temuan Nyata Hasil Inspeksi Kode | Dampak Jika Diabaikan | Solusi Wajib Pra-Deploy |
| :-: | :-: | :--- | :--- | :--- | :--- |
| **1** | **CRITICAL** | `prevanta`<br>[config/database.php](file:///d:/laragon/www/prevanta/config/database.php#L4) (baris 4, 63, 83) | Menggunakan `Pdo\Mysql::ATTR_SSL_CA` yang hanya ada di **PHP 8.4+**. Diuji pada PHP 8.3.33 menghasilkan `class_exists('Pdo\Mysql') === false`. | **HTTP 500 Fatal Error** (`Class "Pdo\Mysql" not found`) langsung saat server cPanel menjalankan PHP 8.3! | Ganti konstanta di baris 63 & 83 dengan guard lintas versi: `(class_exists(\Pdo\Mysql::class) ? \Pdo\Mysql::ATTR_SSL_CA : \PDO::MYSQL_ATTR_SSL_CA)`. |
| **2** | **CRITICAL** | `prevanta`<br>[public/index.php](file:///d:/laragon/www/prevanta/public/index.php) & controller upload (`BalitaController`, `EdukasiController`) | Upload foto balita & edukasi memakai `public_path('uploads/...')`, dan `@vite` membaca `public_path('build/manifest.json')`. Saat `public_html` dipisah dari `prevanta_core`, default `public_path()` menunjuk ke `prevanta_core/public` (SALAH). | Semua foto balita & gambar edukasi yang baru diunggah **404 Not Found**, dan halaman web **Error 500 `ViteManifestNotFoundException`**. | Tambahkan `$app->usePublicPath(__DIR__);` pada `public_html/index.php` tepat setelah memuat `bootstrap/app.php`. |
| **3** | **CRITICAL** | `prevanta`<br>Lingkungan Lokal Windows (PHP 8.5.0) | PHP CLI default lokal adalah **PHP 8.5.0**, sedangkan Laragon juga memiliki **PHP 8.3.33** (`D:\laragon\bin\php\php-8.3.33-Win32-vs16-x64`). Seluruh paket `composer.lock` kompatibel PHP `^8.3`. | Build `vendor/` memakai PHP 8.5 tanpa target platform bisa memicu gagal `vendor/composer/platform_check.php` di cPanel PHP 8.3/8.4. | Pastikan `composer install --no-dev --optimize-autoloader` dijalankan menggunakan **PHP 8.3 Laragon** (atau `platform.php` sesuai versi PHP cPanel yang dipilih). |
| **4** | **HIGH** | `prevanta`<br>[bootstrap/app.php](file:///d:/laragon/www/prevanta/bootstrap/app.php#L16-L22) & [AppServiceProvider.php](file:///d:/laragon/www/prevanta/app/Providers/AppServiceProvider.php#L25-L29) | Belum mengonfigurasi `$middleware->trustProxies(at: '*')` dan `URL::forceScheme('https')` untuk lingkungan production di balik NGINX Reverse Proxy DomaiNesia. | URL `route()` / `asset()` / pagination / respons `url($item->gambar)` berpotensi menghasilkan `http://` (Mixed Content / gagal muat gambar di mobile). | Tambahkan `$middleware->trustProxies(at: '*')` di `bootstrap/app.php` dan `if (app()->isProduction()) { URL::forceScheme('https'); }` di `AppServiceProvider::boot()`. |
| **5** | **HIGH** | `prevanta_mobile`<br>[edukasi_service.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/service/edukasi_service.dart#L60-L61) | Menyusun host gambar dengan `'${apiUri.scheme}://${apiUri.host}:${apiUri.port}'`. Pada URL HTTPS produksi (`https://domain.my.id/api`), ini menghasilkan `https://domain.my.id:443/...`. | URL gambar tidak standar (`:443`), berpotensi ditolak WAF/cache atau inkonsisten dengan [api_config.dart](file:///d:/laragon/www/prevanta_mobile/lib/core/config/api_config.dart#L82). | Ubah ke `ApiConfig.resolveStorageUrl(...)` atau gunakan `${apiUri.hasPort ? ':${apiUri.port}' : ''}`. |
| **6** | **HIGH** | `prevanta_mobile`<br>[build.gradle.kts](file:///d:/laragon/www/prevanta_mobile/android/app/build.gradle.kts#L27-L31) & [AndroidManifest.xml](file:///d:/laragon/www/prevanta_mobile/android/app/src/main/AndroidManifest.xml#L13) | `buildTypes.release` masih memakai `signingConfigs.getByName("debug")`, `usesCleartextTraffic="true"` masih aktif global, dan `applicationId` masih `com.example.prevanta_mobile`. | APK rilis ditandai rawan oleh Play Protect, sulit di-update tanpa uninstall, dan mengizinkan lalu lintas HTTP tak terenkripsi. | Buat **Release Keystore**, pisahkan `usesCleartextTraffic="true"` hanya untuk `src/debug/AndroidManifest.xml`, dan tentukan strategi `applicationId` (lihat Tahap 5). |
| **7** | **MEDIUM** *(Opsional)* | `prevanta`<br>5 View Auth (`login`, `registrasi`, `forgot-password`, `verify-otp`, `reset-password`) | Masih memuat `<script src="https://cdn.tailwindcss.com"></script>` di `<head>`. | Render lebih lambat & memicu FOUC saat koneksi seluler lambat (tetap berjalan normal jika online). | Disarankan migrasi ke `@vite(['resources/css/app.css', 'resources/js/app.js'])` pada iterasi pemolesan berikutnya. |

---

## 4. Tahap 1 — Pemesanan DomaiNesia, Aktivasi Domain `.my.id`, DNS & AutoSSL

1. **Checkout di DomaiNesia (`domainesia.com`):**
   - **Paket:** Nimbus One (SSD NVMe 2 GB).
   - **Lokasi Server:** **Jakarta, ID** *(latensi terendah untuk pengguna Posyandu di Indonesia & koneksi stabil ke Google FCM)*.
   - **Siklus Hosting:** **1 Bulan** (Rp 30.000).
   - **Domain:** Daftarkan domain `.my.id` yang singkat, mudah diingat kader & orang tua (contoh: `prevanta.my.id` atau `prevanta-jambu77.my.id`).
   - **Addon:** Biarkan **DNS Management (GRATIS)** aktif; addon berbayar tidak perlu dicentang.
   - Selesaikan pembayaran (Total **Rp 44.289** termasuk PPN).
2. **Aktivasi & Verifikasi Email Domain `.my.id` (WAJIB SEGERA):**
   - Domain `.my.id` **tidak membutuhkan upload KTP/dokumen**.
   - **PENTING:** Cek kotak masuk email yang terdaftar di DomaiNesia segera setelah pembayaran lunas dan klik **link verifikasi kepemilikan domain dari DomaiNesia/PANDI**. Jika tidak diverifikasi, domain berisiko di-*suspend* otomatis pada **H+30**.
3. **Verifikasi Akses cPanel & Propagasi DNS:**
   - Login ke **MyDomaiNesia (`my.domainesia.com`)** → pastikan status Hosting & Domain **Active**.
   - Pastikan Nameserver domain `.my.id` sudah mengarah ke Nameserver hosting DomaiNesia (otomatis jika dibeli dalam 1 keranjang).
   - Masuk ke **cPanel** (via tombol *Login to cPanel* di MyDomaiNesia) dan catat:
     - **Username cPanel** (`<cpanel_user>`, menentukan path `/home/<cpanel_user>/...`).
     - **Primary Domain** (`<domain>.my.id`).
4. **Aktivasi SSL / HTTPS (AutoSSL):**
   - Di cPanel, buka menu **SSL/TLS Status** → klik **Run AutoSSL** untuk `<domain>.my.id` dan `www.<domain>.my.id`.
   - Tunggu 5–15 menit hingga gembok HTTPS hijau aktif saat mengakses `https://<domain>.my.id`.

---

## 5. Tahap 2 — Konfigurasi Lingkungan Server di cPanel Nimbus One

### 5.1. Konfigurasi Versi PHP, Ekstensi, & `php.ini`

Buka menu **Select PHP Version** di cPanel:

1. **Pilih Versi PHP:**
   - Pilih **PHP 8.3** (atau **PHP 8.4** jika tersedia di node Nimbus One Jakarta) → klik **Apply / Set as current**.
   - Catat versi PHP yang dipilih (misal `8.3` atau `8.4`) untuk menyamakan target build Composer di lokal!
2. **Aktifkan Ekstensi PHP Wajib (Tab *Extensions*):**
   - `bcmath`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `nd_pdo_mysql` *(atau `pdo_mysql`)*, `mysqli`, `openssl`, `xml`, `xmlreader`, `xmlwriter`, `zip`.
   - *(Catatan: `gd`, `dom`, `mbstring`, dan `zip` wajib untuk ekspor PDF DomPDF & Excel PhpSpreadsheet; `openssl` & `curl` wajib untuk JWT RS256 Google FCM HTTP v1).*
3. **Tuning Parameter PHP (Tab *Options*):**
   - `memory_limit` = `256M` *(batas aman dalam kuota RAM 512 MB untuk render PDF/Excel)*
   - `upload_max_filesize` = `10M`
   - `post_max_size` = `12M`
   - `max_execution_time` = `60`
   - `date.timezone` = `Asia/Jakarta`
   - `display_errors` = `Off`

### 5.2. Pembuatan Database MySQL

Buka menu **MySQL Database Wizard** di cPanel:

1. **Step 1 — Create Database:** Buat nama database, misal `<cpanel_user>_prevanta`.
2. **Step 2 — Create User:** Buat user database, misal `<cpanel_user>_prevanta_usr` dengan password acak kuat (minimal 20 karakter alfanumerik tanpa tanda kutip atau karakter yang merusak parsing `.env`).4
3. **Step 3 — Add User to Database:** Centang **ALL PRIVILEGES** → klik **Make Changes**.
4. Catat `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` untuk file `.env` produksi.

### 5.3. Strategi SMTP Email OTP (Lupa Kata Sandi)

Fitur *Lupa Kata Sandi OTP* ([PasswordResetOtpService.php](file:///d:/laragon/www/prevanta/app/Services/PasswordResetOtpService.php)) mengirim email secara sinkron saat user meminta OTP. Siapkan 2 jalur:

| Jalur | Konfigurasi SMTP | Kelebihan & Pengujian |
| :--- | :--- | :--- |
| **Opsi 1 — Utama (Gmail SMTP, Sudah Teruji)** | `MAIL_MAILER=smtp`<br>`MAIL_HOST=smtp.gmail.com`<br>`MAIL_PORT=587`<br>`MAIL_SCHEME=tls` *(atau `null` dengan port 587 STARTTLS)*<br>`MAIL_USERNAME=posyandujambu77@gmail.com`<br>`MAIL_PASSWORD=<GMAIL_APP_PASSWORD_16_DIGIT>` | Sudah terbukti terkirim masuk Inbox Gmail & tidak terkena reputasi IP baru domain `.my.id`. **Uji pertama kali pasca-deploy** untuk memastikan firewall server DomaiNesia tidak memblokir port 587 outbound. |
| **Opsi 2 — Fallback Resmi (Email cPanel DomaiNesia)** | Buat 1 akun email di menu **Email Accounts** cPanel: `noreply@<domain>.my.id` *(kuota Nimbus One: 3 akun)*.<br>`MAIL_HOST=mail.<domain>.my.id`<br>`MAIL_PORT=465`<br>`MAIL_SCHEME=smtps` | 100% dijamin tembus dari server DomaiNesia tanpa risiko blokir port eksternal. Buka menu **Email Deliverability** di cPanel dan pastikan **SPF** & **DKIM** berstatus `VALID` agar OTP tidak masuk folder Spam. |

---

## 6. Tahap 3 — Packaging & Deployment Backend Laravel (`prevanta`) Tanpa SSH

Karena paket **Nimbus One tidak memiliki SSH / Terminal / Git Deploy Manager**, seluruh proses *build* dilakukan secara deterministik di komputer lokal (Windows/Laragon) lalu diunggah bersih ke cPanel.

### 6.1. Daftar Perubahan Kode Kecil Pra-Build (Di Repo `prevanta`)

1. **[config/database.php](file:///d:/laragon/www/prevanta/config/database.php#L62-L85):** Pastikan opsi `ATTR_SSL_CA` menggunakan guard lintas versi PHP 8.3/8.4/8.5 (`class_exists(\Pdo\Mysql::class) ? \Pdo\Mysql::ATTR_SSL_CA : \PDO::MYSQL_ATTR_SSL_CA`).
2. **[bootstrap/app.php](file:///d:/laragon/www/prevanta/bootstrap/app.php#L16-L22):** Tambahkan `$middleware->trustProxies(at: '*');`.
3. **[AppServiceProvider.php](file:///d:/laragon/www/prevanta/app/Providers/AppServiceProvider.php#L25-L29):** Tambahkan `if ($this->app->isProduction()) { URL::forceScheme('https'); }`.
4. Jalankan seluruh suite pengujian lokal sebelum packaging: `php artisan test --compact` dan pastikan semua tes lulus!

### 6.2. Build Paket Produksi di Lokal (Windows / Laragon)

Lakukan *build* pada folder salinan kerja sementara (misal `D:\deploy-build\prevanta-release`) agar workspace pengembangan lokal (`vendor` dev & `.env` lokal) tidak terganggu:

1. **Kompilasi Frontend Vite & Tailwind v4:**
   ```powershell
   npm ci
   npm run build
   ```
   Pastikan folder `public/build/manifest.json` dan `public/build/assets/*` terbentuk, serta file `public/hot` **TIDAK ADA**.
2. **Instalasi Dependensi PHP Produksi Menggunakan PHP 8.3 Laragon:**
   ```powershell
   # Jika cPanel memakai PHP 8.3:
   & "D:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe" (Get-Command composer).Source install --no-dev --prefer-dist --optimize-autoloader --no-interaction
   ```
   *(Jika cPanel memakai PHP 8.4, jalankan dengan `composer config platform.php 8.4.0` lalu `composer install --no-dev --optimize-autoloader`, dan pastikan `vendor/composer/platform_check.php` tidak mensyaratkan PHP 8.5!)*
3. **Pembersihan Wajib Sebelum Kompresi `.zip`:**
   - **HAPUS** `node_modules/` (hemat ~55 MB & 3.400+ inodes).
   - **HAPUS** `.git/`, `.github/`, `tests/`, `docs/`, `scripts/`, `.phpunit.result.cache`, `phpunit.xml`.
   - **HAPUS** `.env` lokal dan `storage/logs/*.log`.
   - **HAPUS** seluruh file cache di `bootstrap/cache/*.php` *(sisakan `.gitignore`)* — **KRITIS:** cache lokal Windows menyimpan path `D:\laragon\...` yang akan membuat Linux cPanel crash!
   - **HAPUS** `public/hot` dan junction Windows `public/storage` (symlink Linux akan dibuat di server).
   - **HAPUS** foto dummy testing di `storage/app/public/` dan `public/uploads/` jika ingin produksi mulai bersih (kecuali jika data lokal ikut dimigrasikan).
4. **Buat 2 File `.zip` Rapi:**
   - `prevanta_core.zip` → berisi seluruh isi folder proyek **KECUALI** folder `public/` (~45–60 MB).
   - `prevanta_public.zip` → berisi seluruh isi folder `public/` (`build/`, `images/`, `uploads/` kosong, `.htaccess`, `index.php`, `favicon.ico`, `robots.txt`) (~3–5 MB).

### 6.3. Upload, Ekstraksi, & Penyesuaian File Entry Point di cPanel

1. Buka **cPanel → File Manager**.
2. Di direktori root akun (`/home/<cpanel_user>/`):
   - Buat folder baru bernama **`prevanta_core`**.
   - Masuk ke `prevanta_core` → klik **Upload** → unggah `prevanta_core.zip` → klik **Extract** → hapus file `prevanta_core.zip` setelah selesai.
   - Pastikan folder `storage/` dan `bootstrap/cache/` memiliki permission **`755`** (atau `775` jika diperlukan).
3. Masuk ke folder **`/home/<cpanel_user>/public_html/`**:
   - Hapus file placeholder bawaan hosting (`index.html` / `default.php` jika ada; jangan hapus folder `.well-known`).
   - Upload `prevanta_public.zip` → **Extract** → hapus `prevanta_public.zip`.
   - Pastikan folder `public_html/uploads/balita` dan `public_html/uploads/edukasi` ada dengan permission **`755`**.
4. **Edit `/home/<cpanel_user>/public_html/index.php`:**
   ```php
   <?php

   use Illuminate\Foundation\Application;
   use Illuminate\Http\Request;

   define('LARAVEL_START', microtime(true));

   // Path mengarah ke folder core Laravel di luar public_html
   $corePath = __DIR__.'/../prevanta_core';

   if (file_exists($maintenance = $corePath.'/storage/framework/maintenance.php')) {
       require $maintenance;
   }

   require $corePath.'/vendor/autoload.php';

   /** @var Application $app */
   $app = require_once $corePath.'/bootstrap/app.php';

   // KRITIS: Arahkan public_path() ke public_html agar uploads/ dan Vite build/ terbaca!
   $app->usePublicPath(__DIR__);

   $app->handleRequest(Request::capture());
   ```
5. **Perbarui `/home/<cpanel_user>/public_html/.htaccess`:**
   ```apache
   <IfModule mod_rewrite.c>
       <IfModule mod_negotiation.c>
           Options -MultiViews -Indexes
       </IfModule>

       RewriteEngine On

       # Paksa HTTPS, kecuali jalur validasi AutoSSL Let's Encrypt
       RewriteCond %{HTTPS} !=on
       RewriteCond %{HTTP:X-Forwarded-Proto} !https [NC]
       RewriteCond %{REQUEST_URI} !^/\.well-known/acme-challenge/
       RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

       # Handle Authorization Header (WAJIB untuk Laravel Sanctum Mobile)
       RewriteCond %{HTTP:Authorization} .
       RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

       # Handle X-XSRF-Token Header
       RewriteCond %{HTTP:x-xsrf-token} .
       RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]

       # Redirect Trailing Slashes If Not A Folder...
       RewriteCond %{REQUEST_FILENAME} !-d
       RewriteCond %{REQUEST_URI} (.+)/$
       RewriteRule ^ %1 [L,R=301]

       # Send Requests To Front Controller...
       RewriteCond %{REQUEST_FILENAME} !-d
       RewriteCond %{REQUEST_FILENAME} !-f
       RewriteRule ^ index.php [L]
   </IfModule>

   # Blokir akses langsung ke file sensitif jika tidak sengaja ada di public_html
   <FilesMatch "(^\.env|composer\.(json|lock)|package(-lock)?\.json|\.git)">
       Require all denied
   </FilesMatch>
   ```

### 6.4. Pembuatan `.env` Produksi & Upload Kredensial Firebase

1. Di `/home/<cpanel_user>/prevanta_core/`, buat file **`.env`** baru (permission **`0600`**) dengan konfigurasi berikut:
   ```env
   APP_NAME="Prevanta Posyandu Jambu 77"
   APP_ENV=production
   APP_KEY=base64:<GENERATE_KEY_BARU_DI_LOKAL_DENGAN_php_artisan_key:generate_--show>
   APP_DEBUG=false
   APP_URL=https://<domain>.my.id

   APP_LOCALE=id
   APP_FALLBACK_LOCALE=id
   APP_FAKER_LOCALE=id_ID

   APP_MAINTENANCE_DRIVER=file
   BCRYPT_ROUNDS=12

   LOG_CHANNEL=daily
   LOG_DAYS=7
   LOG_DEPRECATIONS_CHANNEL=null
   LOG_LEVEL=warning

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=<cpanel_user>_prevanta
   DB_USERNAME=<cpanel_user>_prevanta_usr
   DB_PASSWORD="<PASSWORD_DATABASE_KUAT>"

   SESSION_DRIVER=database
   SESSION_LIFETIME=120
   SESSION_ENCRYPT=false
   SESSION_PATH=/
   SESSION_DOMAIN=null
   SESSION_SECURE_COOKIE=true
   SESSION_SAME_SITE=lax

   SANCTUM_STATEFUL_DOMAINS=<domain>.my.id,www.<domain>.my.id
   SANCTUM_EXPIRATION=43200

   BROADCAST_CONNECTION=log
   FILESYSTEM_DISK=local
   QUEUE_CONNECTION=database
   CACHE_STORE=database

   # Opsi 1 (Utama): Gmail SMTP
   MAIL_MAILER=smtp
   MAIL_SCHEME=null
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME="posyandujambu77@gmail.com"
   MAIL_PASSWORD="<GMAIL_APP_PASSWORD_16_DIGIT>"
   MAIL_FROM_ADDRESS="posyandujambu77@gmail.com"
   MAIL_FROM_NAME="Prevanta Posyandu Jambu 77"

   VITE_APP_NAME="${APP_NAME}"

   # Firebase Cloud Messaging HTTP v1 (Prevanta)
   FCM_ENABLED=true
   FCM_PROJECT_ID=prevanta-posyandu
   FCM_CREDENTIALS_PATH=storage/app/firebase/service-account.json
   # WAJIB 'sync' di DomaiNesia Nimbus One (tanpa Supervisor queue worker)
   FCM_QUEUE_CONNECTION=sync
   ```
   > [!CAUTION]
   > Jangan pernah menyalin `APP_KEY` lokal untuk produksi — buat kunci baru secara aman melalui `php artisan key:generate --show` di komputer lokal, lalu tempel ke `.env` server.

2. **Upload Kredensial Firebase Service Account:**
   - Buat folder `/home/<cpanel_user>/prevanta_core/storage/app/firebase/` (permission `750`).
   - Upload file lokal `storage/app/firebase/service-account.json` ke folder tersebut dan ubah permission-nya menjadi **`0600`**.

### 6.5. Strategi Database Produksi & Impor via phpMyAdmin

> [!WARNING]
> **Jangan jalankan `DatabaseSeeder` mentah di produksi!** [DatabaseSeeder.php](file:///d:/laragon/www/prevanta/database/seeders/DatabaseSeeder.php#L19-L44) menyertakan password lemah (`password123`) untuk akun `kader@prevanta.id` & `bidan@prevanta.id` serta data dummy dari `OrangTuaBalitaSeeder`.

Pilih salah satu skenario persiapan database sebelum diekspor ke `.sql` dan diimpor via **phpMyAdmin cPanel**:

- **Skenario A (Direkomendasikan — Produksi Bersih):**
  1. Di Laragon lokal, buat DB kosong sementara (misal `prevanta_prod_init`).
  2. Jalankan migrasi bersih: `php artisan migrate --force`.
  3. Jalankan HANYA seeder data master & konten resmi:
     - `php artisan db:seed --class=JenisImunisasiSeeder --force` (20 jenis imunisasi dasar/lanjutan).
     - `php artisan db:seed --class=JenisVitaminSeeder --force` (3 jenis vitamin & obat cacing).
     - `php artisan db:seed --class=EdukasiSeeder --force` (6 artikel edukasi awal — atau sesuaikan).
  4. Buat akun **Kader** & **Bidan** Posyandu Jambu 77 asli dengan email valid & password kuat (`Hash::make(...)`).
  5. Export `prevanta_prod_init` ke file `prevanta_production_init.sql` (pastikan charset `utf8mb4` & kompatibel MariaDB/MySQL cPanel — hapus baris `DEFINER` jika ada).
  6. Buka **cPanel → phpMyAdmin** → pilih `<cpanel_user>_prevanta` → tab **Import** → unggah `prevanta_production_init.sql`.
- **Skenario B (Jika Data Posyandu Lokal Sudah Data Riil):**
  - Export database lokal aktual (kosongkan dulu tabel `sessions`, `cache`, `jobs`, `password_reset_otps`, `personal_access_tokens`, `user_device_tokens`), ganti semua password akun uji coba, lalu impor via phpMyAdmin dan ikut sertakan file gambar riil di `uploads/` & `storage/app/public/`.

### 6.6. Eksekusi Symlink & Optimasi Laravel Tanpa SSH (One-Shot Cron Job)

Karena Nimbus One tidak memiliki SSH, gunakan menu **cPanel → Cron Jobs** untuk menjalankan perintah satu kali (set jadwal 2–3 menit dari waktu saat ini, cek file log, lalu **SEGERA HAPUS** cron job tersebut):

1. **One-Shot #1 — Membuat Symlink `public_html/storage`:**
   ```bash
   ln -s /home/<cpanel_user>/prevanta_core/storage/app/public /home/<cpanel_user>/public_html/storage >> /home/<cpanel_user>/prevanta_core/storage/logs/deploy-oneshot.log 2>&1
   ```
   Verifikasi di File Manager bahwa shortcut `storage` muncul di dalam `public_html/`.
2. **One-Shot #2 — Optimasi Cache Produksi (`config`, `route`, `view`, `event`):**
   ```bash
   /usr/local/bin/php /home/<cpanel_user>/prevanta_core/artisan optimize >> /home/<cpanel_user>/prevanta_core/storage/logs/deploy-oneshot.log 2>&1
   ```
   *(Catatan: Jika path `/usr/local/bin/php` menggunakan versi PHP berbeda dari Select PHP Version, cek binary PHP versi spesifik cPanel seperti `/usr/local/bin/ea-php83` atau `/opt/alt/php83/usr/bin/php` dengan one-shot `which php; php -v > ~/php-check.txt`.)*
3. **HAPUS** kedua One-Shot Cron Job segera setelah `deploy-oneshot.log` menunjukkan sukses (`INFO  Caching framework bootstrap, configuration, and metadata.`).

> [!CAUTION]
> **Jangan pernah membuat route web publik seperti `/run-artisan` atau `/clear-cache`** tanpa proteksi ketat; celah ini sering dieksploitasi bot untuk merusak aplikasi. Gunakan One-Shot Cron Job cPanel yang jauh lebih aman.

---

## 7. Tahap 4 — Penjadwalan Otomatis (Cron Job) & Push Notification FCM

### 7.1. Kepatuhan Terhadap ToS DomaiNesia (Minimal Interval ≥ 6 Menit)

Sesuai *Terms of Service* DomaiNesia untuk paket Web Hosting (termasuk Nimbus One), **Cron Job dilarang berjalan lebih cepat dari 6 menit sekali** (penggunaan `* * * * *` melanggar ToS dan berisiko diblokir).

Inspeksi pada [routes/console.php](file:///d:/laragon/www/prevanta/routes/console.php#L12-L30) menunjukkan seluruh jadwal Prevanta jatuh tepat pada menit **`:00`** dan **`:30`**:

| Perintah Artisan | Jadwal di `routes/console.php` | Zona Waktu | Fungsi |
| :--- | :--- | :--- | :--- |
| `jadwal:send-reminders --stage=hari_h` | `06:30` setiap hari | `Asia/Jakarta` (WIB) | Pengingat pagi Hari-H Posyandu |
| `jadwal:send-reminders --stage=h3` | `08:00` setiap hari | `Asia/Jakarta` (WIB) | Pengingat H-3 acara Posyandu |
| `jadwal:send-reminders --stage=h1` | `19:00` setiap hari | `Asia/Jakarta` (WIB) | Pengingat malam H-1 acara Posyandu |
| `model:prune --model=PasswordResetOtp` | `00:00` setiap hari | `config('app.timezone')` | Pembersihan OTP kedaluwarsa |

### 7.2. Konfigurasi Cron Job Permanen di cPanel

Tambahkan **1 Cron Job permanen** di menu **cPanel → Cron Jobs**:

- **Schedule:** `*/10 * * * *` *(berjalan setiap 10 menit: menit `00, 10, 20, 30, 40, 50` — 100% patuh batas ≥ 6 menit ToS DomaiNesia dan tepat mengenai seluruh jadwal `:00` dan `:30`)*.
- **Command:**
  ```bash
  /usr/local/bin/php /home/<cpanel_user>/prevanta_core/artisan schedule:run >> /dev/null 2>&1
  ```
  *(Alternatif hemat CPU yang lebih ringan lagi: `0,30 * * * *` yang hanya berjalan di menit `:00` dan `:30` — tetap 100% mengeksekusi keempat jadwal di atas!)*

### 7.3. Keputusan Queue FCM di Nimbus One

- Tetap gunakan **`FCM_QUEUE_CONNECTION=sync`** pada `.env` produksi.
- **Alasan Teknis:**
  - Nimbus One tidak memiliki *Supervisor / persistent daemon*. Jika diubah ke `database` dan diproses via Cron tiap 10 menit, notifikasi real-time (*Jadwal Baru / Diubah / Dibatalkan*) akan tertunda hingga 10 menit.
  - Pada skala Posyandu Jambu 77 (~25–50 perangkat aktif), pengiriman sinkron via [JadwalNotificationService.php](file:///d:/laragon/www/prevanta/app/Services/JadwalNotificationService.php) selesai dalam ~1–3 detik (aman di bawah `max_execution_time=60`).
  - **Ambang Upgrade:** Jika jumlah perangkat aktif melebihi **50–100 perangkat**, tingkatkan paket ke **Nimbus Go / VPS** dengan *queue worker* permanen agar request HTTP kader tidak menunggu pengiriman massal.

---

## 8. Tahap 5 — Persiapan, Build, Signing, & Distribusi Mobile App (`prevanta_mobile`)

### 8.1. Perbaikan & Penguatan Kode Mobile Sebelum Build Rilis

1. **Perbaiki URL Gambar Edukasi (Bug Port `:443`):**
   - Pada [edukasi_service.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/service/edukasi_service.dart#L60-L68), ubah konstruksi `serverHost` agar menggunakan `ApiConfig.resolveStorageUrl(...)` atau mengecek `apiUri.hasPort`, sehingga URL bersih `https://<domain>.my.id/uploads/edukasi/...` (bukan `:443`).
2. **Keamanan Jaringan HTTPS (`AndroidManifest.xml`):**
   - Pindahkan `android:usesCleartextTraffic="true"` dari [android/app/src/main/AndroidManifest.xml](file:///d:/laragon/www/prevanta_mobile/android/app/src/main/AndroidManifest.xml#L13) ke `android/app/src/debug/AndroidManifest.xml` (khusus dev lokal Laragon).
   - Pada `src/main/AndroidManifest.xml`, set `android:usesCleartextTraffic="false"` agar APK rilis hanya berkomunikasi lewat **HTTPS**.
3. **Pengaturan Base URL Produksi ([api_config.dart](file:///d:/laragon/www/prevanta_mobile/lib/core/config/api_config.dart#L4-L16)):**
   - `ApiConfig` sudah membaca `const String.fromEnvironment('API_URL')` — sangat bersih!
   - Tambahkan fallback produksi khusus `kReleaseMode` (misal `'https://<domain>.my.id/api'`) sehingga jika pengembang lupa meneruskan `--dart-define=API_URL=...` saat build rilis, APK **tidak akan pernah** mengarah ke `http://10.0.2.2:8000/api`!

### 8.2. Keputusan `applicationId` & Firebase (`google-services.json`)

Saat ini [build.gradle.kts](file:///d:/laragon/www/prevanta_mobile/android/app/build.gradle.kts#L20) dan [google-services.json](file:///d:/laragon/www/prevanta_mobile/android/app/google-services.json) terikat ke `com.example.prevanta_mobile` (proyek Firebase: `prevanta-posyandu`). Pilih salah satu jalur sebelum rilis:

| Jalur | `applicationId` | Dampak ke Firebase & Distribusi | Rekomendasi |
| :--- | :--- | :--- | :--- |
| **Jalur Cepat (Distribusi APK Internal Grup Posyandu)** | Tetap `com.example.prevanta_mobile` | Tidak perlu mengubah `google-services.json` atau Firebase Console; FCM langsung jalan. **Tidak bisa** diunggah ke Google Play Store. | Cocok jika hanya dibagikan via APK langsung untuk uji coba 1 bulan. |
| **Jalur Profesional (Siap Jangka Panjang / Play Store)** | Ganti menjadi misal `id.my.<domain>.prevanta` atau `id.posyandujambu77.prevanta` | Tambahkan aplikasi Android baru dengan package name tersebut di Firebase Console (`prevanta-posyandu`), unduh ulang `google-services.json` terbaru, dan ganti di `android/app/`. | **Direkomendasikan** sebelum APK menyebar ke HP orang tua agar tidak perlu uninstall di kemudian hari. |

### 8.3. Konfigurasi Android Release Keystore (Wajib untuk APK Produksi)

Saat ini [build.gradle.kts](file:///d:/laragon/www/prevanta_mobile/android/app/build.gradle.kts#L28-L30) masih memakai `signingConfigs.getByName("debug")`. Lakukan langkah berikut:

1. **Generate Release Keystore (1 kali saja, simpan cadangan di Google Drive pribadi & password manager — JANGAN commit ke Git!):**
   ```powershell
   keytool -genkey -v -keystore D:\keystore\prevanta-upload-keystore.jks -storetype JKS -keyalg RSA -keysize 2048 -validity 10000 -alias prevanta
   ```
2. **Buat `prevanta_mobile/android/key.properties`** (pastikan terdaftar di `.gitignore`!):
   ```properties
   storePassword=<PASSWORD_STORE>
   keyPassword=<PASSWORD_KEY>
   keyAlias=prevanta
   storeFile=D:/keystore/prevanta-upload-keystore.jks
   ```
3. **Konfigurasi `signingConfigs.create("release")` di `android/app/build.gradle.kts`** agar `buildTypes.release` menandatangani APK menggunakan `key.properties`.
4. **Daftarkan SHA-1 & SHA-256 Keystore Rilis ke Firebase Console** (`Project Settings → Your Apps → Add fingerprint`) agar kompatibilitas layanan Firebase tetap terjamin pada build rilis.

### 8.4. Build APK Rilis & Strategi Distribusi

```powershell
cd D:\laragon\www\prevanta_mobile

# Pastikan dependensi & analisis bersih
flutter pub get
flutter analyze

# Build APK Universal (mudah dibagikan 1 file ke seluruh HP Android)
flutter build apk --release --dart-define=API_URL=https://<domain>.my.id/api

# Atau Build Split per ABI (ukuran APK ~40% lebih kecil, umumnya arm64-v8a untuk HP modern)
flutter build apk --release --split-per-abi --dart-define=API_URL=https://<domain>.my.id/api
```

- **Lokasi Distribusi APK:** Unggah file `app-release.apk` (rename menjadi `Prevanta-v1.0.0.apk`) ke **GitHub Releases** atau **Google Drive** lalu bagikan tautannya ke grup WhatsApp Kader, Bidan, & Orang Tua Posyandu Jambu 77.
- **Alasan:** Menghindari konsumsi kuota **2 GB NVMe** dan lonjakan trafik unduhan file besar di server Nimbus One.

---

## 9. Tahap 6 — Checklist Pengujian & Verifikasi Pasca-Deploy (Smoke Test & UAT)

Jalankan pengujian 14 poin berikut secara berurutan segera setelah Web & Mobile terhubung ke `https://<domain>.my.id`:

| No | Area | Skenario Uji | Kriteria Lulus (Expected Result) |
| :-: | :--- | :--- | :--- |
| **01** | **SSL & Redirect** | Akses `http://<domain>.my.id` di browser | Redirect otomatis `301` ke `https://<domain>.my.id` dengan gembok SSL valid, tanpa *Mixed Content*. |
| **02** | **Keamanan File** | Akses `https://<domain>.my.id/.env`, `/../prevanta_core/.env`, `/storage/app/firebase/service-account.json` | Seluruhnya mengembalikan **404 Not Found** atau **403 Forbidden** (tidak pernah membocorkan isi). |
| **03** | **Health API** | `GET https://<domain>.my.id/api/ping` | HTTP `200`, JSON `{"status":"ok","app":"Prevanta API"}`. |
| **04** | **Web Assets** | Buka halaman Landing, Login, Dashboard Kader, Bidan, & Orang Tua | Seluruh CSS/JS Vite dari `public_html/build/` tampil rapi tanpa 404 di DevTools Console. |
| **05** | **Auth Web & Cookie** | Login & Logout untuk 3 role (`kader`, `bidan`, `orang_tua`) | Session tersimpan di tabel `sessions`, cookie memiliki flag `Secure` & `HttpOnly`. |
| **06** | **SMTP OTP** | Jalankan alur 3 langkah *Lupa Kata Sandi* (Web & Mobile) | Email OTP 6 digit masuk ke kotak masuk dalam < 30 detik, verifikasi sukses, sandi berubah, sesi lama dicabut. |
| **07** | **Upload Foto Balita & Edukasi** | Kader unggah foto balita & gambar artikel edukasi (Web & Mobile) | File tersimpan di `public_html/uploads/...` dan tampil di Web maupun Mobile tanpa 404. |
| **08** | **Upload Foto Profil Ortu** | Orang tua unggah foto profil (Web & Mobile) | File tersimpan di `prevanta_core/storage/app/public/profil-orangtua/`, tampil via symlink Web `/storage/...` dan API `/api/media/profil-orangtua/...`. |
| **09** | **Ekspor PDF & Excel** | Unduh PDF Monitoring Balita & Excel Tren Dashboard (Kader/Bidan) | File PDF & `.xlsx` terunduh utuh tanpa error `500` / `Allowed memory size exhausted`. |
| **10** | **Mobile Auth Sanctum** | Login di APK rilis di HP Android fisik (jaringan seluler 4G/5G) | Bearer token tersimpan, endpoint `/api/me`, Dashboard, KMS, & Riwayat berjalan normal. |
| **11** | **FCM Push Real-Time** | Klik *Tes Notifikasi* (`/api/notifikasi/test`) & buat Jadwal baru di Web Kader | Pop-up heads-up + suara kustom Prevanta muncul di HP Orang Tua & Kader (kondisi foreground, background, & terminated). |
| **12** | **Cron Job Reminder** | Buat jadwal dummy H+1 / H+3 lalu jalankan verifikasi `jadwal:send-reminders --dry-run` (via one-shot cron log) | Log mencatat eksekusi scheduler normal, dan pengingat otomatis terkirim tepat pukul `06:30`/`08:00`/`19:00` WIB tanpa duplikat. |
| **13** | **Otorisasi & Privasi** | Akun Orang Tua mencoba buka `/orangtua/balita/<id_anak_lain>/kms` | Mengembalikan `403 Forbidden` (IDOR tetap tertutup). |
| **14** | **Resource Monitor** | Cek metrik cPanel (*Disk Usage*, *RAM*, *CPU*, *Entry Processes*) | Disk terpakai < 150 MB (< 8%), tidak ada spike merah di *Resource Usage*. |

---

## 10. Tahap 7 — Operasional, Update Rutin, Backup, & Rencana Siklus 1 Bulan

### 10.1. SOP *Incremental Update* Tanpa SSH

Saat ada perbaikan kode atau fitur baru setelah live:
1. Build aset baru di lokal (`npm run build`, dan jika `composer.lock` berubah, build ulang `vendor/` dengan PHP 8.3).
2. Backup database dulu via **phpMyAdmin → Export**.
3. Upload HANYA file/folder yang berubah (misal `app/`, `resources/views/`, `routes/`, `public_html/build/`) via File Manager / FTPS (**JANGAN menimpa `.env`, `storage/`, atau `public_html/uploads/`!**).
4. Jika ada migrasi baru: jalankan 1x One-Shot Cron `artisan migrate --force` + `artisan optimize` → cek log → hapus One-Shot Cron.

### 10.2. Strategi Backup Mandiri (Tanpa Addon Berbayar)

- **Mingguan (Setiap Jumat/Akhir Sesi Posyandu):**
  1. Export SQL seluruh tabel `<cpanel_user>_prevanta` via **phpMyAdmin** → simpan ke Google Drive tim dengan format `backup-db-prevanta-YYYY-MM-DD.sql`.
  2. Kompres folder `public_html/uploads/` dan `prevanta_core/storage/app/public/` melalui cPanel File Manager → unduh arsip media → hapus file `.zip` hasil kompresi dari server agar tidak memakan kuota 2 GB.
- **Simpan Salinan Aman Offline (Di Luar Hosting):** File `.env` produksi, `service-account.json`, `prevanta-upload-keystore.jks`, dan `key.properties`.

### 10.3. Manajemen Siklus Hosting 1 Bulan (Hari 1 s.d. Hari 30)

```mermaid
flowchart LR
    D1["Hari 1–2\nCheckout, Verifikasi .my.id,\nDeploy Laravel + APK Rilis"] --> D3["Hari 3–7\nUji Coba Lapangan\nKader, Bidan, & Orang Tua"]
    D3 --> D15["Hari 15\nAudit Resource cPanel\n(Disk, RAM, EP, Log, Backup #1)"]
    D15 --> D23["Hari 23 (H-7 Jatuh Tempo)\nBackup Penuh + Evaluasi Paket:\nPerpanjang / Tahunan / Upgrade"]
    D23 --> D30["Hari 30\nPerpanjangan atau Migrasi\nZero-Data-Loss"]
```

- **Pengingat Wajib Hari ke-23 (H-7 Masa Aktif Hosting):**
  Evaluasi penggunaan selama 3 minggu pertama dan pilih keputusan bisnis terbaik:
  1. **Lanjut Bulanan Nimbus One (Rp 30.000/bln):** Jika masih tahap uji coba / evaluasi jangka pendek.
  2. **Pindah Siklus Tahunan Nimbus One (Rp 21.000/bln — Diskon 30%):** Jika resource 2 GB / 512 MB terbukti cukup lancar untuk Posyandu Jambu 77 sepanjang tahun.
  3. **Upgrade ke Nimbus Go (15 GB NVMe, SSH, Git Deploy, RAM & EP lebih besar):** Jika pengguna berkembang ke banyak Posyandu (> 50–100 perangkat), foto tumbuh kembang bertambah pesat, atau tim menginginkan otomatisasi deploy via Git & queue worker.

---

## 11. Timeline Eksekusi & Keputusan Tim Sebelum Mulai

### 11.1. Estimasi Waktu Eksekusi (~1–2 Hari Kerja)

| Fase | Aktivitas Utama | Estimasi Durasi |
| :--- | :--- | :--- |
| **Fase 0** | Perbaikan kode pra-deploy (`config/database.php`, `trustProxies`, `forceScheme`, `edukasi_service.dart`, signing keystore mobile) + verifikasi unit/feature test | 2 – 3 jam |
| **Fase 1** | Checkout DomaiNesia Nimbus One + `.my.id`, verifikasi email PANDI, propagasi DNS, & AutoSSL | 1 – 2 jam *(+ tunggu propagasi)* |
| **Fase 2** | Setup cPanel (PHP 8.3/8.4, ekstensi, `php.ini`, MySQL DB, akun email fallback) | 30 menit |
| **Fase 3** | Build lokal (`npm run build` + `composer --no-dev` PHP 8.3), upload `.zip`, setup `index.php`/`.htaccess`/`.env`/`service-account.json`, impor DB, One-Shot Symlink & Optimize, pasang Cron `*/10` | 1,5 – 2 jam |
| **Fase 4** | Build & signing APK rilis (`prevanta_mobile`) dengan `API_URL=https://<domain>.my.id/api` | 1 jam |
| **Fase 5** | Smoke Test 14 poin (Web + Mobile + FCM + OTP + Upload + Export) & distribusi APK | 1 – 2 jam |

### 11.2. Daftar Keputusan yang Perlu Dikonfirmasi Tim Sebelum Eksekusi

1. **Nama Domain `.my.id` Final:** Misal `prevanta.my.id`, `prevanta-jambu77.my.id`, atau nama lain yang tersedia di DomaiNesia.
2. **Data Awal Produksi:** Mulai dari **Database Bersih (Skenario A)** dengan akun Kader/Bidan asli baru, atau **Migrasi Data Lokal (Skenario B)**?
3. **`applicationId` Mobile & Jalur Distribusi:** Tetap memakai `com.example.prevanta_mobile` (distribusi APK cepat via WhatsApp/Drive) atau langsung ganti ke ID produksi + registrasi ulang di Firebase Console (siap jangka panjang / Play Store)?
4. **Konfigurasi SMTP Utama:** Mulai dengan **Gmail SMTP (`posyandujambu77@gmail.com`)** dulu atau langsung memakai email domain **`noreply@<domain>.my.id`** dari cPanel DomaiNesia?
