<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/validasi.php';

$data = [
    'isbn' => '', 'judul' => '', 'pengarang' => '', 'penerbit' => '',
    'tahun' => '', 'genre' => '', 'kategori' => '', 'harga' => ''
];
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $kolom => $nilai) {
        $data[$kolom] = trim($_POST[$kolom] ?? '');
    }

    $error = validasi_buku($data, 'tambah');

    // cek ISBN belum dipakai
    if (!$error) {
        $sudah_ada = ambil_satu('SELECT ISBN FROM Buku WHERE ISBN = ?', 's', [$data['isbn']]);
        if ($sudah_ada) {
            $error[] = 'ISBN ' . $data['isbn'] . ' sudah terdaftar.';
        }
    }

    if (!$error) {
        try {
            jalankan('INSERT INTO Buku (ISBN, Judul, Pengarang, Penerbit, Tahun_Terbit, Genre, Kategori, Harga_Pasar)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                     'ssssissd',
                     [$data['isbn'], $data['judul'], $data['pengarang'], $data['penerbit'],
                      (int)$data['tahun'], $data['genre'], $data['kategori'], (float)$data['harga']]);
            set_pesan('Buku "' . $data['judul'] . '" berhasil ditambahkan.');
            redirect('/buku/index.php');
        } catch (mysqli_sql_exception $ex) {
            $error[] = 'Gagal menyimpan data: ' . $ex->getMessage();
        }
    }
}

$judul = 'Tambah Buku';
$menu  = 'buku';
$mode  = 'tambah';
$aksi  = 'create.php';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/form.php';
require __DIR__ . '/../layout/footer.php';
