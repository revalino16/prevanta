# Planning & Spesifikasi Teknis: Redesain Responsif UI Multi-Device & Mobile Prevanta (Version 1.0)

> [!IMPORTANT]
> **Versi Dokumen:** `version 1.0`  
> Dokumen ini merupakan rencana kerja teknis lengkap untuk menjadikan **seluruh halaman web interaktif Prevanta** (Publik, Auth, Kader, Bidan, dan Orang Tua) sepenuhnya responsif pada perangkat **mobile (`320px–767px`), tablet (`768px–1024px`), dan desktop (`≥ 1025px`)** dengan **mempertahankan 100% identitas tema, palet warna, dan tipografi eksisting**.  
> Tidak ada file kode aplikasi yang diubah pada tahap penyusunan planning ini.

---

## 1. Latar Belakang QA & Analisis Akar Masalah

Berdasarkan hasil QA pada perangkat mobile (teramati pada Dashboard Bidan dan Monitoring Balita di mana sidebar tetap menempel di kiri dan menjepit konten utama) serta audit menyeluruh terhadap **26 file Blade, 12 file CSS, 2 file JS, dan konfigurasi Vite/Tailwind**, ditemukan 6 masalah sistemik penyebab tampilan mobile tidak responsif:

### 1.1. Akar Masalah Sistemik

1. **[P0 — Blocker Utama] Sidebar Permanen Tanpa Mode Drawer di Mobile/Tablet**  
   Pada `resources/css/kader/layout.css` (baris 84–96, 234–239, 476–480), satu-satunya aturan responsif hanyalah mengecilkan `--sidebar-width` dari `240px` menjadi `210px` pada `≤ 900px`. Karena tidak ada tombol *hamburger* maupun *off-canvas drawer*, pada ponsel `360px–390px` sidebar mengambil lebih dari 55% lebar layar dan hanya menyisakan `150px–180px` untuk area `.main` (hanya `110px–140px` ruang konten bersih setelah padding). Masalah ini langsung merusak **seluruh 18 halaman ber-layout** pada role Kader, Bidan, dan Orang Tua.
2. **[P0 — Blocker] Topbar Fixed & Dropdown Notifikasi Meluap Keluar Layar**  
   Pada `resources/css/kader/layout.css` (baris 243–278), `.topbar-posyandu` (`white-space: nowrap`, `~260px`) dan `.topbar-right` (`flex-shrink: 0`) meluap keluar layar di bawah `1024px`. Selain itu, `#kaderNotifDropdown` di `resources/views/kader/layouts/kader.blade.php` (baris 164–165) memakai inline `style="... width: 350px;"` yang terdorong keluar tepi kiri layar pada ponsel.
3. **[P0/P1 — Bug CSS & JS Spesifik Mobile]**  
   - `resources/css/orangtua/anakku.css:983`: `.anakku-hero-right { width: none; }` adalah properti CSS **tidak valid** sehingga ilustrasi hero (`width: 340px; position: absolute`) menutup teks judul hero pada semua layar `≤ 900px`. Ditambah tabrakan variabel global `:root` (`--primary` menimpa warna utama `layout.css`) dan typo `rgba(255, 255, 255, 25)`.
   - `resources/views/orangtua/partials/riwayat-style.blade.php:23`: `.rw-app * { margin: 0; padding: 0; }` menghancurkan tombol pagination Laravel; dropdown `.rw-switch ul` (`right: 0`) terpotong ke kiri layar saat `margin-left: 0`; `.rw-tabs` meluap horizontal; dan file `resources/css/orangtua/riwayat.css` yang terdaftar di Vite justru tidak terpakai (*orphaned*).
   - `resources/views/welcome.blade.php:951-960`: fungsi JS `switchMeja()` menimpa seluruh `btn.className` sehingga menghapus `col-span-2 sm:col-span-1` pada `#meja-btn-5` saat tab diklik di mobile.
   - `resources/css/kader/monitoringbalita.css:1295-1375`: `.tabs` di mobile tidak mereset `flex-wrap: nowrap` sehingga gagal scroll horizontal, `.balita-row` terkena double padding, dan `flex-direction: column` tidak berpengaruh pada `.row-body` yang bertipe `display: grid`.
   - `resources/css/kader/jadwal.css:480-488`: `.form-panel { order: -1; }` ditempatkan pada elemen child yang salah (seharusnya `.jadwal-col-right`), sementara `.jadwal-jenis` memotong chip status `HARI INI`/`SELESAI`.
   - `resources/css/kader/profil-balita.css:1592-1604`: aturan dasar `.measurement-head-actions` ditulis setelah `@media (max-width: 760px)` sehingga menimpa aturan mobile.
4. **[P1 — Inline Styles Menghalangi Responsivitas]**  
   Banyak elemen krusial memakai atribut `style="..."` langsung di Blade sehingga tidak bisa di-override oleh `@media` query, antara lain: `.counseling-meta` (`orangtua/profil-balita.blade.php:220-254`), baris upload foto balita (`kader/create.blade.php:74-100`, `kader/edit.blade.php:76-102`), grid input jam (`kader/jadwal.blade.php:251-262`), footer modal edukasi (`kader/edukasi.blade.php:221-234`), serta tombol tolak verifikasi (`bidan/verifikasi.blade.php:463`).
5. **[P1 — Tabel & Grafik Data 2D Tidak Ramah Sentuh]**  
   Tabel 5 kolom usia pada `resources/views/kader/dashboard.blade.php:246-294` terpotong tanpa `overflow-x: auto`. Grafik KMS SVG pada `resources/views/kader/partials/growth-chart.blade.php:350-365` hanya mendengarkan `mouseenter`/`focus` (tanpa dukungan tap/click mobile) dengan radius hit-area terlalu kecil (`~9px`).
6. **[P2 — Ergonomi Mobile (Touch Target, iOS Zoom & Font Weights)]**  
   Puluhan tombol aksi/ikon berukuran `16px–36px` (di bawah standar sentuh WCAG 2.5.5 `44×44px`), mayoritas input form memakai `font-size: 13px–14.4px` (memicu auto-zoom otomatis di iOS Safari saat fokus), serta Google Fonts `Inter` hanya memuat bobot `400–700` padahal CSS memakai `800`/`900`.

---

