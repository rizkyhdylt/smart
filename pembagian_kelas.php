<?php
include "./config/koneksi.php";
$conn = $koneksi;

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['username'])) { header("Location: login.php"); exit(); }

// Identifikasi Role User
$is_admin = ($_SESSION['role'] === 'admin');

// 1. Ambil Total Siswa dari hasil_akhir
$res_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM hasil_akhir");
$data_total = mysqli_fetch_assoc($res_total);
$total_siswa = $data_total['total'] ?? 0;

// 2. Ambil Input atau Set Default
// Jika Guru login, paksa menggunakan nilai default atau nilai yang sudah ada (tidak bisa ubah via POST)
$tingkat_kelas = $_POST['tingkat_kelas'] ?? '9';
$mode = $_POST['mode'] ?? 'jumlah_kelas';
$input_val = (int)($_POST['input_val'] ?? 4);

// PROTEKSI SERVER-SIDE: Jika bukan admin, abaikan perubahan input
if (!$is_admin && isset($_POST['submit_generate'])) {
    echo "<script>alert('Akses Ditolak! Hanya Administrator yang boleh mengubah pembagian kelas.');</script>";
    // Reset ke nilai default agar tidak terproses
    $input_val = 4; 
}

if ($input_val < 1) $input_val = 1;

// 3. Logika Perhitungan Rombel
if ($mode == 'jumlah_kelas') {
    $jumlah_kelas = $input_val;
    $siswa_per_kelas = ($total_siswa > 0) ? ceil($total_siswa / $jumlah_kelas) : 0;
} else {
    $siswa_per_kelas = $input_val;
    $jumlah_kelas = ($total_siswa > 0) ? ceil($total_siswa / $siswa_per_kelas) : 0;
}

