<?php
require_once __DIR__ . '/../config/db.php';

// hapus hanya lewat POST (dari tombol di daftar buku)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/buku/index.php');
}

$isbn = trim($_POST['isbn'] ?? '');

$buku = ambil_satu('SELECT Judul FROM Buku WHERE ISBN = ?', 's', [$isbn]);
if (!$buku) {
    set_pesan('Data buku tidak ditemukan.', 'gagal');
    redirect('/buku/index.php');
}

// buku yang masih punya kopi tidak boleh dihapus (ada relasi FK ke Kopi_Buku)
$jumlah_kopi = ambil_satu('SELECT COUNT(*) AS n FROM Kopi_Buku WHERE ISBN = ?', 's', [$isbn])['n'];
if ($jumlah_kopi > 0) {
    set_pesan('Buku "' . $buku['Judul'] . '" tidak bisa dihapus karena masih punya ' . $jumlah_kopi . ' kopi buku.', 'gagal');
    redirect('/buku/index.php');
}

try {
    jalankan('DELETE FROM Buku WHERE ISBN = ?', 's', [$isbn]);
    set_pesan('Buku "' . $buku['Judul'] . '" berhasil dihapus.');
} catch (mysqli_sql_exception $ex) {
    set_pesan('Gagal menghapus buku: ' . $ex->getMessage(), 'gagal');
}

redirect('/buku/index.php');