## 2. Prinsip Desain & Kepatuhan Tema (Tema, Palet Warna & Font Dipertahankan)

> [!NOTE]
> Perubahan difokuskan 100% pada **struktur layout adaptif, ergonomi sentuh, dan kerapian responsif**. Identitas visual Prevanta (**Warm Cream & Deep Wine/Maroon**) serta tipografi yang sudah dirancang **tetap dipertahankan**.

### 2.1. Palet Warna Resmi yang Dipertahankan

| Kategori Token | Portal App (`Kader`, `Bidan`, `Orang Tua`) — `layout.css` | Publik & Auth (`Landing`, `Login`, `Registrasi`, `OTP`) — `app.css` |
| :--- | :--- | :--- |
| **Latar & Permukaan** | `--bg: #FBF9F6` (Warm Cream), `--card: #FFFFFF`, `--line: #ECE3D8` | `#FDF7F9`, `#FAF0F4`, `prevanta-50: #FDF2F5`, `#F7F0F2`, `#FDF0F3` |
| **Teks (Ink)** | `--ink: #2A2420`, `--ink-soft: #6B6259`, `--ink-faint: #9C9289` | `#241A1E`, `stone-600/700`, teks putih kontras di panel maroon |
| **Primary / Wine** | `--primary: #7C2740`, `--primary-dark: #5E1C31`, `--primary-light: #FCEEF2` | `prevanta-800: #7C2740`, `prevanta-900: #5E1C31`, `prevanta-950: #3D0D1C` |
| **Accent / Gradient** | `--wine: #C85A7A`, `--wine-deep: #9B2A4A`, `--wine-tint-line: #F4D3DE` | `prevanta-600: #A93657`, `prevanta-700: #8A2743`, Maroon Auth `#9B2C45`–`#7A2137` |
| **Status Positif / Lokasi** | `--green: #2FA36B` (`#E8F6EE`), `--loc-green: #2F7A4F` (`#EAF6EE`) | `sage-700: #2E533B`, `sage-100: #E4EDE7`, `emerald-*` |
| **Status Peringatan / Info / Bahaya** | `--amber: #C9820A` (`#FBF1DE`), `--blue: #3B82C4` (`#E7F1FA`), `--red: #E15D6F` (`#FDECEF`) | `amber-*`, `rose-*` / `red-*` |

**Penyelarasan Warna (Tanpa Mengubah Tema):**
- Mengganti token tak terdefinisi `var(--slate-*)` di `resources/views/kader/profil-balita.blade.php:240-245` dan inline cool-gray/pink di `.counseling-card` `resources/views/orangtua/profil-balita.blade.php:220-254` menggunakan token resmi `layout.css`.
- Menghapus overwrite global `:root { --primary: #e2536f; }` di `resources/css/orangtua/anakku.css:6-25` menjadi variabel ber-scope `.anakku-page` yang selaras dengan wine Prevanta.
- Menyelaraskan hex hardcoded di `resources/css/kader/edukasi.css` dan dropdown notifikasi `resources/views/kader/layouts/kader.blade.php:152-252` agar memakai variabel `:root` `layout.css`.

### 2.2. Tipografi Resmi yang Dipertahankan

| Area | Font Keluarga | Penyesuaian Teknis Responsif |
| :--- | :--- | :--- |
| **Landing Page (`/`)** | `'Plus Jakarta Sans'` (body) + `'Playfair Display'` (headline) | Dipertahankan penuh. Gunakan skala ukuran responsif (`text-3xl sm:text-4xl lg:text-5xl`) tanpa memotong judul. |
| **Halaman Auth (5 halaman)** | `'Plus Jakarta Sans'` | Dipertahankan penuh. Naikkan input/select ke `1rem` (`16px`) di mobile agar iOS Safari tidak melakukan auto-zoom. |
| **Portal App (Kader, Bidan, Orang Tua)** | `'Inter'` | Dipertahankan penuh. Lengkapi parameter Google Fonts dari `wght@400;500;600;700` menjadi `wght@400;500;600;700;800` untuk menghilangkan *faux-bold*. Samakan `riwayat.blade.php` agar ikut memakai `'Inter'` (tidak jatuh ke `system-ui`). |

### 2.3. Sistem Breakpoint & Standar Modern Web Platform

| Tier Viewport | Rentang Lebar | Perilaku App Shell & Grid Utama |
| :--- | :--- | :--- |
| **Mobile Small** | `320px – 480px` | Off-canvas Drawer, Topbar kompak (`64px`), form & kartu 1 kolom, tombol aksi full-width, padding konten `14px–16px`. |
| **Mobile Large / Phablet** | `481px – 767px` | Off-canvas Drawer, Topbar `64px`, KPI 2 kolom, form 1 kolom, tabel/grafik 2D dalam scroll region aksesibel. |
| **Tablet Portrait & Small Landscape** | `768px – 1024px` | Off-canvas Drawer (`≤ 1024px`) sehingga ruang konten penuh `768px–1024px` (bebas jepitan sidebar!), grid kartu 2 kolom, filter rapi. |
| **Desktop Standard** | `1025px – 1280px` | Sidebar tetap `240px` di kiri + Topbar tetap `72px`, grid proporsional (3–4 kolom adaptif), tidak ada cramping di `1101px–1280px`. |
| **Desktop Wide** | `≥ 1281px` | Tampilan desktop penuh saat ini tetap dipertahankan 100%. |

**Standar Teknis Modern (Baseline-Safe):**
- **Dynamic Viewport Units (`100svh` / `100dvh`)** untuk drawer dan modal agar tidak loncat saat address bar mobile tampil/sembunyi.
- **Safe-Area Insets & Scroll Offset**: `padding-bottom: max(..., env(safe-area-inset-bottom))` pada drawer/modal, serta `html { scroll-padding-top: calc(var(--topbar-height) + 16px); }` agar input form yang fokus tidak tertutup `.topbar` fixed (WCAG 2.4.11).
- **Touch Target Minimum `44×44px`** melalui `@media (pointer: coarse)` pada seluruh tombol, tab, close modal, dan link navigasi (WCAG 2.5.5).
- **Anti-Overflow Struktural**: Gunakan `min-width: 0` pada flex/grid children dan `overflow-wrap: break-word` pada teks panjang. **Hindari** memakai `body { overflow-x: hidden }` sebagai tambal sulam; bungkus tabel/grafik 2D dalam kontainer `overflow-x: auto` ber-atribut `tabindex="0" role="region" aria-label="..."`.

