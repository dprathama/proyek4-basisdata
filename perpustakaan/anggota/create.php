<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/validasi.php';

$data = ['nama' => '', 'tipe' => 'Mahasiswa', 'nomor_induk' => '', 'unit' => ''];
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $kolom => $nilai) {
        $data[$kolom] = trim($_POST[$kolom] ?? '');
    }

    $error = validasi_anggota($data);

    if (!$error) {
        // simpan ke Anggota dulu, lalu ke Mahasiswa/Dosen, harus dua-duanya berhasil
        $koneksi->begin_transaction();
        try {
            jalankan('INSERT INTO Anggota (Nama_Anggota) VALUES (?)', 's', [$data['nama']]);
            $id_baru = $koneksi->insert_id;

            if ($data['tipe'] == 'Dosen') {
                jalankan('INSERT INTO Dosen (ID_Anggota, NIDN, Fakultas) VALUES (?, ?, ?)',
                         'iss', [$id_baru, $data['nomor_induk'], $data['unit']]);
            } else {
                jalankan('INSERT INTO Mahasiswa (ID_Anggota, NIM, Program_Studi) VALUES (?, ?, ?)',
                         'iss', [$id_baru, $data['nomor_induk'], $data['unit']]);
            }

            $koneksi->commit();
            set_pesan('Anggota "' . $data['nama'] . '" berhasil ditambahkan.');
            redirect('/anggota/index.php');
        } catch (mysqli_sql_exception $ex) {
            $koneksi->rollback();
            $error[] = 'Gagal menyimpan data: ' . $ex->getMessage();
        }
    }
}

$judul = 'Tambah Anggota';
$menu  = 'anggota';
$mode  = 'tambah';
$aksi  = 'create.php';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/form.php';
require __DIR__ . '/../layout/footer.php';
