<?php
// Validasi form petugas. $id_petugas diisi 0 kalau tambah data baru,
// diisi ID-nya kalau edit (supaya NIK milik sendiri tidak dianggap duplikat)
function validasi_petugas($data, $id_petugas = 0) {
    $error = [];

    if ($data['nik'] === '') {
        $error[] = 'NIK wajib diisi.';
    } elseif (!preg_match('/^[0-9]{16}$/', $data['nik'])) {
        $error[] = 'NIK harus 16 digit angka.';
    } else {
        $dobel = ambil_satu('SELECT ID_Petugas FROM Petugas WHERE NIK = ? AND ID_Petugas <> ?',
                            'si', [$data['nik'], $id_petugas]);
        if ($dobel) {
            $error[] = 'NIK ' . $data['nik'] . ' sudah dipakai petugas lain.';
        }
    }

    if ($data['nama'] === '') {
        $error[] = 'Nama petugas wajib diisi.';
    } elseif (mb_strlen($data['nama']) > 100) {
        $error[] = 'Nama maksimal 100 karakter.';
    }

    if ($data['jabatan'] === '') {
        $error[] = 'Jabatan wajib diisi.';
    } elseif (mb_strlen($data['jabatan']) > 50) {
        $error[] = 'Jabatan maksimal 50 karakter.';
    }

    if ($data['telepon'] === '') {
        $error[] = 'No. telepon wajib diisi.';
    } elseif (!preg_match('/^\+?[0-9]{8,14}$/', $data['telepon'])) {
        $error[] = 'No. telepon hanya boleh angka (boleh diawali +), 8 sampai 14 digit.';
    }

    return $error;
}