---

## 3. Arsitektur Navigasi Responsif & Inventarisasi Cakupan (26 Views)

### 3.1. Arsitektur App Shell (Desktop Original vs Mobile/Tablet)

> [!IMPORTANT]
> **Jaminan Zero Desktop Regression (`≥ 1025px`):**  
> Pada perangkat Desktop murni berlayar lebar (PC & Laptop `≥ 1025px`), tampilan original Prevanta — termasuk **Sidebar permanen `240px`** di kiri, **Topbar `72px`**, struktur grid, warna, dan font — **tetap dipertahankan 100% tanpa dihilangkan**. Pola Drawer dan Bottom Navigation Bar hanya aktif secara adaptif pada viewport Mobile & Tablet (`≤ 1024px`).

```mermaid
flowchart TD
    VP["Viewport Pengguna"]
    VP -->|"Desktop PC/Laptop (>= 1025px)"| DESK["Tampilan Original Desktop (100% Utuh)"]
    VP -->|"Mobile & Tablet (<= 1024px) — Kader & Bidan"| MOB_KB["Mode Off-Canvas Drawer (Kader & Bidan)"]
    VP -->|"Mobile & Tablet (<= 1024px) — Orang Tua"| MOB_OT["Mode Bottom Navigation Bar (Orang Tua)"]

    subgraph DESK_BOX["Desktop Original (Semua Role >= 1025px)"]
        D_SIDE["Sidebar Fixed 240px\n(Tampilan Asli Utuh)"]
        D_TOP["Topbar Fixed 72px\n(left: 240px)"]
        D_MAIN["Main Content\n(margin-left: 240px)"]
    end

    subgraph MOB_KB_BOX["Mobile/Tablet Kader & Bidan (<= 1024px)"]
        M_TOP["Topbar Fixed 64px (left: 0)\n[Hamburger 44px] + Lokasi + Notif/Avatar"]
        M_MAIN["Main Content Full-Width (100%)"]
        M_DRAWER["Sidebar Off-Canvas Drawer (280px / max 85dvw)\n+ Backdrop Gelap + Tombol Tutup + inert Main"]
    end

    subgraph MOB_OT_BOX["Mobile/Tablet Orang Tua (<= 1024px)"]
        OT_TOP["Topbar Fixed 64px (left: 0)\nLogo/Lokasi + Avatar + Tombol Keluar"]
        OT_MAIN["Main Content Full-Width (100%)\n+ Padding Bawah Aman (Safe Area)"]
        OT_NAV["Fixed Bottom Navigation Bar (64px + safe-area)\n4 Menu: Anakku | Riwayat | Edukasi | Profil"]
    end

    DESK --> D_SIDE
    DESK --> D_TOP
    DESK --> D_MAIN

    MOB_KB --> M_TOP
    MOB_KB --> M_MAIN
    M_TOP -->|"Klik Hamburger"| M_DRAWER
    M_DRAWER -->|"Escape / Tap Backdrop / Klik Menu"| M_MAIN

    MOB_OT --> OT_TOP
    MOB_OT --> OT_MAIN
    MOB_OT --> OT_NAV
```

### 3.2. Inventarisasi Seluruh File Views & Prioritas

| Kelompok | File View (`resources/views/...`) | Stylesheet Terkait | Prioritas | Status Cakupan |
| :--- | :--- | :--- | :---: | :--- |
| **App Shell (2)** | `kader/layouts/kader.blade.php` | `kader/layout.css` | **P0** | Off-Canvas Drawer (`≤ 1024px`) + Topbar + Notif Dropdown |
| | `orangtua/layouts/orangtua.blade.php` | `kader/layout.css` + `app.css` | **P0** | Bottom Navigation Bar (`≤ 1024px`) + Topbar + Cascade Fix |
| **Kader & Bidan (13)** | `kader/dashboard.blade.php` | `kader/dashboard.css` | **P1** | Tabel scroll, Chart.js, Hero, KPI |
| | `kader/monitoringbalita.blade.php` + `partials/monitoring-table.blade.php` | `kader/monitoringbalita.css` | **P1** | Header, Tabs scroll, Row Grid, Pagination |
| | `bidan/verifikasi.blade.php` | `kader/monitoringbalita.css` + inline | **P1** | Header, List Row, 2 Modal Verifikasi |
| | `kader/profil-balita.blade.php` + `partials/growth-chart.blade.php` + `partials/health-history.blade.php` | `kader/profil-balita.css` | **P1** | KMS SVG tap/scroll, Token fix, Header chart |
| | `kader/pengukuran-create.blade.php` | `kader/pengukuran.css` | **P1** | Date row `≤900px`, Button min-width, Inputs |
| | `kader/create.blade.php` & `kader/edit.blade.php` | `kader/create.css` | **P1** | Avatar upload class, Session chip, Form 2-col |
| | `kader/jadwal.blade.php` | `kader/jadwal.css` | **P1** | Fix `order: -1`, Time grid, Chip clipping |
| | `kader/edukasi.blade.php` & `kader/createedukasi.blade.php` | `kader/edukasi.css`, `kader/create.css` | **P1** | Modal mobile, Filter scroll, Textarea height |
| **Orang Tua (6)** | `orangtua/anakku.blade.php` | `orangtua/anakku.css` | **P0** | Fix `width: none`, `:root` bug, Card & Carousel |
| | `orangtua/riwayat.blade.php` + `partials/riwayat-style.blade.php` | `orangtua/riwayat.css` | **P0** | Konsolidasi CSS, Pagination fix, Switch & Tabs |
| | `orangtua/profil-balita.blade.php` | `kader/profil-balita.css` | **P1** | Inline `.counseling-card` fix, Cascade fix |
| | `orangtua/profil.blade.php` | `orangtua/profil.css` | **P1** | Tablet breakpoint, Avatar, Modal button clip |
| | `orangtua/edukasi.blade.php` | `kader/edukasi.css` | **P1** | Modal mobile, Section head wrap, Touch target |
| **Publik & Auth (6)** | `welcome.blade.php` | `app.css` (Tailwind v4) | **P1** | Fix JS `switchMeja()`, Header, Hero, Shrink-0 |
| | `auth/login.blade.php`, `auth/registrasi.blade.php`, `auth/forgot-password.blade.php`, `auth/verify-otp.blade.php`, `auth/reset-password.blade.php` | `@vite` (`app.css`) + `layouts/auth.blade.php` | **P1** | Migrasi CDN→Vite, Inline-flex bug, Registrasi order, OTP 6-box, Wave overlap, Mobile brand |
| **Email (1)** | `emails/password-reset-otp.blade.php` | Inline email CSS | **P2** | Tuning minor padding & `letter-spacing` `320px` |
| **Print PDF (2)** | `bidan/verifikasiPDF.blade.php`, `kader/laporanBalitaPDF.blade.php` | Inline DomPDF CSS | — | **Di luar cakupan viewport** (dokumen cetak A4 DomPDF) |

