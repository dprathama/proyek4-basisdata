<?php
// Validasi input form buku (dipakai create.php dan edit.php)
// mengembalikan array berisi pesan error, kosong kalau semua valid
function validasi_buku($data, $mode) {
    $error = [];

    if ($mode == 'tambah') {
        if ($data['isbn'] === '') {
            $error[] = 'ISBN wajib diisi.';
        } elseif (!ctype_digit($data['isbn']) || strlen($data['isbn']) < 10 || strlen($data['isbn']) > 13) {
            $error[] = 'ISBN harus berupa angka 10 sampai 13 digit.';
        }
    }

    if ($data['judul'] === '')     $error[] = 'Judul wajib diisi.';
    if ($data['pengarang'] === '') $error[] = 'Pengarang wajib diisi.';
    if ($data['penerbit'] === '')  $error[] = 'Penerbit wajib diisi.';
    if ($data['genre'] === '')     $error[] = 'Genre wajib diisi.';
    if ($data['kategori'] === '')  $error[] = 'Kategori wajib diisi.';

    if (mb_strlen($data['judul']) > 200)     $error[] = 'Judul maksimal 200 karakter.';
    if (mb_strlen($data['pengarang']) > 100) $error[] = 'Pengarang maksimal 100 karakter.';
    if (mb_strlen($data['penerbit']) > 100)  $error[] = 'Penerbit maksimal 100 karakter.';
    if (mb_strlen($data['genre']) > 50)      $error[] = 'Genre maksimal 50 karakter.';
    if (mb_strlen($data['kategori']) > 50)   $error[] = 'Kategori maksimal 50 karakter.';

    if ($data['tahun'] === '') {
        $error[] = 'Tahun terbit wajib diisi.';
    } elseif (!ctype_digit($data['tahun']) || (int)$data['tahun'] <= 0 || (int)$data['tahun'] > (int)date('Y') + 1) {
        $error[] = 'Tahun terbit tidak valid.';
    }

    if ($data['harga'] === '') {
        $error[] = 'Harga pasar wajib diisi.';
    } elseif (!is_numeric($data['harga']) || $data['harga'] < 0) {
        $error[] = 'Harga pasar tidak boleh negatif.';
    } elseif ($data['harga'] > 99999999) {
        $error[] = 'Harga pasar terlalu besar.';
    }

    return $error;
}
