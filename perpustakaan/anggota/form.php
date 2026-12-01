<?php
// Form anggota, dipakai create.php dan edit.php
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
        <label for="nama">Nama Anggota</label>
        <input type="text" id="nama" name="nama" maxlength="100" value="<?= e($data['nama']) ?>">
    </div>

    <div class="field">
        <label for="tipe">Jenis Anggota</label>
        <?php if ($mode == 'tambah'): ?>
            <select id="tipe" name="tipe" onchange="ubahLabel()">
                <option value="Mahasiswa" <?= $data['tipe'] == 'Mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                <option value="Dosen" <?= $data['tipe'] == 'Dosen' ? 'selected' : '' ?>>Dosen</option>
            </select>
        <?php else: ?>
            <input type="text" value="<?= e($data['tipe']) ?>" readonly>
            <input type="hidden" id="tipe" name="tipe" value="<?= e($data['tipe']) ?>">
            <div class="bantuan">Jenis anggota tidak bisa diubah.</div>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="nomor_induk" id="label_induk">NIM</label>
        <input type="text" id="nomor_induk" name="nomor_induk" maxlength="15" value="<?= e($data['nomor_induk']) ?>">
    </div>

    <div class="field">
        <label for="unit" id="label_unit">Program Studi</label>
        <input type="text" id="unit" name="unit" maxlength="100" value="<?= e($data['unit']) ?>">
    </div>

    <button type="submit" class="btn hijau">Simpan</button>
    <a href="index.php" class="btn abu">Batal</a>
</form>

<script>
// label NIM/Program Studi berubah jadi NIDN/Fakultas kalau jenisnya Dosen
function ubahLabel() {
    var tipe = document.getElementById('tipe').value;
    var dosen = (tipe === 'Dosen');
    document.getElementById('label_induk').textContent = dosen ? 'NIDN' : 'NIM';
    document.getElementById('label_unit').textContent = dosen ? 'Fakultas' : 'Program Studi';
    document.getElementById('nomor_induk').maxLength = dosen ? 10 : 15;
}
ubahLabel();
</script>
