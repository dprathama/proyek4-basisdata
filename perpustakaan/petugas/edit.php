<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/validasi.php';

$id = (int)($_GET['id'] ?? 0);

$petugas = ambil_satu('SELECT ID_Petugas, NIK, Nama_Petugas, Jabatan, No_Telepon FROM Petugas WHERE ID_Petugas = ?',
                      'i', [$id]);
if (!$petugas) {
    set_pesan('Data petugas tidak ditemukan.', 'gagal');
    redirect('/petugas/index.php');
}

$data = [
    'nik'     => $petugas['NIK'],
    'nama'    => $petugas['Nama_Petugas'],
    'jabatan' => $petugas['Jabatan'],
    'telepon' => $petugas['No_Telepon'],
];
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $kolom => $nilai) {
        $data[$kolom] = trim($_POST[$kolom] ?? '');
    }

    $error = validasi_petugas($data, $id);

    if (!$error) {
        try {
            jalankan('UPDATE Petugas SET NIK = ?, Nama_Petugas = ?, Jabatan = ?, No_Telepon = ? WHERE ID_Petugas = ?',
                     'ssssi', [$data['nik'], $data['nama'], $data['jabatan'], $data['telepon'], $id]);
            set_pesan('Data petugas berhasil diubah.');
            redirect('/petugas/index.php');
        } catch (mysqli_sql_exception $ex) {
            $error[] = 'Gagal menyimpan perubahan: ' . $ex->getMessage();
        }
    }
}

$judul = 'Ubah Data Petugas';
$menu  = 'petugas';
$mode  = 'ubah';
$aksi  = 'edit.php?id=' . $id;
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/form.php';
require __DIR__ . '/../layout/footer.php';