---

## 4. Rencana Implementasi Teknis Bertahap (6 Fase)

### Fase 1 (P0) — Fondasi Global App Shell, Sidebar Drawer & Topbar Adaptif
**Target File:**
- `resources/css/kader/layout.css`
- `resources/views/kader/layouts/kader.blade.php`
- `resources/views/orangtua/layouts/orangtua.blade.php`

**Rincian Pekerjaan:**
1. **Perbaiki Cascade & Font Global:**
   - Tambahkan bobot `800` pada tag Google Fonts `Inter` (`wght@400;500;600;700;800`) di kedua layout.
   - Bungkus reset `* { box-sizing: border-box; margin: 0; padding: 0; }` di `layout.css` ke dalam `@layer base` (atau hindari mereset padding/margin utility Tailwind) agar komponen Tailwind v4 (termasuk pagination Laravel pada portal Orang Tua) tidak rusak.
   - Tambahkan CSS variable `--topbar-height: 72px;` (`64px` pada `≤ 1024px`) dan `html { scroll-padding-top: calc(var(--topbar-height) + 16px); }`.
2. **Implementasi Navigasi Adaptif per Role (`≤ 1024px`, Desktop `≥ 1025px` Tetap Original):**
   - **Role Kader & Bidan (`kader.blade.php`) — Off-Canvas Navigation Drawer (`≤ 1024px`):**
     - Tambahkan tombol *hamburger* (`#sidebarToggleBtn`, `44×44px`, `aria-controls="appSidebar"`, `aria-expanded="false"`, `aria-label="Buka menu navigasi"`) di sisi kiri `.topbar` (hanya tampil `≤ 1024px`).
     - Tambahkan tombol tutup (`#sidebarCloseBtn`, `44×44px`) di dalam `.brand` sidebar (hanya tampil `≤ 1024px`) dan elemen backdrop `#sidebarBackdrop`.
     - Pada `@media (max-width: 1024px)`: `.sidebar` menjadi off-canvas (`width: min(280px, 85dvw); height: 100svh; transform: translateX(-100%); transition: transform .25s ease; z-index: 1100;`), saat terbuka (`.sidebar.is-open`) bergeser ke `transform: translateX(0)`; `.main` menjadi `margin-left: 0; width: 100%; padding-top: var(--topbar-height);`; `.topbar` menjadi `left: 0; width: 100%; height: var(--topbar-height); padding: 0 16px;`.
     - JavaScript ringan & aksesibel: mengaktifkan `inert` pada `.main` saat drawer terbuka, mengunci scroll body, menutup saat klik backdrop / tekan `Escape` / klik tautan menu / resize ke `> 1024px`, dan mengembalikan fokus ke tombol hamburger saat ditutup.
   - **Role Orang Tua (`orangtua.blade.php`) — Fixed Bottom Navigation Bar (`≤ 1024px`):**
     - Pada `@media (max-width: 1024px)`: `.sidebar` disembunyikan (`display: none;`), `.main` menjadi full-width dengan ruang bawah aman (`padding-bottom: calc(var(--bottom-nav-height) + env(safe-area-inset-bottom, 0px) + 12px);`), dan `html { scroll-padding-bottom: calc(var(--bottom-nav-height) + env(safe-area-inset-bottom, 0px) + 12px); }`.
     - Tambahkan `<nav class="ot-bottom-nav" aria-label="Navigasi utama">` (tersembunyi penuh di Desktop `≥ 1025px`, tampil tetap di bawah pada `≤ 1024px`) berisi 4 menu inti: **Anakku**, **Riwayat**, **Edukasi**, **Profil** — memakai warna resmi Warm Cream/White `#FFFFFF`, border `var(--line)`, state aktif wine `#9B2A4A` + pill tint `#FCEEF2`, touch target `≥ 44×44px`, dan `padding-bottom: max(8px, env(safe-area-inset-bottom, 0px))`.
     - Pada `.topbar` Orang Tua (`≤ 1024px`): tampilkan brand mini/lokasi Posyandu ringkas di kiri, serta `.topbar-user` + tombol **Keluar Akun** (`.topbar-logout-mobile`, `44×44px`, `aria-label="Keluar Akun"`) di kanan agar logout tetap mudah diakses tanpa drawer.
     - Pada Desktop `≥ 1025px`, `.ot-bottom-nav` dan `.topbar-logout-mobile` berstatus `display: none` sehingga **tampilan Desktop original Orang Tua dengan Sidebar `240px` utuh 100%**.
3. **Topbar & Dropdown Notifikasi Adaptif:**
   - Pada `≤ 1100px`: sembunyikan `.topbar-meta` (tanggal hari ini) agar topbar tidak sesak.
   - Pada `≤ 768px`: buat `.topbar-posyandu` mampu mengecil dengan `min-width: 0; overflow: hidden; text-overflow: ellipsis;` dan `padding: 6px 12px; font-size: 11.5px;`.
   - Pada `≤ 480px`: sembunyikan `.user-info` (tetap tampilkan `.user-avatar` bulat agar profil tetap bisa diklik) dan rapatkan `gap`.
   - Pindahkan seluruh inline `style="..."` milik `#kaderNotifBtn` dan `#kaderNotifDropdown` (`kader.blade.php:152-252`) ke class CSS di `layout.css` dengan warna token resmi. Pada `≤ 520px`, posisikan dropdown sebagai panel viewport-safe (`position: fixed; left: 12px; right: 12px; top: calc(var(--topbar-height) + 8px); width: auto;`).
   - Tambahkan `flex-wrap: wrap; gap: 14px;` pada `.page-head`, dan standarkan tinggi `.nav-item`, `.logout-btn`, tombol lonceng, tombol hapus notifikasi, serta `.kn-modal-actions` (stack vertikal di `≤ 400px`) agar `≥ 44px` di perangkat sentuh.

