# PPDB Online - SMK PGRI 2 Ponorogo

Aplikasi web **Pendaftaran Peserta Didik Baru (PPDB)** untuk SMK PGRI 2 Ponorogo.
Dibangun dengan **PHP Native (tanpa framework & tanpa Composer)**, **MySQL**, serta
**Bootstrap 5 + Bootstrap Icons lokal** dan **JavaScript vanilla**.

Data pendaftar benar-benar disimpan ke database MySQL (`db_ppdb` -> tabel `pendaftaran`)
menggunakan *prepared statement*.

---

## 1. Persyaratan

| Kebutuhan | Keterangan |
|---|---|
| XAMPP | Apache + MySQL (PHP 7.4 / 8.x) |
| Browser | Chrome / Firefox / Edge (terbaru) |
| Internet | Tidak diperlukan - Bootstrap & ikon sudah lokal di `assets/vendor/` |

---

## 2. Cara Instalasi

### 2.1. Menaruh folder di `htdocs`

Salin (atau pindahkan) folder aplikasi ke folder htdocs XAMPP:

```
C:\xampp\htdocs\UJIAN_PPDB_NAMA_SISWA\
```

Struktur folder:

```
UJIAN_PPDB_NAMA_SISWA/
├── index.php              # Halaman utama (hero, informasi, kartu jurusan)
├── daftar.php             # Formulir pendaftaran
├── proses.php             # Validasi server + INSERT (hanya POST)
├── hasil.php              # Halaman hasil pendaftaran
├── cek_nisn.php           # Endpoint AJAX cek NISN duplikat (JSON)
├── config/
│   └── koneksi.php        # Koneksi MySQL (MySQLi)
├── includes/
│   ├── header.php         # Navbar + <head>
│   └── footer.php         # Footer + Bootstrap JS + form.js
├── assets/
│   ├── css/style.css      # Override Bootstrap + animasi + gaya foto sekolah
│   ├── js/form.js         # Validasi klien + event handling + modal
│   ├── img/kampus.jpg     # Foto gedung sekolah (latar hero + galeri) - lihat bagian 4.1
│   ├── img/study.jpg      # Thumbnail kartu glass (siswa belajar)
│   ├── img/lambang.png    # Lambang sekolah pada kotak ikon kartu glass
│   └── vendor/
│       ├── bootstrap/           # bootstrap.min.css + bootstrap.bundle.min.js
│       └── bootstrap-icons/     # bootstrap-icons.min.css + fonts/
├── database/
│   └── db_ppdb.sql        # CREATE DATABASE + CREATE TABLE
├── docs/
│   ├── usecase.md         # Use Case Diagram (Mermaid)
│   ├── activity.md        # Activity Diagram (Mermaid)
│   └── flowchart.md       # Flowchart (Mermaid)
└── README.md
```

### 2.2. Menjalankan Apache & MySQL

1. Buka **XAMPP Control Panel**.
2. Klik **Start** pada modul **Apache** dan **MySQL**.
3. Pastikan keduanya berwarna hijau (running).

### 2.3. Import database `db_ppdb.sql`

1. Buka `http://localhost/phpmyadmin`.
2. Klik tab **Import** -> **Choose File** -> pilih `database/db_ppdb.sql`.
3. Klik **Go**.
4. Selesai - database `db_ppdb` beserta tabel `pendaftaran` akan terbentuk.

Alternatif lewat terminal (XAMPP Shell / CMD):

```bat
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\db_ppdb.sql
```

### 2.4. Konfigurasi koneksi

Koneksi sudah disesuaikan dengan XAMPP default di `config/koneksi.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');      // password MySQL Anda (biasanya kosong)
define('DB_NAME', 'db_ppdb');
```

Bila koneksi gagal, halaman akan menampilkan pesan error yang ramah beserta langkah perbaikannya.

---

## 3. URL Akses

| Halaman | URL |
|---|---|
| Beranda | `http://localhost/UJIAN_PPDB_NAMA_SISWA/` atau `.../index.php` |
| Formulir pendaftaran | `http://localhost/UJIAN_PPDB_NAMA_SISWA/daftar.php` |
| Hasil pendaftaran | `http://localhost/UJIAN_PPDB_NAMA_SISWA/hasil.php?id=1` |
| Cek NISN (AJAX) | `http://localhost/UJIAN_PPDB_NAMA_SISWA/cek_nisn.php?nisn=0001234567` |

> Catatan: pada mesin ini folder kerja bernama `pendaftaran_peserta_didik`, sehingga
> juga dapat diakses lewat `http://localhost/pendaftaran_peserta_didik/`
> (sudah di-*junction* ke `UJIAN_PPDB_NAMA_SISWA` sehingga kedua URL sama isinya).

