<?php
require_once __DIR__ . '/../config/db.php';

$q = trim($_GET['q'] ?? '');
$cari = '%' . $q . '%';

$daftar = ambil_semua("SELECT ID_Petugas, NIK, Nama_Petugas, Jabatan, No_Telepon
                       FROM Petugas
                       WHERE Nama_Petugas LIKE ? OR NIK LIKE ? OR Jabatan LIKE ?
                       ORDER BY ID_Petugas",
                       'sss', [$cari, $cari, $cari]);

$judul = 'Data Petugas';
$menu  = 'petugas';
require __DIR__ . '/../layout/header.php';
?>

<div class="baris-atas">
    <form method="get" class="filter">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama / NIK / jabatan">
        <button type="submit" class="btn">Cari</button>
        <?php if ($q !== ''): ?>
            <a href="index.php" class="btn abu">Reset</a>
        <?php endif; ?>
    </form>
    <a href="create.php" class="btn hijau">+ Tambah Petugas</a>
</div>

<div class="tabel-scroll">
<table>
    <tr>
        <th class="tengah">ID</th>
        <th>NIK</th>
        <th>Nama</th>
        <th>Jabatan</th>
        <th>No. Telepon</th>
        <th>Aksi</th>
    </tr>
    <?php if (!$daftar): ?>
        <tr><td colspan="6" class="kosong">Data petugas tidak ditemukan.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $p): ?>
    <tr>
        <td class="tengah"><?= $p['ID_Petugas'] ?></td>
        <td><?= e($p['NIK']) ?></td>
        <td><?= e($p['Nama_Petugas']) ?></td>
        <td><?= e($p['Jabatan']) ?></td>
        <td><?= e($p['No_Telepon']) ?></td>
        <td class="aksi">
            <a href="edit.php?id=<?= $p['ID_Petugas'] ?>" class="btn kecil">Edit</a>
            <form method="post" action="delete.php" onsubmit="return confirm('Yakin hapus petugas &quot;<?= e(addslashes($p['Nama_Petugas'])) ?>&quot;?');">
                <input type="hidden" name="id" value="<?= $p['ID_Petugas'] ?>">
                <button type="submit" class="btn kecil merah">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
