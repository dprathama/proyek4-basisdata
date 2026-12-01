<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/validasi.php';

$id = (int)($_GET['id'] ?? 0);

// ambil data lama (gabungan Anggota + Mahasiswa/Dosen)
$anggota = ambil_satu("SELECT a.ID_Anggota, a.Nama_Anggota,
                              CASE WHEN m.ID_Anggota IS NOT NULL THEN 'Mahasiswa'
                                   WHEN d.ID_Anggota IS NOT NULL THEN 'Dosen'
                                   ELSE '' END AS tipe,
                              COALESCE(m.NIM, d.NIDN) AS nomor_induk,
                              COALESCE(m.Program_Studi, d.Fakultas) AS unit
                       FROM Anggota a
                       LEFT JOIN Mahasiswa m ON a.ID_Anggota = m.ID_Anggota
                       LEFT JOIN Dosen d ON a.ID_Anggota = d.ID_Anggota
                       WHERE a.ID_Anggota = ?", 'i', [$id]);

if (!$anggota || $anggota['tipe'] === '') {
    set_pesan('Data anggota tidak ditemukan.', 'gagal');
    redirect('/anggota/index.php');
}

$data = [
    'nama'        => $anggota['Nama_Anggota'],
    'tipe'        => $anggota['tipe'],
    'nomor_induk' => $anggota['nomor_induk'],
    'unit'        => $anggota['unit'],
];
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['nama']        = trim($_POST['nama'] ?? '');
    $data['nomor_induk'] = trim($_POST['nomor_induk'] ?? '');
    $data['unit']        = trim($_POST['unit'] ?? '');
    // $data['tipe'] sengaja tidak diambil dari form, tetap pakai yang dari database

    $error = validasi_anggota($data, $id);

    if (!$error) {
        $koneksi->begin_transaction();
        try {
            jalankan('UPDATE Anggota SET Nama_Anggota = ? WHERE ID_Anggota = ?', 'si', [$data['nama'], $id]);

            if ($data['tipe'] == 'Dosen') {
                jalankan('UPDATE Dosen SET NIDN = ?, Fakultas = ? WHERE ID_Anggota = ?',
                         'ssi', [$data['nomor_induk'], $data['unit'], $id]);
            } else {
                jalankan('UPDATE Mahasiswa SET NIM = ?, Program_Studi = ? WHERE ID_Anggota = ?',
                         'ssi', [$data['nomor_induk'], $data['unit'], $id]);
            }

            $koneksi->commit();
            set_pesan('Data anggota berhasil diubah.');
            redirect('/anggota/index.php');
        } catch (mysqli_sql_exception $ex) {
            $koneksi->rollback();
            $error[] = 'Gagal menyimpan perubahan: ' . $ex->getMessage();
        }
    }
}

$judul = 'Ubah Data Anggota';
$menu  = 'anggota';
$mode  = 'ubah';
$aksi  = 'edit.php?id=' . $id;
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/form.php';
require __DIR__ . '/../layout/footer.php';
