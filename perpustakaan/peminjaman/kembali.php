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

if ($pinjam['Status_Peminjaman'] == 'Dikembalikan') {
    set_pesan('Peminjaman #' . $id . ' sudah dikembalikan sebelumnya.', 'gagal');
    redirect('/peminjaman/index.php');
}

// buku-buku yang ada di peminjaman ini
$daftar_buku = ambil_semua('SELECT k.ID_Kopi, b.Judul, b.Harga_Pasar
                            FROM Detail_Peminjaman dp
                            JOIN Kopi_Buku k ON dp.ID_Kopi = k.ID_Kopi
                            JOIN Buku b ON k.ISBN = b.ISBN
                            WHERE dp.ID_Peminjaman = ?
                            ORDER BY b.Judul', 'i', [$id]);
$daftar_petugas = ambil_semua('SELECT ID_Petugas, Nama_Petugas FROM Petugas ORDER BY Nama_Petugas');

$kondisi_boleh = ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'];

$data = [
    'id_petugas' => $pinjam['ID_Petugas'],
    'tgl_kembali' => date('Y-m-d'),
];
$kondisi = [];
foreach ($daftar_buku as $b) {
    $kondisi[$b['ID_Kopi']] = 'Baik';
}
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['id_petugas']  = trim($_POST['id_petugas'] ?? '');
    $data['tgl_kembali'] = trim($_POST['tgl_kembali'] ?? '');
    foreach ($daftar_buku as $b) {
        $kondisi[$b['ID_Kopi']] = $_POST['kondisi'][$b['ID_Kopi']] ?? '';
    }

    // ---- validasi ----
    if ($data['id_petugas'] === '') {
        $error[] = 'Petugas wajib dipilih.';
    } elseif (!ambil_satu('SELECT ID_Petugas FROM Petugas WHERE ID_Petugas = ?', 'i', [(int)$data['id_petugas']])) {
        $error[] = 'Petugas tidak ditemukan.';
    }

    if (!tanggal_valid($data['tgl_kembali'])) {
        $error[] = 'Tanggal pengembalian tidak valid.';
    } else {
        if ($data['tgl_kembali'] < $pinjam['Tgl_Peminjaman']) {
            $error[] = 'Tanggal pengembalian tidak boleh sebelum tanggal peminjaman.';
        }
        if ($data['tgl_kembali'] > date('Y-m-d')) {
            $error[] = 'Tanggal pengembalian tidak boleh lebih dari hari ini.';
        }
    }

    foreach ($kondisi as $id_kopi => $k) {
        if (!in_array($k, $kondisi_boleh)) {
            $error[] = 'Kondisi buku kopi #' . $id_kopi . ' belum dipilih dengan benar.';
        }
    }

    // ---- simpan ----
    if (!$error) {
        $hari_telat = hitung_hari_terlambat($pinjam['Tgl_Jatuh_Tempo'], $data['tgl_kembali']);
        $total_denda = 0;

        $koneksi->begin_transaction();
        try {
            // 1. catat pengembalian
            jalankan('INSERT INTO Pengembalian (ID_Peminjaman, ID_Petugas, Tgl_Pengembalian) VALUES (?, ?, ?)',
                     'iis', [$id, (int)$data['id_petugas'], $data['tgl_kembali']]);
            $id_pengembalian = $koneksi->insert_id;

            // 2. catat kondisi tiap buku, ubah status kopi, hitung denda kerusakan/kehilangan
            foreach ($daftar_buku as $b) {
                $id_kopi = $b['ID_Kopi'];
                $kondisi_buku = $kondisi[$id_kopi];

                jalankan('INSERT INTO Detail_Pengembalian (ID_Pengembalian, ID_Kopi, Kondisi_Buku) VALUES (?, ?, ?)',
                         'iis', [$id_pengembalian, $id_kopi, $kondisi_buku]);

                // buku baik kembali tersedia, yang rusak/hilang masuk pemeliharaan
                $status_kopi = ($kondisi_buku == 'Baik') ? 'Tersedia' : 'Pemeliharaan';
                jalankan('UPDATE Kopi_Buku SET Status = ? WHERE ID_Kopi = ?', 'si', [$status_kopi, $id_kopi]);

                if ($kondisi_buku != 'Baik') {
                    if ($kondisi_buku == 'Hilang') {
                        $jenis = 'Kehilangan';
                        $persen = GANTI_RUGI_HILANG;
                    } elseif ($kondisi_buku == 'Rusak Berat') {
                        $jenis = 'Kerusakan';
                        $persen = GANTI_RUGI_RUSAK_BERAT;
                    } else {
                        $jenis = 'Kerusakan';
                        $persen = GANTI_RUGI_RUSAK_RINGAN;
                    }
                    $nominal = round($b['Harga_Pasar'] * $persen);

                    jalankan('INSERT INTO Denda (ID_Pengembalian, ID_Petugas, Jenis_Denda, Nominal_Denda, Status_Pembayaran)
                              VALUES (?, ?, ?, ?, ?)',
                             'iisds', [$id_pengembalian, (int)$data['id_petugas'], $jenis, $nominal, 'Belum Lunas']);
                    $total_denda += $nominal;
                }
            }

            // 3. denda keterlambatan (per transaksi, Rp2.000 per hari)
            if ($hari_telat > 0) {
                $nominal_telat = $hari_telat * DENDA_PER_HARI;
                jalankan('INSERT INTO Denda (ID_Pengembalian, ID_Petugas, Jenis_Denda, Nominal_Denda, Status_Pembayaran)
                          VALUES (?, ?, ?, ?, ?)',
                         'iisds', [$id_pengembalian, (int)$data['id_petugas'], 'Keterlambatan', $nominal_telat, 'Belum Lunas']);
                $total_denda += $nominal_telat;
            }

            // 4. status peminjaman jadi Dikembalikan
            jalankan("UPDATE Peminjaman SET Status_Peminjaman = 'Dikembalikan' WHERE ID_Peminjaman = ?", 'i', [$id]);

            $koneksi->commit();

            $pesan = 'Pengembalian peminjaman #' . $id . ' berhasil dicatat.';
            if ($total_denda > 0) {
                $pesan .= ' Total denda yang dikenakan: ' . rupiah($total_denda) . ' (cek menu Denda).';
            }
            set_pesan($pesan);
            redirect('/peminjaman/index.php');
        } catch (mysqli_sql_exception $ex) {
            $koneksi->rollback();
            $error[] = 'Gagal menyimpan pengembalian: ' . $ex->getMessage();
        }
    }
}

