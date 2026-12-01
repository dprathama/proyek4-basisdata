<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/denda/index.php');
}

$id = (int)($_POST['id'] ?? 0);

$denda = ambil_satu('SELECT ID_Denda, Status_Pembayaran FROM Denda WHERE ID_Denda = ?', 'i', [$id]);
if (!$denda) {
    set_pesan('Data denda tidak ditemukan.', 'gagal');
    redirect('/denda/index.php');
}

if ($denda['Status_Pembayaran'] == 'Lunas') {
    set_pesan('Denda #' . $id . ' sudah berstatus lunas.', 'gagal');
    redirect('/denda/index.php');
}

try {
    jalankan("UPDATE Denda SET Status_Pembayaran = 'Lunas' WHERE ID_Denda = ?", 'i', [$id]);
    set_pesan('Denda #' . $id . ' ditandai lunas.');
} catch (mysqli_sql_exception $ex) {
    set_pesan('Gagal mengubah status denda: ' . $ex->getMessage(), 'gagal');
}

redirect('/denda/index.php');
