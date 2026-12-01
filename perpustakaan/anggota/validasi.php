<?php
// Validasi form anggota. $id_anggota diisi 0 kalau tambah data baru,
// diisi ID-nya kalau edit (supaya NIM/NIDN milik sendiri tidak dianggap duplikat)
function validasi_anggota($data, $id_anggota = 0) {
    $error = [];

    if ($data['nama'] === '') {
        $error[] = 'Nama anggota wajib diisi.';
    } elseif (mb_strlen($data['nama']) > 100) {
        $error[] = 'Nama maksimal 100 karakter.';
    }

    if (!in_array($data['tipe'], ['Mahasiswa', 'Dosen'])) {
        $error[] = 'Jenis anggota tidak valid.';
        return $error;
    }

    $dosen = ($data['tipe'] == 'Dosen');
    $nama_induk = $dosen ? 'NIDN' : 'NIM';
    $nama_unit  = $dosen ? 'Fakultas' : 'Program Studi';
    $maks_induk = $dosen ? 10 : 15;

    if ($data['nomor_induk'] === '') {
        $error[] = $nama_induk . ' wajib diisi.';
    } elseif (mb_strlen($data['nomor_induk']) > $maks_induk) {
        $error[] = $nama_induk . ' maksimal ' . $maks_induk . ' karakter.';
    } else {
        // cek tidak boleh sama dengan anggota lain
        if ($dosen) {
            $dobel = ambil_satu('SELECT ID_Anggota FROM Dosen WHERE NIDN = ? AND ID_Anggota <> ?',
                                'si', [$data['nomor_induk'], $id_anggota]);
        } else {
            $dobel = ambil_satu('SELECT ID_Anggota FROM Mahasiswa WHERE NIM = ? AND ID_Anggota <> ?',
                                'si', [$data['nomor_induk'], $id_anggota]);
        }
        if ($dobel) {
            $error[] = $nama_induk . ' ' . $data['nomor_induk'] . ' sudah dipakai anggota lain.';
        }
    }

    if ($data['unit'] === '') {
        $error[] = $nama_unit . ' wajib diisi.';
    } elseif (mb_strlen($data['unit']) > 100) {
        $error[] = $nama_unit . ' maksimal 100 karakter.';
    }

    return $error;
}
