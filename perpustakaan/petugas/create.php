<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/validasi.php';

$data = ['nik' => '', 'nama' => '', 'jabatan' => '', 'telepon' => ''];
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $kolom => $nilai) {
        $data[$kolom] = trim($_POST[$kolom] ?? '');
    }

    $error = validasi_petugas($data);

    if (!$error) {
        try {
            jalankan('INSERT INTO Petugas (NIK, Nama_Petugas, Jabatan, No_Telepon) VALUES (?, ?, ?, ?)',
                     'ssss', [$data['nik'], $data['nama'], $data['jabatan'], $data['telepon']]);
            set_pesan('Petugas "' . $data['nama'] . '" berhasil ditambahkan.');
            redirect('/petugas/index.php');
        } catch (mysqli_sql_exception $ex) {
            $error[] = 'Gagal menyimpan data: ' . $ex->getMessage();
        }
    }
}

$judul = 'Tambah Petugas';
$menu  = 'petugas';
$mode  = 'tambah';
$aksi  = 'create.php';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/form.php';
require __DIR__ . '/../layout/footer.php';
