<?php
require_once __DIR__ . '/../config/db.php';

$status = $_GET['status'] ?? '';

$sql = "SELECT d.ID_Denda, a.Nama_Anggota, p.ID_Peminjaman, pg.Tgl_Pengembalian,
               d.Jenis_Denda, d.Nominal_Denda, d.Status_Pembayaran
        FROM Denda d
        JOIN Pengembalian pg ON d.ID_Pengembalian = pg.ID_Pengembalian
        JOIN Peminjaman p ON pg.ID_Peminjaman = p.ID_Peminjaman
        JOIN Anggota a ON p.ID_Anggota = a.ID_Anggota";
$tipe = '';
$params = [];

if (in_array($status, ['Lunas', 'Belum Lunas'])) {
    $sql .= ' WHERE d.Status_Pembayaran = ?';
    $tipe = 's';
    $params[] = $status;
}
$sql .= ' ORDER BY d.Status_Pembayaran ASC, d.ID_Denda DESC';

$daftar = ambil_semua($sql, $tipe, $params);

// ringkasan total
$ringkas = ambil_satu("SELECT COALESCE(SUM(CASE WHEN Status_Pembayaran = 'Lunas' THEN Nominal_Denda END), 0) AS lunas,
                              COALESCE(SUM(CASE WHEN Status_Pembayaran = 'Belum Lunas' THEN Nominal_Denda END), 0) AS belum
                       FROM Denda");

$judul = 'Data Denda';
$menu  = 'denda';
require __DIR__ . '/../layout/header.php';
?>

<div class="ringkasan">
    <div class="item">
        <div class="angka"><?= rupiah($ringkas['belum']) ?></div>
        <div class="ket">Belum lunas</div>
    </div>
    <div class="item">
        <div class="angka"><?= rupiah($ringkas['lunas']) ?></div>
        <div class="ket">Sudah terkumpul</div>
    </div>
</div>

<div class="baris-atas">
    <form method="get" class="filter">
        <select name="status">
            <option value="">Semua status</option>
            <option value="Belum Lunas" <?= $status == 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
            <option value="Lunas" <?= $status == 'Lunas' ? 'selected' : '' ?>>Lunas</option>
        </select>
        <button type="submit" class="btn">Tampilkan</button>
        <?php if ($status !== ''): ?>
            <a href="index.php" class="btn abu">Reset</a>
        <?php endif; ?>
    </form>
</div>

<div class="tabel-scroll">
<table>
    <tr>
        <th class="tengah">ID</th>
        <th>Anggota</th>
        <th class="tengah">Peminjaman</th>
        <th>Tgl Kembali</th>
        <th>Jenis Denda</th>
        <th class="kanan">Nominal</th>
        <th>Status</th>
        <th>Aksi</th>
    </tr>
    <?php if (!$daftar): ?>
        <tr><td colspan="8" class="kosong">Tidak ada data denda.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $d): ?>
    <tr>
        <td class="tengah"><?= $d['ID_Denda'] ?></td>
        <td><?= e($d['Nama_Anggota']) ?></td>
        <td class="tengah">#<?= $d['ID_Peminjaman'] ?></td>
        <td><?= tgl_indo($d['Tgl_Pengembalian']) ?></td>
        <td><?= e($d['Jenis_Denda']) ?></td>
        <td class="kanan"><?= rupiah($d['Nominal_Denda']) ?></td>
        <td>
            <span class="badge <?= $d['Status_Pembayaran'] == 'Lunas' ? 'hijau' : 'merah' ?>"><?= e($d['Status_Pembayaran']) ?></span>
        </td>
        <td class="aksi">
            <?php if ($d['Status_Pembayaran'] == 'Belum Lunas'): ?>
                <form method="post" action="bayar.php" onsubmit="return confirm('Tandai denda #<?= $d['ID_Denda'] ?> sebesar <?= rupiah($d['Nominal_Denda']) ?> sudah dibayar?');">
                    <input type="hidden" name="id" value="<?= $d['ID_Denda'] ?>">
                    <button type="submit" class="btn kecil hijau">Tandai Lunas</button>
                </form>
            <?php else: ?>
                <span class="btn kecil mati">Tandai Lunas</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