---

## 4. Fitur

- **Halaman utama**: hero modern, informasi jadwal & syarat PPDB, kartu jurusan RPL & TKJ, tombol *DAFTAR SEKARANG*.
- **Formulir**: 9 field wajib dengan layout 2 kolom (desktop) / 1 kolom (mobile).
- **Validasi klien** (`assets/js/form.js`): pesan error per field memakai `is-invalid` + `invalid-feedback`, form tidak terkirim bila tidak valid.
- **Validasi server** (`proses.php`): trim, cek kosong, regex NISN `^\d{10}$`, regex no HP (`+62`/`0`, 10-15 digit), validasi tanggal tidak boleh masa depan, whitelist `jurusan` (RPL/TKJ) dan `jenis_kelamin`.
- **Cek NISN duplikat**: live via `fetch()` ke `cek_nisn.php` (saat NISN 10 digit) + pengecekan sebelum INSERT + penanganan error MySQL `1062` (duplicate entry).
- **Modal konfirmasi**: ringkasan seluruh data, tombol *Perbaiki Data* dan *Setuju & Kirim* (tombol dinonaktifkan saat memproses).
- **Post/Redirect/Get**: `proses.php` -> `hasil.php?id=...`, mencegah data ganda saat refresh.
- **Notifikasi**: Bootstrap Alert untuk error validasi, NISN duplikat, gagal simpan, dan sukses.
- **Desain**: palet biru-indigo + aksen teal/cyan, CSS variables, animasi centang sukses, responsif sampai lebar 375px.

### Event handling yang diterapkan (`// EVENT: ...`)

| Event | Elemen | Fungsi |
|---|---|---|
| `click` | Tombol **Daftar** | Validasi -> tampilkan modal ringkasan |
| `click` | Tombol **Perbaiki Data** | Tutup modal, data tetap |
| `click` | Tombol **Setuju & Kirim** | Submit ke `proses.php` (tombol nonaktif + spinner) |
| `change` | Dropdown **jurusan** | Tampilkan info singkat jurusan terpilih |
| `input` | Input **nama** | Penghitung karakter + indikator valid hijau |
| `submit` | **Form** | Validasi akhir, `preventDefault()` bila tidak valid |
| `keyup` | Input **NISN** | Penghitung digit (`7/10`) + cek duplikat AJAX |
| `keyup` | Input **no HP** | Penghitung digit |

---

### 4.1. Foto Sekolah di Halaman Beranda

Foto ditampilkan di tiga tempat pada `index.php`:

| Lokasi | Sumber gambar | Keterangan |
|---|---|---|
| Latar **hero** | `assets/img/kampus.jpg` | `background-size: cover`, `background-position: center` + overlay gradient biru-indigo (pekat di kiri ~85%, menipis ke kanan) agar teks putih tetap terbaca |
| **Kartu glass** (sisi kanan hero) | `assets/img/study.jpg` (thumbnail 16:9) + `assets/img/lambang.png` (kotak ikon) | `object-fit: contain` + sedikit padding pada lambang; fallback: placeholder gradient `bi-image` dan ikon `bi-mortarboard-fill` |
| Section **"Lingkungan Sekolah"** | `assets/img/kampus.jpg` (foto gedung) | Foto besar bersudut membulat + zoom pelan saat hover, 3 kartu info melayang bergaya glass, klik foto membuka modal pratinjau ukuran penuh |

**Penempatan & penamaan file** (deteksi otomatis, tanpa CDN):

```
assets/img/kampus.jpg      <- LATAR HERO + galeri "Lingkungan Sekolah" (jangan diganti/dipindah)
assets/img/kampus-2.jpg    <- opsional: foto gedung berikutnya (menjadi grid galeri)
assets/img/kampus-3.jpg    <- opsional: dst.
assets/img/study.jpg       <- thumbnail kartu glass (siswa sedang belajar)
assets/img/lambang.png     <- lambang sekolah pada kotak ikon kartu glass
```

Aturan:

- Ekstensi foto gedung yang dikenali: `.jpg`, `.jpeg`, `.png`, `.webp` (case-insensitive).
- **Nama file foto gedung tidak diubah** (`kampus.jpg`, dst.) agar background hero dan
  galeri tetap tampil.
- **Jika file belum ada, halaman tetap jalan** - ditampilkan *placeholder gradient*
  dengan keterangan "foto belum tersedia" (tanpa error PHP/gambar rusak).
  `study.jpg` hilang -> placeholder `bi-image`; `lambang.png` hilang -> ikon
  `bi-mortarboard-fill` (memakai `file_exists()` + `onerror` pada `<img>`).
