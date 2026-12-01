<?php
require_once __DIR__ . '/../config/db.php';

$q = trim($_GET['q'] ?? '');
$cari = '%' . $q . '%';

// anggota bisa Mahasiswa atau Dosen, jadi dua-duanya di-LEFT JOIN
$daftar = ambil_semua("SELECT a.ID_Anggota, a.Nama_Anggota,
                              CASE WHEN m.ID_Anggota IS NOT NULL THEN 'Mahasiswa'
                                   WHEN d.ID_Anggota IS NOT NULL THEN 'Dosen'
                                   ELSE '-' END AS tipe,
                              COALESCE(m.NIM, d.NIDN) AS nomor_induk,
                              COALESCE(m.Program_Studi, d.Fakultas) AS unit
                       FROM Anggota a
                       LEFT JOIN Mahasiswa m ON a.ID_Anggota = m.ID_Anggota
                       LEFT JOIN Dosen d ON a.ID_Anggota = d.ID_Anggota
                       WHERE a.Nama_Anggota LIKE ? OR m.NIM LIKE ? OR d.NIDN LIKE ?
                       ORDER BY a.ID_Anggota",
                       'sss', [$cari, $cari, $cari]);

$judul = 'Data Anggota';
$menu  = 'anggota';
require __DIR__ . '/../layout/header.php';
?>

<div class="baris-atas">
    <form method="get" class="filter">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama / NIM / NIDN">
        <button type="submit" class="btn">Cari</button>
        <?php if ($q !== ''): ?>
            <a href="index.php" class="btn abu">Reset</a>
        <?php endif; ?>
    </form>
    <a href="create.php" class="btn hijau">+ Tambah Anggota</a>
</div>

<div class="tabel-scroll">
<table>
    <tr>
        <th class="tengah">ID</th>
        <th>Nama</th>
        <th>Jenis</th>
        <th>NIM / NIDN</th>
        <th>Program Studi / Fakultas</th>
        <th>Aksi</th>
    </tr>
    <?php if (!$daftar): ?>
        <tr><td colspan="6" class="kosong">Data anggota tidak ditemukan.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $a): ?>
    <tr>
        <td class="tengah"><?= $a['ID_Anggota'] ?></td>
        <td><?= e($a['Nama_Anggota']) ?></td>
        <td>
            <span class="badge <?= $a['tipe'] == 'Dosen' ? 'kuning' : 'biru' ?>"><?= e($a['tipe']) ?></span>
        </td>
        <td><?= e($a['nomor_induk']) ?></td>
        <td><?= e($a['unit']) ?></td>
        <td class="aksi">
            <a href="edit.php?id=<?= $a['ID_Anggota'] ?>" class="btn kecil">Edit</a>
            <form method="post" action="delete.php" onsubmit="return confirm('Yakin hapus anggota &quot;<?= e(addslashes($a['Nama_Anggota'])) ?>&quot;?');">
                <input type="hidden" name="id" value="<?= $a['ID_Anggota'] ?>">
                <button type="submit" class="btn kecil merah">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
