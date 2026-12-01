<?php
// Form buku, dipakai oleh create.php dan edit.php
// variabel yang dibutuhkan: $data, $error, $mode ('tambah' atau 'ubah'), $aksi (url tujuan form)
?>
<?php if ($error): ?>
    <ul class="error-list">
        <?php foreach ($error as $pesan): ?>
            <li><?= e($pesan) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="<?= e($aksi) ?>" class="kotak form-lebar">
    <div class="field">
        <label for="isbn">ISBN</label>
        <input type="text" id="isbn" name="isbn" maxlength="13" value="<?= e($data['isbn']) ?>" <?= $mode == 'ubah' ? 'readonly' : '' ?>>
        <div class="bantuan">
            <?= $mode == 'ubah' ? 'ISBN tidak bisa diubah.' : 'Angka saja, 10 sampai 13 digit.' ?>
        </div>
    </div>

    <div class="field">
        <label for="judul">Judul</label>
        <input type="text" id="judul" name="judul" maxlength="200" value="<?= e($data['judul']) ?>">
    </div>

    <div class="dua-kolom">
        <div class="field">
            <label for="pengarang">Pengarang</label>
            <input type="text" id="pengarang" name="pengarang" maxlength="100" value="<?= e($data['pengarang']) ?>">
        </div>
        <div class="field">
            <label for="penerbit">Penerbit</label>
            <input type="text" id="penerbit" name="penerbit" maxlength="100" value="<?= e($data['penerbit']) ?>">
        </div>
        <div class="field">
            <label for="tahun">Tahun Terbit</label>
            <input type="number" id="tahun" name="tahun" value="<?= e($data['tahun']) ?>">
        </div>
        <div class="field">
            <label for="harga">Harga Pasar (Rp)</label>
            <input type="number" id="harga" name="harga" min="0" step="any" value="<?= e($data['harga']) ?>">
            <div class="bantuan">Dipakai sebagai dasar ganti rugi kalau buku rusak/hilang.</div>
        </div>
        <div class="field">
            <label for="genre">Genre</label>
            <input type="text" id="genre" name="genre" maxlength="50" value="<?= e($data['genre']) ?>">
        </div>
        <div class="field">
            <label for="kategori">Kategori</label>
            <input type="text" id="kategori" name="kategori" maxlength="50" value="<?= e($data['kategori']) ?>">
        </div>
    </div>

    <button type="submit" class="btn hijau">Simpan</button>
    <a href="index.php" class="btn abu">Batal</a>
</form>
