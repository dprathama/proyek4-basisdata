<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/anggota/index.php');
}

$id = (int)($_POST['id'] ?? 0);

$anggota = ambil_satu('SELECT Nama_Anggota FROM Anggota WHERE ID_Anggota = ?', 'i', [$id]);
if (!$anggota) {
    set_pesan('Data anggota tidak ditemukan.', 'gagal');
    redirect('/anggota/index.php');
}

// anggota yang punya riwayat peminjaman tidak boleh dihapus (FK dari Peminjaman)
$jumlah = ambil_satu('SELECT COUNT(*) AS n FROM Peminjaman WHERE ID_Anggota = ?', 'i', [$id])['n'];
if ($jumlah > 0) {
    set_pesan('Anggota "' . $anggota['Nama_Anggota'] . '" tidak bisa dihapus karena punya ' . $jumlah . ' riwayat peminjaman.', 'gagal');
    redirect('/anggota/index.php');
}

// hapus dari tabel subclass dulu, baru dari Anggota
$koneksi->begin_transaction();
try {
    jalankan('DELETE FROM Mahasiswa WHERE ID_Anggota = ?', 'i', [$id]);
    jalankan('DELETE FROM Dosen WHERE ID_Anggota = ?', 'i', [$id]);
    jalankan('DELETE FROM Anggota WHERE ID_Anggota = ?', 'i', [$id]);
    $koneksi->commit();
    set_pesan('Anggota "' . $anggota['Nama_Anggota'] . '" berhasil dihapus.');
} catch (mysqli_sql_exception $ex) {
    $koneksi->rollback();
    set_pesan('Gagal menghapus anggota: ' . $ex->getMessage(), 'gagal');
}

redirect('/anggota/index.php');
