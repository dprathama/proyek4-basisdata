<?php
require_once __DIR__ . '/../config/db.php';

$id = (int)($_GET['id'] ?? 0);

$kopi = ambil_satu('SELECT k.ID_Kopi, k.ISBN, k.Nomor_Rak, k.Status, b.Judul
                    FROM Kopi_Buku k JOIN Buku b ON k.ISBN = b.ISBN
                    WHERE k.ID_Kopi = ?', 'i', [$id]);
if (!$kopi) {
    set_pesan('Data kopi buku tidak ditemukan.', 'gagal');
    redirect('/kopi/index.php');
}

// kopi yang sedang dipinjam statusnya diatur lewat transaksi peminjaman, bukan dari sini
$terkunci = ($kopi['Status'] == 'Dipinjam');

$data = ['rak' => $kopi['Nomor_Rak'], 'status' => $kopi['Status']];
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['rak'] = trim($_POST['rak'] ?? '');
    if (!$terkunci) {
        $data['status'] = trim($_POST['status'] ?? '');
    }

    if ($data['rak'] === '') {
        $error[] = 'Nomor rak wajib diisi.';
    } elseif (mb_strlen($data['rak']) > 10) {
        $error[] = 'Nomor rak maksimal 10 karakter.';
    }

    if (!$terkunci && !in_array($data['status'], ['Tersedia', 'Pemeliharaan'])) {
        $error[] = 'Status harus Tersedia atau Pemeliharaan.';
    }

    if (!$error) {
        try {
            jalankan('UPDATE Kopi_Buku SET Nomor_Rak = ?, Status = ? WHERE ID_Kopi = ?',
                     'ssi', [$data['rak'], $data['status'], $id]);
            set_pesan('Data kopi buku berhasil diubah.');
            redirect('/kopi/index.php');
        } catch (mysqli_sql_exception $ex) {
            $error[] = 'Gagal menyimpan perubahan: ' . $ex->getMessage();
        }
    }
}

$judul = 'Ubah Kopi Buku #' . $id;
$menu  = 'kopi';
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
        <label>Judul Buku</label>
        <input type="text" value="<?= e($kopi['Judul']) ?> (<?= e($kopi['ISBN']) ?>)" readonly>
    </div>

    <div class="field">
        <label for="rak">Nomor Rak</label>
        <input type="text" id="rak" name="rak" maxlength="10" value="<?= e($data['rak']) ?>">
    </div>

    <div class="field">
        <label for="status">Status</label>
        <?php if ($terkunci): ?>
            <input type="text" value="Dipinjam" readonly>
            <div class="bantuan">Kopi sedang dipinjam. Statusnya berubah otomatis saat buku dikembalikan.</div>
        <?php else: ?>
            <select id="status" name="status">
                <option value="Tersedia" <?= $data['status'] == 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
                <option value="Pemeliharaan" <?= $data['status'] == 'Pemeliharaan' ? 'selected' : '' ?>>Pemeliharaan</option>
            </select>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn hijau">Simpan</button>
    <a href="index.php" class="btn abu">Batal</a>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
