<?php
include "./config/koneksi.php";
$conn = $koneksi;

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['username'])) { header("Location: login.php"); exit(); }

// 1. AMBIL SEMUA DATA KRITERIA
$res_kriteria = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id_kriteria ASC");
$kriteria_list = [];
while ($k = mysqli_fetch_assoc($res_kriteria)) {
    $kriteria_list[] = $k;
}

// 2. HITUNG TOTAL SISWA
$res_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM penilaian");
$row_total = mysqli_fetch_assoc($res_total);
$total_siswa = $row_total['total'];

// 3. CARI NILAI MAKSIMUM UNTUK NORMALISASI (Utility)
$max_values = [];
foreach ($kriteria_list as $k) {
    $id_k = $k['id_kriteria'];
    $q_max = mysqli_query($conn, "SELECT MAX(nilai) as max_val FROM penilaian_detail WHERE id_kriteria = '$id_k'");
    $row_max = mysqli_fetch_assoc($q_max);
    $max_values[$id_k] = ($row_max['max_val'] > 0) ? $row_max['max_val'] : 1;
}

// --- PERBAIKAN DI SINI: MENDEFINISIKAN $query_penilaian ---
$query_penilaian = mysqli_query($conn, "
    SELECT p.id_penilaian, p.nama_siswa, s.kode_alternatif
    FROM penilaian p
    LEFT JOIN siswa s ON p.nama_siswa = s.nama_siswa
");
// ---------------------------------------------------------

$rankingData = [];

// 4. PROSES HITUNG SMART
if ($query_penilaian) {
    while ($row = mysqli_fetch_assoc($query_penilaian)) {
        $id_p = $row['id_penilaian'];
        $nilai_akhir = 0;
        $rincian = [];

        foreach ($kriteria_list as $k) {
            $id_k = $k['id_kriteria'];
            $q_v = mysqli_query($conn, "SELECT nilai FROM penilaian_detail WHERE id_penilaian = '$id_p' AND id_kriteria = '$id_k'");
            $data_v = mysqli_fetch_assoc($q_v);
            $score = $data_v['nilai'] ?? 0;

            // RUMUS SMART
            $nilai_akhir += ($score / $max_values[$id_k]) * $k['bobot'];
            $rincian[$id_k] = $score;
        }

        $rankingData[] = [
            'nama_siswa' => $row['nama_siswa'],
            'kode_alternatif' => $row['kode_alternatif'] ?? 'N/A',
            'rincian' => $rincian,
            'nilai_akhir' => round($nilai_akhir, 4)
        ];
    }
}

// 5. URUTKAN DAN SIMPAN KE HASIL_AKHIR
if (!empty($rankingData)) {
    usort($rankingData, fn($a, $b) => $b['nilai_akhir'] <=> $a['nilai_akhir']);
    mysqli_query($conn, "TRUNCATE TABLE hasil_akhir");

    foreach ($rankingData as $idx => $r) {
        $rank = $idx + 1;
        $nama = mysqli_real_escape_string($conn, $r['nama_siswa']);
        $kode = mysqli_real_escape_string($conn, $r['kode_alternatif']);
        $skor_smart = $r['nilai_akhir'] * 100; 

        mysqli_query($conn, "INSERT INTO hasil_akhir 
                            (nama_siswa, kode_alternatif, nilai_akhir, skor_smart, ranking, tanggal) 
                            VALUES 
                            ('$nama', '$kode', '{$r['nilai_akhir']}', '$skor_smart', '$rank', CURDATE())");
    }
}

// Ambil data final untuk ditampilkan
$hasil_final = mysqli_query($conn, "SELECT * FROM hasil_akhir ORDER BY ranking ASC");
$total_siswa = mysqli_num_rows($hasil_final);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SMART Method Analysis</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif;background: linear-gradient(120deg, #667eea, #764ba2); padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; background: white; border-radius: 20px; box-shadow:5px 5px rgba(0,0,0,0.1); overflow: hidden; }
        .header {  color: white; }
        .header1 { background: linear-gradient(135deg, #4338ca, #7c3aed); color: white; padding: 40px; }
        .header-content { display: flex; align-items: center; gap: 20px; }
        .header-icon { width: 60px; height: 60px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .stats-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; padding: 30px; background: #f8fafc; }
        .stat-card { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); text-align: center; }
        .stat-card i { font-size: 2rem; color: #4f46e5; margin-bottom: 10px; }
        .table-container { padding: 30px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #1e293b; color: white; padding: 15px; font-size: 0.8rem; text-transform: uppercase; }
        td { padding: 15px; text-align: center; border-bottom: 1px solid #e2e8f0; }
        .alternative-badge { background: #4f46e5; color: white; padding: 5px 12px; border-radius: 6px; font-weight: bold; }
        .Ranking-badge { width: 35px; height: 35px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: bold; color: white; }
        .rank-1 { background: linear-gradient(135deg, #ffd700, #f59e0b); color: #000; }
        .rank-2 { background: linear-gradient(135deg, #94a3b8, #cbd5e1); color: #000; }
        .rank-3 { background: linear-gradient(135deg, #b45309, #d97706); }
        .rank-other { background: #64748b; }
        .final-score { font-weight: bold; color: #059669; font-size: 1.1rem; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header1">
            <div class="header-content">
                <div class="header-icon"><i class="fas fa-chart-line"></i></div>
                <div>
                    <h1>SMART Method Analysis</h1>
                    <p>Hasil Perhitungan Peringkat Siswa Secara Dinamis</p>
                </div>
            </div>
        </div>

        <?php if ($total_siswa > 0): 
            $data_array = [];
            $total_score = 0;
            mysqli_data_seek($hasil_final, 0);
            while($row = mysqli_fetch_assoc($hasil_final)) {
                $data_array[] = $row;
                $total_score += $row['nilai_akhir'];
            }
            $best_student = $data_array[0];
            $avg_score = $total_score / $total_siswa;
        ?>

        <div class="stats-cards">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <h3><?= $total_siswa ?></h3>
                <p>Total Siswa</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-trophy"></i>
                <h3><?= htmlspecialchars($best_student['nama_siswa']) ?></h3>
                <p>Siswa Terbaik</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-star"></i>
                <h3><?= number_format($best_student['nilai_akhir'], 3) ?></h3>
                <p>Skor Tertinggi</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-chart-bar"></i>
                <h3><?= number_format($avg_score, 3) ?></h3>
                <p>Rata-rata Skor</p>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Alternatif</th>
                        <th>Nama Siswa</th>
                        <?php foreach ($kriteria_list as $k): ?>
                            <th><?= htmlspecialchars($k['nama_kriteria']) ?></th>
                        <?php endforeach; ?>
                        <th>Nilai Akhir</th>
                        <th style="background: #4f46e5;">Skor SMART</th> 
                        <th>Ranking</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($hasil_final, 0);
                    while ($row = mysqli_fetch_assoc($hasil_final)): 
                        $current_rincian = [];
                        foreach($rankingData as $rd) {
                            if($rd['nama_siswa'] == $row['nama_siswa']) {
                                $current_rincian = $rd['rincian'];
                                break;
                            }
                        }
                    ?>
                    <tr>
                        <td><span class="alternative-badge"><?= $row['kode_alternatif'] ?></span></td>
                        <td style="text-align:left; font-weight:bold;"><?= htmlspecialchars($row['nama_siswa']) ?></td>
                        
                        <?php foreach ($kriteria_list as $k): ?>
                            <td><?= $current_rincian[$k['id_kriteria']] ?? 0 ?></td>
                        <?php endforeach; ?>

                        <td class="final-score"><?= number_format($row['nilai_akhir'], 4) ?></td>
                        
                        <td style="color: #4f46e5; font-weight: bold; font-size: 1.1rem;">
                            <?= number_format($row['skor_smart'], 2) ?>
                        </td>
                        
                        <td>
                            <div class="Ranking-badge <?= ($row['ranking'] <= 3) ? 'rank-'.$row['ranking'] : 'rank-other' ?>">
                                <?= $row['ranking'] ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php else: ?>
            <div style="padding: 50px; text-align: center;">
                <i class="fas fa-database" style="font-size: 3rem; color: #cbd5e1;"></i>
                <h3 style="margin-top: 15px;">Tidak Ada Data</h3>
                <p>Silakan lakukan input nilai terlebih dahulu.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>