---

### Fase 2 (P1) — Halaman Kader & Bidan Inti (Dashboard, Monitoring Balita, Verifikasi Bidan)
**Target File:**
- `resources/views/kader/dashboard.blade.php` & `resources/css/kader/dashboard.css`
- `resources/views/kader/monitoringbalita.blade.php`, `resources/views/kader/partials/monitoring-table.blade.php`, & `resources/css/kader/monitoringbalita.css`
- `resources/views/bidan/verifikasi.blade.php`

**Rincian Pekerjaan:**
1. **Dashboard Kader & Bidan:**
   - Hapus duplikasi `@push('scripts')` pada `dashboard.blade.php:323-324`.
   - Bungkus `.usia-table-wrap` dengan `overflow-x: auto; -webkit-overflow-scrolling: touch;` + `tabindex="0" role="region" aria-label="Tabel Sebaran Balita per Kelompok Usia"`, beri `min-width: 560px` pada `.usia-table` agar 5 kolom tidak tergencet, serta `flex-wrap: wrap` pada `.row-label`.
   - Ubah `.chart-body` menjadi 1 kolom pada `≤ 1024px` (bukan `780px`); atur `.chart-wrap` memiliki tinggi adaptif (`height: 240px` desktop, `220px` mobile) dengan `maintainAspectRatio: false` pada konfigurasi Chart.js agar grafik selalu proporsional dan tidak gepeng.
   - Rapatkan padding `.hero-banner` (`22px 20px`), `.dash-card-head` (`18px 16px`), `.alert-hpk` (`margin: 14px 16px 18px`), `.stat-grid` (3 kolom `≤ 1100px`, 2 kolom `≤ 768px` dengan padding kompak, 1 kolom opsional di `≤ 340px`), dan `.btn-export` (`min-height: 44px` pada mobile).
   - Pindahkan inline style `.dash-card-title` & pill `Posko RW 03` ke class CSS.
2. **Monitoring Balita (Kader & Bidan):**
   - Definisikan class `.btn-outline` (border `var(--line)`, latar `#fff`, teks `var(--ink)`, hover wine-tint) dan atur `.page-head-actions` agar wrap rapi dan menjadi 2 tombol sejajar/full-width di mobile.
   - Perbaiki `.tabs` di `≤ 768px`: tambahkan `flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; -webkit-overflow-scrolling: touch;`.
   - Hapus double padding `.balita-row` di `≤ 768px` (biarkan `.row-bar` menempel ke tepi kartu dan kurangi padding `.row-body` menjadi `14px`), hapus dead rule `flex-direction: column` pada Grid `.row-body`.
   - Reset `.search-box { min-width: 0; width: 100%; }` di mobile, tambahkan `flex-wrap: wrap; gap: 8px;` pada `.status-col`, dan perbaiki grid 4 kolom di `1101px–1280px` (`grid-template-columns: minmax(210px, 240px) minmax(170px, 1fr) minmax(155px, 185px) auto;`).
   - Pastikan pagination merender window ringkas pada mobile (tanpa deretan puluhan tombol), naikkan touch target `.btn-edit`, `.btn-kms`, `.page-btn`, `.tab`, `.reset-link` ke `≥ 44px`, dan `.search-box input` / `#genderFilter` ke `font-size: 16px` di mobile.
3. **Verifikasi Pengukuran Bidan:**
   - Pindahkan inline `<style>` (baris 515–594) dan inline style tombol tolak (baris 463) ke `monitoringbalita.css` (atau file CSS terdedikasi) agar hover dan media query bekerja bersih.
   - Kurangi padding & margin modal `#verifModal` pada `≤ 600px` (`padding: 12px`, inner sections `margin: 0 16px`, `.verif-modal-header` kompak agar tidak memakan tinggi viewport).
   - Stack tombol `.verif-confirm-actions` menjadi `flex-direction: column-reverse` pada `≤ 420px`.
   - Perbaiki listener `Escape` (`verifikasi.blade.php:666-668`) agar menutup `#verifRejectConfirmModal` terlebih dahulu jika sedang terbuka.
   - Naikkan `.verif-modal-close`, `.btn-verif-trigger` ke `≥ 44px` dan `.verif-textarea` ke `16px` di mobile.

---

### Fase 3 (P1) — Halaman Kader Formulir, KMS Digital, Jadwal & Edukasi
**Target File:**
- `resources/views/kader/profil-balita.blade.php`, `resources/views/orangtua/profil-balita.blade.php`, `resources/views/kader/partials/growth-chart.blade.php`, `resources/views/kader/partials/health-history.blade.php`, & `resources/css/kader/profil-balita.css`
- `resources/views/kader/create.blade.php`, `resources/views/kader/edit.blade.php`, & `resources/css/kader/create.css`
- `resources/views/kader/pengukuran-create.blade.php` & `resources/css/kader/pengukuran.css`
- `resources/views/kader/jadwal.blade.php` & `resources/css/kader/jadwal.css`
- `resources/views/kader/edukasi.blade.php`, `resources/views/orangtua/edukasi.blade.php`, `resources/views/kader/createedukasi.blade.php`, & `resources/css/kader/edukasi.css`

**Rincian Pekerjaan:**
1. **Profil Balita / KMS Digital (Lintas 3 Role):**
   - Ganti `var(--slate-*)` yang tidak terdefinisi di `kader/profil-balita.blade.php:240-245` dengan token `layout.css` (`--bg`, `--line`, `--ink`).
   - Pindahkan seluruh inline style `.counseling-card` / `.counseling-meta` di `orangtua/profil-balita.blade.php:220-254` ke class CSS responsif (`flex-wrap: wrap`, palet wine/cream) dan hapus duplikasi `<style>` baris 262–341.
   - Perbaiki urutan cascade `.measurement-head-actions` di `profil-balita.css:1592-1604` (pindahkan aturan dasar di atas `@media`).
   - Tambahkan `flex-wrap: wrap; gap: 8px;` pada `.who-chart-header` dan `.follow-up`; ubah `.child-profile-card` menjadi 1 kolom pada `≤ 900px`; reset `.kms-record-button { min-width: 0; width: 100%; }` pada `≤ 760px`; dan naikkan teks mikro `9px–10.5px` menjadi minimal `11px–12px`.
   - **Interaksi Mobile Grafik KMS**: tambahkan dukungan tap (`click`) pada titik plot SVG di `growth-chart.blade.php` untuk menampilkan/menyembunyikan tooltip (serta tutup saat tap di luar), perbesar radius `.who-child-hit` pada layar sentuh, dan tambahkan petunjuk visual geser horizontal + `tabindex="0" role="region"` pada `.chart-shell` & `.health-table-scroll`.