- Semua `<img>` memakai `alt` deskriptif; foto di bawah hero memakai `loading="lazy"`.
- **Kompresi**: `assets/img/kampus.jpg` saat ini berukuran **±912 KB (> 500 KB)**
  dan bukan `.webp`. Agar halaman cepat, kompres dulu (mis. iloveimg.com / TinyPNG,
  target < 150 KB) atau konversi ke `.webp`, lalu timpa file yang sama.

---

## 5. Hasil Pengujian

### 5.1. Pengujian fungsional (dijalankan via HTTP + verifikasi MySQL)

| No | Uji | Hasil | Keterangan |
|---|---|---|---|
| 1 | Halaman utama tampil dengan benar | **LULUS** | HTTP 200, hero, kartu RPL/TKJ, tombol DAFTAR SEKARANG |
| 2 | Form lengkap dapat diproses | **LULUS** | POST valid -> redirect `hasil.php?id=1` (PRG) |
| 3 | Nama dikosongkan memunculkan pesan error | **LULUS** | Alert "Formulir belum valid" + "Nama lengkap wajib diisi" |
| 4 | NISN bukan 10 digit memunculkan pesan error | **LULUS** | "NISN harus berupa tepat 10 digit angka" |
| 5 | Dropdown jurusan dapat dipilih | **LULUS** | Option RPL/TKJ tersedia + info jurusan tampil saat dipilih |
| 6 | Tombol Daftar memunculkan modal ringkasan | **LULUS** | `modalKonfirmasi` + `btnDaftar/Perbaiki/Kirim` + ringkasan 9 baris |
| 7 | Data valid benar-benar tersimpan di MySQL | **LULUS** | Terverifikasi `SELECT * FROM pendaftaran WHERE nisn='...'` |
| 8 | Halaman hasil menampilkan informasi pendaftar | **LULUS** | Nama, NISN, jurusan, tanggal daftar, status tersimpan |
| 9 | NISN yang sudah terdaftar ditolak | **LULUS** | Redirect ke form + alert "NISN sudah terdaftar" + data terisi ulang |
| - | Aset lokal (Bootstrap, Ikon, CSS, JS) | **LULUS** | Semua HTTP 200, tanpa CDN |
| - | `cek_nisn.php` (duplikat & tersedia) | **LULUS** | JSON `terdaftar=true/false` |
| - | `hasil.php` dengan id tidak ditemukan | **LULUS** | Pesan "Data Tidak Ditemukan" + tombol aksi |

### 5.2. Pengujian sisi klien (JavaScript dengan jsdom)

| No | Uji | Hasil |
|---|---|---|
| 1 | Nama kosong -> tombol Daftar menampilkan error, modal tertutup | **LULUS** |
| 2 | Input nama -> penghitung karakter & indikator valid | **LULUS** |
| 3 | NISN 5 digit -> penghitung "5/10 digit" | **LULUS** |
| 4 | NISN bukan 10 digit -> pesan error di alert | **LULUS** |
| 5 | NISN 10 digit -> `fetch` ke `cek_nisn.php` & status "sudah terdaftar" | **LULUS** |
| 6 | NISN duplikat -> tombol Daftar ditolak | **LULUS** |
| 7 | NISN baru -> status "tersedia" | **LULUS** |
| 8 | Input no HP -> penghitung digit | **LULUS** |
| 9 | Dropdown jurusan dipilih -> info jurusan tampil (RPL & TKJ) | **LULUS** |
| 10 | `submit` saat form tidak valid -> `preventDefault()` | **LULUS** |
| 11 | `submit` saat form valid -> tidak dicegah | **LULUS** |
| 12 | Tombol Daftar (form valid) -> modal ringkasan tampil | **LULUS** |
| 13 | Tombol Perbaiki Data -> modal tertutup, data tetap | **LULUS** |
| 14 | Tombol Setuju & Kirim -> form dikirim ke `proses.php` | **LULUS** |

### 5.3. Pengujian tambahan (keamanan & aturan lain)

| No | Uji | Hasil | Keterangan |
|---|---|---|---|
| 15 | POST 9 field wajib (tanpa checkbox consent) | **LULUS** | Diterima -> `hasil.php?id=2` |
| 16 | Nama mengandung tag HTML (`<b>`) | **LULUS** | Ditolak: "hanya boleh berisi huruf" |
| 17 | Tanggal lahir di masa depan (2030-01-01) | **LULUS** | Ditolak: "tidak boleh di masa depan" |
| 18 | Nomor HP `5555` | **LULUS** | Ditolak: "Nomor HP tidak valid" |
| 19 | Data tersimpan mengandung `<script>` pada alamat | **LULUS** | Tidak pernah dirender mentah (output selalu `htmlspecialchars`) |