$judul = 'Pengembalian Buku #' . $id;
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

<div class="kotak form-lebar">
    <table>
        <tr><th style="width:35%">Peminjam</th><td><?= e($pinjam['Nama_Anggota']) ?></td></tr>
        <tr><th>Tanggal Peminjaman</th><td><?= tgl_indo($pinjam['Tgl_Peminjaman']) ?></td></tr>
        <tr><th>Jatuh Tempo</th><td><?= tgl_indo($pinjam['Tgl_Jatuh_Tempo']) ?></td></tr>
    </table>
</div>

<form method="post" action="kembali.php?id=<?= $id ?>" class="kotak form-lebar">
    <div class="dua-kolom">
        <div class="field">
            <label for="tgl_kembali">Tanggal Pengembalian</label>
            <input type="date" id="tgl_kembali" name="tgl_kembali" value="<?= e($data['tgl_kembali']) ?>">
        </div>
        <div class="field">
            <label for="id_petugas">Petugas yang Menerima</label>
            <select id="id_petugas" name="id_petugas">
                <?php foreach ($daftar_petugas as $pt): ?>
                    <option value="<?= $pt['ID_Petugas'] ?>" <?= $data['id_petugas'] == $pt['ID_Petugas'] ? 'selected' : '' ?>>
                        <?= e($pt['Nama_Petugas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <label>Kondisi Tiap Buku</label>
    <?php foreach ($daftar_buku as $b): ?>
        <div class="field">
            <div><?= e($b['Judul']) ?> <small>(kopi #<?= $b['ID_Kopi'] ?>)</small></div>
            <select name="kondisi[<?= $b['ID_Kopi'] ?>]">
                <?php foreach ($kondisi_boleh as $k): ?>
                    <option value="<?= $k ?>" <?= $kondisi[$b['ID_Kopi']] == $k ? 'selected' : '' ?>><?= $k ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endforeach; ?>

    <div class="bantuan" style="margin-bottom: 14px;">
        Denda dihitung otomatis: keterlambatan <?= rupiah(DENDA_PER_HARI) ?>/hari.
        Ganti rugi dari harga pasar buku: rusak ringan <?= GANTI_RUGI_RUSAK_RINGAN * 100 ?>%,
        rusak berat <?= GANTI_RUGI_RUSAK_BERAT * 100 ?>%, hilang <?= GANTI_RUGI_HILANG * 100 ?>%.
    </div>

    <button type="submit" class="btn hijau">Simpan Pengembalian</button>
    <a href="index.php" class="btn abu">Batal</a>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