2. **Tambah & Ubah Balita (`create` & `edit`):**
   - Pindahkan inline flex upload avatar ke class `.avatar-upload-row` yang wrap/stack di `≤ 480px`.
   - Ubah `.session-chip` menjadi `white-space: normal` di `≤ 900px`, kolaps `.form-row-2` di `≤ 900px`, kecilkan padding `.form-panel-head` & form pada `≤ 480px`, buat `.ortu-selected-card` / `.btn-ganti-ortu` rapi di `320px`, naikkan `.ortu-clear`, tombol foto, `.back-link` ke `≥ 44px`, dan input `font-size: 16px` di mobile.
3. **Catat Pengukuran (`pengukuran-create`):**
   - Kolaps `.measurement-date-row` ke 1 kolom pada `≤ 900px` (memperbaiki overflow `641px–900px`), reset `.measurement-submit-button { min-width: 0; }`, tambahkan `flex-wrap: wrap` pada `.measurement-input-label` & `.measurement-section-title`, beri padding & `min-height: 44px` pada `.measurement-cancel-button`, dan input/select `16px` di mobile.
4. **Jadwal Posyandu:**
   - Hapus aturan usang `.form-panel { order: -1; }` sehingga pada mobile (`≤ 1050px`) **Daftar Jadwal tampil di atas** dan **Form "Buat Jadwal Baru" tampil di bawah** (sesuai keputusan final), sementara pada Desktop (`≥ 1051px`) layout 2-kolom original tetap utuh 100%.
   - Pindahkan inline grid waktu (`jadwal.blade.php:251`) ke class `.jadwal-time-grid` yang kolaps ke 1 kolom di `≤ 420px`.
   - Perbaiki `.jadwal-jenis` agar nama kegiatan dan chip status (`HARI INI` / `SELESAI`) tidak saling terpotong (`flex-wrap: wrap` + `flex-shrink: 0` pada chip).
   - Ubah `.jadwal-stats` menjadi responsif di `≤ 900px`, tambah `flex-wrap` pada `.jadwal-panel-head`, perbesar `.btn-hapus` ke `44×44px`, dan input `16px` di mobile.
5. **Edukasi (Kader & Orang Tua) & Input Edukasi:**
   - Selaraskan hex hardcoded di `edukasi.css` ke token `:root` `layout.css` tanpa mengubah tampilan warna.
   - Tambahkan aturan mobile pada `edukasi.css`: `.section-head { flex-wrap: wrap; }`, `.filter-bar` horizontal scrollable pills di `≤ 640px`, `.articles-grid` 2 kolom pada `768px–1100px` dan 1 kolom pada `≤ 767px`, modal `#modalDetail` adaptif (`max-height: 90dvh`, padding `16px`, `.modal-img` `max-height: 190px`, `.modal-meta` `flex-wrap: wrap`, `.modal-content-text` `overflow-wrap: break-word`, footer memakai class CSS bukan inline, ditambah `role="dialog" aria-modal="true"`), perbesar `.read-link`, `.modal-close-btn`, `.filter-pill` ke `≥ 44px`, dan `.search-input` ke `16px`.
   - Di `createedukasi.blade.php`: perbaiki bentrok `create.css` `.form-group textarea { height: 90px; }` menjadi `min-height: 90px; height: auto;` agar `rows="8"` bekerja penuh, pindahkan inline `<style>` ke CSS yang rapi dengan skala mobile untuk dropzone, dan perbesar `.btn-remove-img` & `.kategori-btn` ke `≥ 44px`.

---

### Fase 4 (P0/P1) — Portal Orang Tua (Anakku, Riwayat Pengukuran, Profil Orang Tua)
**Target File:**
- `resources/views/orangtua/anakku.blade.php` & `resources/css/orangtua/anakku.css`
- `resources/views/orangtua/riwayat.blade.php`, `resources/views/orangtua/partials/riwayat-style.blade.php`, & `resources/css/orangtua/riwayat.css`
- `resources/views/orangtua/profil.blade.php` & `resources/css/orangtua/profil.css`

**Rincian Pekerjaan:**
1. **Halaman Anakku:**
   - **Perbaikan Kritis**: Hapus deklarasi ulang `:root` (`--primary`, `--primary-dark`) di `anakku.css` agar tidak menimpa variabel `layout.css`; perbaiki `rgba(255, 255, 255, 25)` → `rgba(255, 255, 255, 0.25)`; perbaiki bug fatal `.anakku-hero-right { width: none; }` — sembunyikan ilustrasi secara bersih pada `≤ 900px` (atau tampilkan ringkas tanpa menimpa teks) dan atur lebar ilustrasi `260px` pada `901px–1100px`.
   - Naikkan breakpoint 3-kolom `.anak-card` dari `992px` ke `1180px` agar tidak meluap di tablet landscape; tambahkan divider atas/bawah saat `.anak-measure` tersusun vertikal; tambah `flex-wrap: wrap` pada `.anak-measure-top`; hapus `white-space: nowrap` yang memotong `.anak-status-badge` & `.anak-status-note` di `≤ 480px`.
   - Perbaiki `.agenda-horizontal` (2 kartu di tablet `640px–900px`, 1 kartu `86%` di mobile `≤ 639px`, `.empty-state { flex: 1 0 100%; }`) dan grid Edukasi Terbaru (3 kolom `≥ 1100px`, 2 kolom `640px–1099px`, 1 kolom `≤ 639px`, ganti fixed `height` judul/deskripsi dengan `line-clamp` + `min-height`, `.empty-state { grid-column: 1 / -1; }`).
   - Naikkan touch target `.anak-kms-btn`, `.anakku-selengkapnya-btn`, `.edukasi-card-link` ke `≥ 44px`.
