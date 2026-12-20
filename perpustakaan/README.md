# Dokumentasi Aplikasi Web - Sistem Manajemen Perpustakaan

Proyek Basis Data (KOM2206) - Fase 4: Implementasi Aplikasi CRUD (PHP + MySQL)

## 1. Proses Bisnis Utama

**Peminjaman dan Pengembalian Buku.**
Petugas mencatat peminjaman buku oleh anggota (mahasiswa/dosen), lalu mencatat
pengembalian beserta kondisi bukunya. Denda keterlambatan dan kerusakan/kehilangan
dihitung otomatis saat pengembalian.

Entitas yang terlibat: Anggota (Mahasiswa/Dosen), Buku, Kopi_Buku, Peminjaman,
Detail_Peminjaman, Pengembalian, Detail_Pengembalian, Denda, dan Petugas.

## 2. Fitur CRUD

| Modul | Create | Read | Update | Delete |
|---|---|---|---|---|
| Peminjaman | Form peminjaman baru (pilih anggota, petugas, buku) | Riwayat peminjaman + cari nama + filter status | Ubah petugas / tanggal pinjam / jatuh tempo; **pengembalian** (update status jadi Dikembalikan) | Hapus / batalkan peminjaman |
| Denda | Dibuat otomatis saat pengembalian | Daftar denda + ringkasan total | Tandai lunas | - |
| Buku | Tambah buku | Daftar + cari judul/pengarang/kategori | Ubah data buku | Hapus buku |
| Kopi Buku | Tambah kopi (bisa banyak sekaligus) | Daftar + filter status | Ubah rak / status | Hapus kopi |
| Anggota | Tambah mahasiswa atau dosen | Daftar + cari nama/NIM/NIDN | Ubah data anggota | Hapus anggota |
| Petugas | Tambah petugas (NIK 16 digit, jabatan, telepon) | Daftar + cari nama/NIK/jabatan | Ubah data petugas | Hapus petugas (ditolak jika tercatat pada transaksi) |

Aturan yang diterapkan (dari Constraint Specification Fase 1):

- Mahasiswa maksimal 3 peminjaman aktif dengan durasi 7 hari, dosen maksimal 5 dengan durasi 14 hari.
  Tanggal jatuh tempo dihitung otomatis dari jenis anggota.
- Status kopi buku: Tersedia -> Dipinjam -> kembali Tersedia, atau Pemeliharaan jika rusak/hilang.
- Denda keterlambatan Rp2.000 per hari. Denda kerusakan/kehilangan berupa ganti rugi dari
  Harga_Pasar buku (rusak ringan 20%, rusak berat 50%, hilang 100%).
- Peminjaman yang lewat jatuh tempo otomatis berstatus Terlambat.

Validasi dan pengaman data:

- Field wajib tidak boleh kosong, format angka/tanggal dicek, NIM/NIDN/ISBN tidak boleh dobel.
- Semua query memakai prepared statement (mysqli).
- Semua tombol hapus memakai konfirmasi `confirm()` dan dikirim lewat POST.
- Data yang masih dipakai tidak bisa dihapus (buku yang punya kopi, anggota yang punya
  riwayat peminjaman, petugas yang tercatat pada transaksi, peminjaman yang masih punya denda belum lunas).
- Proses yang melibatkan beberapa tabel (peminjaman, pengembalian, tambah anggota, hapus)
  memakai transaksi, jadi gagal semua atau berhasil semua.

## 3. Cara Menjalankan

1. Install XAMPP (atau Laragon), lalu jalankan **Apache** dan **MySQL**.
2. Salin folder proyek ini ke `htdocs`, dengan nama folder `perpustakaan`
   (contoh: `C:\xampp\htdocs\perpustakaan`).
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`), pilih tab **Import**, lalu pilih file
   `database/perpustakaan.sql` dan klik **Go**. File ini membuat database `perpustakaan`,
   semua tabel, data contoh, dan index.
4. Cek `config/db.php`. Bawaan XAMPP: host `localhost`, user `root`, password kosong.
   Kalau berbeda, sesuaikan di file itu. Kalau nama folder bukan `perpustakaan`, ubah juga
   `BASE_URL` di file yang sama.
5. Buka `http://localhost/perpustakaan/` di browser.

## 4. Struktur Folder

```
perpustakaan/
  config/
    db.php          koneksi database
    fungsi.php      fungsi bantu (prepared statement, format tanggal/rupiah, dll.)
  layout/
    header.php      navigasi dan notifikasi
    footer.php
  assets/style.css
  buku/             index, create, edit, delete (+ form, validasi)
  anggota/          index, create, edit, delete (+ form, validasi)
  petugas/          index, create, edit, delete (+ form, validasi)
  kopi/             index, create, edit, delete
  peminjaman/       index, create, edit, kembali, delete
  denda/            index, bayar
  database/perpustakaan.sql
  index.php         beranda
```

## 5. Alur Penggunaan Singkat

1. Buka **Beranda** untuk melihat ringkasan dan daftar peminjaman yang terlambat.
2. Menu **Peminjaman** -> **+ Peminjaman Baru** -> pilih peminjam, petugas, dan buku -> Simpan.
3. Saat buku kembali: klik **Kembalikan** pada baris peminjaman -> isi tanggal dan kondisi
   tiap buku -> Simpan. Denda muncul otomatis bila ada.
4. Menu **Denda** -> klik **Tandai Lunas** setelah denda dibayar.
5. Data master (buku, kopi buku, anggota, petugas) dikelola lewat menu masing-masing.

## 6. Screenshot
(C:\Users\HP\OneDrive\Pictures\Screenshots\Screenshot 2026-11-30 014735.png)
(C:\Users\HP\OneDrive\Pictures\Screenshots\Screenshot 2026-11-30 022609.png)
(C:\Users\HP\OneDrive\Pictures\Screenshots\Screenshot 2026-11-30 021910.png)
(C:\Users\HP\OneDrive\Pictures\Screenshots\Screenshot 2026-11-30 014757.png)
(C:\Users\HP\OneDrive\Pictures\Screenshots\Screenshot 2026-11-30 014753.png)
(C:\Users\HP\OneDrive\Pictures\Screenshots\Screenshot 2026-11-30 014749.png)
(C:\Users\HP\OneDrive\Pictures\Screenshots\Screenshot 2026-11-30 014745.png)
(C:\Users\HP\OneDrive\Pictures\Screenshots\Screenshot 2026-11-30 014739.png)