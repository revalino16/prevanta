# Contributing Guide – Prevanta

## Teknologi Proyek

Proyek ini dibangun menggunakan **Laravel (PHP)**, **Blade Template**, **JavaScript**, **CSS**, dan **MySQL** dengan **Git** serta **GitHub** sebagai version control system.

## Penamaan Branch

Format: `<type>/<deskripsi-singkat>`, menggunakan huruf kecil dan tanda hubung (hyphen).

Prefix yang digunakan:
- `feature/` : Menambahkan fitur.
- `fix/` : Memperbaiki bug.
- `hotfix/` : Perbaikan mendesak.
- `refactor/` : Merapikan kode.
- `docs/` : Mengubah dokumentasi.
- `test/` : Menambahkan pengujian.
- `chore/` : Pekerjaan pendukung.

Contoh:
- Benar: `feature/child-monitoring`, `fix/login-error`, `docs/contributing-guide`
- Salah: `TambahFitur`, `newbranch`, `Fix Bug`

## Commit Message

Format: `<type>(<scope>): <subject>`

Gunakan format Conventional Commits dengan jenis:
- `feat`: Menambahkan fitur.
- `fix`: Memperbaiki bug.
- `docs`: Mengubah dokumentasi.
- `style`: Mengubah format atau tampilan kode.
- `refactor`: Merapikan kode.
- `test`: Menambahkan pengujian.
- `chore`: Pekerjaan pendukung.

Contoh:
- Benar: `feat(balita): add child monitoring feature`
- Benar: `fix(auth): resolve login error`
- Benar: `docs(readme): update project documentation`
- Salah: `update`, `fix bug`, `coba`

## Pull Request

- Judul PR mengikuti format Conventional Commits.
- Setiap PR harus memiliki deskripsi yang menjelaskan perubahan.
- Perubahan harus fokus pada satu tujuan.
- Pastikan kode sudah diuji sebelum membuat PR.
- Hindari melakukan push langsung ke branch `main`.

## Code Review

- Minimal 1 reviewer dari anggota tim sebelum PR di-merge ke `main`.
- Reviewer memeriksa fungsi, struktur kode, dan kemungkinan kesalahan.
- Pastikan perubahan tidak mengganggu fitur yang sudah ada.
- Perhatikan hak akses Kader, Bidan, dan Orang Tua.
- Gunakan label komentar: `blocking`, `nit`, `question`, dan `praise`.

## Workflow

1. Mengambil perubahan terbaru dari repository.
2. Membuat branch sesuai jenis pekerjaan.
3. Melakukan pengembangan atau perbaikan.
4. Menguji perubahan yang dilakukan.
5. Membuat commit sesuai format.
6. Melakukan push ke GitHub.
7. Membuat Pull Request.
8. Melakukan code review.
9. Memperbaiki perubahan jika ada masukan.
10. Melakukan merge setelah disetujui.
