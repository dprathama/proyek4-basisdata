<?php
// $judul dan $menu diisi di tiap halaman sebelum include header ini
if (!isset($judul)) $judul = 'Perpustakaan';
if (!isset($menu))  $menu  = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | Sistem Perpustakaan</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
</head>
<body>

<header class="topbar">
    <div class="wrap">
        <a class="brand" href="<?= BASE_URL ?>/index.php">Perpustakaan</a>
        <nav>
            <a href="<?= BASE_URL ?>/index.php" class="<?= $menu == 'beranda' ? 'aktif' : '' ?>">Beranda</a>
            <a href="<?= BASE_URL ?>/peminjaman/index.php" class="<?= $menu == 'peminjaman' ? 'aktif' : '' ?>">Peminjaman</a>
            <a href="<?= BASE_URL ?>/denda/index.php" class="<?= $menu == 'denda' ? 'aktif' : '' ?>">Denda</a>
            <a href="<?= BASE_URL ?>/buku/index.php" class="<?= $menu == 'buku' ? 'aktif' : '' ?>">Buku</a>
            <a href="<?= BASE_URL ?>/kopi/index.php" class="<?= $menu == 'kopi' ? 'aktif' : '' ?>">Kopi Buku</a>
            <a href="<?= BASE_URL ?>/anggota/index.php" class="<?= $menu == 'anggota' ? 'aktif' : '' ?>">Anggota</a>
            <a href="<?= BASE_URL ?>/petugas/index.php" class="<?= $menu == 'petugas' ? 'aktif' : '' ?>">Petugas</a>
        </nav>
    </div>
</header>

<main class="wrap">

<?php if (isset($_SESSION['pesan'])): ?>
    <div class="notif <?= e($_SESSION['pesan']['jenis']) ?>">
        <?= e($_SESSION['pesan']['teks']) ?>
    </div>
    <?php unset($_SESSION['pesan']); ?>
<?php endif; ?>

<h1><?= e($judul) ?></h1>
