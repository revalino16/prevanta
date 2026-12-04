# Planning & Spesifikasi Teknis: Redesain Titik & Tampilan Grafik Pertumbuhan Balita KMS Digital (Version 1.0)

> [!IMPORTANT]
> **Versi Dokumen:** `version 1.0`  
> Dokumen ini merupakan spesifikasi teknis resmi untuk perancangan ulang (*redesign*) tampilan titik plot, garis penghubung, interaksi hover/tooltip, serta sinkronisasi legenda pada **ketiga jenis grafik KMS Digital (`TB/U`, `BB/U`, `BB/TB`)** yang berlaku seragam di **seluruh role (`kader`, `bidan`, `orang_tua`)**.  
> Tidak ada file kode aplikasi yang diubah pada tahap penyusunan planning ini.

---

## 1. Latar Belakang & Analisis Akar Masalah

Setelah data seeder balita ([OrangTuaBalitaSeeder.php](file:///d:/laragon/www/prevanta/database/seeders/OrangTuaBalitaSeeder.php)) diperbaiki sehingga seluruh balita memiliki riwayat pengukuran bulanan penuh mulai usia 1 bulan hingga usia saat ini (hingga **60 titik pengukuran** untuk balita usia 5 tahun), evaluasi tampilan grafik KMS menunjukkan masalah visual utama berupa **titik plot yang terlalu besar dan saling berhimpitan (*overlapping*)**.

### 1.1. Analisis Matematis Koordinat SVG Saat Ini

Area plot SVG pada [growth-chart.blade.php](file:///d:/laragon/www/prevanta/resources/views/kader/partials/growth-chart.blade.php#L27-L49) dan [BalitaGrowthChartBuilder.php](file:///d:/laragon/www/prevanta/app/Support/BalitaGrowthChartBuilder.php#L11-L17) memiliki dimensi:

- `viewBox="0 0 960 410"`
- Lebar area plot (`CHART_LEFT = 68` hingga `CHART_RIGHT = 860`): **`792` unit SVG**
- Tinggi area plot (`CHART_TOP = 28` hingga `CHART_BOTTOM = 318`): **`290` unit SVG**

Saat ini, titik plot di-render dengan:
- `<circle r="5.5" class="who-child-point">` ([growth-chart.blade.php](file:///d:/laragon/www/prevanta/resources/views/kader/partials/growth-chart.blade.php#L144))
- `.who-child-point { stroke-width: 3.5; }` ([profil-balita.css](file:///d:/laragon/www/prevanta/resources/css/kader/profil-balita.css#L746-L752))
- `.who-child-line { stroke-width: 3.5; }` ([profil-balita.css](file:///d:/laragon/www/prevanta/resources/css/kader/profil-balita.css#L738-L744))

Karena stroke SVG terpusat pada tepi lingkaran, **diameter luar visual setiap titik** saat ini adalah:

$$D_{\text{outer}} = 2 \times \left(r + \frac{\text{stroke-width}}{2}\right) = 2 \times (5{,}5 + 1{,}75) = \mathbf{14{,}5 \text{ unit SVG}}$$

Perbandingan diameter `14,5` unit terhadap jarak aktual antar titik bulanan pada balita usia 5 tahun (60 pengukuran):

| Grafik | Rentang Sumbu X | Jarak Pusat-ke-Pusat Antar Titik | Diameter Titik Saat Ini | Celah Bersih | Kondisi Visual Saat Ini |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **TB/U** (0–60 bln) | `0 – 60 bulan` (`792 / 60`) | **`~13,3` unit SVG** | `14,5` unit | **`-1,2` unit** *(tumpuk)* | Seluruh 60 titik berhimpitan membentuk "rantai cincin tebal" menutupi garis & kurva WHO |
| **BB/U** (0–60 bln) | `0 – 60 bulan` (`792 / 60`) | **`~13,3` unit SVG** | `14,5` unit | **`-1,2` unit** *(tumpuk)* | Sama seperti TB/U, seluruh titik saling menabrak & menutup garis median |
| **BB/TB** (0–5 thn) | `45 – 120 cm` (usia 3–5 thn naik `~0,55 cm/bln`) | **`~5,8 – 6,0` unit SVG** | `14,5` unit | **`-8,5` unit** *(gumpal parah)* | Diameter lebih dari **2,5× lipat** jarak antar titik; titik menggumpal rapat tidak terbaca |

### 1.2. Temuan Visual Tambahan

1. **Ketidaksinkronan Legenda**: Pada [profil-balita.css](file:///d:/laragon/www/prevanta/resources/css/kader/profil-balita.css#L826-L829), `.legend-line` masih memakai border maroon `#91455a` (`border: 2px solid #91455a`), sedangkan garis dan titik aktual pada grafik menggunakan warna navy `#1b2a4a`.
2. **Kenyamanan Hover pada Titik Kecil**: Memperkecil titik tanpa hit-area tambahan akan membuat pengguna kesulitan mengarahkan kursor ke titik individual.
3. **Keterlambatan Tooltip Bawaan**: Elemen `<title>` SVG bawaan browser memiliki jeda ~1 detik sebelum muncul dan tampilannya tidak seragam antar browser.

---

## 2. Arsitektur & Cakupan Role (Single Source of Truth)

Berdasarkan audit seluruh routing, controller, view, dan CSS, ketiga role dan ketiga grafik berbagi satu jalur rendering terpusat:

```mermaid
flowchart TD
    subgraph Routes["Rute Web (routes/web.php)"]
        RK["Role Kader\nGET /kader/balita/{balita}/kms"]
        RB["Role Bidan\nGET /bidan/balita/{balita}/kms"]
        RO["Role Orang Tua\nGET /orangtua/balita/{balita}/kms"]
    end

    CTRL["BalitaKmsController::__invoke()"]
    BUILDER["BalitaGrowthChartBuilder::build()\nMenghasilkan: tb-u, bb-u, bb-tb"]

    VK["kader/profil-balita.blade.php\n(Kader & Bidan)"]
    VO["orangtua/profil-balita.blade.php\n(Orang Tua)"]

    PARTIAL["kader/partials/growth-chart.blade.php\n(Template SVG Tunggal untuk 3 Grafik)"]
    CSS["resources/css/kader/profil-balita.css\n(Stylesheet Bersama untuk 3 Role)"]

    RK --> CTRL
    RB --> CTRL
    RO --> CTRL
    CTRL --> BUILDER
    BUILDER --> VK
    BUILDER --> VO
    VK --> PARTIAL
    VO --> PARTIAL
    VK --> CSS
    VO --> CSS
```

> [!NOTE]
> **Kompatibilitas API Mobile:**  
> [Api/BalitaController.php](file:///d:/laragon/www/prevanta/app/Http/Controllers/Api/BalitaController.php#L92-L101) juga memanggil `BalitaGrowthChartBuilder::build()` untuk endpoint `GET /api/kader/balita/{id}/kms`. Oleh karena itu, seluruh struktur key JSON eksisting (`points`, `polyline`, `x`, `y`, `tooltip`, `whoCurves`, `curvedZones`, dll.) **dipertahankan penuh**, dan seluruh metadata desain baru ditambahkan secara aditif (*backward-compatible*).

---

## 3. Spesifikasi Desain Baru Grafik KMS

### 3.1. Ukuran Titik & Garis Adaptif Berdasarkan Kepadatan (*Density-Aware Sizing*)

Agar grafik balita dengan **sedikit data** (mis. usia 3–9 bulan) tetap tegas sekaligus grafik balita dengan **banyak data** (60 bulan pada TB/U, BB/U, dan khususnya BB/TB) tetap lega dan tidak saling menempel, `BalitaGrowthChartBuilder` akan menghitung **jarak Euclidean minimum** antar titik berurutan dalam koordinat SVG:

$$d_{\min} = \min_{i=1..n-1} \sqrt{(x_i - x_{i-1})^2 + (y_i - y_{i-1})^2}$$

Berdasarkan nilai $d_{\min}$ per grafik, sistem menentukan profil ukuran berikut:

| Mode (`pointDensity`) | Kondisi $d_{\min}$ | Contoh Grafik | Radius Titik (`pointRadius`) | Tebal Stroke Titik | Diameter Luar Visual | Tebal Garis Plot | Radius Titik Terbaru (`latestPointRadius`) | Radius Hit-Area (`hitRadius`) |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **`sparse`** | `≥ 20` unit SVG *(atau `≤ 1` titik)* | TB/U 0–24 bln (`33` unit), balita usia 1–9 bln | `3.0` | `1.3` | `7,3` unit | `2.0` | `4.2` | `7.0` |
| **`medium`** | `10` s/d `< 20` unit SVG | TB/U & BB/U balita 5 thn (60 titik, jarak `~13,3`) | `2.2` | `1.0` | `5,4` unit | `1.75` | `3.5` | `6.0` |
| **`dense`** | `< 10` unit SVG | **BB/TB balita 3–5 thn** (60 titik, jarak `~4,6–5,8`) | `1.6` | `0.8` | `4,0` unit | `1.4` | `2.7` | `3.8` |

**Hasil Perhitungan Celah Bersih Baru:**
- **TB/U & BB/U (60 bulan)**: Jarak `13,3` unit − diameter `5,4` unit = **`7,9` unit celah garis bersih** di antara setiap titik!
- **BB/TB (60 bulan, usia 3–5 thn)**: Jarak `4,6–5,8` unit − diameter `4,0` unit = **`0,6–1,8` unit celah bersih** — **nol tumpang tindih** bahkan pada segmen paling rapat (termasuk balita stunting usia 4–5 tahun)!
- **Garis kurva WHO**: Dengan garis anak yang dirampingkan (`1.4–2.0`), kurva median hijau WHO (`0 SD`, `stroke-width: 2.6`) dan zona warna tetap terbaca dengan baik.

### 3.2. Gaya Visual Titik & Penanda Titik Terbaru

Terdapat dua opsi gaya titik untuk dikonfirmasi sebelum eksekusi:

- **Opsi A (Direkomendasikan) — Titik Solid Navy + Halo Putih Tipis**:
  - `fill: #1b2a4a`, `stroke: #ffffff` (halo pemisah).
  - Pada radius kecil (`1.8 – 2.3`), titik solid ber-halo putih tampil paling tajam, modern (seperti standar grafik medis WHO Anthro / dashboard klinis), tidak mudah terlihat "kotor", dan memisahkan tiap titik secara kontras terhadap garis kurva WHO di belakangnya.
- **Opsi B — Ring Putih-Navy Ramping**:
  - `fill: #ffffff`, `stroke: #1b2a4a`.
  - Mempertahankan motif lingkaran berlubang seperti tampilan sekarang, hanya diperkecil dan ditipiskan secara proporsional.

**Penanda Titik Pengukuran Terbaru (`isLatest: true`):**
- Titik pengukuran terakhir (paling kanan / terbaru) ditandai khusus dengan ukuran sedikit lebih besar dan cincin ganda halus (`.who-child-point-latest` + ring aksen tipis) agar Kader, Bidan, dan Orang Tua langsung menemukan status terkini balita di antara puluhan titik bulanan.

### 3.3. Interaksi Hover, Fokus Keyboard, & Tooltip Instan

1. **Grup Titik Aksesibel (`<g class="who-child-point-group">`)**:
   - Dilengkapi `tabindex="0"`, `role="button"` (atau `aria-label` berisi ringkasan pengukuran), serta atribut `data-tooltip`.
   - Berisi lingkaran hit-area transparan (`<circle class="who-child-hit">`) agar kursor mouse mudah menangkap titik berukuran kecil.
   - Berisi lingkaran visual (`<circle class="who-child-point">`) yang tetap membawa atribut `cx` dan `cy` sesuai kontrak pengujian [BalitaKmsControllerTest.php](file:///d:/laragon/www/prevanta/tests/Feature/Http/Controllers/BalitaKmsControllerTest.php#L236-L238).
   - Tetap menyertakan `<title>{{ $point['tooltip'] }}</title>` sebagai fallback aksesibilitas bila JS nonaktif.
2. **State Hover & Focus**:
   - Saat di-hover atau difokuskan via keyboard, titik visual membesar halus (`r: 4.6`) dengan ring sorotan agar titik yang sedang dibaca tampak menonjol di atas titik tetangganya.
3. **Tooltip Melayang Instan (`.who-chart-tooltip`)**:
   - Elemen tooltip ringan di dalam `.who-chart-wrapper` (`position: relative`) yang langsung muncul tanpa jeda saat `mouseenter` / `focus` pada titik, memosisikan diri secara adaptif agar tidak terpotong di tepi kiri/kanan/atas grafik.

### 3.4. Sinkronisasi Legenda

- Mengubah `.legend-line` pada [profil-balita.css](file:///d:/laragon/www/prevanta/resources/css/kader/profil-balita.css#L826-L829) agar warnanya selaras dengan garis & titik grafik aktual (`#1b2a4a` navy, bukan `#91455a` maroon).

---

## 4. Rencana Perubahan File Rinci

| No | File | Jenis Perubahan | Detail Perubahan |
| :--- | :--- | :--- | :--- |
| 1 | [app/Support/BalitaGrowthChartBuilder.php](file:///d:/laragon/www/prevanta/app/Support/BalitaGrowthChartBuilder.php) | Modifikasi | Tambah kalkulasi `pointMetrics(array $points)` (`pointDensity`, `pointRadius`, `latestPointRadius`, `hitRadius`) berdasarkan jarak minimum antar titik; tandai elemen terakhir dengan `'isLatest' => true` di `plotPoints()`; sertakan di output `tb-u`, `bb-u`, dan `bb-tb`. |
| 2 | [resources/views/kader/partials/growth-chart.blade.php](file:///d:/laragon/www/prevanta/resources/views/kader/partials/growth-chart.blade.php) | Modifikasi | Tambah class `who-density-{{ $chart['pointDensity'] ?? 'medium' }}` pada `<svg>`; ubah rendering titik dari `<circle r="5.5">` menjadi grup titik dengan hit-area transparan, radius adaptif, penanda titik terakhir, serta kontainer `.who-chart-tooltip`. |
| 3 | [resources/css/kader/profil-balita.css](file:///d:/laragon/www/prevanta/resources/css/kader/profil-balita.css) | Modifikasi | Redesain `.who-child-line`, `.who-child-point`, varian `.who-density-sparse` / `.who-density-medium` / `.who-density-dense`, `.who-child-point-latest`, `.who-child-hit`, state `:hover`/`:focus-visible`, `.who-chart-tooltip`, serta sinkronisasi warna `.legend-line`. |
| 4 | [resources/views/kader/partials/growth-chart.blade.php](file:///d:/laragon/www/prevanta/resources/views/kader/partials/growth-chart.blade.php) (`@pushOnce`) | Modifikasi | Inisialisasi tooltip hover/focus ringan dipasang sekali per halaman via `@pushOnce('scripts', 'growth-chart-tooltip')` sehingga otomatis aktif di halaman Kader, Bidan, dan Orang Tua tanpa duplikasi kode di `kader/profil-balita.blade.php` maupun `orangtua/profil-balita.blade.php`. |
| 5 | `public/build/*` (via `npm run build`) | Build Aset | Kompilasi ulang aset Vite agar perubahan pada `resources/css/kader/profil-balita.css` langsung aktif di browser. |
| 6 | [tests/Feature/Http/Controllers/BalitaKmsControllerTest.php](file:///d:/laragon/www/prevanta/tests/Feature/Http/Controllers/BalitaKmsControllerTest.php) | Modifikasi | Tambah test cakupan ketiga role (`kader`, `bidan`, `orang_tua`), verifikasi ketiga grafik (`tb-u`, `bb-u`, `bb-tb`), verifikasi mode `sparse` / `medium` / `dense` pada data 60 titik vs data sedikit, serta pastikan clamping (`cy="28"`, `cy="318"`) tetap lulus. |

---

## 5. Rencana Verifikasi & Pengujian

### 5.1. Pengujian Otomatis
1. **Formatting PHP (Laravel Pint)**:
   ```powershell
   vendor/bin/pint --dirty --format agent
   ```
2. **Feature Tests (PHPUnit)**:
   ```powershell
   php artisan test --compact tests/Feature/Http/Controllers/BalitaKmsControllerTest.php tests/Feature/OrangTuaBalitaSeederTest.php
   ```
3. **Build Frontend (Vite)**:
   ```powershell
   npm run build
   ```

### 5.2. Verifikasi Visual Manual di Browser
Memeriksa tampilan aktual pada ketiga role dan ketiga jenis grafik untuk 3 variasi kepadatan usia balita:

| Sampel Balita (Data Seeder) | Jumlah Titik | Target Mode Kepadatan | Yang Diverifikasi |
| :--- | :--- | :--- | :--- |
| **Muhammad Rayyan Al Fatih** (5 thn) | 60 titik | `TB/U` (`medium`), `BB/U` (`medium`), `BB/TB` (`dense`) | Tidak ada titik yang saling menabrak di ketiga tab; kurva WHO & garis anak terlihat bersih; titik bulan ke-60 menonjol; tooltip instan akurat |
| **Aisyah Humaira** (2 thn) | 24 titik | `TB/U` (`sparse`), `BB/U` (`medium`), `BB/TB` (`medium`) | Proporsi titik nyaman dibaca, tidak kekecilan maupun kebesaran |
| **Nadia Safira** (9 bln) | 9 titik | `TB/U` (`sparse`), `BB/U` (`medium`), `BB/TB` (`sparse`/`medium`) | Titik tegas, jelas, mudah di-hover |

Checklist akun yang diuji:
- [ ] **Kader** (`kader@prevanta.id`) — `TB/U`, `BB/U`, `BB/TB`
- [ ] **Bidan** (`bidan@prevanta.id`) — `TB/U`, `BB/U`, `BB/TB`
- [ ] **Orang Tua** (`orangtua@gmail.com`) — `TB/U`, `BB/U`, `BB/TB`

---

## 6. Keputusan Terkunci (Disetujui & Diimplementasikan)

1. **Pilihan Gaya Titik**: **Opsi A — Titik solid navy (`#1b2a4a`) + halo putih tipis (`#ffffff`)** dengan ukuran jauh lebih kecil dan adaptif (`r = 3.0 / 2.2 / 1.6`) agar titik tidak pernah saling berhimpitan pada ketiga grafik (`TB/U`, `BB/U`, `BB/TB`).
2. **Highlight Titik Terbaru & Tooltip Melayang Instan**: **Ya (Diterapkan)** — titik pengukuran terakhir ditonjolkan dengan halo lembut & radius sedikit lebih besar, serta tooltip melayang instan (dengan dukungan hover, fokus keyboard, dan `Escape` dismiss) aktif di seluruh tab grafik dan seluruh role (`kader`, `bidan`, `orang_tua`).
