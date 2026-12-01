<?php
// Fungsi-fungsi bantu, di-include otomatis lewat config/db.php

// aturan dari Fase 1
define('DENDA_PER_HARI', 2000);

// persentase ganti rugi dari Harga_Pasar buku
define('GANTI_RUGI_RUSAK_RINGAN', 0.20);
define('GANTI_RUGI_RUSAK_BERAT', 0.50);
define('GANTI_RUGI_HILANG', 1.00);

// biar aman dari XSS waktu menampilkan data
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

function tgl_indo($tgl) {
    if (!$tgl) return '-';
    return date('d-m-Y', strtotime($tgl));
}

// cek format tanggal YYYY-MM-DD dan tanggalnya benar-benar ada
function tanggal_valid($tgl) {
    $d = DateTime::createFromFormat('Y-m-d', $tgl);
    return $d && $d->format('Y-m-d') === $tgl;
}

// jalankan prepared statement
// contoh: jalankan('UPDATE Buku SET Judul = ? WHERE ISBN = ?', 'ss', [$judul, $isbn]);
function jalankan($sql, $tipe = '', $params = []) {
    global $koneksi;
    $stmt = $koneksi->prepare($sql);
    if ($tipe !== '') {
        $stmt->bind_param($tipe, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

// ambil semua baris hasil SELECT
function ambil_semua($sql, $tipe = '', $params = []) {
    $stmt = jalankan($sql, $tipe, $params);
    $hasil = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $hasil;
}

// ambil satu baris saja (null kalau tidak ada)
function ambil_satu($sql, $tipe = '', $params = []) {
    $hasil = ambil_semua($sql, $tipe, $params);
    return $hasil ? $hasil[0] : null;
}

// pesan notifikasi yang tampil sekali setelah redirect
function set_pesan($teks, $jenis = 'sukses') {
    $_SESSION['pesan'] = ['jenis' => $jenis, 'teks' => $teks];
}

function redirect($url) {
    header('Location: ' . BASE_URL . $url);
    exit;
}

// Peminjaman yang sudah lewat jatuh tempo dan belum dikembalikan
// statusnya diubah jadi 'Terlambat'
function perbarui_status_terlambat() {
    global $koneksi;
    $koneksi->query("UPDATE Peminjaman SET Status_Peminjaman = 'Terlambat'
                     WHERE Status_Peminjaman = 'Dipinjam' AND Tgl_Jatuh_Tempo < CURDATE()");
}

// Aturan peminjaman menurut jenis anggota (Constraint Specification Fase 1)
// Mahasiswa: maks 3 pinjaman aktif, 7 hari. Dosen: maks 5 pinjaman aktif, 14 hari.
function aturan_anggota($id_anggota) {
    $mhs = ambil_satu('SELECT ID_Anggota FROM Mahasiswa WHERE ID_Anggota = ?', 'i', [$id_anggota]);
    if ($mhs) {
        return ['tipe' => 'Mahasiswa', 'durasi' => 7, 'batas' => 3];
    }
    $dsn = ambil_satu('SELECT ID_Anggota FROM Dosen WHERE ID_Anggota = ?', 'i', [$id_anggota]);
    if ($dsn) {
        return ['tipe' => 'Dosen', 'durasi' => 14, 'batas' => 5];
    }
    return null;
}

// selisih hari antara jatuh tempo dan tanggal kembali (0 kalau tidak telat)
function hitung_hari_terlambat($jatuh_tempo, $tgl_kembali) {
    $selisih = (new DateTime($jatuh_tempo))->diff(new DateTime($tgl_kembali));
    return $selisih->invert ? 0 : (int)$selisih->days;
}