// 4. Ambil data urut peringkat SMART
$query_peringkat = "SELECT nama_siswa, skor_smart FROM hasil_akhir ORDER BY ranking ASC";
$result_peringkat = mysqli_query($conn, $query_peringkat);
$siswa_sorted = [];
while ($row = mysqli_fetch_assoc($result_peringkat)) { $siswa_sorted[] = $row; }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pembagian Kelas - Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* ... Style CSS Anda tetap sama ... */
        :root { background: linear-gradient(120deg, #667eea, #764ba2); --card-shadow: 0 15px 35px rgba(0,0,0,0.1); --text-dark: #2c3e50; }
        body { font-family: 'Inter', sans-serif; background: var(--primary-bg); margin: 0; padding: 30px; min-height: 100vh; color: var(--text-dark); }
        .container { max-width: 1100px; margin: 0 auto; background: white; padding: 40px; border-radius: 25px; box-shadow: var(--card-shadow); }
        .main-header { display: flex; align-items: center; gap: 20px; margin-bottom: 30px; }
        .main-header i { font-size: 40px; color: #5e5ce6; }
        .filter-panel { background: #f8fafc; border-radius: 15px; padding: 20px; margin-bottom: 30px; border: 1px solid #edf2f7; }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 15px; align-items: flex-end; }
        .input-box label { display: block; font-size: 12px; font-weight: bold; margin-bottom: 8px; color: #4a5568; }
        .input-box input, .input-box select { width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 13px; outline: none; }
        .btn-gen { background: #5e5ce6; color: white; border: none; padding: 11px 20px; border-radius: 8px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-gen:disabled { background: #a0aec0; cursor: not-allowed; }
        .btn-excel { background: #00b894; color: white; text-decoration: none; padding: 11px 20px; border-radius: 8px; font-weight: bold; display: inline-flex; align-items: center; gap: 5px; font-size: 13px; }
        .kelas-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; }
        .card-kelas { background: #ffffff; border: 1px solid #edf2f7; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        .card-kelas-header { background: #2d3436; color: white; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }
        .siswa-list { width: 100%; border-collapse: collapse; }
        .siswa-list td { padding: 12px 20px; font-size: 13px; border-bottom: 1px solid #f8fafc; }
        .skor { text-align: right; color: #5e5ce6; font-weight: 800; }
        .read-only-badge { background: #fff3cd; color: #856404; padding: 5px 15px; border-radius: 8px; font-size: 12px; margin-bottom: 15px; display: inline-block; border: 1px solid #ffeeba; }
    </style>
</head>
<body>
<div class="container">
    <div class="main-header">
        <i class="fas fa-school"></i>
        <div>
            <h1>Pembagian Kelas Berdasarkan Ranking</h1>
            <p>Sistem otomatis pembagian rombel sekolah menggunakan hasil SMART Method.</p>
        </div>
    </div>

    <?php if (!$is_admin): ?>
        <div class="read-only-badge">
            <i class="fas fa-info-circle"></i> Mode Lihat: Anda tidak memiliki izin untuk mengubah parameter pembagian kelas.
        </div>
    <?php endif; ?>

    <form method="POST" class="filter-panel">
        <div class="form-row">
            <div class="input-box">
                <label>Tingkat Kelas</label>
                <input type="text" name="tingkat_kelas" value="<?= htmlspecialchars($tingkat_kelas) ?>" <?= !$is_admin ? 'readonly' : '' ?>>
            </div>
            <div class="input-box">
                <label>Metode Pembagian</label>
                <select name="mode" <?= !$is_admin ? 'disabled' : '' ?>>
                    <option value="jumlah_kelas" <?= $mode == 'jumlah_kelas' ? 'selected' : '' ?>>Bagi ke Jumlah Kelas</option>
                    <option value="kapasitas" <?= $mode == 'kapasitas' ? 'selected' : '' ?>>Berdasarkan Kapasitas</option>
                </select>
                <?php if (!$is_admin): ?><input type="hidden" name="mode" value="<?= $mode ?>"><?php endif; ?>
            </div>
            <div class="input-box">
                <label>Jumlah/Kapasitas</label>
                <input type="number" name="input_val" value="<?= $input_val ?>" <?= !$is_admin ? 'readonly' : '' ?>>
            </div>
            
            <?php if ($is_admin): ?>
                <button type="submit" name="submit_generate" class="btn-gen"><i class="fas fa-sync-alt"></i> Generate Kelas</button>
            <?php else: ?>
                <button type="button" class="btn-gen" disabled title="Hanya Admin yang bisa generate"><i class="fas fa-lock"></i> Terkunci</button>
            <?php endif; ?>

            <a href="export_excel.php" class="btn-excel"><i class="fas fa-file-excel"></i> Export ke Excel</a>
        </div>
        <div class="info-stat">
            Total Siswa: <strong><?= $total_siswa ?></strong> | Target: <strong>Kelas <?= $tingkat_kelas ?>-1</strong> s/d <strong><?= $tingkat_kelas ?>-<?= $jumlah_kelas ?></strong>
        </div>
    </form>

    <div class="kelas-grid">
        <?php
        if ($total_siswa > 0) {
            $idx = 0;
            for ($k = 1; $k <= $jumlah_kelas; $k++) {
                $current_limit = ($k == $jumlah_kelas) ? ($total_siswa - $idx) : $siswa_per_kelas;
                if ($current_limit <= 0) break;
                ?>
                <div class="card-kelas">
                    <div class="card-kelas-header">
                        <span>KELAS <?= htmlspecialchars($tingkat_kelas) ?>-<?= $k ?></span>
                        <span class="badge-count"><?= $current_limit ?> Siswa</span>
                    </div>
                    <table class="siswa-list">
                        <?php 
                        for ($s = 0; $s < $current_limit; $s++) {
                            if (isset($siswa_sorted[$idx])) {
                                $data = $siswa_sorted[$idx];
                                ?>
                                <tr>
                                    <td class="rank"><?= $idx + 1 ?>.</td>
                                    <td class="nama"><?= htmlspecialchars($data['nama_siswa']) ?></td>
                                    <td class="skor"><?= number_format($data['skor_smart'], 2) ?></td>
                                </tr>
                                <?php $idx++;
                            }
                        }
                        ?>
                    </table>
                </div>
                <?php
            }
        } else {
            echo "<div style='grid-column: 1/-1; text-align: center; padding: 50px; color: #cbd5e0;'>Belum ada data penilaian.</div>";
        }
        ?>
    </div>
</div>
</body>
</html>