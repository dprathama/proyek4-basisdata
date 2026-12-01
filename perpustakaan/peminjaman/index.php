<?php
require_once __DIR__ . '/../config/db.php';

// update status 'Terlambat' dulu supaya tampilan dan filter sesuai tanggal hari ini
perbarui_status_terlambat();

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "SELECT p.ID_Peminjaman, a.Nama_Anggota, pt.Nama_Petugas,
               p.Tgl_Peminjaman, p.Tgl_Jatuh_Tempo, p.Status_Peminjaman,
               pg.Tgl_Pengembalian,
               (SELECT GROUP_CONCAT(b.Judul ORDER BY b.Judul SEPARATOR '||')
                FROM Detail_Peminjaman dp
                JOIN Kopi_Buku k ON dp.ID_Kopi = k.ID_Kopi
                JOIN Buku b ON k.ISBN = b.ISBN
                WHERE dp.ID_Peminjaman = p.ID_Peminjaman) AS daftar_buku
        FROM Peminjaman p
        JOIN Anggota a ON p.ID_Anggota = a.ID_Anggota
        JOIN Petugas pt ON p.ID_Petugas = pt.ID_Petugas
        LEFT JOIN Pengembalian pg ON p.ID_Peminjaman = pg.ID_Peminjaman
        WHERE a.Nama_Anggota LIKE ?";
$tipe = 's';
$params = ['%' . $q . '%'];

if (in_array($status, ['Dipinjam', 'Terlambat', 'Dikembalikan'])) {
    $sql .= ' AND p.Status_Peminjaman = ?';
    $tipe .= 's';
    $params[] = $status;
}
$sql .= ' ORDER BY p.ID_Peminjaman DESC';

$daftar = ambil_semua($sql, $tipe, $params);

$judul = 'Peminjaman & Pengembalian';
$menu  = 'peminjaman';
require __DIR__ . '/../layout/header.php';
?>

<div class="baris-atas">
    <form method="get" class="filter">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama peminjam">
        <select name="status">
            <option value="">Semua status</option>
            <?php foreach (['Dipinjam', 'Terlambat', 'Dikembalikan'] as $s): ?>
                <option value="<?= $s ?>" <?= $status == $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Cari</button>
        <?php if ($q !== '' || $status !== ''): ?>
            <a href="index.php" class="btn abu">Reset</a>
        <?php endif; ?>
    </form>
    <a href="create.php" class="btn hijau">+ Peminjaman Baru</a>
</div>

<div class="tabel-scroll">
<table>
    <tr>
        <th class="tengah">ID</th>
        <th>Peminjam</th>
        <th>Buku Dipinjam</th>
        <th>Tgl Pinjam</th>
        <th>Jatuh Tempo</th>
        <th>Tgl Kembali</th>
        <th>Status</th>
        <th>Petugas</th>
        <th>Aksi</th>
    </tr>
    <?php if (!$daftar): ?>
        <tr><td colspan="9" class="kosong">Belum ada data peminjaman.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $p): ?>
    <?php
        if ($p['Status_Peminjaman'] == 'Dikembalikan')  $warna = 'hijau';
        elseif ($p['Status_Peminjaman'] == 'Terlambat') $warna = 'merah';
        else                                            $warna = 'biru';

        $buku = $p['daftar_buku'] ? explode('||', $p['daftar_buku']) : [];
        $selesai = ($p['Status_Peminjaman'] == 'Dikembalikan');
    ?>
    <tr>
        <td class="tengah"><?= $p['ID_Peminjaman'] ?></td>
        <td><?= e($p['Nama_Anggota']) ?></td>
        <td>
            <?php foreach ($buku as $judul_buku): ?>
                <div>&bull; <?= e($judul_buku) ?></div>
            <?php endforeach; ?>
        </td>
        <td><?= tgl_indo($p['Tgl_Peminjaman']) ?></td>
        <td><?= tgl_indo($p['Tgl_Jatuh_Tempo']) ?></td>
        <td><?= tgl_indo($p['Tgl_Pengembalian']) ?></td>
        <td><span class="badge <?= $warna ?>"><?= e($p['Status_Peminjaman']) ?></span></td>
        <td><?= e($p['Nama_Petugas']) ?></td>
        <td class="aksi">
            <?php if (!$selesai): ?>
                <a href="kembali.php?id=<?= $p['ID_Peminjaman'] ?>" class="btn kecil hijau">Kembalikan</a>
                <a href="edit.php?id=<?= $p['ID_Peminjaman'] ?>" class="btn kecil">Edit</a>
            <?php else: ?>
                <span class="btn kecil mati">Kembalikan</span>
                <span class="btn kecil mati">Edit</span>
            <?php endif; ?>
            <form method="post" action="delete.php" onsubmit="return confirm('Yakin hapus data peminjaman #<?= $p['ID_Peminjaman'] ?> milik <?= e(addslashes($p['Nama_Anggota'])) ?>?');">
                <input type="hidden" name="id" value="<?= $p['ID_Peminjaman'] ?>">
                <button type="submit" class="btn kecil merah">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
