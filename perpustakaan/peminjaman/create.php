<?php
require_once __DIR__ . '/../config/db.php';

perbarui_status_terlambat();

$data = [
    'id_anggota' => '',
    'id_petugas' => '',
    'tgl_pinjam' => date('Y-m-d'),
];
$kopi_dipilih = [];
$error = [];

// data untuk pilihan di form
$daftar_anggota = ambil_semua("SELECT a.ID_Anggota, a.Nama_Anggota,
                                      CASE WHEN m.ID_Anggota IS NOT NULL THEN 'Mahasiswa' ELSE 'Dosen' END AS tipe
                               FROM Anggota a
                               LEFT JOIN Mahasiswa m ON a.ID_Anggota = m.ID_Anggota
                               ORDER BY a.Nama_Anggota");
$daftar_petugas = ambil_semua('SELECT ID_Petugas, Nama_Petugas, Jabatan FROM Petugas ORDER BY Nama_Petugas');
$daftar_kopi = ambil_semua("SELECT k.ID_Kopi, k.Nomor_Rak, b.Judul
                            FROM Kopi_Buku k
                            JOIN Buku b ON k.ISBN = b.ISBN
                            WHERE k.Status = 'Tersedia'
                            ORDER BY b.Judul, k.ID_Kopi");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['id_anggota'] = trim($_POST['id_anggota'] ?? '');
    $data['id_petugas'] = trim($_POST['id_petugas'] ?? '');
    $data['tgl_pinjam'] = trim($_POST['tgl_pinjam'] ?? '');

    // kopi yang dicentang (dibersihkan jadi angka unik)
    $kopi_dipilih = array_unique(array_map('intval', (array)($_POST['kopi'] ?? [])));

    // ---- validasi ----
    $aturan = null;
    if ($data['id_anggota'] === '') {
        $error[] = 'Peminjam wajib dipilih.';
    } else {
        $aturan = aturan_anggota((int)$data['id_anggota']);
        if (!$aturan) {
            $error[] = 'Anggota tidak ditemukan.';
        }
    }

    if ($data['id_petugas'] === '') {
        $error[] = 'Petugas wajib dipilih.';
    } elseif (!ambil_satu('SELECT ID_Petugas FROM Petugas WHERE ID_Petugas = ?', 'i', [(int)$data['id_petugas']])) {
        $error[] = 'Petugas tidak ditemukan.';
    }

    if (!tanggal_valid($data['tgl_pinjam'])) {
        $error[] = 'Tanggal peminjaman tidak valid.';
    }

    if (count($kopi_dipilih) == 0) {
        $error[] = 'Pilih minimal satu buku yang dipinjam.';
    }

    // batas jumlah pinjaman aktif (Mahasiswa 3, Dosen 5)
    if ($aturan) {
        $aktif = ambil_satu("SELECT COUNT(*) AS n FROM Peminjaman
                             WHERE ID_Anggota = ? AND Status_Peminjaman IN ('Dipinjam', 'Terlambat')",
                            'i', [(int)$data['id_anggota']])['n'];
        if ($aktif >= $aturan['batas']) {
            $error[] = $aturan['tipe'] . ' maksimal punya ' . $aturan['batas'] . ' peminjaman aktif. '
                     . 'Anggota ini sudah punya ' . $aktif . '.';
        }
    }

    // ---- simpan ----
    if (!$error) {
        // jatuh tempo otomatis: 7 hari (mahasiswa) / 14 hari (dosen)
        $jatuh_tempo = date('Y-m-d', strtotime($data['tgl_pinjam'] . ' +' . $aturan['durasi'] . ' days'));

        $koneksi->begin_transaction();
        try {
            jalankan('INSERT INTO Peminjaman (ID_Anggota, ID_Petugas, Tgl_Peminjaman, Tgl_Jatuh_Tempo)
                      VALUES (?, ?, ?, ?)',
                     'iiss', [(int)$data['id_anggota'], (int)$data['id_petugas'], $data['tgl_pinjam'], $jatuh_tempo]);
            $id_peminjaman = $koneksi->insert_id;

            foreach ($kopi_dipilih as $id_kopi) {
                // ubah status jadi Dipinjam, hanya kalau masih Tersedia
                $stmt = jalankan("UPDATE Kopi_Buku SET Status = 'Dipinjam' WHERE ID_Kopi = ? AND Status = 'Tersedia'",
                                 'i', [$id_kopi]);
                if ($stmt->affected_rows != 1) {
                    throw new Exception('Kopi buku #' . $id_kopi . ' sudah tidak tersedia.');
                }
                jalankan('INSERT INTO Detail_Peminjaman (ID_Peminjaman, ID_Kopi) VALUES (?, ?)',
                         'ii', [$id_peminjaman, $id_kopi]);
            }

            $koneksi->commit();
            set_pesan('Peminjaman #' . $id_peminjaman . ' berhasil dicatat. Jatuh tempo: ' . tgl_indo($jatuh_tempo) . '.');
            redirect('/peminjaman/index.php');
        } catch (Exception $ex) {
            $koneksi->rollback();
            $error[] = 'Gagal menyimpan peminjaman: ' . $ex->getMessage();
        }
    }
}

$judul = 'Peminjaman Baru';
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

<form method="post" action="create.php" class="kotak form-lebar">
    <div class="field">
        <label for="id_anggota">Peminjam</label>
        <select id="id_anggota" name="id_anggota">
            <option value="">-- pilih anggota --</option>
            <?php foreach ($daftar_anggota as $a): ?>
                <option value="<?= $a['ID_Anggota'] ?>" <?= $data['id_anggota'] == $a['ID_Anggota'] ? 'selected' : '' ?>>
                    <?= e($a['Nama_Anggota']) ?> (<?= $a['tipe'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <div class="bantuan">Mahasiswa: maks 3 pinjaman aktif, 7 hari. Dosen: maks 5 pinjaman aktif, 14 hari.</div>
    </div>

    <div class="dua-kolom">
        <div class="field">
            <label for="id_petugas">Petugas</label>
            <select id="id_petugas" name="id_petugas">
                <option value="">-- pilih petugas --</option>
                <?php foreach ($daftar_petugas as $pt): ?>
                    <option value="<?= $pt['ID_Petugas'] ?>" <?= $data['id_petugas'] == $pt['ID_Petugas'] ? 'selected' : '' ?>>
                        <?= e($pt['Nama_Petugas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="tgl_pinjam">Tanggal Peminjaman</label>
            <input type="date" id="tgl_pinjam" name="tgl_pinjam" value="<?= e($data['tgl_pinjam']) ?>">
            <div class="bantuan">Tanggal jatuh tempo dihitung otomatis.</div>
        </div>
    </div>

    <div class="field">
        <label>Buku yang Dipinjam (kopi yang tersedia)</label>
        <div class="daftar-cek">
            <?php if (!$daftar_kopi): ?>
                <div class="kosong">Tidak ada kopi buku yang tersedia.</div>
            <?php endif; ?>
            <?php foreach ($daftar_kopi as $k): ?>
                <label>
                    <input type="checkbox" name="kopi[]" value="<?= $k['ID_Kopi'] ?>"
                        <?= in_array($k['ID_Kopi'], $kopi_dipilih) ? 'checked' : '' ?>>
                    <?= e($k['Judul']) ?> &nbsp;<small>(kopi #<?= $k['ID_Kopi'] ?>, rak <?= e($k['Nomor_Rak']) ?>)</small>
                </label>
            <?php endforeach; ?>
        </div>
    </div>

    <button type="submit" class="btn hijau">Simpan Peminjaman</button>
    <a href="index.php" class="btn abu">Batal</a>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
