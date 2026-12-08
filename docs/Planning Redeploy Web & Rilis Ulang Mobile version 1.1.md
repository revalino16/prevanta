# Planning & Spesifikasi Teknis: Redeploy Web (`prevanta`) & Rilis Ulang Aplikasi Mobile (`prevanta_mobile`) (Version 1.1)

> [!IMPORTANT]
> **Versi Dokumen:** `version 1.1` *(Revisi Terkunci dari [version 1.0](file:///d:/laragon/www/prevanta/docs/Planning%20Redeploy%20Web%20%26%20Rilis%20Ulang%20Mobile%20version%201.0.md), mengacu pada infrastruktur terkunci di [Planning Deployment & Hosting DomaiNesia Nimbus One version 1.1.md](file:///d:/laragon/www/prevanta/docs/Planning%20Deployment%20%26%20Hosting%20DomaiNesia%20Nimbus%20One%20version%201.1.md))*  
> **Cakupan Proyek:** Web & Backend API Laravel ([prevanta](file:///d:/laragon/www/prevanta)) pada **`https://prevanta.my.id`** (DomaiNesia Nimbus One) serta Aplikasi Mobile Flutter ([prevanta_mobile](file:///d:/laragon/www/prevanta_mobile)) dengan `applicationId` **`id.my.prevanta`** versi **`1.1.0+2`**.  
> **Status:** **Final Terkunci (Read-Only)** — dokumen ini murni spesifikasi teknis dan rencana kerja; belum ada file kode aplikasi yang diubah. Implementasi dilakukan **secara manual oleh developer** setelah masuk tahap implementasi.

---

## 1. Latar Belakang, Ringkasan Delta, & Hasil Audit Akar Masalah

Sejak persiapan deployment awal (`30 Nov 2026`), kedua repositori telah mengalami pembaruan fitur, perbaikan bug, dan perubahan skema yang cukup signifikan:
- **`prevanta`** (`d1ebcb6` → `a56b733`, 105 file berubah): pemindahan kolom `alamat` dari `balita` ke `orang_tua`, pengetatan constraint DB (`NOT NULL`, `UNIQUE`, `VARCHAR(16)`, wajib `gambar` edukasi, default `jadwal.lokasi`), fitur penolakan pengukuran Bidan & notifikasi penolakan Kader (+ FCM push), paginasi API (`monitoring-balita`, `riwayat`, `kms`), pembatasan tampilan data sebelum verifikasi Bidan, fix default tanggal lahir pada edit balita, redesain responsif multi-device & grafik KMS, bundling lokal Vite (`@fortawesome/fontawesome-free`, `chart.js`, `aos`), dan pengetatan rate limit login (`throttle:5,1`).
- **`prevanta_mobile`** (`eab2131` → `31e38c4`): migrasi penyimpanan token ke `flutter_secure_storage` (dengan auto-migrasi 1x dari `SharedPreferences`, `allowBackup="false"`, `minSdk >= 23`), layar penolakan Bidan & notifikasi penolakan Kader, paginasi bernomor (5/hal & 10/hal), redesain UI & grafik KMS, ekspor PDF/Excel ke folder Download via native `MediaStore` ([MainActivity.kt](file:///d:/laragon/www/prevanta_mobile/android/app/src/main/kotlin/id/my/prevanta/MainActivity.kt)), penghapusan `sqflite`, serta perbaikan bug tanggal pengukuran & data belum terverifikasi.

Hasil audit menyeluruh terhadap kedua codebase menemukan **4 masalah pra-rilis** yang wajib diselesaikan pada Fase 0 sebelum redeploy dan build APK:

1. **[B-01 — CRITICAL] Schema Drift Migration Kolom `alamat` (`prevanta`):**
   - Commit `58721e4` mengubah file migration lama ([2026_09_22_171035_create_orang_tua_table.php](file:///d:/laragon/www/prevanta/database/migrations/2026_09_22_171035_create_orang_tua_table.php) dan [2026_09_22_171035_create_balita_table.php](file:///d:/laragon/www/prevanta/database/migrations/2026_09_22_171035_create_balita_table.php)) secara langsung alih-alih membuat migration inkremental baru. Pada database yang sudah menjalankan migration awal, `artisan migrate` tidak akan membuat kolom `orang_tua.alamat`.
2. **[B-02 — CRITICAL] Ketidaksinkronan Kontrak API Registrasi Orang Tua (`prevanta_mobile` vs `prevanta`):**
   - Endpoint `POST /api/register` ([Api/AuthController.php](file:///d:/laragon/www/prevanta/app/Http/Controllers/Api/AuthController.php#L119-L124)) kini mewajibkan `alamat` (`required|string|min:5|max:500`), namun layar [register.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/screens/register.dart), [register_widgets.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/widgets/register_widgets.dart), dan [auth_service.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/service/auth_service.dart#L178-L204) belum memiliki input maupun payload `alamat`. Tanpa perbaikan ini, seluruh registrasi dari aplikasi mobile akan gagal HTTP `422`.
3. **[B-03 — HIGH] Sinkronisasi Form Mobile & Versi Aplikasi (`prevanta_mobile`):**
   - Versi pada [pubspec.yaml](file:///d:/laragon/www/prevanta_mobile/pubspec.yaml#L19) masih `1.0.0+1` sehingga Android tidak mengenali APK baru sebagai pembaruan versi lebih tinggi.
   - Form Tambah & Edit Balita ([create.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/create.dart#L718-L731), [edit_balita.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/edit_balita.dart#L818-L836)) masih mewajibkan input manual `Alamat Domisili`, padahal [Api/BalitaController.php](file:///d:/laragon/www/prevanta/app/Http/Controllers/Api/BalitaController.php#L377-L524) mengabaikan field tersebut karena alamat kini mengikuti data Orang Tua.
   - Form Tambah Edukasi ([create_edukasi.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/create_edukasi.dart#L74-L95)) belum memvalidasi wajib gambar sampul di sisi client, sementara [Api/EdukasiController.php](file:///d:/laragon/www/prevanta/app/Http/Controllers/Api/EdukasiController.php#L97) sudah mewajibkannya.
4. **[B-04 — HIGH] Kebersihan Paket Produksi & Proteksi Cache Notifikasi (`prevanta`):**
   - File `database_prevanta_siap_import.sql` (94 KB) di root repositori belum dikecualikan pada `$excludeFiles` di [scripts/package-domainesia.ps1](file:///d:/laragon/www/prevanta/scripts/package-domainesia.ps1#L82-L85).
   - [KaderRejectionNotificationService.php](file:///d:/laragon/www/prevanta/app/Services/KaderRejectionNotificationService.php#L13-L54) menyimpan notifikasi penolakan Kader pada Laravel Cache (`CACHE_STORE=database`), sehingga pembersihan cache saat redeploy harus mengecualikan application cache (`--except=cache`).

> [!NOTE]
> **Komponen Produksi yang Terverifikasi Sudah Siap:**
> - Guard produksi di [config/database.php](file:///d:/laragon/www/prevanta/config/database.php#L63-L83), [bootstrap/app.php](file:///d:/laragon/www/prevanta/bootstrap/app.php#L17), dan [AppServiceProvider.php](file:///d:/laragon/www/prevanta/app/Providers/AppServiceProvider.php#L29) sudah aktif.
> - Tidak ada variabel `.env` baru maupun perubahan jadwal Cron (`*/10 * * * *`).
> - Pada `prevanta_mobile`, `android/key.properties`, `D:\keystore\prevanta-upload-keystore.jks`, dan `android/app/google-services.json` (dengan `package_name: "id.my.prevanta"`) sudah tersedia.

---

## 2. Keputusan Terkunci (Locked Decisions v1.1)

Seluruh poin berikut telah dikonfirmasi dan menjadi acuan tunggal eksekusi:

| No | Area Keputusan | Keputusan Terkunci (v1.1) | Rasional & Dampak |
| :-: | :--- | :--- | :--- |
| **1** | **Strategi Database Produksi** | **Database Bersih + Akun Kader & Bidan Asli Didaftarkan Mandiri + Injeksi SQL Pameran (3 Ortu & 7 Balita)** *(akun dummy lokal `kader@prevanta.id` & `bidan@prevanta.id` **tidak** diteruskan ke hosting; developer mendaftarkan/menyiapkan akun Kader & Bidan asli sendiri di hosting, lalu 3 akun pameran orang tua + 7 balita + pengukuran WHO + verifikasi + imunisasi + vitamin + jadwal dari [OrangTuaBalitaSeeder.php](file:///d:/laragon/www/prevanta/database/seeders/OrangTuaBalitaSeeder.php) disuntikkan via query SQL siap pakai yang langsung menautkan foreign key ke ID akun Kader & Bidan asli di hosting)*. | Menjamin nol akun dummy kader/bidan dari lokal, skema produksi 100% sesuai constraint terbaru, kredensial Kader & Bidan sepenuhnya dikendalikan developer, serta data & grafik KMS pameran tetap tampil lengkap dengan relasi foreign key valid. |
| **2** | **Cakupan & Mode Perbaikan Fase 0** | **Seluruh 4 perbaikan (B-01 s.d. B-04)** disetujui dan diterapkan **secara manual oleh developer** saat tahap implementasi dimulai. | Menutup seluruh blocker fungsional Web/API dan Mobile sebelum proses packaging, upload cPanel, dan build APK. |
| **3** | **Versi Rilis Mobile** | **`version: 1.1.0+2`** (`versionName = 1.1.0`, `versionCode = 2`) di [pubspec.yaml](file:///d:/laragon/www/prevanta_mobile/pubspec.yaml#L19), ditandatangani menggunakan **release keystore yang sama** dengan rilis `v1.0.0+1`. | Memastikan Android mengenali sebagai upgrade resmi (*in-place update* tanpa uninstall) dan konsisten dengan minor release fitur baru + redesain + bug fix. |

---

## 3. Arsitektur & Alur End-to-End Redeploy serta Rilis Ulang

> [!WARNING]
> **Ketergantungan Urutan Rilis (Breaking API Contract untuk APK v1.0.0):**  
> Karena `POST /api/register` kini mewajibkan `alamat` dan beberapa endpoint list kini terpaginasi, **Redeploy Web & API wajib diselesaikan dan lulus smoke test terlebih dahulu**, lalu **segera dilanjutkan dengan rilis & distribusi APK `v1.1.0+2` pada hari yang sama** agar pengguna tidak terhambat pada APK lama.

```mermaid
flowchart TD
    F0["Fase 0: Perbaikan Manual B-01 s.d. B-04\n(Verifikasi PHPUnit, Pint, Flutter Analyze & Test)"]
    F1["Fase 1: Full Backup Produksi & Maintenance Mode\n(Export Backup DB + artisan down)"]
    F2["Fase 2: DB Bersih + Akun Kader/Bidan Asli + SQL Pameran\n(Import Skema & Master -> Daftar Kader/Bidan Asli -> Injeksi SQL 3 Ortu & 7 Balita)"]
    F3["Fase 3: Build Paket & Blue-Green Swap cPanel\n(package-domainesia.ps1 -> prevanta_core_new -> Swap -> build/ baru)"]
    F4["Fase 4: Refresh Cache, Buka Layanan, & Smoke Test Web/API\n(optimize:clear --except=cache -> optimize -> artisan up)"]
    F5["Fase 5: Build APK v1.1.0+2 & Uji Upgrade HP Fisik\n(Keystore Sama -> Install di Atas v1.0.0 -> Smoke Test Mobile)"]
    F6["Fase 6: Distribusi APK, Monitoring 48 Jam, & Cleanup\n(Google Drive/GitHub Releases -> Hapus Backup Folder Core Lama)"]
    RB["Rollback Cepat < 5 Menit\n(Tukar Balik prevanta_core_bak + Import Backup DB)"]

    F0 --> F1
    F1 --> F2
    F2 --> F3
    F3 --> F4
    F4 -->|"Lulus Smoke Test Web/API"| F5
    F4 -.->|"Temuan Fatal"| RB
    F5 -->|"Lulus Upgrade & E2E"| F6
```

---

## 4. Spesifikasi Teknis Perbaikan Pra-Redeploy (Fase 0)

### 4.1. Proyek Web & Backend API (`d:\laragon\www\prevanta`)

1. **Migration Inkremental Idempoten Alamat (`B-01`):**
   - Menambahkan 1 file migration baru `move_alamat_from_balita_to_orang_tua` guna menjaga integritas histori migrasi pada environment lama maupun baru.
   - Perilaku `up()` dirancang idempoten dengan pengecekan `Schema::hasColumn(...)`:
     - Jika kolom `orang_tua.alamat` belum ada: tambahkan kolom `alamat` (`TEXT`, nullable sementara, setelah `jenis_kelamin`).
     - Jika kolom `balita.alamat` masih ada: lakukan backfill `orang_tua.alamat` dari baris `balita` terbaru yang memiliki nilai alamat non-kosong per `orang_tua_id`.
     - Isi sisa baris `orang_tua.alamat` yang masih `NULL` atau kosong dengan `'-'`, lalu ubah kolom menjadi `NOT NULL`.
     - Jika kolom `balita.alamat` masih ada: hapus kolom `balita.alamat`.
   - Perilaku `down()` mengembalikan kolom `balita.alamat` (nullable) dan menyalin kembali data dari `orang_tua.alamat` apabila diperlukan rollback skema.
2. **Pembersihan Aturan Exclude Skrip Packaging (`B-04`):**
   - Menambahkan pola `"*.sql"` ke array `$excludeFiles` pada [scripts/package-domainesia.ps1](file:///d:/laragon/www/prevanta/scripts/package-domainesia.ps1#L82-L85) agar `database_prevanta_siap_import.sql` tidak ikut terkemas ke dalam `prevanta_core.zip`.
   - Memastikan kompilasi aset frontend (`npm install` & `npm run build`) mengemas dependensi baru (`@fortawesome/fontawesome-free`, `chart.js`, `aos`) ke `public/build/`.

### 4.2. Proyek Mobile Flutter (`d:\laragon\www\prevanta_mobile`)

1. **Penambahan Input & Payload `alamat` pada Registrasi Orang Tua (`B-02`):**
   - **Service ([auth_service.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/service/auth_service.dart)):** menambahkan parameter wajib `alamat` pada `AuthService.register()` dan mengirim key `'alamat'` yang sudah dinormalisasi melalui `OrangTuaValidators.normalizeAlamat(...)`.
   - **Screen ([register.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/screens/register.dart)):** menambahkan `TextEditingController` alamat (beserta `dispose`), melakukan normalisasi sebelum validasi form, meneruskan controller ke `RegisterFormSheet`, dan mengirim nilainya saat submit.
   - **Widget ([register_widgets.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/widgets/register_widgets.dart)):** menambahkan field *Alamat Lengkap Domisili* (multiline 2–3 baris, `TextInputType.streetAddress`, batas panjang `OrangTuaValidators.alamatMaxLength = 500`, validasi `OrangTuaValidators.validateAlamat` minimal 5 karakter) di bagian bawah Card 1 (*Identitas Orang Tua / Wali*).
   - **Penyesuaian Widget Test ([profil_orang_tua_v1_1_test.dart](file:///d:/laragon/www/prevanta_mobile/test/features/orang_tua/profil_orang_tua_v1_1_test.dart#L389-L401)):** memperbarui asersi jumlah `TextFormField` pada `RegisterPage` dari `6` menjadi `7` dan indeks field kata sandi dari `4` menjadi `5` (indeks Nama `0`, NIK `1`, dan No. HP `2` tidak berubah sehingga `usability_mobile_test.dart` tetap konsisten).
2. **Sinkronisasi Form Tambah & Edit Balita (`B-03a`):**
   - Pada [create.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/create.dart) dan [edit_balita.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/edit_balita.dart):
     - Menyertakan key `'alamat'` saat memetakan daftar orang tua dari `GET /api/kader/orang-tua` dan detail balita dari `GET /api/kader/balita/{id}` (keduanya sudah mengembalikan `alamat` dari backend).
     - Menghapus `_alamatController` dan pengiriman key `'alamat'` pada request `POST`/`PUT` balita.
     - Mengganti input teks editable *Alamat Domisili* menjadi panel preview *read-only* yang otomatis menampilkan alamat dari Orang Tua terpilih (selaras dengan versi Web).
3. **Validasi Client-Side Gambar Sampul Edukasi (`B-03b`):**
   - Pada `_submitForm()` di [create_edukasi.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/create_edukasi.dart#L74-L95), menambahkan validasi sebelum submit untuk memastikan gambar sampul sudah dipilih dan menampilkan peringatan SnackBar bila masih kosong.
4. **Kenaikan Versi Aplikasi (`B-03c`):**
   - Menaikkan `version` pada [pubspec.yaml](file:///d:/laragon/www/prevanta_mobile/pubspec.yaml#L19) dari `1.0.0+1` menjadi **`1.1.0+2`**.

---

## 5. Spesifikasi Operasional Redeploy Web & Rilis Ulang Mobile (Fase 1–6)

### 5.1. Fase 1 — Backup Produksi & Maintenance Mode
1. **Backup Penuh Database Produksi:** Export seluruh tabel `<cpanel_user>_prevanta` via phpMyAdmin menjadi `backup_prevanta_db_20261208.sql` dan simpan ke komputer lokal & Google Drive tim.
2. **Backup Rahasia Server:** Pastikan salinan offline `.env` produksi dan `storage/app/firebase/service-account.json` aman tersimpan.
3. **Aktifkan Maintenance Mode:** Jalankan `artisan down --retry=60 --secret="..."` via One-Shot Cron di cPanel (segera hapus cron setelah berjalan 1x).

### 5.2. Fase 2 — Database Bersih, Pendaftaran Akun Kader/Bidan Asli, & Injeksi SQL Data Pameran
1. **Bangun Skema & Data Master Bersih di Lokal (`prevanta_prod_clean`):**
   - Siapkan database sementara lokal bersih (`prevanta_prod_clean`) di Laragon MySQL tanpa menyentuh database development utama.
   - Jalankan `migrate:fresh --force` + **hanya** seeder master medis resmi (`JenisImunisasiSeeder` = 20 jenis & `JenisVitaminSeeder` = 3 jenis), **tanpa** meneruskan akun kader/bidan lokal (`kader@prevanta.id` / `bidan@prevanta.id`).
   - Verifikasi skema bersih: `orang_tua.alamat` (`NOT NULL`), `balita` tanpa kolom `alamat`, `jadwal.lokasi` default `'Posyandu Jambu 77'`, `jenis_imunisasi` = 20, `jenis_vitamin` = 3, dan tabel `users` masih `0`.
2. **Import Skema & Master ke Hosting:**
   - Export `prevanta_prod_clean` (tanpa `CREATE DATABASE` / `USE` / `DEFINER`) → Drop seluruh tabel lama pada `<cpanel_user>_prevanta` di phpMyAdmin → Import SQL bersih tersebut.
3. **Pendaftaran Akun Kader & Bidan Asli (Mandiri oleh Developer):**
   - Developer mendaftarkan sendiri akun **Kader asli (Ibu Makrifah)** dan **Bidan asli (Bidan Yanti)** pada tabel `users` di database hosting (memastikan seluruh kolom `NOT NULL` termasuk `no_hp` terisi dan password memakai hash bcrypt kuat).
4. **Injeksi Data Pameran (3 Akun Orang Tua, 7 Balita, Pengukuran WHO, Verifikasi, Imunisasi, Vitamin, & Jadwal):**
   - Setelah akun Kader & Bidan asli terdaftar di hosting, pada tahap ini disediakan **SQL query siap pakai di chat** (hasil konversi akurat dari [OrangTuaBalitaSeeder.php](file:///d:/laragon/www/prevanta/database/seeders/OrangTuaBalitaSeeder.php)) untuk ditempel langsung di tab SQL phpMyAdmin hosting.
   - Query tersebut secara otomatis membaca ID akun Kader & Bidan asli yang sudah terdaftar di tabel `users` hosting untuk mengisi seluruh relasi foreign key (`pengukuran.kader_id`, `verifikasi.bidan_id`, `imunisasi_balita.kader_id`, `vitamin_balita.kader_id`, dan `jadwal.users_id`), sehingga data **3 akun pameran orang tua + 7 balita** (`Siti Aminah` [3 balita], `Budi Santoso` [2 balita], `Ratna Dewi Sari` [2 balita]) masuk dengan utuh tanpa membuat akun dummy kader/bidan.
5. **Verifikasi Akhir Database Produksi:**
   - `users` hanya berisi akun Kader & Bidan asli + 3 akun pameran Orang Tua (0 akun dummy `kader@prevanta.id` / `bidan@prevanta.id`), `orang_tua` = 3, `balita` = 7, `jenis_imunisasi` = 20, `jenis_vitamin` = 3, dan seluruh foreign key pengukuran/verifikasi/layanan/jadwal merujuk ke akun Kader & Bidan asli.
6. *(Opsional)* Bersihkan file gambar uji coba lama di dalam `public_html/uploads/balita/`, `public_html/uploads/edukasi/`, dan `prevanta_core/storage/app/public/profil-orangtua/` tanpa menghapus direktorinya. *(Catatan: jika ingin menampilkan artikel edukasi pameran, pastikan gambar sampulnya ikut tersedia di `public_html/uploads/edukasi/` karena kolom `edukasi.gambar` kini wajib `NOT NULL`.)*

### 5.3. Fase 3 — Packaging & Blue-Green Swap di cPanel DomaiNesia Nimbus One
1. Jalankan `scripts/package-domainesia.ps1` di lokal untuk menghasilkan `prevanta_core.zip` (vendor PHP 8.3 `--no-dev`, tanpa `.env`, tanpa `*.sql`, tanpa cache Windows) dan `prevanta_public.zip` (termasuk `public/build/` terbaru dengan Font Awesome, Chart.js, & AOS).
2. **Blue-Green Swap `prevanta_core`** (menghindari file PHP yatim & memberi rollback < 30 detik):
   - Ekstrak `prevanta_core.zip` ke folder baru `/home/<cpanel_user>/prevanta_core_new/`, lalu hapus arsip `.zip`.
   - Salin `.env` (`0600`), `storage/app/firebase/service-account.json` (`0600`), dan `storage/app/public/` dari `prevanta_core` lama ke `prevanta_core_new`; pastikan folder `storage/` & `bootstrap/cache/` ber-permission `0755`.
   - Tukar nama folder: `prevanta_core` → `prevanta_core_bak_20261208`, lalu `prevanta_core_new` → `prevanta_core`.
3. **Pembaruan `public_html/`:**
   - Hapus **hanya** folder `public_html/build/` lama agar aset hash Vite tidak menumpuk di kuota 2 GB.
   - **Jangan menghapus** `public_html/.well-known/`, `public_html/uploads/`, maupun symlink `public_html/storage`.
   - Ekstrak `prevanta_public.zip` ke `public_html/`, hapus `.zip`, dan verifikasi symlink `public_html/storage` tetap mengarah ke `../prevanta_core/storage/app/public`.
4. **Refresh Cache & Buka Layanan (One-Shot Cron, hapus setelah jalan 1x):**
   - Jalankan `artisan optimize:clear --except=cache`, dilanjutkan `artisan optimize`, lalu `artisan up`.
   - Pastikan Cron permanen `*/10 * * * *` (`artisan schedule:run`) tetap aktif.

### 5.4. Fase 4 — Build, Signing, Uji Upgrade, & Distribusi APK (`v1.1.0+2`)
1. Pastikan pra-syarat build terpenuhi: `pubspec.yaml` versi `1.1.0+2`, `applicationId = "id.my.prevanta"`, `android/key.properties` menunjuk ke **keystore yang sama** (`prevanta-upload-keystore.jks`, alias `prevanta`), `google-services.json` terdaftar untuk `id.my.prevanta`, dan `API_URL=https://prevanta.my.id/api`.
2. Build APK rilis (`flutter clean`, `flutter pub get`, `flutter analyze`, `flutter test`, `flutter build apk --release --dart-define=API_URL=https://prevanta.my.id/api`) dan beri nama berkas distribusi **`Prevanta-v1.1.0.apk`**.
3. **Uji In-Place Upgrade pada HP Android Fisik:** Pasang `Prevanta-v1.1.0.apk` langsung di atas `v1.0.0` tanpa uninstall untuk memastikan tidak ada konflik signature dan transisi `FlutterSecureStorage` bebas crash *(karena tabel `personal_access_tokens` ikut bersih bersama reset DB, sesi token lama otomatis diarahkan aman ke halaman Login pada respon `401`, lalu Kader/Bidan langsung masuk kembali menggunakan password asli mereka)*.
4. Unggah `Prevanta-v1.1.0.apk` ke Google Drive / GitHub Releases (bukan ke hosting 2 GB) dan bagikan panduan pembaruan ke Kader, Bidan, serta Orang Tua Posyandu Jambu 77.

### 5.5. Fase 5 & 6 — Rollback Cepat (< 5 Menit) & Cleanup Pasca-Stabilisasi
- **Rollback Darurat:** Aktifkan `artisan down` → tukar balik nama `prevanta_core_bak_20261208` menjadi `prevanta_core` → Drop semua tabel & Import `backup_prevanta_db_20261208.sql` → pulihkan `public_html/build/` versi lama → jalankan `artisan optimize:clear --except=cache`, `artisan optimize`, dan `artisan up`. Untuk mobile, sediakan kembali tautan APK stabil sebelumnya jika ditemukan kendala fatal pada perangkat tertentu.
- **Cleanup (H+1 / H+2 setelah log stabil):** Hapus folder `prevanta_core_bak_20261208` di cPanel agar ruang NVMe 2 GB kembali lega (~70 MB dibebaskan) dan arsipkan paket rilis final + backup SQL di Google Drive tim.

---

## 6. Daftar File yang Akan Dibuat & Diubah

### 6.1. Proyek Web & Backend API (`d:\laragon\www\prevanta`)

| No | Path File | Status | Deskripsi Perubahan |
| :-: | :--- | :---: | :--- |
| 1 | `database/migrations/2026_12_08_*_move_alamat_from_balita_to_orang_tua.php` | **Baru** | Migration inkremental idempoten untuk memindahkan & backfill `balita.alamat` → `orang_tua.alamat` (`NOT NULL`) lalu menghapus `balita.alamat`. |
| 2 | [scripts/package-domainesia.ps1](file:///d:/laragon/www/prevanta/scripts/package-domainesia.ps1) | **Edit** | Menambahkan `"*.sql"` ke daftar `$excludeFiles` agar file dump SQL lokal tidak masuk ke arsip `prevanta_core.zip`. |

### 6.2. Proyek Mobile Flutter (`d:\laragon\www\prevanta_mobile`)

| No | Path File | Status | Deskripsi Perubahan |
| :-: | :--- | :---: | :--- |
| 1 | [pubspec.yaml](file:///d:/laragon/www/prevanta_mobile/pubspec.yaml) | **Edit** | Menaikkan versi aplikasi dari `1.0.0+1` menjadi `1.1.0+2`. |
| 2 | [lib/features/auth/service/auth_service.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/service/auth_service.dart) | **Edit** | Menambahkan parameter wajib `alamat` dan payload `'alamat'` (ternormalisasi) pada `AuthService.register()`. |
| 3 | [lib/features/auth/screens/register.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/screens/register.dart) | **Edit** | Menambahkan controller alamat, lifecycle `dispose`, normalisasi input, serta meneruskan nilai ke `RegisterFormSheet` dan `AuthService.register()`. |
| 4 | [lib/features/auth/widgets/register_widgets.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/widgets/register_widgets.dart) | **Edit** | Menambahkan input *Alamat Lengkap Domisili* beserta validator `OrangTuaValidators.validateAlamat` pada `RegisterFormSheet`. |
| 5 | [test/features/orang_tua/profil_orang_tua_v1_1_test.dart](file:///d:/laragon/www/prevanta_mobile/test/features/orang_tua/profil_orang_tua_v1_1_test.dart) | **Edit** | Menyesuaikan asersi jumlah `TextFormField` (`6` → `7`) dan indeks kata sandi (`4` → `5`) pada pengujian `RegisterPage`. |
| 6 | [lib/features/kader/screens/create.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/create.dart) | **Edit** | Menyertakan `alamat` pada mapping orang tua, menghapus input & payload manual `alamat` balita, dan menampilkan preview read-only alamat orang tua terpilih. |
| 7 | [lib/features/kader/screens/edit_balita.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/edit_balita.dart) | **Edit** | Menyertakan `alamat` pada data orang tua awal & daftar orang tua, menghapus input & payload manual `alamat` balita, dan menampilkan preview read-only alamat orang tua. |
| 8 | [lib/features/kader/screens/create_edukasi.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/create_edukasi.dart) | **Edit** | Menambahkan validasi client-side wajib gambar sampul sebelum mengirim form tambah edukasi. |

---

## 7. Task Board Eksekusi (Step-by-Step)

### Fase 0: Perbaikan Kode Pra-Redeploy (Manual oleh Developer)
- [ ] **Step 0.1:** Buat & isi migration inkremental `move_alamat_from_balita_to_orang_tua` pada `prevanta`.
- [ ] **Step 0.2:** Tambahkan `"*.sql"` ke `$excludeFiles` di [scripts/package-domainesia.ps1](file:///d:/laragon/www/prevanta/scripts/package-domainesia.ps1).
- [ ] **Step 0.3:** Jalankan `npm install`, `npm run build`, Laravel Pint, dan `php artisan test --compact` di `prevanta`.
- [ ] **Step 0.4:** Tambahkan input & payload `alamat` pada `auth_service.dart`, `register.dart`, `register_widgets.dart`, serta perbarui widget test `profil_orang_tua_v1_1_test.dart`.
- [ ] **Step 0.5:** Sinkronkan `create.dart` & `edit_balita.dart` (preview alamat read-only dari orang tua), tambahkan validasi gambar di `create_edukasi.dart`, dan naikkan `pubspec.yaml` ke `1.1.0+2`.
- [ ] **Step 0.6:** Jalankan `flutter pub get`, `flutter analyze`, dan `flutter test` di `prevanta_mobile`.

### Fase 1 & 2: Backup Produksi, DB Bersih, Akun Kader/Bidan Asli, & Injeksi SQL Pameran
- [ ] **Step 1.1:** Export backup penuh database produksi (`backup_prevanta_db_20261208.sql`) via phpMyAdmin.
- [ ] **Step 1.2:** Aktifkan Maintenance Mode (`artisan down`) via One-Shot Cron di cPanel.
- [ ] **Step 2.1:** Bangun database sementara lokal bersih `prevanta_prod_clean` (`migrate:fresh` + `JenisImunisasiSeeder` + `JenisVitaminSeeder`, tanpa akun kader/bidan lokal), lalu export SQL-nya.
- [ ] **Step 2.2:** Drop tabel lama di phpMyAdmin produksi, import SQL skema & data master bersih, lalu daftarkan akun **Kader asli** & **Bidan asli** secara mandiri di tabel `users` hosting.
- [ ] **Step 2.3:** Jalankan SQL query siap pakai (diberikan di chat saat memasuki tahap ini) pada phpMyAdmin hosting untuk menyuntikkan 3 akun pameran Orang Tua + 7 balita + pengukuran WHO + verifikasi + imunisasi + vitamin + jadwal yang langsung tertaut ke ID akun Kader & Bidan asli, lalu verifikasi jumlah baris.

### Fase 3: Packaging & Blue-Green Swap Web/API di cPanel
- [ ] **Step 3.1:** Jalankan `scripts/package-domainesia.ps1` untuk menghasilkan `prevanta_core.zip` & `prevanta_public.zip`.
- [ ] **Step 3.2:** Ekstrak `prevanta_core.zip` ke `prevanta_core_new/`, salin `.env` (`0600`), `service-account.json` (`0600`), dan `storage/app/public/`, lalu swap `prevanta_core` ↔ `prevanta_core_new`.
- [ ] **Step 3.3:** Hapus `public_html/build/` lama, ekstrak `prevanta_public.zip` ke `public_html/`, dan pastikan `uploads/`, `.well-known/`, serta symlink `storage` utuh.
- [ ] **Step 3.4:** Jalankan One-Shot Cron (`optimize:clear --except=cache`, `optimize`, `up`), hapus cron sementara, dan pastikan cron permanen `*/10 * * * *` aktif.

### Fase 4, 5, & 6: Build APK `v1.1.0+2`, Smoke Test, Distribusi, & Cleanup
- [ ] **Step 4.1:** Luluskan smoke test Web & API (poin 01–16 area Web/API).
- [ ] **Step 4.2:** Build APK rilis `Prevanta-v1.1.0.apk` dengan keystore rilis yang sama & target `https://prevanta.my.id/api`.
- [ ] **Step 4.3:** Lakukan uji *in-place upgrade* di HP fisik (di atas `v1.0.0`) dan selesaikan seluruh matriks smoke test 16 poin.
- [ ] **Step 5.1:** Unggah `Prevanta-v1.1.0.apk` ke Google Drive / GitHub Releases dan bagikan pengumuman update ke pengguna.
- [ ] **Step 6.1:** Setelah 24–48 jam stabil, hapus folder `prevanta_core_bak_20261208` dari cPanel.

---

## 8. Rencana Verifikasi, Pengujian Otomatis, & Smoke Test 16 Poin

### 8.1. Pengujian Otomatis Pra-Deploy (Lokal)
- **Backend (`prevanta`):**
  - `npm run build` (memastikan bundle Font Awesome, Chart.js, & AOS ter-generate tanpa error).
  - `vendor/bin/pint --dirty --format agent`.
  - `php artisan test --compact` (seluruh feature & unit test lulus 100%).
- **Mobile (`prevanta_mobile`):**
  - `flutter analyze` (0 error).
  - `flutter test` (seluruh unit & widget test lulus 100%).

### 8.2. Matriks Smoke Test Pasca-Redeploy & Pasca-Rilis (16 Poin)

| No | Area Uji | Target | Kriteria Lulus (`https://prevanta.my.id` & APK `v1.1.0`) |
| :-: | :--- | :---: | :--- |
| **01** | Health Check & SSL | Web/API | `GET https://prevanta.my.id/api/ping` → `200 OK`; HTTP redirect `301` ke HTTPS; `redeploy.log` bebas error. |
| **02** | Bundle Vite Lokal | Web | Font Awesome, Chart.js, & AOS dimuat `200 OK` dari `/build/assets/` tanpa 404. |
| **03** | Responsif Multi-Device | Web | Seluruh halaman rapi di Desktop, Tablet, & Mobile tanpa overflow horizontal. |
| **04** | Akun Real, Pameran & Master | Web + Mobile | Login akun real Kader & Bidan berhasil memakai password asli; akun dummy `kader@prevanta.id` & `bidan@prevanta.id` tidak ada (`401`); 3 akun pameran Orang Tua & 7 balita tampil penuh beserta grafik KMS; master Imunisasi (`20`) & Vitamin (`3`) lengkap. |
| **05** | Registrasi Ortu + Alamat | Web + Mobile | Registrasi Orang Tua baru dengan `alamat` berhasil `201 Created`; validasi menolak alamat < 5 karakter. |
| **06** | Edit Profil Ortu + Foto | Web + Mobile | Ubah alamat di Profil Ortu otomatis memperbarui alamat pada Profil Balita; foto profil tampil via `/storage/...`. |
| **07** | Tambah & Edit Balita | Web + Mobile | Form balita menampilkan preview alamat otomatis dari Orang Tua; Edit Balita memuat default tanggal lahir terbaru balita. |
| **08** | Pembatasan Data Belum Verif | Web + Mobile | Pengukuran/imunisasi/vitamin baru dari Kader tidak tampil di KMS/riwayat sebelum diverifikasi Bidan. |
| **09** | Penolakan Bidan & Notif Kader | Web + Mobile | Bidan menolak pengukuran → Kader terima push FCM + notifikasi, bisa menandai dibaca, menghapus 1/semua notifikasi, & mengukur ulang. |
| **10** | Grafik KMS Redesain | Web + Mobile | Grafik KMS 0–60 bulan tampil konsisten pada role Kader, Bidan, & Orang Tua. |
| **11** | Paginasi API & UI | Web + Mobile | Monitoring Balita (10/hal) & Riwayat/KMS (5/hal) berpindah halaman akurat tanpa duplikasi. |
| **12** | Edukasi Wajib Sampul | Web + Mobile | Tambah Edukasi mewajibkan gambar sampul (client & server); tampil normal di Kader, Bidan, & Orang Tua. |
| **13** | Unduh PDF & Excel | Web + Mobile | Export PDF Monitoring & Excel Tren sukses di Web (RAM 512 MB aman) & tersimpan di folder Download HP via `MediaStore`. |
| **14** | Upgrade & Secure Storage | Mobile | Install `v1.1.0` di atas `v1.0.0` tanpa uninstall berhasil; login menyimpan token di `FlutterSecureStorage`; logout mencabut token Sanctum + FCM. |
| **15** | Rate Limit & Keamanan | Web/API | Login salah > 5x/menit mengembalikan HTTP `429`; `/.env` dan file `*.sql` diblokir (`403`/`404`). |
| **16** | Resource & Cron cPanel | cPanel | Disk usage < 200 MB (< 10% dari 2 GB); Cron `*/10 * * * *` berjalan normal. |
