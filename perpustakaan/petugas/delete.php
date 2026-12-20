<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/petugas/index.php');
}

$id = (int)($_POST['id'] ?? 0);

$petugas = ambil_satu('SELECT Nama_Petugas FROM Petugas WHERE ID_Petugas = ?', 'i', [$id]);
if (!$petugas) {
    set_pesan('Data petugas tidak ditemukan.', 'gagal');
    redirect('/petugas/index.php');
}

// petugas yang pernah memproses peminjaman, pengembalian, atau denda tidak boleh dihapus (FK)
$jumlah = ambil_satu('SELECT (SELECT COUNT(*) FROM Peminjaman  WHERE ID_Petugas = ?)
                           + (SELECT COUNT(*) FROM Pengembalian WHERE ID_Petugas = ?)
                           + (SELECT COUNT(*) FROM Denda        WHERE ID_Petugas = ?) AS n',
                     'iii', [$id, $id, $id])['n'];
if ($jumlah > 0) {
    set_pesan('Petugas "' . $petugas['Nama_Petugas'] . '" tidak bisa dihapus karena tercatat pada ' . $jumlah . ' transaksi.', 'gagal');
    redirect('/petugas/index.php');
}

try {
    jalankan('DELETE FROM Petugas WHERE ID_Petugas = ?', 'i', [$id]);
    set_pesan('Petugas "' . $petugas['Nama_Petugas'] . '" berhasil dihapus.');
} catch (mysqli_sql_exception $ex) {
    set_pesan('Gagal menghapus petugas: ' . $ex->getMessage(), 'gagal');
}

redirect('/petugas/index.php');
