# Planning Deployment & Hosting Prevanta (DomaiNesia Nimbus One + `prevanta.my.id`) — Version 1.1 (Terkunci)

> [!IMPORTANT]
> **Versi Dokumen:** `version 1.1` *(Pembaruan dari [version 1.0](file:///d:/laragon/www/prevanta/docs/Planning%20Deployment%20%26%20Hosting%20DomaiNesia%20Nimbus%20One%20version%201.0.md) — Seluruh Keputusan Tim Telah Dikunci)*  
> **Cakupan:** End-to-End Deployment **Web & Backend API Laravel (`prevanta`)** serta **Aplikasi Mobile Flutter (`prevanta_mobile`)** untuk **Prevanta — Posyandu Jambu 77**.  
> **Domain & Infrastruktur Terkunci:** **`https://prevanta.my.id`** (API: **`https://prevanta.my.id/api`**) pada **DomaiNesia Nimbus One** (Jakarta ID, Siklus 1 Bulan, SSD NVMe 2 GB) + Domain **`.my.id`** (1 Tahun + DNS Management Gratis).  
> **Status:** **Siap Eksekusi Fase 0** (*Read-Only* — belum ada file kode aplikasi yang diubah).

---

## 1. Ringkasan Keputusan Terkunci (Locked Decisions v1.1)

| No | Aspek Keputusan | Keputusan Terkunci Tim | Rasional & Dampak Implementasi |
| :-: | :--- | :--- | :--- |
| **1** | **Domain Produksi** | **`prevanta.my.id`** | URL Web: `https://prevanta.my.id`, Base URL API Mobile: `https://prevanta.my.id/api`, Stateful Sanctum: `prevanta.my.id,www.prevanta.my.id`. |
| **2** | **Database Awal Produksi** | **Database Bersih (0 Data Balita Dummy)** — dibuat via database sementara bersih (`migrate` + **hanya data master medis** + akun Kader/Bidan asli), lalu di-export `.sql` ke phpMyAdmin. | Memenuhi syarat dosen (100% data balita real Posyandu Jambu 77, nol data fiktif). **Penting:** tetap menyertakan `JenisImunisasiSeeder` (20 jenis imunisasi Kemenkes), `JenisVitaminSeeder` (3 jenis vitamin), serta akun awal **Kader & Bidan asli** karena form `/registrasi` publik hanya membuat role `orang_tua`. |
| **3** | **Android `applicationId` & `namespace`** | **Langsung Ganti ke `id.my.prevanta`** *(reverse-domain resmi dari `prevanta.my.id`)* + Release Keystore + update Firebase `google-services.json`. | Menghilangkan prefix `com.example.*`, siap jangka panjang & Play Store tanpa perlu uninstall aplikasi di HP orang tua di masa depan. |
| **4** | **Konfigurasi SMTP OTP Terbaik** | **Arsitektur Hibrida (Zero Single Point of Failure):**<br>• **Primer:** Gmail SMTP (`smtp.gmail.com:587` TLS, `posyandujambu77@gmail.com` + App Password 16 digit)<br>• **Cadangan Siap Pakai:** Email cPanel **`noreply@prevanta.my.id`** (`mail.prevanta.my.id:465`, `smtps`, SPF+DKIM valid) | Domain `.my.id` baru berumur 0 hari di shared IP sering masuk folder Spam Gmail; Gmail SMTP memberi *deliverability* Primary Inbox terbaik untuk orang tua pengguna Gmail. Jika port 587/465 outbound diblokir firewall node Nimbus One, langsung pindah ke `noreply@prevanta.my.id` (atau gunakan mailer `failover` Laravel) dalam 30 detik. |

---

## 2. Rincian Paket Hosting & Batasan Teknis Nimbus One

### 2.1. Estimasi Biaya DomaiNesia

| Item Layanan | Spesifikasi / Siklus | Biaya |
| :--- | :--- | ---: |
| **Web Hosting — Nimbus One** | Server Jakarta (ID), SSD NVMe 2 GB, Siklus **1 Bulan** | Rp 30.000 |
| **Domain `prevanta.my.id`** | Registrasi domain baru `.MY.ID`, Siklus **1 Tahun** | Rp 9.900 |
| **Addon — DNS Management** | Pengelolaan DNS Record, Siklus **1 Tahun** | GRATIS |
| **Addon Berbayar** *(Speed Booster / Daily Backup)* | Tidak diaktifkan (diganti `artisan optimize` + backup mandiri mingguan) | Rp 0 |
| **Subtotal + PPN (11%)** | Rp 39.900 + Rp 4.389 | **Rp 44.289** |

### 2.2. Batasan Nimbus One & Strategi Mitigasi

| Parameter | Batas Nimbus One | Mitigasi untuk Prevanta |
| :--- | :--- | :--- |
| **Storage NVMe** | **2 GB** | Paket rilis Laravel (`--no-dev`, tanpa `node_modules`/`.git`) hanya **~55–75 MB** (sisa > **1,9 GB**). Aktifkan `LOG_CHANNEL=daily` (`LOG_DAYS=7`) dan distribusikan APK via Google Drive / GitHub Releases. |
| **RAM / CPU / EP** | **512 MB RAM**, **75% CPU**, **8 EP** | Atur `memory_limit=256M` di cPanel *Select PHP Version* agar DomPDF & PhpSpreadsheet berjalan stabil untuk skala Posyandu Jambu 77 (~25–50 user). |
| **SSH / Terminal / Git** | **TIDAK TERSEDIA** | Build `vendor/` (via PHP 8.3 Laragon) & `public/build/` di lokal, unggah `.zip` via File Manager, impor DB via phpMyAdmin, jalankan `storage:link` & `optimize` via **One-Shot Cron Job**. |
| **Cron Job (ToS)** | **Interval minimal ≥ 6 menit** (`* * * * *` DILARANG) | Gunakan **`*/10 * * * *`** *(atau `0,30 * * * *`)* — 100% patuh ToS & mengenai tepat seluruh jadwal `06:30`, `08:00`, `19:00` WIB + `00:00` `model:prune`. |
| **Queue Worker** | **Tidak ada Supervisor** | Pertahankan **`FCM_QUEUE_CONNECTION=sync`** agar push real-time langsung terkirim (1–3 detik) untuk ~25–50 perangkat. |

---

## 3. Arsitektur Produksi & Struktur Direktori cPanel

```mermaid
flowchart TD
    subgraph Clients["Pengguna Posyandu Jambu 77"]
        Web["Web Browser\nhttps://prevanta.my.id"]
        Mobile["Prevanta Mobile APK (id.my.prevanta)\nhttps://prevanta.my.id/api"]
    end

    subgraph Edge["DomaiNesia Jakarta — Edge"]
        DNS["DNS prevanta.my.id\n(PANDI Verified)"]
        SSL["AutoSSL / Let's Encrypt\n(Force HTTPS + HTTP/3)"]
        Proxy["NGINX Cache / Reverse Proxy\n+ Imunify360 WAF"]
    end

    subgraph CPanel["cPanel Nimbus One (/home/cpanel_user/)"]
        PubHtml["public_html/\n(index.php + usePublicPath, .htaccess,\nbuild/, uploads/, symlink storage)"]
        Core["prevanta_core/ (Di luar public_html)\n(app/, config/, routes/, vendor/,\n.env, storage/app/firebase/)"]
        DB[("MySQL cPanel\ncpanel_user_prevanta")]
        Cron["Cron Job (*/10 * * * *)\nartisan schedule:run"]
        MailFallback["cPanel Email SMTP\nnoreply@prevanta.my.id (Fallback)"]
    end

    subgraph External["Layanan Eksternal"]
        FCM["Firebase FCM HTTP v1\n(Project: prevanta-posyandu)"]
        Gmail["Gmail SMTP :587 TLS\nposyandujambu77@gmail.com (Primer)"]
    end

    Web --> DNS
    Mobile --> DNS
    DNS --> SSL
    SSL --> Proxy
    Proxy --> PubHtml
    PubHtml --> Core
    Core --> DB
    Core -->|"OAuth2 JWT :443"| FCM
    FCM -->|"Push + Suara Kustom"| Mobile
    Core -->|"OTP Primer"| Gmail
    Core -.->|"OTP Fallback"| MailFallback
    Cron -->|"06:30, 08:00, 19:00 WIB & prune"| Core
```

```text
/home/<cpanel_user>/
├── prevanta_core/                        <-- Di LUAR public_html (aman dari akses HTTP)
│   ├── app/, bootstrap/cache/, config/, database/, resources/, routes/, vendor/
│   ├── storage/
│   │   ├── app/firebase/service-account.json   <-- Upload manual, chmod 0600
│   │   ├── app/public/profil-orangtua/         <-- Target symlink
│   │   ├── framework/ & logs/                  <-- Rotasi harian (7 hari)
│   ├── .env                                    <-- Dibuat di server, chmod 0600
│   └── artisan, composer.json
│
└── public_html/                          <-- Document Root https://prevanta.my.id
    ├── .htaccess                         <-- Force HTTPS AutoSSL-safe + Sanctum Auth Header
    ├── index.php                         <-- Arahkan ke ../prevanta_core + usePublicPath(__DIR__)
    ├── build/                            <-- Hasil npm run build (Vite + Tailwind v4)
    ├── images/, favicon.ico, robots.txt
    ├── uploads/balita/ & uploads/edukasi/
    └── storage -> ../prevanta_core/storage/app/public   <-- Symlink via One-Shot Cron
```

---

## 4. Fase 0 — Perbaikan Kode Pra-Deploy (Wajib Dieksekusi Sebelum Build)

Berdasarkan audit langsung source code `prevanta` dan `prevanta_mobile`, berikut daftar **exact file & perubahan** untuk Fase 0:

### 4.1. Proyek Laravel (`d:\laragon\www\prevanta`)

1. **[config/database.php](file:///d:/laragon/www/prevanta/config/database.php#L4-L85) (CRITICAL — Kompatibilitas PHP 8.3/8.4/8.5):**
   - Masalah: `use Pdo\Mysql; Mysql::ATTR_SSL_CA` hanya ada di PHP 8.4+ dan memicu **Fatal Error `Class "Pdo\Mysql" not found`** pada PHP 8.3 (sudah dibuktikan dengan `php-8.3.33`).
   - Solusi: Ganti pada koneksi `mysql` (baris 63) dan `mariadb` (baris 83):
     ```php
     'options' => extension_loaded('pdo_mysql') ? array_filter([
         (class_exists(\Pdo\Mysql::class) ? \Pdo\Mysql::ATTR_SSL_CA : \PDO::MYSQL_ATTR_SSL_CA) => env('MYSQL_ATTR_SSL_CA'),
     ]) : [],
     ```
2. **[bootstrap/app.php](file:///d:/laragon/www/prevanta/bootstrap/app.php#L16-L22) (HIGH — NGINX Reverse Proxy DomaiNesia):**
   - Tambahkan `$middleware->trustProxies(at: '*');` di dalam `withMiddleware(...)`.
3. **[app/Providers/AppServiceProvider.php](file:///d:/laragon/www/prevanta/app/Providers/AppServiceProvider.php#L25-L29) (HIGH — Force HTTPS URLs di Produksi):**
   - Tambahkan pada `boot()`:
     ```php
     if ($this->app->isProduction()) {
         \Illuminate\Support\Facades\URL::forceScheme('https');
     }
     ```
4. **[config/mail.php](file:///d:/laragon/www/prevanta/config/mail.php#L38-L90) (HIGH — Dukungan Failover SMTP Gmail → cPanel):**
   - Tambahkan mailer `cpanel_smtp` dan arahkan `failover` ke `['smtp', 'cpanel_smtp']` *(opsional bila ingin otomatis fallback tanpa ubah `.env`, atau cukup siap ganti 4 baris `.env`)*.
5. **Skrip Packaging Otomatis (`scripts/package-domainesia.ps1`):**
   - Membuat skrip PowerShell lokal sekali klik yang menyalin kode ke `D:\deploy-build\prevanta-prod`, menjalankan `npm run build`, menjalankan `composer install --no-dev --optimize-autoloader` menggunakan **PHP 8.3 Laragon** (`D:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe`), membersihkan `bootstrap/cache/*.php`, `node_modules`, `.git`, `.env`, `public/hot`, `public/storage`, dan menghasilkan `prevanta_core.zip` + `prevanta_public.zip` lengkap dengan template `public_html/index.php` (`$app->usePublicPath(__DIR__)`) & `.htaccess` produksi!
6. **Verifikasi Tes Otomatis:** Jalankan `vendor/bin/pint --dirty --format agent` & `php artisan test --compact`.

### 4.2. Proyek Mobile Flutter (`d:\laragon\www\prevanta_mobile`)

1. **Ganti Package Name & `applicationId` ke `id.my.prevanta`:**
   - Ubah `namespace = "id.my.prevanta"` dan `applicationId = "id.my.prevanta"` di [android/app/build.gradle.kts](file:///d:/laragon/www/prevanta_mobile/android/app/build.gradle.kts#L9-L20).
   - Pindahkan [MainActivity.kt](file:///d:/laragon/www/prevanta_mobile/android/app/src/main/kotlin/com/example/prevanta_mobile/MainActivity.kt) ke `android/app/src/main/kotlin/id/my/prevanta/MainActivity.kt` dengan deklarasi `package id.my.prevanta`, lalu hapus direktori kosong `com/example/prevanta_mobile`.
   - *(Tindakan Manual di Firebase Console):* Masuk ke project **`prevanta-posyandu`** → *Add app (Android)* dengan package name **`id.my.prevanta`** → tambahkan SHA-1 & SHA-256 keystore rilis → unduh `google-services.json` baru dan timpa `android/app/google-services.json`!
2. **Perbaiki Bug Port `:443` di [edukasi_service.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/service/edukasi_service.dart#L59-L80):**
   - Ganti `'${apiUri.scheme}://${apiUri.host}:${apiUri.port}'` menjadi `'${apiUri.scheme}://${apiUri.host}${apiUri.hasPort ? ':${apiUri.port}' : ''}'` (atau delegasikan ke `ApiConfig.resolveStorageUrl(...)`).
3. **Production Base URL Guard di [api_config.dart](file:///d:/laragon/www/prevanta_mobile/lib/core/config/api_config.dart#L4-L16):**
   - Tambahkan fallback `if (kReleaseMode) { return 'https://prevanta.my.id/api'; }` sehingga build rilis tidak akan pernah menunjuk ke `10.0.2.2:8000` meski tanpa `--dart-define`.
4. **HTTPS-Only di Release ([AndroidManifest.xml](file:///d:/laragon/www/prevanta_mobile/android/app/src/main/AndroidManifest.xml#L13)):**
   - Ubah `android:usesCleartextTraffic="false"` di `src/main/AndroidManifest.xml`.
   - Pastikan `android:usesCleartextTraffic="true"` hanya berada di `android/app/src/debug/AndroidManifest.xml` untuk pengujian Laragon lokal.
5. **Release Signing Configuration ([build.gradle.kts](file:///d:/laragon/www/prevanta_mobile/android/app/build.gradle.kts#L27-L31)):**
   - Tambahkan pembacaan `android/key.properties` (`storeFile`, `storePassword`, `keyAlias`, `keyPassword`) untuk `signingConfigs.create("release")` dengan fallback aman jika `key.properties` belum dibuat saat CI/dev. *(File `key.properties` & `*.jks` sudah di-ignore di `android/.gitignore`).*
6. **Verifikasi Mobile:** Jalankan `flutter analyze` & `flutter test`.

---

## 5. Fase 1 & 2 — Pemesanan DomaiNesia, Verifikasi `prevanta.my.id`, & Setup cPanel

### 5.1. Checkout & Aktivasi `prevanta.my.id`

1. Beli **Nimbus One (1 Bulan, Jakarta ID)** + Domain **`prevanta.my.id`** (1 Tahun + DNS Management Gratis) → Total **Rp 44.289**.
2. **WAJIB SEGERA:** Buka email terdaftar dan klik **link verifikasi kepemilikan domain `.my.id` (PANDI/DomaiNesia)** agar domain tidak di-*suspend* pada H+30.
3. Di cPanel → **SSL/TLS Status** → klik **Run AutoSSL** untuk `prevanta.my.id` & `www.prevanta.my.id` → pastikan `https://prevanta.my.id` berstatus gembok hijau.

### 5.2. Konfigurasi cPanel

1. **Select PHP Version:**
   - Pilih **PHP 8.3** *(atau **8.4** jika tersedia; catat versinya agar sama dengan target build `vendor/` lokal)*.
   - **Extensions wajib aktif:** `bcmath`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `nd_pdo_mysql` *(atau `pdo_mysql`)*, `mysqli`, `openssl`, `xml`, `xmlreader`, `xmlwriter`, `zip`.
   - **Options (`php.ini`):** `memory_limit=256M`, `upload_max_filesize=10M`, `post_max_size=12M`, `max_execution_time=60`, `date.timezone=Asia/Jakarta`, `display_errors=Off`.
2. **MySQL Database Wizard:**
   - Buat database `<cpanel_user>_prevanta`, user `<cpanel_user>_prevanta_usr` (password acak ≥ 20 karakter), berikan **ALL PRIVILEGES**.
3. **Email Accounts (Siapkan Fallback OTP):**
   - Buat 1 akun email **`noreply@prevanta.my.id`** di menu **Email Accounts** (gratis, kuota 3 akun).
   - Buka **Email Deliverability** → pastikan **SPF** dan **DKIM** berstatus **VALID**.

---

## 6. Fase 3 — Persiapan Database Bersih (Data Balita Real 0 Dummy) & Deploy ke cPanel

### 6.1. SOP Ekspor Database Bersih Tanpa Merusak Database Lokal Development

> [!WARNING]
> **Jangan jalankan `php artisan migrate:fresh` pada database `prevanta` lokal utama jika data pengujian lokal masih dibutuhkan!** Selain itu, **jangan biarkan database 100% kosong** karena:
> 1. Form `/registrasi` publik ([AuthController.php](file:///d:/laragon/www/prevanta/app/Http/Controllers/AuthController.php#L181)) hanya membuat role **`orang_tua`** — sehingga minimal harus ada akun awal **Kader** & **Bidan** asli!
> 2. Form catat pengukuran membutuhkan master tabel **`jenis_imunisasi`** (20 jenis imunisasi Kemenkes) & **`jenis_vitamin`** (3 jenis vitamin) agar dropdown tidak kosong!

**Langkah Pembuatan Dump Database Bersih (`prevanta_prod_clean.sql`):**

1. Buat database baru sementara di Laragon MySQL (via HeidiSQL / phpMyAdmin lokal):
   ```sql
   CREATE DATABASE prevanta_prod_clean CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Jalankan migrasi & seeder **HANYA data master medis resmi** ke database sementara `prevanta_prod_clean` (tanpa menyentuh database lokal `prevanta` dan **TANPA** `OrangTuaBalitaSeeder`):
   ```powershell
   $env:DB_DATABASE="prevanta_prod_clean"
   php artisan migrate:fresh --force
   php artisan db:seed --class=JenisImunisasiSeeder --force
   php artisan db:seed --class=JenisVitaminSeeder --force
   ```
   *(Opsional: jika 6 artikel standar Kemenkes/gizi di `EdukasiSeeder` ingin langsung tampil sejak hari pertama, buat dulu akun Kader asli pada langkah 3, lalu jalankan `php artisan db:seed --class=EdukasiSeeder --force`. Jika ingin 100% artikel diinput sendiri oleh Kader, lewati `EdukasiSeeder`.)*
3. Buat **akun Kader asli & Bidan asli** Posyandu Jambu 77 dengan email riil dan password kuat (minimal 12 karakter, **BUKAN `password123`**) melalui `tinker` pada DB `prevanta_prod_clean`:
   ```powershell
   $env:DB_DATABASE="prevanta_prod_clean"
   php artisan tinker --execute '
   App\Models\Users::create([
       "nama" => "<NAMA_KADER_ASLI>",
       "email" => "<EMAIL_KADER_ASLI>",
       "no_hp" => "<NO_HP_KADER>",
       "password" => Illuminate\Support\Facades\Hash::make("<PASSWORD_KUAT_KADER>"),
       "role" => "kader",
   ]);
   App\Models\Users::create([
       "nama" => "<NAMA_BIDAN_ASLI>",
       "email" => "<EMAIL_BIDAN_ASLI>",
       "no_hp" => "<NO_HP_BIDAN>",
       "password" => Illuminate\Support\Facades\Hash::make("<PASSWORD_KUAT_BIDAN>"),
       "role" => "bidan",
   ]);
   '
   ```
4. Verifikasi jumlah baris pada `prevanta_prod_clean` sebelum export:
   - `balita` = **0**, `orang_tua` = **0**, `pengukuran` = **0**, `verifikasi` = **0**, `jadwal` = **0** *(100% bersih — siap diisi data balita real Posyandu Jambu 77!)*.
   - `jenis_imunisasi` = **20**, `jenis_vitamin` = **3**, `users` = **2** (Kader + Bidan asli).
5. Export `prevanta_prod_clean` ke file **`prevanta_prod_clean.sql`** via `mysqldump` atau HeidiSQL/phpMyAdmin lokal (pastikan tidak menyertakan `CREATE DATABASE` / `USE` / `DEFINER`), lalu **Import via phpMyAdmin cPanel** ke `<cpanel_user>_prevanta`.

### 6.2. Upload Paket Produksi, `.env`, Firebase Credentials, & One-Shot Cron

1. Jalankan skrip packaging lokal (`scripts/package-domainesia.ps1`) untuk menghasilkan `prevanta_core.zip` dan `prevanta_public.zip`.
2. Di **cPanel → File Manager**:
   - Buat `/home/<cpanel_user>/prevanta_core/` → Upload & Extract `prevanta_core.zip` → hapus `.zip`.
   - Masuk `/home/<cpanel_user>/public_html/` → bersihkan placeholder default (jangan hapus `.well-known`) → Upload & Extract `prevanta_public.zip` → hapus `.zip`.
   - Pastikan direktori `prevanta_core/storage/` & `bootstrap/cache/` dan `public_html/uploads/{balita,edukasi}` ber-permission `755`.
3. Upload manual **`service-account.json`** ke `/home/<cpanel_user>/prevanta_core/storage/app/firebase/service-account.json` (`chmod 0600`).
4. Buat **`/home/<cpanel_user>/prevanta_core/.env`** (`chmod 0600`):
   ```env
   APP_NAME="Prevanta Posyandu Jambu 77"
   APP_ENV=production
   APP_KEY=base64:<OUTPUT_PHP_ARTISAN_KEY_GENERATE_SHOW>
   APP_DEBUG=false
   APP_URL=https://prevanta.my.id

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

   SANCTUM_STATEFUL_DOMAINS=prevanta.my.id,www.prevanta.my.id
   SANCTUM_EXPIRATION=43200

   BROADCAST_CONNECTION=log
   FILESYSTEM_DISK=local
   QUEUE_CONNECTION=database
   CACHE_STORE=database

   # Primer: Gmail SMTP (Deliverability Primary Inbox Terbaik)
   # Jika port 587 diblokir firewall node, ganti ke cPanel SMTP:
   # MAIL_SCHEME=smtps | MAIL_HOST=mail.prevanta.my.id | MAIL_PORT=465
   # MAIL_USERNAME="noreply@prevanta.my.id" | MAIL_FROM_ADDRESS="noreply@prevanta.my.id"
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
   FCM_QUEUE_CONNECTION=sync
   ```
5. **One-Shot Cron Job (Jalankan 1x lalu SEGERA HAPUS):**
   - Symlink storage:
     ```bash
     ln -s /home/<cpanel_user>/prevanta_core/storage/app/public /home/<cpanel_user>/public_html/storage >> /home/<cpanel_user>/prevanta_core/storage/logs/deploy-oneshot.log 2>&1
     ```
   - Optimasi Laravel di Linux:
     ```bash
     /usr/local/bin/php /home/<cpanel_user>/prevanta_core/artisan optimize >> /home/<cpanel_user>/prevanta_core/storage/logs/deploy-oneshot.log 2>&1
     ```
     *(Gunakan path binary PHP 8.3/8.4 spesifik cPanel bila `/usr/local/bin/php` berbeda versi.)*
6. **Cron Job Permanen (Patuh ToS DomaiNesia ≥ 6 menit):**
   - Schedule: **`*/10 * * * *`** *(atau `0,30 * * * *`)*
   - Command:
     ```bash
     /usr/local/bin/php /home/<cpanel_user>/prevanta_core/artisan schedule:run >> /dev/null 2>&1
     ```

---

## 7. Fase 4 — Build, Signing, & Distribusi APK Produksi (`id.my.prevanta`)

1. **Buat Release Keystore (1x, simpan backup di luar Git!):**
   ```powershell
   keytool -genkey -v -keystore D:\keystore\prevanta-upload-keystore.jks -storetype JKS -keyalg RSA -keysize 2048 -validity 10000 -alias prevanta
   ```
   Tampilkan fingerprint SHA-1 & SHA-256 untuk didaftarkan di Firebase Console:
   ```powershell
   keytool -list -v -keystore D:\keystore\prevanta-upload-keystore.jks -alias prevanta
   ```
2. **Firebase Console (`prevanta-posyandu`):**
   - Tambah Android App baru dengan package name **`id.my.prevanta`**.
   - Masukkan SHA-1 & SHA-256 keystore rilis.
   - Unduh **`google-services.json`** baru dan letakkan di `D:\laragon\www\prevanta_mobile\android\app\google-services.json`.
3. **Buat `D:\laragon\www\prevanta_mobile\android\key.properties`** *(sudah di-gitignore)*:
   ```properties
   storePassword=<PASSWORD_STORE>
   keyPassword=<PASSWORD_KEY>
   keyAlias=prevanta
   storeFile=D:/keystore/prevanta-upload-keystore.jks
   ```
4. **Build APK Rilis Mengarah ke `https://prevanta.my.id/api`:**
   ```powershell
   cd D:\laragon\www\prevanta_mobile
   flutter clean
   flutter pub get
   flutter analyze
   flutter build apk --release --dart-define=API_URL=https://prevanta.my.id/api
   ```
5. **Distribusi APK:** Unggah `Prevanta-v1.0.0.apk` ke **Google Drive** / **GitHub Releases** (bukan di hosting 2 GB) lalu bagikan ke Kader, Bidan, & Orang Tua Posyandu Jambu 77.

---

## 8. Fase 5 & 6 — Smoke Test 14 Poin, Backup, & Siklus 1 Bulan

### 8.1. Checklist Verifikasi Wajib Pasca-Deploy (14 Poin)

| No | Area Uji | Kriteria Lulus (`https://prevanta.my.id`) |
| :-: | :--- | :--- |
| **01** | SSL & Redirect | `http://prevanta.my.id` redirect `301` ke `https://prevanta.my.id`, gembok SSL valid. |
| **02** | Keamanan File | `/.env`, `/../prevanta_core/.env`, `service-account.json` mengembalikan `403`/`404`. |
| **03** | API Health Check | `GET https://prevanta.my.id/api/ping` → HTTP `200` `{"status":"ok","app":"Prevanta API"}`. |
| **04** | Vite Web Assets | Semua CSS/JS dari `public_html/build/` termuat `200 OK` tanpa Mixed Content. |
| **05** | Database Bersih | Dashboard Kader menampilkan `0` balita dummy; dropdown Imunisasi (20) & Vitamin (3) terisi lengkap. |
| **06** | Login 3 Role | Login akun Kader & Bidan asli (cookie `Secure`+`HttpOnly`), serta uji registrasi akun Orang Tua baru. |
| **07** | SMTP OTP | Tes *Lupa Kata Sandi* (Web & Mobile): OTP 6 digit masuk Inbox < 30 dtk. Jika port 587 diblokir, switch ke `noreply@prevanta.my.id` & uji ulang. |
| **08** | Upload Foto Balita & Edukasi | Kader unggah foto balita & artikel → tersimpan di `public_html/uploads/...` & tampil di Web + Mobile. |
| **09** | Upload Foto Profil Ortu | Orang tua unggah foto profil → tersimpan di `storage/app/public/profil-orangtua/` & tampil via `/storage/...` + `/api/media/...`. |
| **10** | Export PDF & Excel | Unduh PDF Monitoring & Excel Tren berhasil tanpa error RAM `512 MB`. |
| **11** | Mobile APK (`id.my.prevanta`) | Install APK di HP Android fisik (4G/Wi-Fi), login Sanctum, input data & grafik KMS lancar. |
| **12** | FCM Push Real-Time | *Tes Notifikasi* (`/api/notifikasi/test`) & buat Jadwal baru memicu pop-up + suara kustom Prevanta di HP. |
| **13** | Cron Scheduler | Cron `*/10 * * * *` berjalan normal dan mengirim pengingat H-3 / H-1 / Hari-H tanpa duplikasi di `jadwal_notification_logs`. |
| **14** | Anti-IDOR & Resource | Akses lintas balita mengembalikan `403`; pemakaian disk cPanel < 150 MB (< 8%). |

### 8.2. Operasional, Backup Mingguan, & Evaluasi Siklus 1 Bulan

- **Backup Mingguan:** Export SQL dari phpMyAdmin + kompres `public_html/uploads/` & `prevanta_core/storage/app/public/` lalu unduh ke Google Drive tim (hapus `.zip` backup di server setelah diunduh).
- **Simpan Aman Offline:** `.env` produksi, `service-account.json`, `prevanta-upload-keystore.jks`, dan `key.properties`.
- **Evaluasi H-7 (Hari ke-23):** Cek grafik CPU/RAM/EP/Disk di cPanel *Resource Usage*, lakukan full backup, lalu putuskan: perpanjang bulanan Nimbus One (Rp 30.000/bln), pindah siklus tahunan (diskon 30%, ~Rp 21.000/bln), atau upgrade ke **Nimbus Go** (15 GB NVMe + SSH + Git Deploy).
- **Pengingat Bulan ke-11:** Perpanjang domain `prevanta.my.id` minimal H-30 sebelum kedaluwarsa.

---

## 9. Langkah Selanjutnya (Eksekusi Fase 0)

Seluruh keputusan sudah terkunci. Saat Anda menyetujui untuk mulai eksekusi, pekerjaan Fase 0 yang akan langsung kita jalankan adalah:
1. Menerapkan perbaikan kode pra-deploy di **`prevanta`** (`config/database.php`, `bootstrap/app.php`, `AppServiceProvider.php`, + skrip `scripts/package-domainesia.ps1`) dan menjalankan PHPUnit + Pint.
2. Menerapkan perbaikan kode pra-deploy di **`prevanta_mobile`** (ganti package name ke **`id.my.prevanta`**, pindah `MainActivity.kt`, perbaiki `edukasi_service.dart`, tambahkan production fallback `https://prevanta.my.id/api` di `api_config.dart`, hardening `AndroidManifest.xml`, serta siapkan signing config `key.properties` di `build.gradle.kts`) dan menjalankan `flutter analyze`.
