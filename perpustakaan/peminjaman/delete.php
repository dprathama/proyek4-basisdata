<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/peminjaman/index.php');
}

$id = (int)($_POST['id'] ?? 0);

$pinjam = ambil_satu('SELECT ID_Peminjaman, Status_Peminjaman FROM Peminjaman WHERE ID_Peminjaman = ?', 'i', [$id]);
if (!$pinjam) {
    set_pesan('Data peminjaman tidak ditemukan.', 'gagal');
    redirect('/peminjaman/index.php');
}

$pengembalian = ambil_satu('SELECT ID_Pengembalian FROM Pengembalian WHERE ID_Peminjaman = ?', 'i', [$id]);

// kalau masih ada denda yang belum lunas, data jangan dihapus dulu
if ($pengembalian) {
    $denda_belum = ambil_satu("SELECT COUNT(*) AS n FROM Denda WHERE ID_Pengembalian = ? AND Status_Pembayaran = 'Belum Lunas'",
                              'i', [$pengembalian['ID_Pengembalian']])['n'];
    if ($denda_belum > 0) {
        set_pesan('Peminjaman #' . $id . ' tidak bisa dihapus karena masih ada ' . $denda_belum . ' denda yang belum lunas.', 'gagal');
        redirect('/peminjaman/index.php');
    }
}

// hapus dari tabel anak ke tabel induk supaya tidak melanggar foreign key
$koneksi->begin_transaction();
try {
    if ($pengembalian) {
        $id_pg = $pengembalian['ID_Pengembalian'];
        jalankan('DELETE FROM Denda WHERE ID_Pengembalian = ?', 'i', [$id_pg]);
        jalankan('DELETE FROM Detail_Pengembalian WHERE ID_Pengembalian = ?', 'i', [$id_pg]);
        jalankan('DELETE FROM Pengembalian WHERE ID_Pengembalian = ?', 'i', [$id_pg]);
    } else {
        // peminjaman masih aktif (dibatalkan): kopi buku dikembalikan jadi Tersedia
        jalankan("UPDATE Kopi_Buku SET Status = 'Tersedia'
                  WHERE Status = 'Dipinjam'
                    AND ID_Kopi IN (SELECT ID_Kopi FROM Detail_Peminjaman WHERE ID_Peminjaman = ?)",
                 'i', [$id]);
    }

    jalankan('DELETE FROM Detail_Peminjaman WHERE ID_Peminjaman = ?', 'i', [$id]);
    jalankan('DELETE FROM Peminjaman WHERE ID_Peminjaman = ?', 'i', [$id]);

    $koneksi->commit();
    set_pesan('Data peminjaman #' . $id . ' berhasil dihapus.');
} catch (mysqli_sql_exception $ex) {
    $koneksi->rollback();
    set_pesan('Gagal menghapus peminjaman: ' . $ex->getMessage(), 'gagal');
}

redirect('/peminjaman/index.php');
