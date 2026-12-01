<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/validasi.php';

$isbn = trim($_GET['isbn'] ?? '');

// ambil data lama
$buku = ambil_satu('SELECT * FROM Buku WHERE ISBN = ?', 's', [$isbn]);
if (!$buku) {
    set_pesan('Data buku tidak ditemukan.', 'gagal');
    redirect('/buku/index.php');
}

$data = [
    'isbn'      => $buku['ISBN'],
    'judul'     => $buku['Judul'],
    'pengarang' => $buku['Pengarang'],
    'penerbit'  => $buku['Penerbit'],
    'tahun'     => $buku['Tahun_Terbit'],
    'genre'     => $buku['Genre'],
    'kategori'  => $buku['Kategori'],
    'harga'     => (float)$buku['Harga_Pasar'],
];
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $kolom => $nilai) {
        if ($kolom == 'isbn') continue; // ISBN tidak boleh diubah
        $data[$kolom] = trim($_POST[$kolom] ?? '');
    }

    $error = validasi_buku($data, 'ubah');

    if (!$error) {
        try {
            jalankan('UPDATE Buku SET Judul = ?, Pengarang = ?, Penerbit = ?, Tahun_Terbit = ?,
                             Genre = ?, Kategori = ?, Harga_Pasar = ?
                      WHERE ISBN = ?',
                     'sssissds',
                     [$data['judul'], $data['pengarang'], $data['penerbit'], (int)$data['tahun'],
                      $data['genre'], $data['kategori'], (float)$data['harga'], $isbn]);
            set_pesan('Data buku berhasil diubah.');
            redirect('/buku/index.php');
        } catch (mysqli_sql_exception $ex) {
            $error[] = 'Gagal menyimpan perubahan: ' . $ex->getMessage();
        }
    }
}

$judul = 'Ubah Data Buku';
$menu  = 'buku';
$mode  = 'ubah';
$aksi  = 'edit.php?isbn=' . urlencode($isbn);
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/form.php';
require __DIR__ . '/../layout/footer.php';