2. **Halaman Riwayat Pengukuran:**
   - **Konsolidasi Arsitektur**: Pindahkan CSS aktif dari `partials/riwayat-style.blade.php` ke `resources/css/orangtua/riwayat.css` (menggantikan layout duplikat usang yang tidak terpakai), muat lewat `@vite('resources/css/orangtua/riwayat.css')` di `@push('styles')`, tambahkan `@section('title', 'Riwayat Pengukuran')`, dan samakan font ke `'Inter'`.
   - **Perbaikan Kritis**: Hapus `.rw-app * { margin: 0; padding: 0; }` agar pagination Laravel kembali tampil rapi dengan padding & touch target normal; perbaiki posisi `.rw-switch ul` saat wrap di `≤ 860px` (`left: 0; right: auto; max-width: calc(100vw - 32px);`); ubah `.rw-tabs` di `≤ 520px` menjadi `display: grid; grid-template-columns: 1fr 1fr; width: 100%;` (atau 1 kolom di `≤ 360px`).
   - Beri `min-width: 0; flex: 1;` pada `.rw-child-info`, ganti `&nbsp;•&nbsp;` pada `.rw-nik` menjadi separator yang bisa wrap natural, tambah `flex-shrink: 0` pada `.rw-dot` & `.rw-exam-ico`, turunkan `.rw-grid` menjadi 2 kolom di `≤ 1240px` dan 1 kolom di `≤ 520px`, tambahkan `flex-wrap: wrap` pada `.rw-imun-item` + `.rw-pill { white-space: nowrap; flex-shrink: 0; }`, dan naikkan touch target tombol switcher/tab ke `≥ 44px`.
3. **Halaman Profil Orang Tua:**
   - Tambahkan breakpoint tablet `@media (max-width: 1024px)` untuk menumpuk `.op-hero-card`, `.op-field-row` (1 kolom), dan `.op-action-bar` agar tidak sesak di `769px–1024px`.
   - Tambahkan breakpoint mobile `@media (max-width: 480px)`: kecilkan avatar ke `72px` / susun rapi `.op-hero-identity`, rapatkan padding `.op-card` (`18px 16px`), tambah `flex-wrap: wrap` pada `.op-label-row`, susun `.op-action-buttons` full-width vertikal.
   - **Fix Modal Clipping**: Ubah `.op-btn-cancel` & `.op-btn-save` dari `height: 42px` menjadi `min-height: 44px; height: auto; padding: 10px 18px;`, susun `.op-modal-actions` vertikal pada `≤ 480px`, dan tambahkan `max-height: 90dvh; overflow-y: auto;` pada `.op-modal-card`.
   - Naikkan `.op-input` ke `font-size: 16px` di mobile dan tombol foto ke `min-height: 44px`.

---

### Fase 5 (P1/P2) — Halaman Publik Landing Page, 5 Halaman Auth & Email OTP
**Target File:**
- `resources/views/welcome.blade.php`
- `resources/views/auth/login.blade.php`, `resources/views/auth/registrasi.blade.php`, `resources/views/auth/forgot-password.blade.php`, `resources/views/auth/verify-otp.blade.php`, `resources/views/auth/reset-password.blade.php`
- `resources/views/emails/password-reset-otp.blade.php` *(opsional ringan)*

**Rincian Pekerjaan:**
1. **Landing Page (`welcome.blade.php`):**
   - **Fix Kritis JS**: Perbaiki `switchMeja()` (baris 951–960) agar selalu mempertahankan `col-span-2 sm:col-span-1` pada `#meja-btn-5` (atau gunakan toggle class aktif terpisah daripada menimpa seluruh `btn.className`).
   - **Header & Mobile Menu**: Pindahkan desktop nav dari `md:flex` ke `lg:flex` (mengatasi overflow pada tablet `768px–900px`), sembunyikan CTA header `"Masuk Portal"` di `< sm` (karena sudah tersedia dalam `#mobile-menu`), perbaiki `#mobile-menu` agar tidak bentrok `hidden` + `flex`, tambah `aria-expanded`, dan perbesar tombol hamburger + item menu ke `min-h-[44px]`.
   - **Hero & Section Konten**: Tambahkan `flex-wrap gap-y-4` pada micro-metrics (baris 174), ubah arch ke `w-full max-w-[320px] aspect-square`, rapikan posisi floating badges pada `≤ 420px`, gunakan `overflow-x: clip` pada wrapper section AOS, ubah Tentang Kami inner grid ke `grid-cols-1 sm:grid-cols-2` (baris 270), ubah Program Utama ke `md:grid-cols-2 lg:grid-cols-3` (baris 348), tambahkan `shrink-0` ke semua box ikon & avatar (baris 298–316, 522, 589–694, 736–742), kurangi padding kartu di mobile (`p-5 sm:p-8`), perbesar tombol stepper 5 Meja (`min-h-[44px]`, `flex-wrap gap-2`), serta rapikan alignment & touch target Footer.
2. **5 Halaman Auth (`login`, `registrasi`, `forgot-password`, `verify-otp`, `reset-password`):**
   - Tambahkan mobile brand header (`lg:hidden`) berisi logo & nama Prevanta agar identitas visual tetap tampil di ponsel & tablet.
   - Beri `lg:pr-24` pada panel kiri agar `.wave-divider` (`80px`) tidak menimpa ilustrasi pada layar `1024px`.
   - Perbaiki bug spesifik tiap halaman:
     - `forgot-password` (baris 86–95) & `verify-otp` (baris 93–102): pisahkan tautan kembali & badge langkah dalam wrapper flex kolom (`flex flex-col items-start gap-3`) agar tidak menempel horizontal.
     - `registrasi` (baris 308–425): tata ulang urutan field sehingga di mobile `Kata Sandi` dan `Konfirmasi Kata Sandi` tampil berurutan (tidak terpotong `No. HP`), dan tambahkan `padding-right: 2.5rem` pada `.select-field`.
     - `verify-otp` (baris 31–43, 146–158): kecilkan outer padding mobile (`px-4 py-8 sm:p-12`), ubah grid gap menjadi `gap-1.5 sm:gap-2.5` agar 6 kotak OTP tetap lega (`≥ 42–44px`) di `320px`, dan tambah `break-all` pada `$maskedEmail`.
     - `login` & `reset-password`: skala heading `text-3xl sm:text-4xl`, hapus `<br>` paksa di mobile, tambah `break-all` pada `$maskedEmail`, dan tambah tautan kembali ke halaman masuk di `reset-password`.
   - Naikkan `font-size` semua `.input-field`/`.select-field` ke `1rem` (`16px`) untuk mencegah auto-zoom iOS Safari, dan naikkan seluruh tombol mata password, tautan kembali, dan tombol resend OTP ke area sentuh `≥ 44×44px` + `aria-label`.
   - **Migrasi ke `@vite` + Shared Auth Layout (`resources/views/layouts/auth.blade.php`)**: Hapus ketergantungan Tailwind v3 Play CDN dari kelima file Auth, satukan ke `@vite(['resources/css/app.css'])` + layout bersama Auth sambil mempertahankan 100% tampilan desktop original, palet maroon `#9b2c45`–`#7a2137` / `#fdf0f3`, wave divider, ilustrasi, dan font `'Plus Jakarta Sans'`.
