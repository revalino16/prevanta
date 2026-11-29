# LAPORAN AUDIT MENYELURUH BACKEND LARAVEL PREVANTA
**Posyandu Terpadu Prevanta — Sistem Pemantauan Tumbuh Kembang & Pencegahan Stunting Balita**

---

> [!NOTE]
> **Status Audit:** Tahap Audit & Analisis Statis Mendalam (Read-Only).  
> **Kondisi Kode Saat Ini:** Tidak ada file, konfigurasi `.env`, skema database, atau kode yang diubah selama proses audit.  
> **Sasaran:** Evaluasi kelayakan, keamanan, efisiensi query, dan kesiapan hosting *production* tanpa merusak aturan bisnis dan kompatibilitas API Flutter.

---

## 1. RINGKASAN EKSEKUTIF

Proyek Laravel **Prevanta** dibangun di atas **PHP 8.3** dan **Laravel 11/12** (`laravel/framework: ^13.17`) menggunakan autentikasi token **Laravel Sanctum** untuk aplikasi mobile Flutter, serta sesi web standar berbasis Blade untuk antarmuka browser.

Secara fungsionalitas domain medis, implementasi perhitungan antropometri Z-score WHO pada [HeightForAgeZScoreCalculator.php](file:///c:/Users/revalino/prevanta/app/Support/HeightForAgeZScoreCalculator.php) dan builder grafik KMS [BalitaGrowthChartBuilder.php](file:///c:/Users/revalino/prevanta/app/Support/BalitaGrowthChartBuilder.php) telah terstruktur dengan sangat rapi dan matematis, didukung unit test yang lulus 100%.

Namun demikian, audit menyeluruh menemukan **temuan kritis (CRITICAL)** dan **berprioritas tinggi (HIGH)** yang dapat menyebabkan **kebocoran data privasi balita**, **kerentanan akses data antar pengguna (IDOR)**, **penurunan drastis performa basis data**, dan **kegagalan server (500 Error)** saat diaplikasikan ke lingkungan *production*.

```mermaid
flowchart TD
    subgraph Client ["Client Layer"]
        Mobile["Mobile Flutter App"]
        WebBrowser["Web Browser (Kader / Bidan / Ortu)"]
    end

    subgraph Security ["Security & Auth Audit"]
        Sanctum["Sanctum API (No Expiration / Null)"]
        Throttle["Rate Limiter (Missing on Login/Register)"]
        IDOR["IDOR in Web KMS & API Fallback Data Leak"]
    end

    subgraph Backend ["Backend Prevanta"]
        Controllers["Controllers (Fat & High Duplication)"]
        ZScore["WHO Z-Score Calculator (Robust)"]
        Uploads["File Uploads (Direct to public/uploads)"]
    end

    subgraph DB ["Database Layer"]
        Queries["Query in Loops (Dashboard 6-Months)"]
        MissingIndex["Missing Indexes on Date & Status"]
        FullScans["Full Table Scans on Measurements"]
    end

    Mobile --> Sanctum
    WebBrowser --> Throttle
    Sanctum --> IDOR
    Throttle --> Controllers
    Controllers --> ZScore
    Controllers --> Uploads
    Controllers --> Queries
    Queries --> MissingIndex
    MissingIndex --> FullScans
```

---

## 2. REKAPITULASI TEMUAN AUDIT

| No | Kategori | Lokasi File | Temuan Masalah | Dampak Sistem | Prioritas |
|:--:|---|---|---|---|:--:|
| **01** | **Keamanan** | [app/Http/Controllers/Api/AnakkuController.php#L48-L60](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Api/AnakkuController.php#L48-L60) | *Fallback* data balita ke `OrangTua::first()` pada endpoint dashboard, monitoring, dan riwayat | Akun orang tua baru dapat melihat data anak, NIK, dan riwayat medis balita milik orang lain di Flutter | **CRITICAL** |
| **02** | **Keamanan** | [app/Http/Controllers/BalitaKmsController.php#L17-L58](file:///c:/Users/revalino/prevanta/app/Http/Controllers/BalitaKmsController.php#L17-L58) | Ketiadaan validasi kepemilikan balita pada route Web KMS Orang Tua (IDOR / BOLA) | Orang tua dapat mengakses riwayat KMS balita mana pun dengan mengganti parameter URL | **CRITICAL** |
| **03** | **Keamanan** | [app/Http/Controllers/Api/BidanController.php#L84](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Api/BidanController.php#L84) & [app/Http/Controllers/Bidan/VerifikasiController.php#L73](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Bidan/VerifikasiController.php#L73) | *Hardcoded* ID fallback pada pencatatan verifikasi medis (`Auth::id() ?? 8` dan `?? 1`) | Keputusan medis dapat diatribusikan ke user ID lain tanpa jejak audit yang valid | **HIGH** |
| **04** | **Keamanan** | [routes/api.php#L39-L40](file:///c:/Users/revalino/prevanta/routes/api.php#L39-L40) & [routes/web.php#L27-L34](file:///c:/Users/revalino/prevanta/routes/web.php#L27-L34) | Endpoint Login & Registrasi (Web & API) tidak dilindungi oleh *Rate Limiter* (`throttle`) | Rentan terhadap serangan brute force kredensial dan penumpukan pendaftaran spam | **HIGH** |
| **05** | **Database** | [app/Http/Controllers/DashboardController.php#L62-L76](file:///c:/Users/revalino/prevanta/app/Http/Controllers/DashboardController.php#L62-L76) & [Api/DashboardController.php#L59-L73](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Api/DashboardController.php#L59-L73) | Query database di dalam perulangan *for loop* 6 bulan menggunakan `->get()` tanpa paginasi | Database overload dan konsumsi RAM server melonjak tinggi saat data pengukuran bertambah | **HIGH** |
| **06** | **Database** | [app/Http/Controllers/DashboardController.php#L175-L201](file:///c:/Users/revalino/prevanta/app/Http/Controllers/DashboardController.php#L175-L201) | Query duplikat beruntun (4 query dieksekusi, 2 query pertama langsung ditimpa nilainya) | Pemborosan 50% query pada fitur ekspor Excel | **MEDIUM** |
| **07** | **Database** | [app/Http/Controllers/DashboardController.php#L79](file:///c:/Users/revalino/prevanta/app/Http/Controllers/DashboardController.php#L79) & [app/Http/Controllers/Bidan/VerifikasiController.php#L29](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Bidan/VerifikasiController.php#L29) | Pengambilan data massal dengan `Balita::all()` dan `Pengukuran::get()` tanpa paginasi | Potensi *Memory Exhaustion (OOM)* saat jumlah balita mencapai ratusan/ribuan | **HIGH** |
| **08** | **Database** | [database/migrations/2026_09_22_171035_create_pengukuran_table.php](file:///c:/Users/revalino/prevanta/database/migrations/2026_09_22_171035_create_pengukuran_table.php) | Ketiadaan index pada kolom filter utama (`tanggal_pengukuran`, `status_pertumbuhan`, `verifikasi.status`) | Memicu *Full Table Scan* pada seluruh operasi pencarian dan pemilahan data | **HIGH** |
| **09** | **Code Quality** | [routes/web.php#L92-L93](file:///c:/Users/revalino/prevanta/routes/web.php#L92-L93) & [app/Http/Controllers/OrangTua/AnakkuController.php#L533-L539](file:///c:/Users/revalino/prevanta/app/Http/Controllers/OrangTua/AnakkuController.php#L533-L539) | Rute aktif `/balita/{balita}/tindak-lanjut` merender view `orangtua.tindak-lanjut` yang tidak ada | Error 500 (*View not found*) saat link diakses pengguna | **HIGH** |
| **10** | **Code Quality** | [app/Http/Controllers/Kader/PengukuranController.php#L109](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Kader/PengukuranController.php#L109) | Penggunaan variabel `$photoPath` yang tidak pernah didefinisikan pada blok `catch` | Fatal error sekunder (*Undefined variable*) saat terjadi kegagalan transaksi DB | **MEDIUM** |
| **11** | **Code Quality** | [app/Http/Controllers/Kader/EdukasiController.php#L25-L75](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Kader/EdukasiController.php#L25-L75) | Logika seeder artikel dijalankan langsung di dalam action controller `index()` | Overhead query `count()` dan insert berkala di setiap request pengguna | **LOW** |
| **12** | **Arsitektur** | `app/Http/Controllers` vs `app/Http/Controllers/Api` | Duplikasi logika controller hampir 100% tanpa abstraksi Service / Action Layer | Beban pemeliharaan ganda (*technical debt*) dan risiko inkonsistensi fitur | **MEDIUM** |
| **13** | **Keamanan** | [config/sanctum.php#L53](file:///c:/Users/revalino/prevanta/config/sanctum.php#L53) | Token Sanctum tidak memiliki masa kedaluwarsa (`'expiration' => null`) | Token API yang tersimpan di perangkat mobile berlaku permanen tanpa kedaluwarsa | **MEDIUM** |
| **14** | **Hosting** | [app/Http/Controllers/BalitaController.php#L168-L173](file:///c:/Users/revalino/prevanta/app/Http/Controllers/BalitaController.php#L168-L173) & [EdukasiController.php#L133-L138](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Kader/EdukasiController.php#L133-L138) | Berkas upload dipindahkan langsung ke `public/uploads/` via `move()` | Data hilang saat container/PaaS restart; bypass abstraksi `Storage::disk('public')` | **MEDIUM** |
| **15** | **Dead Code** | [resources/views/bidan/dashboard.blade.php](file:///c:/Users/revalino/prevanta/resources/views/bidan/dashboard.blade.php) & [bidan/layouts/bidan.blade.php](file:///c:/Users/revalino/prevanta/resources/views/bidan/layouts/bidan.blade.php) | View placeholder dan file layout 0-byte yang tidak pernah dipanggil | Membebani repositori dengan file yatim piatu | **LOW** |
| **16** | **Dead Code** | [composer.json#L14](file:///c:/Users/revalino/prevanta/composer.json#L14) | Paket `"maatwebsite/excel": "4.0"` terpasang tetapi tidak dipakai (menggunakan PhpSpreadsheet) | Menambah ukuran folder vendor tanpa ada nilai guna | **LOW** |
| **17** | **Frontend** | [resources/views/welcome.blade.php#L32](file:///c:/Users/revalino/prevanta/resources/views/welcome.blade.php#L32) | Penggunaan script CDN Tailwind Play (`https://cdn.tailwindcss.com`) di production | Menurunkan kecepatan render, memicu FOUC, dan menyalahi rekomendasi Tailwind | **MEDIUM** |
| **18** | **Testing** | [tests/Feature/Http/Controllers/Kader/PengukuranControllerTest.php](file:///c:/Users/revalino/prevanta/tests/Feature/Http/Controllers/Kader/PengukuranControllerTest.php) | 4 unit test feature gagal karena skema lama `foto_pertumbuhan` belum diperbarui | Pipeline CI/CD gagal pada skenario pengujian pengukuran | **MEDIUM** |

---

## 3. DETAIL ANALISIS & BUKTI TEKNIS

### 3.1. [CRITICAL] Kebocoran Data Privasi Anak via Fallback `OrangTua::first()` pada API Mobile
- **Bukti Source Code:**
  Pada [app/Http/Controllers/Api/AnakkuController.php](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Api/AnakkuController.php) di baris 48-60 (method `dashboard`), baris 241-248 (method `monitoring`), dan baris 464-475 (method `riwayat`):
  ```php
  // Fallback jika belum terkait tapi ada balita di database
  if ($balitaList->isEmpty() && (! $orangTua || $balitaList->count() === 0)) {
      $firstOt = OrangTua::with(['balita.pengukuran' => function ($query) {
          $query->whereHas('verifikasi', fn ($q) => $q->where('status', 'terverifikasi'))
              ->with('verifikasi')->orderByDesc('tanggal_pengukuran')->orderByDesc('id');
      }])->first();

      if ($firstOt && $firstOt->balita->isNotEmpty()) {
          $balitaList = $firstOt->balita;
          $orangTua = $firstOt;
      }
  }
  ```
- **Penyebab:** Kode *mockup/testing* yang sengaja dibuat agar pengembang mobile melihat contoh antarmuka balita saat login akun baru yang belum memiliki balita, namun lupa dihapus sebelum rilis.
- **Dampak:** Pelanggaran berat privasi data medis (UU Perlindungan Data Pribadi). Orang tua yang baru mendaftar langsung disajikan data identitas, NIK, dan riwayat kesehatan anak orang lain.
- **Rekomendasi:** Hapus seluruh blok `$firstOt` di ketiga method. Kembalikan data kosong yang valid (`'balita' => []`) sehingga Flutter menampilkan komponen *empty state*.
- **Risiko Perbaikan:** Nol risiko teknis; menjaga kesesuaian dengan Aturan Bisnis No. 5.

---

### 3.2. [CRITICAL] Kerentanan IDOR (*Insecure Direct Object Reference*) pada Web KMS
- **Bukti Source Code:**
  Pada [routes/web.php#L89](file:///c:/Users/revalino/prevanta/routes/web.php#L89):
  ```php
  Route::get('/balita/{balita}/kms', BalitaKmsController::class)->name('balita.kms');
  ```
  Pada [app/Http/Controllers/BalitaKmsController.php#L17-L58](file:///c:/Users/revalino/prevanta/app/Http/Controllers/BalitaKmsController.php#L17-L58):
  Controller ini bersifat *invokable* dan dipakai bersama oleh role Kader, Bidan, dan Orang Tua. Ketika pengguna ber-role `orang_tua`, controller **sama sekali tidak memverifikasi** apakah `$balita->orang_tua_id === $request->user()->orangTua?->id`.
- **Dampak:** Pengguna orang tua mana pun dapat mengakses data medis, catatan penyuluhan, dan hasil pengukuran balita lain dengan hanya menebak atau mengganti ID balita di URL `/orangtua/balita/{id}/kms`.
- **Rekomendasi:** Tambahkan otorisasi di awal controller:
  ```php
  if ($request->user()->role === 'orang_tua') {
      $orangTuaId = $request->user()->orangTua?->id;
      abort_unless($orangTuaId && $balita->orang_tua_id === $orangTuaId, 403, 'Akses ditolak. Anda tidak berhak melihat data balita ini.');
  }
  ```
- **Risiko Perbaikan:** Nol risiko bagi orang tua yang sah; memblokir akses ilegal.

---

### 3.3. [HIGH] Hardcoded User ID Fallback pada Pencatatan Verifikasi Medis
- **Bukti Source Code:**
  - [app/Http/Controllers/Api/BidanController.php#L84](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Api/BidanController.php#L84): `'bidan_id' => Auth::id() ?? 8,`
  - [app/Http/Controllers/Bidan/VerifikasiController.php#L73](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Bidan/VerifikasiController.php#L73): `'bidan_id' => Auth::id() ?? 1,`
- **Penyebab:** Penulisan fallback jalan pintas saat pengujian tanpa autentikasi.
- **Dampak:** Jika terjadi anomali sesi atau token, verifikasi medis balita akan dicatat atas nama pengguna ID 8 atau ID 1 secara sepihak, merusak validitas data rekam medis.
- **Rekomendasi:** Hapus angka magis fallback:
  ```php
  'bidan_id' => (int) $request->user()->id,
  ```
- **Risiko Perbaikan:** Integritas data audit trail verifikasi medis terjamin 100%.

---

### 3.4. [HIGH] Endpoint Autentikasi Tanpa Proteksi Rate Limiting
- **Bukti Source Code:**
  Pada [routes/web.php#L27](file:///c:/Users/revalino/prevanta/routes/web.php#L27) dan [routes/api.php#L39-L40](file:///c:/Users/revalino/prevanta/routes/api.php#L39-L40):
  Route login dan register tidak memiliki middleware `throttle`. Sementara pada [AppServiceProvider.php#L36-L100](file:///c:/Users/revalino/prevanta/app/Providers/AppServiceProvider.php#L36-L100), rate limiter hanya didefinisikan untuk flow lupa sandi OTP.
- **Dampak:** Penyerang dapat melakukan serangan kamus (*credential stuffing* / *brute force*) tanpa batasan jumlah percobaan di server production.
- **Rekomendasi:** Terapkan rate limiter bawaan Laravel `throttle:10,1` (maksimal 10 request per menit per IP) pada route login dan register web/API.

---

### 3.5. [HIGH] Inefisiensi Query Database di Dalam Perulangan Dashboard
- **Bukti Source Code:**
  Pada [app/Http/Controllers/DashboardController.php#L62-L76](file:///c:/Users/revalino/prevanta/app/Http/Controllers/DashboardController.php#L62-L76) dan [Api/DashboardController.php#L59-L73](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Api/DashboardController.php#L59-L73):
  ```php
  for ($i = 5; $i >= 0; $i--) {
      $tgl = $now->copy()->subMonths($i);
      $records = Pengukuran::whereHas('verifikasi', fn ($q) => $q->where('status', 'terverifikasi'))
          ->whereMonth('tanggal_pengukuran', $tgl->month)
          ->whereYear('tanggal_pengukuran', $tgl->year)
          ->get(); // <-- Menarik seluruh record ke RAM

      $total = $records->count();
      $stunting = $records->filter(
          fn ($p) => in_array(strtolower(trim($p->status_pertumbuhan ?? '')), ['pendek', 'sangat pendek'])
      )->count();
      ...
  }
  ```
  Ditambah baris 79: `Balita::all()` menarik seluruh balita ke memori hanya untuk membagi kelompok usia 0-23 dan 24-59 bulan dengan Carbon.
- **Dampak:** Perulangan 6 bulan menghasilkan 6 query berat berurutan dan menarik ribuan model Eloquent ke memori PHP.
- **Rekomendasi:**
  1. Ganti kalkulasi 6 bulan menjadi **satu query agregasi tunggal** berbasis `GROUP BY YEAR, MONTH` dan conditional aggregation (`SUM(CASE WHEN ... THEN 1 ELSE 0 END)`).
  2. Hitung statistik kelompok usia menggunakan klausa SQL `WHERE TIMESTAMPDIFF(MONTH, tanggal_lahir, CURDATE()) < 24` alih-alih `Balita::all()`.
- **Risiko Perbaikan:** Format response array data tren stunting harus dijaga agar tetap sama persis dengan yang dikonsumsi grafik Flutter dan Web.

---

### 3.6. [HIGH] Ketiadaan Indexing Database pada Kolom Pencarian Utama
- **Bukti Source Code:**
  Pemeriksaan file migration tabel [pengukuran](file:///c:/Users/revalino/prevanta/database/migrations/2026_09_22_171035_create_pengukuran_table.php) dan [verifikasi](file:///c:/Users/revalino/prevanta/database/migrations/2026_09_22_171035_create_verifikasi_table.php) menunjukkan tidak ada indeks pada kolom:
  - `pengukuran.tanggal_pengukuran`
  - `pengukuran.status_pertumbuhan`
  - `verifikasi.status`
  - `jadwal.tanggal`
- **Dampak:** Query relasi `whereHas('verifikasi', fn($q) => $q->where('status', 'terverifikasi'))` memicu *full table scan* di MySQL. Saat data mencapai ribuan pengukuran bulanan, waktu eksekusi query melonjak dari beberapa milidetik menjadi hitungan detik.
- **Rekomendasi:** Buat file migrasi baru untuk menambahkan indeks:
  - `pengukuran`: index `(balita_id, tanggal_pengukuran)` dan index `(status_pertumbuhan)`
  - `verifikasi`: index `(status, pengukuran_id)`
  - `jadwal`: index `(tanggal)`
- **Risiko Perbaikan:** Nol risiko kerusakan data; hanya meningkatkan kecepatan baca database secara signifikan.

---

### 3.7. [HIGH] Rute Aktif Rusak Menuju View yang Hilang (`orangtua.tindak-lanjut`)
- **Bukti Source Code:**
  Pada [routes/web.php#L92-L93](file:///c:/Users/revalino/prevanta/routes/web.php#L92-L93):
  `Route::get('/balita/{balita}/tindak-lanjut', [OrangTua\AnakkuController::class, 'tindakLanjut'])->name('balita.tindak-lanjut');`
  Memanggil method:
  ```php
  public function tindakLanjut($anak)
  {
      return view('orangtua.tindak-lanjut', compact('anak'));
  }
  ```
  File `resources/views/orangtua/tindak-lanjut.blade.php` **tidak ada di dalam repositori**.
- **Dampak:** Pengguna yang mengakses URL ini langsung mendapatkan halaman crash HTTP 500 (*View not found*).
- **Rekomendasi:** Hapus route dan method yang rusak tersebut karena informasi tindak lanjut telah disatukan di halaman profil/KMS balita.

---

### 3.8. [MEDIUM] Undefined Variable `$photoPath` pada Exception Handler Pengukuran
- **Bukti Source Code:**
  Pada [app/Http/Controllers/Kader/PengukuranController.php#L108-L114](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Kader/PengukuranController.php#L108-L114):
  ```php
  } catch (Throwable $exception) {
      if (is_string($photoPath)) {
          Storage::disk('public')->delete($photoPath);
      }
      throw $exception;
  }
  ```
  Variabel `$photoPath` tidak didefinisikan sama sekali di dalam method `store()`.
- **Penyebab:** Migrasi `2026_11_26_043926_remove_foto_pertumbuhan_from_pengukuran_table.php` menghapus upload foto, tetapi blok catch pembersihan berkas lupa dibersihkan.
- **Dampak:** Saat query database gagal/terjadi exception, PHP 8 melempar error sekunder `Undefined variable $photoPath`.
- **Rekomendasi:** Hapus blok pengecekan `$photoPath` dari blok `catch`.

---

### 3.9. [MEDIUM] Token Sanctum Tidak Memiliki Batas Kedaluwarsa
- **Bukti Source Code:**
  Pada [config/sanctum.php#L53](file:///c:/Users/revalino/prevanta/config/sanctum.php#L53): `'expiration' => null,`
- **Dampak:** Token mobile berlaku selamanya (*indefinitely*). Jika perangkat hilang atau token tersadap, sesi akun tetap aktif tanpa batas waktu.
- **Rekomendasi:** Atur masa aktif token ke durasi wajar, misalnya `'expiration' => 60 * 24 * 30` (30 hari).

---

### 3.10. [MEDIUM] Upload Berkas Menulis Langsung ke Direktori `public/uploads`
- **Bukti Source Code:**
  Pada [BalitaController.php#L168-L173](file:///c:/Users/revalino/prevanta/app/Http/Controllers/BalitaController.php#L168-L173) dan [EdukasiController.php#L133-L138](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Kader/EdukasiController.php#L133-L138):
  Menggunakan `$file->move(public_path('uploads/...'), $filename);`.
- **Dampak:** Direktori lokal `public/` bersifat *ephemeral* pada arsitektur hosting berbasis container (Docker / PaaS). Seluruh gambar yang diunggah akan terhapus saat terjadi build ulang atau restart server.
- **Rekomendasi:** Standarisasi semua upload menggunakan `Storage::disk('public')->putFile(...)` dan pastikan symlink `php artisan storage:link` dibuat di hosting.

---

### 3.11. [MEDIUM] Penggunaan Script CDN Tailwind Play di Production
- **Bukti Source Code:**
  Pada [resources/views/welcome.blade.php#L32](file:///c:/Users/revalino/prevanta/resources/views/welcome.blade.php#L32) dan [bidan/dashboard.blade.php#L9](file:///c:/Users/revalino/prevanta/resources/views/bidan/dashboard.blade.php#L9):
  `<script src="https://cdn.tailwindcss.com"></script>`
- **Dampak:** Browser klien dipaksa mengunduh compiler JavaScript Tailwind berukuran besar (~300 KB) dan mengompilasi CSS secara real-time di browser, memicu *layout shift* (FOUC) dan pemborosan bandwidth.
- **Rekomendasi:** Masukkan class styling `welcome.blade.php` ke dalam proses build Vite (`resources/css/app.css`).

---

### 3.12. [LOW] Seeder Logic Berada di Dalam Action Controller
- **Bukti Source Code:**
  Pada [Kader\EdukasiController.php#L25-L75](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Kader/EdukasiController.php#L25-L75) dan [Api\EdukasiController.php#L33-L72](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Api/EdukasiController.php#L33-L72):
  Setiap kali `index()` diakses, sistem melakukan `Edukasi::count() === 0` dan memasukkan 6 artikel default dengan user ID fallback.
- **Rekomendasi:** Pindahkan 6 artikel awal tersebut ke dalam `database/seeders/EdukasiSeeder.php` dan bersihkan dari controller.

---

### 3.13. [LOW] Dependency Tak Digunakan & Dead Files
- **Bukti Source Code:**
  - `composer.json` mencantumkan `"maatwebsite/excel": "4.0"`, namun tidak ada class Maatwebsite yang dipanggil di codebase. Fitur ekspor Excel menggunakan `phpoffice/phpspreadsheet` langsung.
  - [resources/views/bidan/layouts/bidan.blade.php](file:///c:/Users/revalino/prevanta/resources/views/bidan/layouts/bidan.blade.php) berukuran 0 byte dan tidak pernah diextend.
  - [resources/views/bidan/dashboard.blade.php](file:///c:/Users/revalino/prevanta/resources/views/bidan/dashboard.blade.php) adalah dead view karena rute web `bidan.dashboard` secara aktual merender `view('kader.dashboard')`.
- **Rekomendasi:** Hapus file dead view dan bersihkan dependency tak terpakai dari `composer.json`.

---

## 4. DAFTAR KODE YANG BERPOTENSI DIHAPUS / DIBERSIHKAN

| No | File / Komponen | Bagian yang Dihapus | Alasan & Bukti Teknis |
|:--:|---|---|---|
| 1 | [app/Http/Controllers/Api/AnakkuController.php](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Api/AnakkuController.php) | Baris 48-60, 241-248, 464-475 (Blok `firstOt`) | Fallback pengujian yang membocorkan data balita orang lain |
| 2 | [routes/web.php](file:///c:/Users/revalino/prevanta/routes/web.php) & [AnakkuController.php](file:///c:/Users/revalino/prevanta/app/Http/Controllers/OrangTua/AnakkuController.php) | Route `balita.tindak-lanjut` & method `tindakLanjut` | Rute rusak; file view `orangtua.tindak-lanjut` tidak pernah ada |
| 3 | [app/Http/Controllers/Kader/PengukuranController.php](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Kader/PengukuranController.php) | Baris 109-111 (`if (is_string($photoPath)) ...`) | Sisa kode lama; variabel `$photoPath` undefined |
| 4 | [app/Http/Controllers/DashboardController.php](file:///c:/Users/revalino/prevanta/app/Http/Controllers/DashboardController.php) | Baris 175-186 (Query pertama `$total` & `$stunting`) | Query duplikat redundan yang langsung ditimpa pada baris 188-200 |
| 5 | [app/Http/Controllers/Kader/EdukasiController.php](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Kader/EdukasiController.php) & [Api/EdukasiController.php](file:///c:/Users/revalino/prevanta/app/Http/Controllers/Api/EdukasiController.php) | Blok `if (Edukasi::count() === 0)` pada method `index()` | Logika seeder database di dalam action request pengguna |
| 6 | [resources/views/bidan/dashboard.blade.php](file:///c:/Users/revalino/prevanta/resources/views/bidan/dashboard.blade.php) | Seluruh file (27 baris) | Dead view placeholder yang tidak pernah dipanggil oleh route controller |
| 7 | [resources/views/bidan/layouts/bidan.blade.php](file:///c:/Users/revalino/prevanta/resources/views/bidan/layouts/bidan.blade.php) | Seluruh file (0 byte) | File layout kosong tanpa isi dan tidak pernah diextend |
| 8 | [composer.json](file:///c:/Users/revalino/prevanta/composer.json) | `"maatwebsite/excel": "4.0"` | Library tidak digunakan (kode memakai PhpSpreadsheet murni) |

---

## 5. RENCANA EKSEKUSI PERBAIKAN BERDASARKAN PRIORITAS

```mermaid
flowchart LR
    Fase1["Fase 1: Keamanan & Privasi (P0)"] --> Fase2["Fase 2: Bugfix & Integritas (P1)"]
    Fase2 --> Fase3["Fase 3: Optimasi Query DB (P2)"]
    Fase3 --> Fase4["Fase 4: Asset & Hosting Setup (P3)"]
```

### FASE 1: Keamanan & Privasi Data Balita (Prioritas CRITICAL & HIGH)
1. **Bersihkan Fallback Data Anak di API:**
   - Ubah `app/Http/Controllers/Api/AnakkuController.php` pada method `dashboard`, `monitoring`, dan `riwayat`. Hapus blok `$firstOt`. Kembalikan struktur array kosong yang kompatibel dengan model Flutter saat balita belum didaftarkan.
2. **Kunci Otorisasi IDOR pada Web KMS:**
   - Tambahkan pengecekan kepemilikan orang tua pada `app/Http/Controllers/BalitaKmsController.php` agar balita hanya bisa diakses oleh orang tua kandung/walinya.
3. **Bersihkan Fallback User ID Magis:**
   - Ganti `'bidan_id' => Auth::id() ?? 8` di `Api\BidanController.php` dan `?? 1` di `Bidan\VerifikasiController.php` menjadi murni `$request->user()->id`.
4. **Pasang Throttle Rate Limiter:**
   - Tambahkan middleware `throttle:10,1` pada route login dan registrasi di `routes/api.php` dan `routes/web.php`.
5. **Konfigurasi Kedaluwarsa Token Sanctum:**
   - Set `'expiration' => 60 * 24 * 30` di `config/sanctum.php`.

### FASE 2: Perbaikan Bug Stabilitas & Penyelarasan Test (Prioritas HIGH)
1. **Hapus Rute Rusak:**
   - Hapus route `balita.tindak-lanjut` di `routes/web.php` dan method `tindakLanjut` di `OrangTua\AnakkuController.php`.
2. **Bersihkan Variabel Undefined:**
   - Hapus pemanggilan `$photoPath` di blok catch `Kader\PengukuranController.php`.
3. **Perbarui Test Suite Regresi:**
   - Selaraskan `tests/Feature/Http/Controllers/Kader/PengukuranControllerTest.php` dan `BalitaKmsControllerTest.php` dengan skema database saat ini (tanpa kolom `foto_pertumbuhan`) sehingga seluruh test feature kembali 100% PASS.

### FASE 3: Optimasi Database & Query (Prioritas HIGH & MEDIUM)
1. **Migrasi Penambahan Indeks:**
   - Buat migrasi baru `add_performance_indexes_to_pengukuran_verifikasi_jadwal_tables.php` yang menambahkan composite index pada `(balita_id, tanggal_pengukuran)`, `(status_pertumbuhan)`, `(status, pengukuran_id)`, dan `(tanggal)`.
2. **Optimasi Query Tren Stunting Dashboard:**
   - Refactor perulangan 6 bulan di `DashboardController.php` dan `Api\DashboardController.php` menjadi 1 query agregasi SQL tunggal.
3. **Optimasi Filter Usia Balita:**
   - Hitung statistik balita 0-23 bulan dan 24-59 bulan langsung di database tanpa menggunakan `Balita::all()`.
4. **Hapus Query Duplikat Ekspor Excel:**
   - Hapus 2 query redundan pada method `exportTrendExcel()`.

### FASE 4: Pembersihan Kode, Frontend & Kesiapan Hosting (Prioritas LOW & MEDIUM)
1. **Migrasi Seeder Edukasi:**
   - Pindahkan data artikel edukasi default ke `database/seeders/EdukasiSeeder.php` dan bersihkan logika `count() === 0` dari controller.
2. **Hapus Dead Files & Dependency:**
   - Hapus `resources/views/bidan/dashboard.blade.php`, `resources/views/bidan/layouts/bidan.blade.php`, dan dependency `maatwebsite/excel`.
3. **Kompilasi Aset Tailwind:**
   - Bersihkan script CDN Tailwind pada `welcome.blade.php` dan satukan ke dalam asset build Vite.
4. **Checklist File `.env` & Storage:**
   - Siapkan konfigurasi `APP_DEBUG=false`, `LOG_STACK=daily`, dan jalankan `php artisan storage:link`.

---

## 6. EVALUASI RISIKO & KOMPATIBILITAS

| Komponen Sistem | Tingkat Risiko | Dampak & Kompatibilitas | Jaminan Keamanan & Mitigasi |
|---|:---:|---|---|
| **Aplikasi Flutter Prevanta** | **SANGAT RENDAH** | Struktur kunci JSON (`success`, `data`, `message`, `meta`) dipertahankan 100% identik. Penghapusan fallback data anak mengembalikan alur data yang valid sesuai model Dart mobile. | Semua perubahan API diverifikasi terhadap spesifikasi [api_config.dart](file:///c:/Users/revalino/prevanta_mobile/lib/core/config/api_config.dart). |
| **Web Laravel (Blade)** | **SANGAT RENDAH** | Tampilan Blade, grafik Chart.js, filter tabel AJAX monitoring, dan riwayat KMS tetap berfungsi persis seperti sebelumnya. | Pengujian interaksi manual pada setiap peran pengguna. |
| **Database Existing** | **NOL RISIKO** | Tidak ada tabel, kolom, atau baris data yang dihapus atau diubah tipenya. Hanya penambahan index pencarian. | Struktur database eksisting dipertahankan utuh. |
| **Aturan Hak Akses Role** | **MENINGKAT (POSITIF)** | Memperketat batasan privasi sehingga orang tua hanya bisa membuka data anaknya sendiri sesuai Aturan Bisnis No. 5. | Pengujian otorisasi silang antar akun orang tua. |
| **Alur Verifikasi Medis Bidan** | **TERJAGA** | Filter `whereHas('verifikasi', fn($q) => $q->where('status', 'terverifikasi'))` dipertahankan utuh sesuai Aturan Bisnis No. 4. | Data belum diverifikasi tetap tidak muncul di dashboard/monitoring. |
| **Perhitungan Z-Score WHO** | **NOL RISIKO** | Implementasi rumus LMS WHO dan tabel referensi pada `HeightForAgeZScoreCalculator` tidak diubah sama sekali. | Unit test Z-score (10/10 passing) tetap menjadi acuan baku. |

---

## 7. CHECKLIST KESIAPAN HOSTING PRODUCTION

```
[ ] PASS                 : Kompatibilitas API Flutter Prevanta (100% sesuai endpoint)
[ ] PASS                 : Logika Perhitungan Z-score WHO & Standar Antropometri
[ ] PASS                 : Perlindungan Form Web CSRF (@csrf pada seluruh form)
[ ] PASS                 : Perlindungan SQL Injection (Kueri terikat parameter binding)
[ ] PASS                 : Unit Test Calculator (10/10 passing)
[!] NEEDS IMPROVEMENT    : Otorisasi Kepemilikan Balita (Celah IDOR Web KMS & Fallback API)
[!] NEEDS IMPROVEMENT    : Proteksi Brute Force (Throttle Login & Registrasi)
[!] NEEDS IMPROVEMENT    : Masa Kedaluwarsa Token Sanctum (Saat ini: null / abadi)
[!] NEEDS IMPROVEMENT    : Optimasi Query Database (Looping 6-bulan & ketiadaan index)
[!] NEEDS IMPROVEMENT    : Penanganan Berkas Upload (Langsung ke public/uploads)
[!] NEEDS IMPROVEMENT    : Konfigurasi Logging & Debug (.env APP_DEBUG=true, LOG_STACK=single)
[X] FAIL                 : Integritas Rute Web (Rute balita.tindak-lanjut crash 500)
[X] FAIL                 : Feature Test Suite (4 test gagal akibat perubahan skema lama)
```

---

## 8. LANGKAH SELANJUTNYA & PERSETUJUAN

Sesuai **Aturan Utama No. 1**, saat ini **TIDAK ADA SATU BARIS KODE PUN YANG DIUBAH**.

Mohon tinjau daftar rekomendasi dan rencana eksekusi di atas. Setelah Anda memberikan konfirmasi eksplisit, kita akan memulai eksekusi perbaikan secara bertahap mulai dari **Fase 1 (Keamanan & Privasi Data)**.
