<?php
// Form petugas, dipakai create.php dan edit.php
// variabel: $data, $error, $mode ('tambah' / 'ubah'), $aksi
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
        <label for="nik">NIK</label>
        <input type="text" id="nik" name="nik" maxlength="16" value="<?= e($data['nik']) ?>">
        <div class="bantuan">16 digit angka, tidak boleh sama dengan petugas lain.</div>
    </div>

    <div class="field">
        <label for="nama">Nama Petugas</label>
        <input type="text" id="nama" name="nama" maxlength="100" value="<?= e($data['nama']) ?>">
    </div>

    <div class="field">
        <label for="jabatan">Jabatan</label>
        <input type="text" id="jabatan" name="jabatan" maxlength="50" value="<?= e($data['jabatan']) ?>">
    </div>

    <div class="field">
        <label for="telepon">No. Telepon</label>
        <input type="text" id="telepon" name="telepon" maxlength="15" value="<?= e($data['telepon']) ?>">
    </div>

    <button type="submit" class="btn hijau">Simpan</button>
    <a href="index.php" class="btn abu">Batal</a>
</form>
