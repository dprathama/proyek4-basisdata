<?php
require_once __DIR__ . '/config/db.php';

perbarui_status_terlambat();

// angka-angka ringkasan
$jml_buku     = ambil_satu('SELECT COUNT(*) AS n FROM Buku')['n'];
$jml_tersedia = ambil_satu("SELECT COUNT(*) AS n FROM Kopi_Buku WHERE Status = 'Tersedia'")['n'];
$jml_anggota  = ambil_satu('SELECT COUNT(*) AS n FROM Anggota')['n'];
$jml_aktif    = ambil_satu("SELECT COUNT(*) AS n FROM Peminjaman WHERE Status_Peminjaman IN ('Dipinjam', 'Terlambat')")['n'];
$denda_belum  = ambil_satu("SELECT COALESCE(SUM(Nominal_Denda), 0) AS total FROM Denda WHERE Status_Pembayaran = 'Belum Lunas'")['total'];

// peminjaman yang sudah lewat jatuh tempo
$terlambat = ambil_semua("SELECT p.ID_Peminjaman, a.Nama_Anggota, p.Tgl_Jatuh_Tempo,
                                 DATEDIFF(CURDATE(), p.Tgl_Jatuh_Tempo) AS hari
                          FROM Peminjaman p
                          JOIN Anggota a ON p.ID_Anggota = a.ID_Anggota
                          WHERE p.Status_Peminjaman IN ('Dipinjam', 'Terlambat')
                            AND p.Tgl_Jatuh_Tempo < CURDATE()
                          ORDER BY hari DESC");

$judul = 'Beranda';
$menu  = 'beranda';
require __DIR__ . '/layout/header.php';
?>

<div class="ringkasan">
    <div class="item">
        <div class="angka"><?= $jml_buku ?></div>
        <div class="ket">Judul buku</div>
    </div>
    <div class="item">
        <div class="angka"><?= $jml_tersedia ?></div>
        <div class="ket">Kopi buku tersedia</div>
    </div>
    <div class="item">
        <div class="angka"><?= $jml_anggota ?></div>
        <div class="ket">Anggota</div>
    </div>
    <div class="item">
        <div class="angka"><?= $jml_aktif ?></div>
        <div class="ket">Peminjaman aktif</div>
    </div>
    <div class="item">
        <div class="angka"><?= rupiah($denda_belum) ?></div>
        <div class="ket">Denda belum lunas</div>
    </div>
</div>

<h2>Menu</h2>
<div class="menu">
    <a href="<?= BASE_URL ?>/peminjaman/index.php">
        <strong>Peminjaman &amp; Pengembalian</strong>
        <span>Proses utama: catat peminjaman, pengembalian, dan riwayat transaksi</span>
    </a>
    <a href="<?= BASE_URL ?>/denda/index.php">
        <strong>Denda</strong>
        <span>Lihat denda dan tandai yang sudah dibayar</span>
    </a>
    <a href="<?= BASE_URL ?>/buku/index.php">
        <strong>Data Buku</strong>
        <span>Katalog buku (judul, pengarang, penerbit, dll.)</span>
    </a>
    <a href="<?= BASE_URL ?>/kopi/index.php">
        <strong>Kopi Buku</strong>
        <span>Unit fisik buku, lokasi rak, dan statusnya</span>
    </a>
    <a href="<?= BASE_URL ?>/anggota/index.php">
        <strong>Data Anggota</strong>
        <span>Mahasiswa dan dosen yang terdaftar</span>
    </a>
    <a href="<?= BASE_URL ?>/petugas/index.php">
        <strong>Data Petugas</strong>
        <span>NIK, jabatan, dan kontak petugas perpustakaan</span>
    </a>
</div>

<h2>Peminjaman melewati jatuh tempo</h2>
<div class="tabel-scroll">
<table>
    <tr>
        <th>ID</th>
        <th>Peminjam</th>
        <th>Jatuh Tempo</th>
        <th class="kanan">Terlambat</th>
        <th></th>
    </tr>
    <?php if (!$terlambat): ?>
        <tr><td colspan="5" class="kosong">Tidak ada peminjaman yang terlambat.</td></tr>
    <?php endif; ?>
    <?php foreach ($terlambat as $t): ?>
    <tr>
        <td>#<?= $t['ID_Peminjaman'] ?></td>
        <td><?= e($t['Nama_Anggota']) ?></td>
        <td><?= tgl_indo($t['Tgl_Jatuh_Tempo']) ?></td>
        <td class="kanan"><?= $t['hari'] ?> hari</td>
        <td class="aksi">
            <a class="btn kecil hijau" href="<?= BASE_URL ?>/peminjaman/kembali.php?id=<?= $t['ID_Peminjaman'] ?>">Kembalikan</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
