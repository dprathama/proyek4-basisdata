<?php
require_once __DIR__ . '/../config/db.php';

$data = ['isbn' => '', 'rak' => '', 'status' => 'Tersedia', 'jumlah' => '1'];
$error = [];

$daftar_buku = ambil_semua('SELECT ISBN, Judul FROM Buku ORDER BY Judul');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $kolom => $nilai) {
        $data[$kolom] = trim($_POST[$kolom] ?? '');
    }

    // validasi
    if ($data['isbn'] === '') {
        $error[] = 'Buku wajib dipilih.';
    } elseif (!ambil_satu('SELECT ISBN FROM Buku WHERE ISBN = ?', 's', [$data['isbn']])) {
        $error[] = 'Buku yang dipilih tidak ada di katalog.';
    }

    if ($data['rak'] === '') {
        $error[] = 'Nomor rak wajib diisi.';
    } elseif (mb_strlen($data['rak']) > 10) {
        $error[] = 'Nomor rak maksimal 10 karakter.';
    }

    if (!in_array($data['status'], ['Tersedia', 'Pemeliharaan'])) {
        $error[] = 'Status awal harus Tersedia atau Pemeliharaan.';
    }

    if (!ctype_digit($data['jumlah']) || (int)$data['jumlah'] < 1 || (int)$data['jumlah'] > 20) {
        $error[] = 'Jumlah kopi harus antara 1 sampai 20.';
    }

    if (!$error) {
        $koneksi->begin_transaction();
        try {
            for ($i = 0; $i < (int)$data['jumlah']; $i++) {
                jalankan('INSERT INTO Kopi_Buku (ISBN, Nomor_Rak, Status) VALUES (?, ?, ?)',
                         'sss', [$data['isbn'], $data['rak'], $data['status']]);
            }
            $koneksi->commit();
            set_pesan($data['jumlah'] . ' kopi buku berhasil ditambahkan.');
            redirect('/kopi/index.php');
        } catch (mysqli_sql_exception $ex) {
            $koneksi->rollback();
            $error[] = 'Gagal menyimpan data: ' . $ex->getMessage();
        }
    }
}

$judul = 'Tambah Kopi Buku';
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

<form method="post" action="create.php" class="kotak form-lebar">
    <div class="field">
        <label for="isbn">Judul Buku</label>
        <select id="isbn" name="isbn">
            <option value="">-- pilih buku --</option>
            <?php foreach ($daftar_buku as $b): ?>
                <option value="<?= e($b['ISBN']) ?>" <?= $data['isbn'] == $b['ISBN'] ? 'selected' : '' ?>>
                    <?= e($b['Judul']) ?> (<?= e($b['ISBN']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="dua-kolom">
        <div class="field">
            <label for="rak">Nomor Rak</label>
            <input type="text" id="rak" name="rak" maxlength="10" value="<?= e($data['rak']) ?>" placeholder="contoh: A-01">
        </div>
        <div class="field">
            <label for="jumlah">Jumlah Kopi</label>
            <input type="number" id="jumlah" name="jumlah" min="1" max="20" value="<?= e($data['jumlah']) ?>">
            <div class="bantuan">Tiap kopi dicatat sebagai satu unit fisik.</div>
        </div>
    </div>

    <div class="field">
        <label for="status">Status Awal</label>
        <select id="status" name="status">
            <option value="Tersedia" <?= $data['status'] == 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
            <option value="Pemeliharaan" <?= $data['status'] == 'Pemeliharaan' ? 'selected' : '' ?>>Pemeliharaan</option>
        </select>
    </div>

    <button type="submit" class="btn hijau">Simpan</button>
    <a href="index.php" class="btn abu">Batal</a>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
