# Flowchart - PPDB SMK PGRI 2 Ponorogo

Menggunakan simbol standar: **terminator** (`([...])`), **proses** (`[...]`),
**input/output** (`[/.../]`), dan **keputusan** (`{...}`).

```mermaid
flowchart TD
    %% ---------- Terminator ----------
    A([MULAI])

    %% ---------- Proses ----------
    B[Buka aplikasi PPDB<br/>index.php]

    %% ---------- Input / Output ----------
    C[/Lihat informasi PPDB:<br/>jadwal, syarat, jurusan/]
    D[Buka formulir pendaftaran<br/>daftar.php]
    E[/Isi form: nama, NISN, tempat & tanggal lahir,<br/>jenis kelamin, alamat, asal sekolah,<br/>no HP, jurusan/]

    %% ---------- Keputusan validasi ----------
    F{Cek kelengkapan &amp; format data<br/>validasi sisi klien form.js}

    %% ---------- Error ----------
    G[/Tampilkan pesan error per field<br/>is-invalid + alert Bootstrap/]
    H[Kembali ke formulir<br/>perbaiki data]

    %% ---------- Keputusan NISN ----------
    I{Cek NISN ke server<br/>cek_nisn.php / proses.php}
    J[/Tampilkan alert<br/>"NISN sudah terdaftar"/]

    %% ---------- Konfirmasi ----------
    K[Tampilkan modal konfirmasi<br/>ringkasan seluruh data]

    %% ---------- Keputusan konfirmasi ----------
    L{Setuju &amp; kirim data?}

    %% ---------- Server ----------
    M[Validasi ulang di server<br/>proses.php]
    N{Valid &amp; NISN belum terdaftar?}
    O[/Tampilkan pesan error<br/>kembali ke formulir/]
    P[INSERT data dengan prepared statement<br/>tabel pendaftaran db_ppdb]
    Q{Insert berhasil?}
    R[/Tampilkan pesan gagal simpan/]

    %% ---------- Hasil ----------
    S[Redirect Post/Redirect/Get<br/>hasil.php?id=insert_id]
    T[/Tampilkan halaman hasil:<br/>Pendaftaran Berhasil + data pendaftar/]
    U([SELESAI])

    %% ---------- Alur ----------
    A --> B --> C --> D --> E --> F
    F -- "Tidak valid" --> G --> H --> E
    F -- "Valid" --> I
    I -- "Sudah terdaftar" --> J --> H
    I -- "Belum terdaftar" --> K --> L
    L -- "Perbaiki Data (batal)" --> H
    L -- "Setuju &amp; Kirim" --> M --> N
    N -- "Tidak valid / duplikat" --> O --> E
    N -- "Valid" --> P --> Q
    Q -- "Gagal" --> R --> E
    Q -- "Berhasil" --> S --> T --> U
```
