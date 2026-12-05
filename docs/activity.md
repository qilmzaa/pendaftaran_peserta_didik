# Activity Diagram - PPDB SMK PGRI 2 Ponorogo

Alur kegiatan dari membuka halaman utama hingga hasil pendaftaran,
termasuk percabangan data tidak valid dan pembatalan konfirmasi.

```mermaid
flowchart TD
    Start([Mulai]) --> Buka[Buka Aplikasi / index.php]
    Buka --> LihatInfo[Melihat Informasi PPDB]
    LihatInfo --> BukaForm[Membuka Formulir daftar.php]
    BukaForm --> IsiForm[Mengisi Data Pendaftaran]

    IsiForm --> Submit[Kirim / Tekan Tombol Daftar]
    Submit --> ValKlien{Validasi Sisi Klien?<br/>form.js}

    ValKlien -- "Tidak valid" --> ErrKlien[Tampilkan Pesan Error<br/>field is-invalid + alert]
    ErrKlien --> IsiForm

    ValKlien -- "Valid" --> CekNisn[Cek NISN ke Server<br/>fetch cek_nisn.php]
    CekNisn -- "NISN sudah terdaftar" --> ErrNisn[Tampilkan Alert<br/>NISN sudah terdaftar]
    ErrNisn --> IsiForm

    CekNisn -- "NISN tersedia" --> Modal[Tampilkan Modal Konfirmasi<br/>ringkasan seluruh data]

    Modal --> Keputusan{Setuju Kirim?}
    Keputusan -- "Perbaiki Data (batal)" --> IsiForm
    Keputusan -- "Setuju & Kirim" --> ValServer[Validasi Ulang Sisi Server<br/>proses.php]

    ValServer -- "Data tidak valid" --> ErrServer[Kembali ke Formulir<br/>+ pesan error dari server]
    ErrServer --> IsiForm

    ValServer -- "Valid" --> Duplikat{NISN Duplikat?<br/>SELECT + error 1062}
    Duplikat -- "Ya" --> ErrDup[Tolak: NISN sudah terdaftar]
    ErrDup --> IsiForm

    Duplikat -- "Tidak" --> Simpan[INSERT Prepared Statement<br/>tabel pendaftaran]
    Simpan --> Redirect[Redirect Post/Redirect/Get<br/>hasil.php?id=insert_id]

    Redirect --> Tampil[Tampilkan Halaman Hasil<br/>Pendaftaran Berhasil + data tersimpan]
    Tampil --> Pilih{Aksi Pengguna}
    Pilih -- "Daftar Lagi" --> BukaForm
    Pilih -- "Kembali ke Beranda" --> Buka
    Pilih -- "Selesai" --> End([Selesai])
```
