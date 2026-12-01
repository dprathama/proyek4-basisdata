<?php
require_once __DIR__ . '/../config/db.php';

$id = (int)($_GET['id'] ?? 0);

$pinjam = ambil_satu('SELECT p.*, a.Nama_Anggota
                      FROM Peminjaman p
                      JOIN Anggota a ON p.ID_Anggota = a.ID_Anggota
                      WHERE p.ID_Peminjaman = ?', 'i', [$id]);
if (!$pinjam) {
    set_pesan('Data peminjaman tidak ditemukan.', 'gagal');
    redirect('/peminjaman/index.php');
}

// peminjaman yang sudah dikembalikan tidak boleh diubah lagi
if ($pinjam['Status_Peminjaman'] == 'Dikembalikan') {
    set_pesan('Peminjaman #' . $id . ' sudah dikembalikan, datanya tidak bisa diubah.', 'gagal');
    redirect('/peminjaman/index.php');
}

$aturan = aturan_anggota($pinjam['ID_Anggota']);

$data = [
    'id_petugas'  => $pinjam['ID_Petugas'],
    'tgl_pinjam'  => $pinjam['Tgl_Peminjaman'],
    'jatuh_tempo' => $pinjam['Tgl_Jatuh_Tempo'],
];
$error = [];

$daftar_petugas = ambil_semua('SELECT ID_Petugas, Nama_Petugas FROM Petugas ORDER BY Nama_Petugas');
$daftar_buku = ambil_semua('SELECT b.Judul, k.ID_Kopi
                            FROM Detail_Peminjaman dp
                            JOIN Kopi_Buku k ON dp.ID_Kopi = k.ID_Kopi
                            JOIN Buku b ON k.ISBN = b.ISBN
                            WHERE dp.ID_Peminjaman = ?', 'i', [$id]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['id_petugas']  = trim($_POST['id_petugas'] ?? '');
    $data['tgl_pinjam']  = trim($_POST['tgl_pinjam'] ?? '');
    $data['jatuh_tempo'] = trim($_POST['jatuh_tempo'] ?? '');

    if ($data['id_petugas'] === '') {
        $error[] = 'Petugas wajib dipilih.';
    } elseif (!ambil_satu('SELECT ID_Petugas FROM Petugas WHERE ID_Petugas = ?', 'i', [(int)$data['id_petugas']])) {
        $error[] = 'Petugas tidak ditemukan.';
    }

    $tgl_ok = tanggal_valid($data['tgl_pinjam']);
    $tempo_ok = tanggal_valid($data['jatuh_tempo']);
    if (!$tgl_ok)   $error[] = 'Tanggal peminjaman tidak valid.';
    if (!$tempo_ok) $error[] = 'Tanggal jatuh tempo tidak valid.';

    if ($tgl_ok && $tempo_ok) {
        if ($data['jatuh_tempo'] < $data['tgl_pinjam']) {
            $error[] = 'Jatuh tempo tidak boleh lebih awal dari tanggal peminjaman.';
        }
        // durasi maksimal sesuai jenis anggota
        $batas_tempo = date('Y-m-d', strtotime($data['tgl_pinjam'] . ' +' . $aturan['durasi'] . ' days'));
        if ($data['jatuh_tempo'] > $batas_tempo) {
            $error[] = 'Durasi peminjaman ' . $aturan['tipe'] . ' maksimal ' . $aturan['durasi'] . ' hari (jatuh tempo paling lambat ' . tgl_indo($batas_tempo) . ').';
        }
    }

    if (!$error) {
        // status ikut menyesuaikan tanggal jatuh tempo yang baru
        $status_baru = ($data['jatuh_tempo'] < date('Y-m-d')) ? 'Terlambat' : 'Dipinjam';

        try {
            jalankan('UPDATE Peminjaman SET ID_Petugas = ?, Tgl_Peminjaman = ?, Tgl_Jatuh_Tempo = ?, Status_Peminjaman = ?
                      WHERE ID_Peminjaman = ?',
                     'isssi', [(int)$data['id_petugas'], $data['tgl_pinjam'], $data['jatuh_tempo'], $status_baru, $id]);
            set_pesan('Peminjaman #' . $id . ' berhasil diubah.');
            redirect('/peminjaman/index.php');
        } catch (mysqli_sql_exception $ex) {
            $error[] = 'Gagal menyimpan perubahan: ' . $ex->getMessage();
        }
    }
}

$judul = 'Ubah Peminjaman #' . $id;
$menu  = 'peminjaman';
require __DIR__ . '/../layout/header.php';
?>

<?php if ($error): ?>
    <ul class="error-list">
        <?php foreach ($error as $pesan): ?>
            <li><?= e($pesan) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="edit.php?id=<?= $id ?>" class="kotak form-lebar">
    <div class="field">
        <label>Peminjam</label>
        <input type="text" value="<?= e($pinjam['Nama_Anggota']) ?> (<?= $aturan['tipe'] ?>)" readonly>
    </div>

    <div class="field">
        <label>Buku yang Dipinjam</label>
        <?php foreach ($daftar_buku as $b): ?>
            <div>&bull; <?= e($b['Judul']) ?> <small>(kopi #<?= $b['ID_Kopi'] ?>)</small></div>
        <?php endforeach; ?>
        <div class="bantuan">Daftar buku tidak bisa diubah. Kalau salah input, hapus peminjaman lalu buat ulang.</div>
    </div>

    <div class="field">
        <label for="id_petugas">Petugas</label>
        <select id="id_petugas" name="id_petugas">
            <?php foreach ($daftar_petugas as $pt): ?>
                <option value="<?= $pt['ID_Petugas'] ?>" <?= $data['id_petugas'] == $pt['ID_Petugas'] ? 'selected' : '' ?>>
                    <?= e($pt['Nama_Petugas']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="dua-kolom">
        <div class="field">
            <label for="tgl_pinjam">Tanggal Peminjaman</label>
            <input type="date" id="tgl_pinjam" name="tgl_pinjam" value="<?= e($data['tgl_pinjam']) ?>">
        </div>
        <div class="field">
            <label for="jatuh_tempo">Tanggal Jatuh Tempo</label>
            <input type="date" id="jatuh_tempo" name="jatuh_tempo" value="<?= e($data['jatuh_tempo']) ?>">
        </div>
    </div>
    <div class="bantuan" style="margin: -6px 0 14px;">Maksimal <?= $aturan['durasi'] ?> hari dari tanggal peminjaman (<?= $aturan['tipe'] ?>).</div>

    <button type="submit" class="btn hijau">Simpan</button>
    <a href="index.php" class="btn abu">Batal</a>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
