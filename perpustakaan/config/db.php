<?php
// Konfigurasi koneksi database
// Sesuaikan dengan setting MySQL di komputer masing-masing
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'perpustakaan';

// Nama folder proyek di htdocs (tanpa slash di akhir)
// kalau foldernya diganti namanya, ubah juga di sini
define('BASE_URL', '/perpustakaan');

// supaya error mysqli jadi exception dan bisa ditangkap pakai try-catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($host, $user, $pass, $db);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    die('Koneksi database gagal: ' . $ex->getMessage());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/fungsi.php';
