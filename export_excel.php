<?php
include "./config/koneksi.php";
$conn = $koneksi;

// Cek login
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Ambil parameter dari URL (GET)
$tingkat_kelas = isset($_GET['tingkat']) ? $_GET['tingkat'] : '9';
$input_val = isset($_GET['val']) ? (int)$_GET['val'] : 4;
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'jumlah_kelas';

// Ambil data total
$res_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM penilaian");
$data_total = mysqli_fetch_assoc($res_total);
$total_siswa = $data_total['total'];

// Hitung Logika Kelas
if ($mode == 'jumlah_kelas') {
    $jumlah_kelas = $input_val;
    $siswa_per_kelas = ($total_siswa > 0) ? ceil($total_siswa / $jumlah_kelas) : 0;
} else {
    $siswa_per_kelas = $input_val;
    $jumlah_kelas = ($total_siswa > 0) ? ceil($total_siswa / $siswa_per_kelas) : 0;
}

// Ambil data peringkat
$query_peringkat = "SELECT nama_siswa, skor_smart FROM penilaian ORDER BY skor_smart DESC";
$result_peringkat = mysqli_query($conn, $query_peringkat);
$siswa_sorted = [];
while ($row = mysqli_fetch_assoc($result_peringkat)) {
    $siswa_sorted[] = $row;
}

// PROSES EXCEL
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Pembagian_Kelas_Tingkat_$tingkat_kelas.xls");
?>

<center>
    <h2>LAPORAN PEMBAGIAN KELAS TINGKAT <?= $tingkat_kelas ?></h2>
</center>
<table border="1">
    <?php
    if ($total_siswa > 0) {
        $idx = 0;
        for ($k = 1; $k <= $jumlah_kelas; $k++) {
            $current_limit = ($k == $jumlah_kelas) ? ($total_siswa - $idx) : $siswa_per_kelas;
            if ($current_limit <= 0) break;
            
            // Header Kelas di Excel
            echo '<tr><th colspan="3" style="background-color: #2c3e50; color: white;">KELAS ' . $tingkat_kelas . '-' . $k . '</th></tr>';
            echo '<tr><th>No</th><th>Nama Siswa</th><th>Skor SMART</th></tr>';

            for ($s = 0; $s < $current_limit; $s++) {
                if (isset($siswa_sorted[$idx])) {
                    $data = $siswa_sorted[$idx];
                    echo '<tr>';
                    echo '<td>' . ($idx + 1) . '</td>';
                    echo '<td>' . htmlspecialchars($data['nama_siswa']) . '</td>';
                    // Menggunakan number_format agar angka tidak berderet nol di belakang
                    echo '<td style="text-align: right;">' . number_format($data['skor_smart'], 2, ',', '.') . '</td>';
                    echo '</tr>';
                    $idx++;
                }
            }
            // Baris kosong pemisah antar kelas
            echo '<tr><td colspan="3"></td></tr>';
        }
    }
    ?>
</table>