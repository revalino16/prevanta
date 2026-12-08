# Planning Redeploy Web (`prevanta`) & Rilis Ulang Aplikasi Mobile (`prevanta_mobile`) — Version 1.0

> [!IMPORTANT]
> **Versi Dokumen:** `version 1.0` *(Mengacu pada infrastruktur terkunci di [Planning Deployment & Hosting DomaiNesia Nimbus One version 1.1.md](file:///d:/laragon/www/prevanta/docs/Planning%20Deployment%20%26%20Hosting%20DomaiNesia%20Nimbus%20One%20version%201.1.md))*  
> **Target Produksi:** Web & Backend API **`https://prevanta.my.id`** (DomaiNesia Nimbus One — cPanel tanpa SSH, NVMe 2 GB, RAM 512 MB, PHP 8.3) & Aplikasi Android **`id.my.prevanta`** (`v1.0.0+1` → **`v1.1.0+2`**).  
> **Cakupan Audit:** Seluruh perubahan kode pada **`prevanta`** (`d1ebcb6` → `a56b733`, 105 file) dan **`prevanta_mobile`** (`eab2131` → `31e38c4`).  
> **Status:** **Draft Perencanaan (Read-Only)** — belum ada file kode aplikasi yang diubah. Terdapat **2 Blocker Kritis** yang **WAJIB** diperbaiki pada Fase 0 sebelum redeploy dan build APK dimulai.

---

## 1. Ringkasan Delta Perubahan (Sejak Rilis Awal `v1.0.0`)

Berdasarkan audit riwayat Git dan kode program kedua proyek sejak persiapan deployment pertama (`30 Nov 2026`), berikut perubahan utama yang akan masuk ke produksi:

### 1.1. Web & Backend API Laravel ([prevanta](file:///d:/laragon/www/prevanta))
| Kategori | Perubahan Utama | Dampak Operasional / Deploy |
| :--- | :--- | :--- |
| **Skema Database** | Pemindahan kolom `alamat` dari `balita` ke `orang_tua`; penambahan constraint `UNIQUE`, panjang `nik` 16 digit, kolom `NOT NULL` inti, wajib `gambar` pada `edukasi`, dan default `jadwal.lokasi = 'Posyandu Jambu 77'`. | **KRITIS:** Memerlukan migrasi inkremental aman pada DB produksi live (lihat Temuan #1). |
| **Fitur & API Baru** | Penolakan pengukuran oleh Bidan (`DELETE /bidan/verifikasi/{pengukuran}` & `DELETE /api/bidan/verifikasi/{pengukuranId}`), daftar/baca/hapus notifikasi penolakan Kader (`/kader/notifikasi*` & `/api/kader/notifikasi*`) + push FCM ke perangkat Kader. | Memerlukan pembersihan & build ulang cache route Laravel (`optimize:clear --except=cache` + `optimize`). |
| **Performa & Paginasi API** | Paginasi `monitoring-balita` (10/hal), riwayat Orang Tua & KMS Balita (5/hal), eliminasi query duplikat riwayat, serta rate limit login diperketat menjadi `throttle:5,1`. | **Breaking UX** untuk APK `v1.0.0` lama (harus segera diikuti rilis APK `v1.1.0`). |
| **Logika Medis & Bug Fix** | Pembatasan tampilan pengukuran/imunisasi/vitamin sebelum terverifikasi Bidan; opsi tanggal pengukuran Kader dilengkapi; default tanggal lahir balita terbaru pada halaman edit balita (`a56b733`). | Perlu uji regresi alur Kader → Bidan → Orang Tua. |
| **UI & Frontend Assets** | Redesain UI responsif mobile/tablet/desktop di seluruh halaman, redesain grafik KMS, dan bundling lokal **`@fortawesome/fontawesome-free`**, **`chart.js`**, serta **`aos`** via Vite (`package.json` & `vite.config.js`). | Wajib `npm install` + `npm run build` dan ganti folder `public_html/build/` lama secara bersih. |

### 1.2. Aplikasi Mobile Flutter ([prevanta_mobile](file:///d:/laragon/www/prevanta_mobile))
| Kategori | Perubahan Utama | Dampak Rilis Mobile |
| :--- | :--- | :--- |
| **Keamanan Sesi** | Migrasi penyimpanan token Sanctum dari `SharedPreferences` ke **`flutter_secure_storage` (`^11.2.0`)** dengan auto-migrasi 1x di [auth_service.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/service/auth_service.dart#L96-L115), `allowBackup="false"`, dan `minSdk >= 23`. | Wajib uji **in-place upgrade** (install v1.1.0 di atas v1.0.0 yang sedang login). |
| **Fitur & UI Baru** | Layar penolakan Bidan & layar notifikasi penolakan Kader (`notifikasi.dart`), paginasi bernomor (5/halaman) pada Profil/KMS/Monitoring/Riwayat, redesain tampilan Kader/Bidan/Orang Tua & grafik KMS seirama Web, serta ekspor PDF/Excel ke folder **Download** HP via native `MediaStore` ([MainActivity.kt](file:///d:/laragon/www/prevanta_mobile/android/app/src/main/kotlin/id/my/prevanta/MainActivity.kt#L13-L88)). | Perlu uji izin & penyimpanan file PDF/Excel pada HP Android fisik. |
| **Bug Fix & Cleanup** | Penghapusan dependensi `sqflite`, perbaikan endpoint edukasi Orang Tua, perbaikan bug tanggal pengukuran Kader & data belum terverifikasi, serta penambahan input `alamat` di Profil Orang Tua. | Masih ada ketidaksinkronan kontrak API pada Registrasi & Form Balita (lihat Temuan #2 & #3). |

---

## 2. Temuan Audit Kritis (WAJIB Diperbaiki di Fase 0)

> [!CAUTION]
> **JANGAN langsung melakukan redeploy atau build APK sebelum 4 temuan hasil audit kode berikut diselesaikan!** Temuan #1 dan #2 akan menyebabkan **error langsung di produksi**.

| ID | Tingkat | Proyek & Lokasi Kode | Masalah yang Ditemukan | Dampak Jika Diabaikan | Solusi Wajib (Fase 0) |
| :-: | :-: | :--- | :--- | :--- | :--- |
| **B-01** | **CRITICAL** | `prevanta`<br>[2026_09_22_171035_create_orang_tua_table.php](file:///d:/laragon/www/prevanta/database/migrations/2026_09_22_171035_create_orang_tua_table.php)<br>[2026_09_22_171035_create_balita_table.php](file:///d:/laragon/www/prevanta/database/migrations/2026_09_22_171035_create_balita_table.php)<br>[2026_12_01_161749_standardize_schema_constraints_and_column_lengths.php](file:///d:/laragon/www/prevanta/database/migrations/2026_12_01_161749_standardize_schema_constraints_and_column_lengths.php)<br>[2026_12_01_181656_update_column_constraints_and_defaults.php](file:///d:/laragon/www/prevanta/database/migrations/2026_12_01_181656_update_column_constraints_and_defaults.php) | Commit `58721e4` **mengedit migration lama (`create_*`) secara langsung** untuk memindahkan kolom `alamat` dari `balita` ke `orang_tua`, bukan membuat migration baru. Selain itu, migration `2026_12_01_181656` menghapus baris `edukasi` tanpa `gambar`, dan `2026_12_01_161749` menambah `UNIQUE` + `NOT NULL` ketat. | Pada DB produksi live, `artisan migrate` **tidak akan membuat kolom `orang_tua.alamat`** → seluruh halaman/API registrasi, profil orang tua, dan monitoring langsung crash (`Column not found: alamat`). | Buat migration baru yang **inkremental & idempoten** (`move_alamat_from_balita_to_orang_tua`) yang memeriksa `Schema::hasColumn(...)`, memindahkan data `balita.alamat` → `orang_tua.alamat` (fallback `'-'`), lalu menghapus `balita.alamat`. Jalankan juga **SQL Pre-Check** sebelum migrasi di produksi. |
| **B-02** | **CRITICAL** | `prevanta_mobile`<br>[register.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/screens/register.dart#L19-L111)<br>[auth_service.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/service/auth_service.dart#L178-L204)<br>vs `prevanta`<br>[Api/AuthController.php](file:///d:/laragon/www/prevanta/app/Http/Controllers/Api/AuthController.php#L119-L124) | Backend `POST /api/register` **mewajibkan `alamat`** (`required\|string\|min:5\|max:500`), namun layar `RegisterPage` dan `AuthService.register()` di Mobile **belum memiliki input maupun payload `alamat`**. | **100% registrasi Orang Tua baru via APK akan gagal HTTP 422** (*"Alamat lengkap wajib diisi."*). | Tambahkan field **Alamat Lengkap Domisili** di `register.dart` & `register_widgets.dart` (gunakan [OrangTuaValidators.validateAlamat](file:///d:/laragon/www/prevanta_mobile/lib/core/utils/orang_tua_validators.dart#L162-L173) yang sudah ada) dan kirim `'alamat'` pada `AuthService.register()`. |
| **B-03** | **HIGH** | `prevanta_mobile`<br>[pubspec.yaml](file:///d:/laragon/www/prevanta_mobile/pubspec.yaml#L19)<br>[create.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/create.dart#L718-L731)<br>[edit_balita.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/edit_balita.dart#L188-L209)<br>[create_edukasi.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/create_edukasi.dart#L74-L95) | 1. Versi APK masih **`1.0.0+1`**.<br>2. Form Tambah & Edit Balita mobile masih mewajibkan input `Alamat Domisili` padahal backend [Api/BalitaController.php](file:///d:/laragon/www/prevanta/app/Http/Controllers/Api/BalitaController.php#L377-L524) mengabaikan field tersebut.<br>3. Form Tambah Edukasi mobile belum memvalidasi gambar wajib di client (backend sekarang `gambar: required`). | 1. Android tidak mengenali APK baru sebagai versi lebih tinggi.<br>2. Kader mengira mengubah alamat di Edit Balita berhasil, padahal tidak tersimpan.<br>3. Error 422 baru muncul setelah upload jika gambar kosong. | 1. Naikkan `pubspec.yaml` ke **`version: 1.1.0+2`**.<br>2. Hapus input manual alamat pada `create.dart` & `edit_balita.dart` (jadikan preview read-only alamat orang tua terpilih seperti Web).<br>3. Tambah validasi `_selectedImage == null` di `_submitForm()` `create_edukasi.dart`. |
| **B-04** | **HIGH** | `prevanta`<br>[package-domainesia.ps1](file:///d:/laragon/www/prevanta/scripts/package-domainesia.ps1#L82-L85)<br>[KaderRejectionNotificationService.php](file:///d:/laragon/www/prevanta/app/Services/KaderRejectionNotificationService.php#L13-L54) | 1. File `database_prevanta_siap_import.sql` (94 KB) di root repo belum di-exclude di skrip packaging.<br>2. Notifikasi penolakan Kader disimpan di Laravel Cache (`CACHE_STORE=database`), sehingga `php artisan optimize:clear` biasa akan ikut menghapus notifikasi aktif. | 1. File SQL ikut terunggah ke server produksi.<br>2. Notifikasi penolakan Kader yang belum dibaca bisa terhapus saat clear cache redeploy. | 1. Tambahkan `"*.sql"` ke `$excludeFiles` pada `scripts/package-domainesia.ps1`.<br>2. Gunakan **`php artisan optimize:clear --except=cache`** diikuti `php artisan optimize` saat redeploy di cPanel. |

> [!NOTE]
> **Status Kesiapan Infrastruktur yang Sudah Terverifikasi Aman:**
> - Guard produksi di [config/database.php](file:///d:/laragon/www/prevanta/config/database.php#L63-L83) (`ATTR_SSL_CA`), [bootstrap/app.php](file:///d:/laragon/www/prevanta/bootstrap/app.php#L17) (`trustProxies`), dan [AppServiceProvider.php](file:///d:/laragon/www/prevanta/app/Providers/AppServiceProvider.php#L29) (`URL::forceScheme('https')`) **sudah aktif**.
> - Tidak ada variabel `.env` baru atau perubahan jadwal Cron (`*/10 * * * *`).
> - Di `prevanta_mobile`, **`android/key.properties`**, **`D:\keystore\prevanta-upload-keystore.jks`**, dan **`android/app/google-services.json`** (dengan `package_name: "id.my.prevanta"`) **terkonfirmasi tersedia**.

---

## 3. Alur Eksekusi End-to-End (Urutan Wajib)

Karena terdapat perubahan kontrak API (registrasi wajib `alamat` & paginasi API), **Redeploy Web/Backend WAJIB selesai dan lulus smoke test terlebih dahulu**, lalu **segera dilanjutkan dengan rilis & distribusi APK `v1.1.0+2` di hari yang sama** agar pengguna tidak terhambat pada APK `v1.0.0` lama.

```mermaid
flowchart TD
    F0["Fase 0: Perbaikan 4 Blocker Kode & Tes Lokal\n(PHPUnit + Pint + Flutter Analyze + Flutter Test)"]
    F1["Fase 1: Full Backup Produksi & Maintenance Mode\n(Dump SQL + Backup uploads/ & storage/ + artisan down)"]
    F2["Fase 2: Audit Data DB & Migrasi Inkremental\n(SQL Pre-Check -> artisan migrate --force -> Verifikasi Kolom)"]
    F3["Fase 3: Build Paket & Blue-Green Swap di cPanel\n(prevanta_core_new -> salin .env & storage -> Swap -> build/ baru)"]
    F4["Fase 4: Optimasi Cache, Up, & Smoke Test Web/API\n(optimize:clear --except=cache -> optimize -> artisan up)"]
    F5["Fase 5: Build APK v1.1.0+2 & Uji Upgrade di HP Fisik\n(Keystore sama -> Install di atas v1.0.0 -> Uji E2E)"]
    F6["Fase 6: Distribusi APK, Monitoring 48 Jam, & Cleanup\n(Share Drive/GitHub -> Hapus prevanta_core_bak)"]
    RB["Rollback Cepat < 5 Menit\n(Tukar balik prevanta_core_bak + Restore SQL)"]

    F0 --> F1
    F1 --> F2
    F2 --> F3
    F3 --> F4
    F4 -->|"Lulus Smoke Test Web/API"| F5
    F4 -.->|"Gagal Kritis"| RB
    F5 -->|"Lulus Upgrade & E2E"| F6
```

---

## 4. Fase 0 — Perbaikan Pra-Redeploy & Verifikasi Lokal

### 4.1. Proyek Web & API (`d:\laragon\www\prevanta`)
1. **Buat Migration Inkremental Idempoten (`move_alamat_from_balita_to_orang_tua`):**
   - Jalankan `php artisan make:migration move_alamat_from_balita_to_orang_tua --no-interaction`.
   - Logika `up()` harus aman baik pada DB produksi lama (yang belum punya `orang_tua.alamat`) maupun DB baru (yang sudah punya dari `create_orang_tua_table`):
     - Jika `! Schema::hasColumn('orang_tua', 'alamat')`: tambahkan kolom `alamat` (`text()->nullable()->after('jenis_kelamin')`).
     - Jika `Schema::hasColumn('balita', 'alamat')`: backfill `orang_tua.alamat` dari baris `balita` terbaru yang memiliki `alamat` tidak kosong per `orang_tua_id`.
     - Isi nilai sisa yang masih `NULL` atau kosong dengan `'-'`.
     - Ubah kolom `orang_tua.alamat` menjadi `NOT NULL` (`text()->nullable(false)->change()`).
     - Jika `Schema::hasColumn('balita', 'alamat')`: hapus kolom `balita.alamat` (`dropColumn('alamat')`).
   - Tambahkan feature test khusus untuk mensimulasikan upgrade dari skema produksi lama ke skema baru.
2. **Perbarui [scripts/package-domainesia.ps1](file:///d:/laragon/www/prevanta/scripts/package-domainesia.ps1):**
   - Tambahkan `"*.sql"` ke array `$excludeFiles` agar `database_prevanta_siap_import.sql` tidak ikut terkemas ke `prevanta_core.zip`.
3. **Sinkronisasi Dependensi & Verifikasi Otomatis:**
   ```powershell
   cd D:\laragon\www\prevanta
   npm install
   npm run build
   vendor\bin\pint --dirty --format agent
   php artisan test --compact
   ```
   - Kriteria lulus: seluruh suite PHPUnit **PASS 100%**, `public/build/manifest.json` memuat entry baru (`fontawesome.css`, `dashboard-chart.js`, `welcome-aos.js`), dan `git status` bersih setelah commit.

### 4.2. Proyek Mobile Flutter (`d:\laragon\www\prevanta_mobile`)
1. **Tambahkan Input `Alamat Lengkap Domisili` pada Registrasi Orang Tua:**
   - Tambahkan `TextEditingController _alamatController` di [register.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/screens/register.dart) dan field multiline di `register_widgets.dart` memakai `OrangTuaValidators.validateAlamat` (`min: 5`, `max: 500`).
   - Tambahkan parameter `required String alamat` dan kirim `'alamat': OrangTuaValidators.normalizeAlamat(alamat)` pada [AuthService.register()](file:///d:/laragon/www/prevanta_mobile/lib/features/auth/service/auth_service.dart#L178-L204).
2. **Sinkronkan Form Tambah & Edit Balita:**
   - Pada [create.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/create.dart) dan [edit_balita.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/edit_balita.dart), hilangkan input manual wajib `alamat` dan ganti menjadi kotak preview read-only alamat dari Orang Tua terpilih (selaras dengan Web commit `5fa012f`).
3. **Tambahkan Validasi Client-Side Gambar Sampul Edukasi:**
   - Pada `_submitForm()` di [create_edukasi.dart](file:///d:/laragon/www/prevanta_mobile/lib/features/kader/screens/create_edukasi.dart#L74-L95), cek `if (_selectedImage == null)` dan tampilkan SnackBar peringatan sebelum request dikirim ke API.
4. **Naikkan Versi Aplikasi di [pubspec.yaml](file:///d:/laragon/www/prevanta_mobile/pubspec.yaml#L19):**
   - Ubah `version: 1.0.0+1` menjadi **`version: 1.1.0+2`** (`versionName = 1.1.0`, `versionCode = 2`).
5. **Verifikasi Otomatis Mobile:**
   ```powershell
   cd D:\laragon\www\prevanta_mobile
   flutter pub get
   flutter analyze
   flutter test
   ```
   - Kriteria lulus: **0 error** pada `flutter analyze` dan seluruh test Flutter **PASS 100%** (termasuk tambahan test registrasi dengan `alamat`).

---

## 5. Fase 1 — Full Backup Produksi & Maintenance Mode

Lakukan pada jam sepi operasional Posyandu (misal malam hari) sebelum menyentuh file/database di cPanel **`prevanta.my.id`**:

1. **Backup Database Produksi (WAJIB):**
   - Buka **cPanel → phpMyAdmin → `<cpanel_user>_prevanta` → Export (Quick / SQL)** → simpan sebagai `backup_prevanta_db_20261208.sql` di komputer lokal & Google Drive tim.
2. **Backup File User & Rahasia Server (WAJIB):**
   - Melalui **cPanel → File Manager**, kompres sementara lalu unduh ke lokal (kemudian hapus file `.zip` backup dari server):
     - `public_html/uploads/` (foto balita & gambar artikel edukasi).
     - `prevanta_core/storage/app/public/` (foto profil orang tua).
   - Pastikan salinan offline `prevanta_core/.env` dan `prevanta_core/storage/app/firebase/service-account.json` aman tersimpan.
3. **Aktifkan Maintenance Mode via One-Shot Cron (lalu segera hapus cron setelah jalan 1x):**
   ```bash
   /usr/local/bin/php /home/<cpanel_user>/prevanta_core/artisan down --retry=60 --secret="prevanta-redeploy-2026" >> /home/<cpanel_user>/prevanta_core/storage/logs/redeploy.log 2>&1
   ```
   *(Akses `https://prevanta.my.id/prevanta-redeploy-2026` nanti memungkinkan tim menguji web sebelum dibuka kembali ke publik.)*

---

## 6. Fase 2 — Audit Data & Migrasi Database Produksi (Zero Data Loss)

### 6.1. SQL Pre-Check Wajib di phpMyAdmin (Read-Only)
Sebelum menjalankan migrasi, jalankan query berikut di tab **SQL phpMyAdmin** pada `<cpanel_user>_prevanta` untuk memastikan tidak ada data produksi yang bentrok dengan constraint baru:

```sql
-- 1. Cek artikel edukasi tanpa gambar (akan TERHAPUS otomatis oleh migration 2026_12_01_181656!)
SELECT id, judul, gambar FROM edukasi WHERE gambar IS NULL OR TRIM(gambar) = '';

-- 2. Cek duplikat users_id di orang_tua (akan gagal UNIQUE di migration 2026_12_01_161749)
SELECT users_id, COUNT(*) AS jml FROM orang_tua GROUP BY users_id HAVING COUNT(*) > 1;

-- 3. Cek duplikat pengukuran_id di verifikasi (akan gagal UNIQUE di migration 2026_12_01_161749)
SELECT pengukuran_id, COUNT(*) AS jml FROM verifikasi GROUP BY pengukuran_id HAVING COUNT(*) > 1;

-- 4. Cek NIK > 16 karakter (akan gagal dipersempit ke VARCHAR(16))
SELECT id, nik, CHAR_LENGTH(nik) AS len FROM orang_tua WHERE CHAR_LENGTH(nik) > 16;
SELECT id, nik, CHAR_LENGTH(nik) AS len FROM balita WHERE CHAR_LENGTH(nik) > 16;

-- 5. Cek NULL pada kolom enum yang akan diubah menjadi NOT NULL
SELECT id, jenis_kelamin, hubungan_dengan_balita FROM orang_tua WHERE jenis_kelamin IS NULL OR hubungan_dengan_balita IS NULL;
SELECT id, kategori FROM edukasi WHERE kategori IS NULL;
SELECT id, posisi_pengukuran, status_pertumbuhan FROM pengukuran WHERE posisi_pengukuran IS NULL OR status_pertumbuhan IS NULL;

-- 6. Cek riwayat migration yang sudah tercatat di produksi
SELECT migration, batch FROM migrations ORDER BY id;
```

> [!WARNING]
> - Jika Query #1 menemukan artikel `edukasi` tanpa gambar yang **masih ingin dipertahankan**, unggah/isi dulu kolom `gambar` sebelum migrasi agar baris tersebut tidak terhapus!
> - Jika Query #2–#5 menemukan anomali (duplikat / panjang NIK > 16 / NULL pada enum), perbaiki datanya dulu via phpMyAdmin sebelum menjalankan `artisan migrate`.

### 6.2. Skenario Migrasi
- **Skenario A — Pertahankan Data Real Posyandu (Direkomendasikan):**
  - Dijalankan pada **Fase 3** tepat setelah swap `prevanta_core` (sehingga file migration terbaru termasuk `move_alamat_from_balita_to_orang_tua` sudah berada di server) melalui One-Shot Cron:
    ```bash
    /usr/local/bin/php /home/<cpanel_user>/prevanta_core/artisan migrate --force >> /home/<cpanel_user>/prevanta_core/storage/logs/redeploy.log 2>&1
    ```
  - Verifikasi di phpMyAdmin:
    - Tabel `orang_tua` memiliki kolom `alamat` (`NOT NULL`) dan data alamat dari `balita` lama sudah pindah dengan benar.
    - Tabel `balita` tidak lagi memiliki kolom `alamat`.
    - Tabel `jadwal` memiliki default `'Posyandu Jambu 77'` pada kolom `lokasi`.
- **Skenario B — Hanya Jika Tim Memilih Reset DB Bersih (0 Data Dummy):**
  - Ikuti SOP Bagian 6.1 pada [Planning Deployment & Hosting DomaiNesia Nimbus One version 1.1.md](file:///d:/laragon/www/prevanta/docs/Planning%20Deployment%20%26%20Hosting%20DomaiNesia%20Nimbus%20One%20version%201.1.md#L180-L227) (export dari DB lokal bersih `prevanta_prod_clean` yang hanya berisi `JenisImunisasiSeeder`, `JenisVitaminSeeder`, dan akun Kader/Bidan asli).

---

## 7. Fase 3 — Build Paket & Redeploy Web/API (Blue-Green Swap cPanel)

### 7.1. Packaging Produksi di Lokal (Windows Laragon)
```powershell
cd D:\laragon\www\prevanta
.\scripts\package-domainesia.ps1
```
Verifikasi hasil di `D:\deploy-build\prevanta-domainesia\`:
- `prevanta_core.zip` (vendor `--no-dev`, target `platform.php 8.3.0`, tanpa `.env`, tanpa `bootstrap/cache/*.php`, tanpa `*.sql`, tanpa `node_modules`/`.git`).
- `prevanta_public.zip` (berisi `index.php` dengan `$app->usePublicPath(__DIR__)`, `.htaccess` produksi, dan `build/` hasil Vite terbaru termasuk Font Awesome, Chart.js, & AOS).

### 7.2. Blue-Green Swap `prevanta_core` (Zero Orphan Files & Instant Rollback)
Gunakan **cPanel → File Manager** di `/home/<cpanel_user>/`:
1. Buat folder baru **`prevanta_core_new/`**, unggah & ekstrak **`prevanta_core.zip`** ke dalamnya, lalu hapus `prevanta_core.zip`.
2. **Salin (Copy)** file/folder live dari `prevanta_core/` lama ke `prevanta_core_new/`:
   - `prevanta_core/.env` → `prevanta_core_new/.env` *(pastikan permission `0600`)*.
   - `prevanta_core/storage/app/firebase/service-account.json` → `prevanta_core_new/storage/app/firebase/service-account.json` *(permission `0600`)*.
   - Seluruh isi `prevanta_core/storage/app/public/` (termasuk `profil-orangtua/`) → `prevanta_core_new/storage/app/public/`.
3. Pastikan direktori `prevanta_core_new/storage/` dan `prevanta_core_new/bootstrap/cache/` ber-permission `0755`.
4. **Lakukan Swap Folder:**
   - Rename `prevanta_core` → **`prevanta_core_bak_20261208`**
   - Rename `prevanta_core_new` → **`prevanta_core`**

### 7.3. Pembaruan `public_html/` Secara Aman
Di `/home/<cpanel_user>/public_html/`:
1. **Hapus HANYA folder `public_html/build/`** (agar aset Vite hash lama tidak menumpuk di kuota 2 GB).
   - **DILARANG MENGHAPUS:** `public_html/uploads/`, `public_html/.well-known/`, dan symlink `public_html/storage`!
2. Unggah & ekstrak **`prevanta_public.zip`** ke `public_html/` (timpa `index.php`, `.htaccess`, `build/`, dll.), lalu hapus `prevanta_public.zip`.
3. Cek kembali apakah symlink `public_html/storage` masih aktif mengarah ke `../prevanta_core/storage/app/public`. Jika putus, jalankan ulang `ln -s` pada One-Shot Cron.

### 7.4. One-Shot Cron Migrasi, Cache Refresh, & Buka Kembali Layanan
Tambahkan 1 One-Shot Cron sementara di **cPanel → Cron Jobs**, tunggu eksekusi selesai (cek `prevanta_core/storage/logs/redeploy.log`), lalu **SEGERA HAPUS cron sementara tersebut**:

```bash
/usr/local/bin/php /home/<cpanel_user>/prevanta_core/artisan migrate --force && /usr/local/bin/php /home/<cpanel_user>/prevanta_core/artisan optimize:clear --except=cache && /usr/local/bin/php /home/<cpanel_user>/prevanta_core/artisan optimize && /usr/local/bin/php /home/<cpanel_user>/prevanta_core/artisan up >> /home/<cpanel_user>/prevanta_core/storage/logs/redeploy.log 2>&1
```

> [!TIP]
> Gunakan `--except=cache` agar notifikasi penolakan Kader (`kader_rejection_notifications`) di tabel `cache` tidak ikut terhapus. Pastikan juga Cron permanen **`*/10 * * * *`** (`artisan schedule:run`) tetap terdaftar dan tidak tersentuh.

---

## 8. Fase 4 — Build, Signing, & Rilis Ulang Aplikasi Mobile (`v1.1.0+2`)

### 8.1. Pre-Flight Checklist Build Mobile
- [ ] `pubspec.yaml` sudah diubah menjadi **`version: 1.1.0+2`**.
- [ ] `android/app/build.gradle.kts` tetap memakai `applicationId = "id.my.prevanta"` dan `namespace = "id.my.prevanta"`.
- [ ] `android/key.properties` menunjuk ke **keystore yang SAMA** dengan rilis `v1.0.0` (`D:\keystore\prevanta-upload-keystore.jks`, alias `prevanta`). **Jika keystore berbeda, Android akan menolak update APK di HP pengguna!**
- [ ] `android/app/google-services.json` memuat client `id.my.prevanta` untuk project `prevanta-posyandu`.
- [ ] `ApiConfig.productionBaseUrl` mengarah ke `https://prevanta.my.id/api`.

### 8.2. Perintah Build APK Rilis Produksi
```powershell
cd D:\laragon\www\prevanta_mobile
flutter clean
flutter pub get
flutter analyze
flutter test
flutter build apk --release --dart-define=API_URL=https://prevanta.my.id/api
```
Salin & beri nama berkas output:
- Sumber: `D:\laragon\www\prevanta_mobile\build\app\outputs\flutter-apk\app-release.apk`
- Nama Distribusi: **`Prevanta-v1.1.0.apk`** (opsional: siapkan juga `--split-per-abi` jika ingin ukuran APK lebih kecil per arsitektur `arm64-v8a` / `armeabi-v7a`, namun universal APK paling aman dan praktis bagi warga Posyandu).

### 8.3. Uji In-Place Upgrade (Wajib Sebelum Distribusi!)
1. Siapkan 1 HP Android fisik yang **masih terpasang `Prevanta v1.0.0`** dalam kondisi **sudah login**.
2. Install **`Prevanta-v1.1.0.apk`** **langsung di atas versi lama (TANPA uninstall)**:
   - Pastikan proses instalasi bertuliskan *"Update / Perbarui"* dan selesai tanpa error signature conflict.
   - Buka aplikasi → pastikan sesi login lama **otomatis termigrasi** dari `SharedPreferences` ke `FlutterSecureStorage` tanpa crash.
   - Uji seluruh fitur baru (registrasi alamat, notifikasi penolakan, paginasi KMS, unduh PDF/Excel).

### 8.4. Distribusi & Komunikasi Pengguna
1. Unggah `Prevanta-v1.1.0.apk` ke **Google Drive / GitHub Releases** (bukan di hosting Nimbus One 2 GB) dan catat checksum SHA-256.
2. Kirim pengumuman pembaruan ke grup **Kader, Bidan, & Orang Tua Posyandu Jambu 77** berisi:
   - Tautan unduh `Prevanta-v1.1.0.apk`.
   - Ringkasan pembaruan (tampilan baru, grafik KMS lebih jelas, notifikasi penolakan pengukuran, unduh PDF/Excel, keamanan sesi).
   - Catatan bahwa **tidak perlu menghapus (uninstall) aplikasi lama**—cukup pasang langsung untuk memperbarui.

---

## 9. Fase 5 — Matriks Smoke Test Pasca-Redeploy & Rilis (16 Poin)

| No | Area Uji | Target Platform | Kriteria Lulus (`https://prevanta.my.id` & APK `v1.1.0`) |
| :-: | :--- | :---: | :--- |
| **01** | Health Check & SSL | Web/API | `GET https://prevanta.my.id/api/ping` → `200 OK`; HTTP redirect `301` ke HTTPS; tidak ada error di `redeploy.log` / `laravel-*.log`. |
| **02** | Bundle Vite Lokal | Web | Inspect Network: Font Awesome, Chart.js, dan AOS dimuat `200 OK` dari `/build/assets/` tanpa 404 atau CDN terblokir. |
| **03** | Responsif Multi-Device | Web | Tampilan Landing, Auth, Kader, Bidan, dan Orang Tua rapi di Desktop, Tablet, dan Mobile tanpa horizontal overflow. |
| **04** | Integritas Data & Alamat | DB + Web + Mobile | Data balita & orang tua lama utuh; alamat lama tampil otomatis pada profil orang tua & profil balita. |
| **05** | Registrasi Ortu + Alamat | Web + Mobile | Pendaftaran akun Orang Tua baru dengan `alamat` berhasil `201 Created`; validasi menolak jika alamat < 5 karakter. |
| **06** | Edit Profil Ortu + Foto | Web + Mobile | Ubah alamat di Profil Orang Tua langsung memperbarui alamat pada profil balita miliknya; foto profil tetap tampil via `/storage/...`. |
| **07** | Tambah & Edit Balita | Web + Mobile | Tidak ada input alamat manual terpisah di form balita; halaman Edit Balita memuat default tanggal lahir terbaru balita dengan benar. |
| **08** | Pembatasan Data Belum Verif | Web + Mobile | Pengukuran/imunisasi/vitamin baru dari Kader **tidak tampil** di grafik/riwayat Orang Tua maupun status publik sebelum diverifikasi Bidan. |
| **09** | Penolakan Bidan & Notif Kader | Web + Mobile | Bidan menolak pengukuran (`DELETE /verifikasi/{id}`) → Kader menerima push FCM + daftar notifikasi, bisa menandai dibaca, menghapus 1/semua notifikasi, dan mengukur ulang di bulan yang sama. |
| **10** | Grafik KMS Redesain | Web + Mobile | Grafik KMS 0–60 bulan tampil konsisten pada role Kader, Bidan, dan Orang Tua dengan titik pengukuran proporsional. |
| **11** | Paginasi API & UI | Web + Mobile | Daftar Monitoring Balita (10/hal) & Riwayat/KMS (5/hal) berpindah halaman dengan akurat tanpa duplikasi item. |
| **12** | Edukasi Wajib Sampul | Web + Mobile | Tambah artikel Edukasi wajib melampirkan gambar; artikel & gambar lama tetap tampil normal di semua role (termasuk Orang Tua). |
| **13** | Unduh PDF & Excel | Web + Mobile | Export PDF Monitoring & Excel Tren berhasil di Web (RAM 512 MB aman) dan tersimpan di folder **Download** HP Android via `MediaStore`. |
| **14** | Upgrade & Secure Storage | Mobile | Update `v1.0.0` → `v1.1.0` tanpa uninstall mempertahankan sesi login & memindahkan token ke `FlutterSecureStorage`; logout mencabut token Sanctum + FCM. |
| **15** | Rate Limit & Keamanan | Web/API | Login salah > 5x/menit mengembalikan HTTP `429`; `/.env` dan file `.sql` tidak bisa diakses publik (`403`/`404`). |
| **16** | Resource & Cron cPanel | cPanel | Disk usage < 200 MB (< 10% dari 2 GB); Cron `*/10 * * * *` berjalan normal; tidak ada lonjakan CPU/RAM/EP. |

---

## 10. Fase 6 — Rencana Rollback Cepat (< 5 Menit) & Cleanup

### 10.1. Prosedur Rollback Darurat (Jika Ditemukan Bug Fatal di Produksi)
1. Aktifkan Maintenance Mode (`artisan down` via One-Shot Cron).
2. Di **cPanel → File Manager**:
   - Rename `prevanta_core` → `prevanta_core_failed_20261208`
   - Rename `prevanta_core_bak_20261208` → `prevanta_core`
3. Jika migrasi DB sudah berjalan dan perlu kembali ke skema lama: **Drop semua tabel** di `<cpanel_user>_prevanta` via phpMyAdmin, lalu **Import** `backup_prevanta_db_20261208.sql`.
4. Pulihkan `public_html/build/` dari arsip `prevanta_public.zip` versi `v1.0.0` sebelumnya.
5. Jalankan One-Shot Cron `artisan optimize:clear --except=cache && artisan optimize && artisan up`.
6. Untuk Mobile: arahkan kembali pengguna ke tautan APK `v1.0.0` stabil bila rilis `v1.1.0` mengalami crash perangkat tertentu.

### 10.2. Cleanup Pasca-Stabilisasi (H+1 / H+2)
Setelah 24–48 jam operasional stabil dan bebas error di `storage/logs/laravel-*.log`:
- Hapus folder backup **`/home/<cpanel_user>/prevanta_core_bak_20261208`** di cPanel File Manager agar kuota SSD NVMe 2 GB kembali lega (~70 MB dibebaskan).
- Simpan arsip final `prevanta_core.zip`, `prevanta_public.zip`, `Prevanta-v1.1.0.apk`, dan `backup_prevanta_db_20261208.sql` pada folder rilis tim di Google Drive.

---

## 11. Konfirmasi Sebelum Memulai Eksekusi Fase 0

Sebelum kita mulai menulis kode perbaikan di Fase 0, mohon konfirmasi 2 poin berikut:
1. **Kondisi Database Hosting Saat Ini:** Apakah database `prevanta.my.id` saat ini sudah berisi data real Posyandu (sehingga wajib memakai **Skenario A — Migrasi Inkremental Zero-Data-Loss**), atau masih data uji coba?
2. **Eksekusi Perbaikan Fase 0:** Apakah seluruh 4 perbaikan pada Bagian 2 (**B-01** migration inkremental alamat, **B-02** field alamat pada registrasi mobile, **B-03** sinkronisasi form balita + validasi gambar edukasi + bump versi ke `1.1.0+2`, dan **B-04** exclude `*.sql` di `package-domainesia.ps1`) disetujui untuk langsung kita kerjakan sekarang?