### 5.4. Data contoh untuk pengujian manual

| id | Nama | NISN | Jurusan | Keterangan |
|---|---|---|---|---|
| 1 | Siti Aminah | 9270226081 | TKJ | Sudah tersimpan - dipakai uji duplikat |
| 2 | Agus Wijaya | 8635647314 | RPL | NISN terdaftar lain |
| - | Budi Santoso | 1234567890 | RPL | NISN baru untuk uji pendaftaran sukses |
| - | (kosong) | 12345 | - | Uji validasi error |

---

### 5.5. Pengujian foto & istilah sekolah (tugas lanjutan)

| No | Uji | Hasil | Keterangan |
|---|---|---|---|
| 20 | `index.php` menampilkan hero berlatar foto gedung | **LULUS** | `class="hero hero-with-photo"` + `background-image: url('assets/img/kampus.jpg')` |
| 21 | Overlay gradient & konten hero lama tetap ada | **LULUS** | Badge, judul, 2 tombol CTA, statistik 2/100%/3 Menit |
| 22 | Kartu glass: thumbnail `study.jpg` + lambang `lambang.png` | **LULUS** | `object-fit: contain` + padding, `alt` "Siswa … belajar" & "Lambang SMK PGRI 2 Ponorogo" |
| 23 | Section "Lingkungan Sekolah" + 3 kartu glass melayang | **LULUS** | Lab Komputer, Jaringan Industri, Guru Berpengalaman |
| 24 | Semua `<img>` punya `alt` deskriptif & `loading="lazy"` | **LULUS** | 0 gambar tanpa `lazy` di bawah hero |
| 25 | Klik foto membuka modal ukuran penuh (jsdom) | **LULUS** | `src`, `alt`, dan judul modal terisi benar |
| 26 | File foto gedung dihapus -> placeholder muncul, tanpa error | **LULUS** | `hero-no-photo` + "foto sekolah belum tersedia", 0 error PHP |
| 27 | `daftar.php` & `hasil.php` tidak terpengaruh | **LULUS** | HTTP 200, tanpa error PHP, 15/15 uji sisi klien tetap lulus |
| 28 | Tidak ada kata "kampus" yang tampil di UI | **LULUS** | Judul section, caption, `alt`, komentar memakai "sekolah"; sisa `grep kampus` hanya nama file/variabel/kelas |
| 29 | `study.jpg` / `lambang.png` ada & termuat | **LULUS** | HTTP 200, 0 gambar rusak |
| 30 | Fallback bila `study.jpg`/`lambang.png` hilang | **LULUS** | Placeholder `bi-image` + ikon `bi-mortarboard-fill`, 0 error PHP |

> Catatan visual (1320px desktop & 375px mobile) diverifikasi lewat aturan CSS:
> hero memakai `background-size: cover` tanpa tinggi tetap (padding menyesuaikan),
> kartu glass menumpuk di bawah teks (`col-lg-5`), dan kartu float berganti menjadi
> daftar statis di bawah foto pada lebar &le; 575px.

---

## 6. Dokumen Desain


| Dokumen | Isi |
|---|---|
| `docs/usecase.md` | Use Case Diagram - aktor Calon Siswa + 9 use case |
| `docs/activity.md` | Activity Diagram - alur lengkap + percabangan invalid & batal konfirmasi |
| `docs/flowchart.md` | Flowchart - terminator, proses, input/output, keputusan |

Ketiga diagram ditulis dalam sintaks **Mermaid** dan dapat dilihat langsung di GitHub/GitLab/VS Code.

---

## 7. Struktur Database

```sql
CREATE TABLE `pendaftaran` (
  `id`             INT(11)      NOT NULL AUTO_INCREMENT,
  `nama_lengkap`   VARCHAR(100) NOT NULL,
  `nisn`           VARCHAR(10)  NOT NULL,   -- UNIQUE, disimpan sebagai teks
  `tempat_lahir`   VARCHAR(50)  NOT NULL,
  `tanggal_lahir`  DATE         NOT NULL,
  `jenis_kelamin`  VARCHAR(20)  NOT NULL,   -- Laki-laki / Perempuan
  `alamat`         TEXT         NOT NULL,
  `asal_sekolah`   VARCHAR(100) NOT NULL,
  `no_hp`          VARCHAR(15)  NOT NULL,
  `jurusan`        VARCHAR(10)  NOT NULL,   -- RPL / TKJ
  `tanggal_daftar` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_nisn` (`nisn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```
# pendaftaran_peserta_didik