3. **Email OTP (`password-reset-otp.blade.php`):**
   - Tambahkan progressive `<style>@media (max-width: 480px) { ... }</style>` ringan untuk mengecilkan padding sel ke `20px` dan `letter-spacing` OTP ke `6px–8px` pada layar `320px–360px`.

---

### Fase 6 (P2) — Build, Verifikasi Otomatis & Matrix QA Multi-Device

1. **Build & Regresi Otomatis:**
   - Jalankan `npm run build` untuk mengkompilasi ulang semua bundle CSS/JS Vite.
   - Jalankan `php artisan test --compact` untuk memverifikasi seluruh feature/unit test tetap hijau (tidak ada error Blade, route, atau controller).
   - Jalankan `vendor/bin/pint --dirty --format agent` jika ada file PHP yang tersentuh.
2. **Matrix QA Visual & Interaktif (6 Viewport Wajib):**

| Viewport | Profil Perangkat | Fokus Verifikasi |
| :--- | :--- | :--- |
| **`320 × 568`** | Ponsel Terkecil (WCAG Reflow) | Nol horizontal scroll (`scrollWidth <= innerWidth`), 6 kotak OTP muat, modal & form tidak terpotong |
| **`375 × 812`** | iPhone Standard | Drawer slide-in halus, Topbar rapi, seluruh kartu/KPI/KMS/tabel mudah dibaca & disentuh |
| **`414 × 896`** | Android Large | Filter tabs scrollable, form tambah/ubah balita & pengukuran nyaman diisi 1 tangan |
| **`768 × 1024`** | iPad / Tablet Portrait | Drawer aktif (ruang konten 100% lega), grid 2 kolom proporsional, navbar Landing Page tidak wrap |
| **`1024 × 768`** | iPad / Tablet Landscape | Tidak ada `.wave-divider` overlap di Auth, grafik Dashboard & kartu Anakku tidak terjepit |
| **`1440 × 900`** | Desktop Standard | **Zero Regression Check** — tampilan desktop tetap 100% identik dengan desain tema saat ini |

3. **Acceptance Criteria QA (Definisi Selesai):**
   - [ ] `document.documentElement.scrollWidth <= window.innerWidth` pada **seluruh 25 halaman web interaktif** di semua viewport (`320px` s/d `1440px`).
   - [ ] Off-canvas Drawer (Kader & Bidan) serta Fixed Bottom Navigation Bar + tombol Keluar (Orang Tua) berfungsi penuh pada `≤ 1024px`, sementara pada Desktop `≥ 1025px` tampilan original sidebar `240px` tetap utuh 100%.
   - [ ] Seluruh tabel data & grafik KMS SVG dapat di-scroll horizontal dengan mulus (plus tap tooltip pada grafik KMS di layar sentuh).
   - [ ] Tidak ada tombol/kontrol utama `< 44×44px` di layar sentuh dan tidak ada auto-zoom saat mengetik input di iOS Safari.
   - [ ] Tema Warm Cream & Wine/Maroon, palet warna, dan font (`Inter` di Portal App, `Plus Jakarta Sans` + `Playfair Display` di Landing/Auth) 100% terjaga.

---

## 5. Keputusan Desain Final (Terkonfirmasi)

Seluruh keputusan desain telah dikonfirmasi dan dikunci sebagai dasar implementasi Fase 1–6:

| No | Area Keputusan | Keputusan Terpilih | Catatan Implementasi |
| :---: | :--- | :--- | :--- |
| **1** | **Navigasi Mobile (`≤ 1024px`) Portal App** | **Opsi B — Off-Canvas Drawer (Kader & Bidan) + Bottom Navigation Bar (Orang Tua)** | Kader & Bidan memakai Slide-In Drawer di Topbar; Orang Tua memakai Fixed Bottom Nav 4 menu (`Anakku`, `Riwayat`, `Edukasi`, `Profil`) + akses `Keluar Akun` di Topbar mobile. **Desktop `≥ 1025px` tetap mempertahankan Sidebar original `240px` 100% utuh.** |
| **2** | **5 Halaman Auth (`Login`, `Registrasi`, `OTP`, `Reset`)** | **Opsi A — Migrasi ke `@vite` + Shared Auth Layout** | Menghilangkan ketergantungan Tailwind v3 Play CDN, menyatukan base layout `layouts/auth.blade.php` dengan Tailwind v4 (`app.css`), mempertahankan warna maroon & font `Plus Jakarta Sans` serta tampilan desktop original. |
| **3** | **Urutan Mobile Halaman Jadwal Kader (`kader/jadwal.blade.php`)** | **Opsi A — Daftar Jadwal di Atas, Form "Buat Jadwal Baru" di Bawah** | Daftar jadwal langsung tampil pertama di mobile; tampilan 2-kolom original di Desktop (`≥ 1051px`) tetap utuh 100%. |
| **4** | **Prinsip Kompatibilitas Desktop** | **Zero Desktop Regression (`≥ 1025px`)** | Seluruh aturan mobile/tablet dibatasi dalam media query responsif sehingga tampilan pada PC & Laptop berlayar lebar tidak berubah atau berkurang dari desain aslinya. |
