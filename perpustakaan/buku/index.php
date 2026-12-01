<?php
require_once __DIR__ . '/../config/db.php';

$q = trim($_GET['q'] ?? '');
$cari = '%' . $q . '%';

$daftar = ambil_semua("SELECT b.ISBN, b.Judul, b.Pengarang, b.Penerbit, b.Tahun_Terbit, b.Genre, b.Kategori, b.Harga_Pasar,
                              COUNT(k.ID_Kopi) AS total_kopi,
                              SUM(CASE WHEN k.Status = 'Tersedia' THEN 1 ELSE 0 END) AS tersedia
                       FROM Buku b
                       LEFT JOIN Kopi_Buku k ON b.ISBN = k.ISBN
                       WHERE b.Judul LIKE ? OR b.Pengarang LIKE ? OR b.Kategori LIKE ?
                       GROUP BY b.ISBN, b.Judul, b.Pengarang, b.Penerbit, b.Tahun_Terbit, b.Genre, b.Kategori, b.Harga_Pasar
                       ORDER BY b.Judul",
                       'sss', [$cari, $cari, $cari]);

$judul = 'Data Buku';
$menu  = 'buku';
require __DIR__ . '/../layout/header.php';
?>

<div class="baris-atas">
    <form method="get" class="filter">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari judul / pengarang / kategori">
        <button type="submit" class="btn">Cari</button>
        <?php if ($q !== ''): ?>
            <a href="index.php" class="btn abu">Reset</a>
        <?php endif; ?>
    </form>
    <a href="create.php" class="btn hijau">+ Tambah Buku</a>
</div>

<div class="tabel-scroll">
<table>
    <tr>
        <th>ISBN</th>
        <th>Judul</th>
        <th>Pengarang</th>
        <th>Penerbit</th>
        <th class="tengah">Tahun</th>
        <th>Kategori</th>
        <th class="kanan">Harga Pasar</th>
        <th class="tengah">Kopi (tersedia/total)</th>
        <th>Aksi</th>
    </tr>
    <?php if (!$daftar): ?>
        <tr><td colspan="9" class="kosong">Data buku tidak ditemukan.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $b): ?>
    <tr>
        <td><?= e($b['ISBN']) ?></td>
        <td><?= e($b['Judul']) ?></td>
        <td><?= e($b['Pengarang']) ?></td>
        <td><?= e($b['Penerbit']) ?></td>
        <td class="tengah"><?= $b['Tahun_Terbit'] ?></td>
        <td><?= e($b['Kategori']) ?></td>
        <td class="kanan"><?= rupiah($b['Harga_Pasar']) ?></td>
        <td class="tengah"><?= (int)$b['tersedia'] ?> / <?= $b['total_kopi'] ?></td>
        <td class="aksi">
            <a href="edit.php?isbn=<?= urlencode($b['ISBN']) ?>" class="btn kecil">Edit</a>
            <form method="post" action="delete.php" onsubmit="return confirm('Yakin hapus buku &quot;<?= e(addslashes($b['Judul'])) ?>&quot;?');">
                <input type="hidden" name="isbn" value="<?= e($b['ISBN']) ?>">
                <button type="submit" class="btn kecil merah">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
