# Use Case Diagram - PPDB SMK PGRI 2 Ponorogo

Diagram use case aplikasi Pendaftaran Peserta Didik Baru dengan aktor utama **Calon Siswa**.

## Diagram Utama (sintaks resmi Mermaid 12+)

```mermaid
usecase-beta
direction LR
actor CalonSiswa("Calon Siswa")

systemBoundary PPDB["Aplikasi PPDB SMK PGRI 2 Ponorogo"]
  UC1("Melihat Informasi PPDB")
  UC2("Membuka Formulir Pendaftaran")
  UC3("Mengisi Data Pendaftaran")
  UC4("Memvalidasi Data")
  UC5("Melihat Konfirmasi Data")
  UC6("Mengirim Data Pendaftaran")
  UC7("Melihat Hasil Pendaftaran")
  UC8("Memeriksa Duplikasi NISN")
  UC9("Menyimpan Data ke Database")
end

CalonSiswa --> UC1
CalonSiswa --> UC2
CalonSiswa --> UC3
CalonSiswa --> UC4
CalonSiswa --> UC5
CalonSiswa --> UC6
CalonSiswa --> UC7

UC1 ..> : include UC2
UC2 ..> : include UC3
UC3 ..> : include UC4
UC4 ..> : include UC5
UC5 ..> : include UC6
UC6 ..> : include UC7
UC4 ..> : include UC8
UC6 ..> : include UC9
```

## Diagram Cadangan (kompatibel dengan Mermaid versi lama)

Bila renderer yang digunakan belum mendukung `usecase-beta` (Mermaid < 12),
gunakan diagram setara berikut:

```mermaid
graph LR
    CS(["Calon Siswa<br/>(Aktor)"]):::actor

    subgraph PPDB["Aplikasi PPDB SMK PGRI 2 Ponorogo"]
        UC1(["Melihat Informasi PPDB"])
        UC2(["Membuka Formulir Pendaftaran"])
        UC3(["Mengisi Data Pendaftaran"])
        UC4(["Memvalidasi Data"])
        UC5(["Melihat Konfirmasi Data"])
        UC6(["Mengirim Data Pendaftaran"])
        UC7(["Melihat Hasil Pendaftaran"])
        UC8(["Memeriksa Duplikasi NISN"])
        UC9(["Menyimpan Data ke Database"])
    end

    CS --> UC1
    CS --> UC2
    CS --> UC3
    CS --> UC4
    CS --> UC5
    CS --> UC6
    CS --> UC7

    UC1 -.-> UC2
    UC2 -.-> UC3
    UC3 -.-> UC4
    UC4 -.-> UC5
    UC5 -.-> UC6
    UC6 -.-> UC7
    UC4 -.-> UC8
    UC6 -.-> UC9

    classDef actor fill:#eef2ff,stroke:#4f46e5,stroke-width:2px,color:#3730a3
    classDef uc fill:#ffffff,stroke:#14b8a6,stroke-width:1.5px,color:#0f172a
    class UC1,UC2,UC3,UC4,UC5,UC6,UC7,UC8,UC9 uc
```

> Garis `-.->` melambangkan relasi **`<<include>>`** antar use case.

## Deskripsi Singkat

| No | Use Case | Aktor | Keterangan |
|----|----------|-------|------------|
| 1 | Melihat Informasi PPDB | Calon Siswa | Membuka `index.php` (jadwal, syarat, jurusan) |
| 2 | Membuka Formulir Pendaftaran | Calon Siswa | Membuka `daftar.php` |
| 3 | Mengisi Data Pendaftaran | Calon Siswa | Mengisi 9 field wajib pada formulir |
| 4 | Memvalidasi Data | Calon Siswa + Sistem | Validasi klien (`form.js`) dan server (`proses.php`) |
| 5 | Melihat Konfirmasi Data | Calon Siswa | Modal Bootstrap berisi ringkasan data |
| 6 | Mengirim Data Pendaftaran | Calon Siswa | Tombol *Setuju & Kirim* -> POST `proses.php` |
| 7 | Melihat Hasil Pendaftaran | Calon Siswa | `hasil.php?id=...` menampilkan data tersimpan |
| 8 | Memeriksa Duplikasi NISN | Sistem | `cek_nisn.php` (AJAX) + cek sebelum INSERT |
| 9 | Menyimpan Data ke Database | Sistem | Prepared statement INSERT ke tabel `pendaftaran` |
