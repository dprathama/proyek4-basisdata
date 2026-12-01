<?php
require_once __DIR__ . '/../config/db.php';

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "SELECT k.ID_Kopi, b.ISBN, b.Judul, k.Nomor_Rak, k.Status
        FROM Kopi_Buku k
        JOIN Buku b ON k.ISBN = b.ISBN
        WHERE (b.Judul LIKE ? OR k.Nomor_Rak LIKE ?)";
$tipe = 'ss';
$params = ['%' . $q . '%', '%' . $q . '%'];

// filter status (kalau dipilih)
if (in_array($status, ['Tersedia', 'Dipinjam', 'Pemeliharaan'])) {
    $sql .= ' AND k.Status = ?';
    $tipe .= 's';
    $params[] = $status;
}
$sql .= ' ORDER BY b.Judul, k.ID_Kopi';

$daftar = ambil_semua($sql, $tipe, $params);

$judul = 'Kopi Buku (Unit Fisik)';
$menu  = 'kopi';
require __DIR__ . '/../layout/header.php';
?>

<div class="baris-atas">
    <form method="get" class="filter">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari judul / nomor rak">
        <select name="status">
            <option value="">Semua status</option>
            <?php foreach (['Tersedia', 'Dipinjam', 'Pemeliharaan'] as $s): ?>
                <option value="<?= $s ?>" <?= $status == $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Cari</button>
        <?php if ($q !== '' || $status !== ''): ?>
            <a href="index.php" class="btn abu">Reset</a>
        <?php endif; ?>
    </form>
    <a href="create.php" class="btn hijau">+ Tambah Kopi Buku</a>
</div>

<div class="tabel-scroll">
<table>
    <tr>
        <th class="tengah">ID Kopi</th>
        <th>Judul Buku</th>
        <th>ISBN</th>
        <th>Nomor Rak</th>
        <th>Status</th>
        <th>Aksi</th>
    </tr>
    <?php if (!$daftar): ?>
        <tr><td colspan="6" class="kosong">Data kopi buku tidak ditemukan.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $k): ?>
    <?php
        if ($k['Status'] == 'Tersedia')      $warna = 'hijau';
        elseif ($k['Status'] == 'Dipinjam')  $warna = 'biru';
        else                                 $warna = 'kuning';
    ?>
    <tr>
        <td class="tengah"><?= $k['ID_Kopi'] ?></td>
        <td><?= e($k['Judul']) ?></td>
        <td><?= e($k['ISBN']) ?></td>
        <td><?= e($k['Nomor_Rak']) ?></td>
        <td><span class="badge <?= $warna ?>"><?= e($k['Status']) ?></span></td>
        <td class="aksi">
            <a href="edit.php?id=<?= $k['ID_Kopi'] ?>" class="btn kecil">Edit</a>
            <form method="post" action="delete.php" onsubmit="return confirm('Yakin hapus kopi buku #<?= $k['ID_Kopi'] ?>?');">
                <input type="hidden" name="id" value="<?= $k['ID_Kopi'] ?>">
                <button type="submit" class="btn kecil merah">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
