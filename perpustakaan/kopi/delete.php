<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/kopi/index.php');
}

$id = (int)($_POST['id'] ?? 0);

$kopi = ambil_satu('SELECT ID_Kopi, Status FROM Kopi_Buku WHERE ID_Kopi = ?', 'i', [$id]);
if (!$kopi) {
    set_pesan('Data kopi buku tidak ditemukan.', 'gagal');
    redirect('/kopi/index.php');
}

if ($kopi['Status'] == 'Dipinjam') {
    set_pesan('Kopi buku #' . $id . ' sedang dipinjam, tidak bisa dihapus.', 'gagal');
    redirect('/kopi/index.php');
}

// kalau pernah muncul di transaksi, jangan dihapus supaya riwayat tetap utuh
$pernah_pinjam = ambil_satu('SELECT COUNT(*) AS n FROM Detail_Peminjaman WHERE ID_Kopi = ?', 'i', [$id])['n'];
if ($pernah_pinjam > 0) {
    set_pesan('Kopi buku #' . $id . ' tidak bisa dihapus karena sudah punya riwayat peminjaman. Ubah statusnya jadi Pemeliharaan kalau tidak dipakai lagi.', 'gagal');
    redirect('/kopi/index.php');
}

try {
    jalankan('DELETE FROM Kopi_Buku WHERE ID_Kopi = ?', 'i', [$id]);
    set_pesan('Kopi buku #' . $id . ' berhasil dihapus.');
} catch (mysqli_sql_exception $ex) {
    set_pesan('Gagal menghapus kopi buku: ' . $ex->getMessage(), 'gagal');
}

redirect('/kopi/index.php');
