<?php
include "./config/koneksi.php";
$conn = $koneksi;

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['username'])) { header("Location: login.php"); exit(); }

$user_role = $_SESSION['role'] ?? 'guest';
$user_mapel = $_SESSION['mapel'] ?? '';

// --- AMBIL DAFTAR KELAS UNTUK DROPDOWN ---
$res_list_kelas = mysqli_query($conn, "SELECT DISTINCT kelas FROM siswa WHERE kelas IS NOT NULL AND kelas != '' ORDER BY kelas ASC");

// --- LOGIKA FILTER KELAS ---
$filter_kelas = $_GET['filter_kelas'] ?? ''; 

// 1. AMBIL DATA KRITERIA
if ($user_role === 'admin') {
    $res_kriteria = mysqli_query($conn, "SELECT * FROM kriteria ORDER BY id_kriteria ASC");
} else {
    $res_kriteria = mysqli_query($conn, "SELECT * FROM kriteria WHERE nama_kriteria = '$user_mapel' ORDER BY id_kriteria ASC");
}

$kriteria_data = [];
while ($k = mysqli_fetch_assoc($res_kriteria)) {
    $kriteria_data[] = $k;
}

// 2. PROSES SIMPAN MASSAL
if (isset($_POST['submit_massal'])) {
    $daftar_nama = $_POST['nama_siswa'];
    $nilai_input = $_POST['nilai']; 

    foreach ($daftar_nama as $index => $nama) {
        $nama_esc = mysqli_real_escape_string($conn, $nama);
        
        // Gunakan ON DUPLICATE KEY UPDATE agar tidak terjadi data ganda
        mysqli_query($conn, "INSERT INTO penilaian (nama_siswa, tanggal) 
                             VALUES ('$nama_esc', NOW()) 
                             ON DUPLICATE KEY UPDATE tanggal=NOW()");
        
        $res_id = mysqli_query($conn, "SELECT id_penilaian FROM penilaian WHERE nama_siswa='$nama_esc'");
        $row_id = mysqli_fetch_assoc($res_id);
        $id_p = $row_id['id_penilaian'];

        foreach ($kriteria_data as $id_k_data) {
            $id_k = $id_k_data['id_kriteria'];
            $val = isset($nilai_input[$index][$id_k]) ? (int)$nilai_input[$index][$id_k] : 0;

            mysqli_query($conn, "INSERT INTO penilaian_detail (id_penilaian, id_kriteria, nilai) 
                                 VALUES ('$id_p', '$id_k', '$val')
                                 ON DUPLICATE KEY UPDATE nilai='$val'");
        }

        // Hitung ulang Skor SMART
        $total_skor = 0;
        $q_hitung = mysqli_query($conn, "SELECT pd.nilai, k.bobot FROM penilaian_detail pd 
                                         JOIN kriteria k ON pd.id_kriteria = k.id_kriteria 
                                         WHERE pd.id_penilaian = '$id_p'");
        while($h = mysqli_fetch_assoc($q_hitung)){
            $total_skor += ($h['nilai'] / 100) * $h['bobot'];
        }
        
        $skor_final = round($total_skor * 100, 2);
        mysqli_query($conn, "UPDATE penilaian SET skor_smart = '$skor_final' WHERE id_penilaian = '$id_p'");
        
        // Update tabel hasil_akhir untuk keperluan ranking
        mysqli_query($conn, "INSERT INTO hasil_akhir (nama_siswa, skor_smart, tanggal) 
                             VALUES ('$nama_esc', '$skor_final', NOW()) 
                             ON DUPLICATE KEY UPDATE skor_smart='$skor_final', tanggal=NOW()");
    }
    $success = "✅ Berhasil menyimpan nilai!";
}

// 3. AMBIL DATA SISWA (DINAMIS: FILTER ATAU SEMUA)
$sql_siswa = "SELECT nama_siswa, kelas FROM siswa";
if ($filter_kelas != '') {
    $sql_siswa .= " WHERE kelas = '" . mysqli_real_escape_string($conn, $filter_kelas) . "'";
}
$sql_siswa .= " ORDER BY kelas ASC, nama_siswa ASC";
$query_siswa = mysqli_query($conn, $sql_siswa);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Input Nilai Siswa</title>
    <style>
        .container { max-width: 1150px; margin: 20px auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); font-family: 'Segoe UI', sans-serif; }
        .filter-box { background: #f8fafc; padding: 20px; border-radius: 10px; margin-bottom: 20px; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; }
        select { padding: 8px 15px; border-radius: 6px; border: 1px solid #cbd5e1; outline: none; }
        .table-container { width: 100%; overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; min-width: 600px; }
        thead th { background: #1e293b; color: white; padding: 12px; font-size: 0.9em; text-transform: uppercase; }
        tbody td { padding: 10px; border-bottom: 1px solid #f1f5f9; text-align: center; }
        .nama-col { text-align: left; font-weight: 600; background: #fcfcfc; padding-left: 20px; }
        .kelas-badge { font-size: 0.75em; background: #e2e8f0; padding: 2px 8px; border-radius: 4px; color: #475569; margin-left: 10px; }
        input[type="number"] { width: 60px; padding: 5px; border: 1px solid #ddd; border-radius: 4px; text-align: center; }
        .btn-save { background: #10b981; color: white; padding: 10px 25px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: 0.2s; }
        .btn-save:hover { background: #059669; }
        .alert { padding: 15px; background: #dcfce7; color: #166534; border-radius: 8px; margin-bottom: 20px; border: 1px solid #bbf7d0; }
        .role-tag { background: #334155; color: white; padding: 4px 12px; border-radius: 50px; font-size: 0.8em; }
    </style>
</head>
<body>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 style="margin: 0;">📊 Input Nilai Strategis</h2>
        <div class="role-tag">
            <i class="fas fa-user"></i> <?= strtoupper($user_role) ?> 
            <?= ($user_role == 'guru' ? "| Mapel: $user_mapel" : "") ?>
        </div>
    </div>

    <div class="filter-box">
    <form method="GET" action="dashboard.php" style="display: flex; align-items: center; gap: 10px;">
        
        <input type="hidden" name="page" value="penilaian">
        
        <label><strong>Tampilkan Kelas:</strong></label>
        <select name="filter_kelas" onchange="this.form.submit()">
            <option value="">-- Semua Kelas --</option>
            <?php 
            mysqli_data_seek($res_list_kelas, 0); 
            while($lk = mysqli_fetch_assoc($res_list_kelas)): 
            ?>
                <option value="<?= $lk['kelas'] ?>" <?= ($filter_kelas == $lk['kelas'] ? 'selected' : '') ?>>
                    Kelas <?= $lk['kelas'] ?>
                </option>
            <?php endwhile; ?>
        </select>
    </form>
    
    <div style="color: #64748b; font-size: 0.9em;">
        Menampilkan: <strong><?= ($filter_kelas == '' ? 'Semua Siswa' : 'Kelas ' . htmlspecialchars($filter_kelas)) ?></strong>
    </div>
</div>

    <?php if (isset($success)): ?><div class="alert"><?= $success ?></div><?php endif; ?>

    <form method="POST">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th style="text-align: left; padding-left: 20px;">Nama Siswa</th>
                        <?php foreach ($kriteria_data as $k): ?>
                            <th>
                                <?= htmlspecialchars($k['nama_kriteria']) ?>
                                <span style="display:block; font-size:0.7em; opacity: 0.8;">(<?= $k['bobot'] * 100 ?>%)</span>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $idx = 0;
                    if (mysqli_num_rows($query_siswa) > 0) {
                        while ($s = mysqli_fetch_assoc($query_siswa)): 
                            $nama_s = $s['nama_siswa'];
                            $kls_s = $s['kelas'];
                    ?>
                    <tr>
                        <td class="nama-col">
                            <?= htmlspecialchars($nama_s) ?>
                            <span class="kelas-badge"><?= htmlspecialchars($kls_s) ?></span>
                            <input type="hidden" name="nama_siswa[]" value="<?= $nama_s ?>">
                        </td>
                        <?php foreach ($kriteria_data as $k_row): 
                            $id_k = $k_row['id_kriteria'];
                            // Ambil nilai yang sudah ada dari database
                            $q_val = mysqli_query($conn, "SELECT d.nilai FROM penilaian_detail d 
                                       JOIN penilaian p ON d.id_penilaian = p.id_penilaian 
                                       WHERE p.nama_siswa = '$nama_s' AND d.id_kriteria = '$id_k'");
                            $d_val = mysqli_fetch_assoc($q_val);
                            $nilai_sekarang = $d_val['nilai'] ?? 0;
                        ?>
                            <td>
                                <input type="number" name="nilai[<?= $idx ?>][<?= $id_k ?>]" 
                                       value="<?= $nilai_sekarang ?>" min="0" max="100">
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php $idx++; endwhile; 
                    } else {
                        echo "<tr><td colspan='100%' style='padding: 30px; color: #94a3b8;'>Tidak ada data siswa ditemukan.</td></tr>";
                    } ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top: 25px; text-align: right;">
            <button type="submit" name="submit_massal" class="btn-save">
                💾 Simpan Nilai <?= ($filter_kelas != '' ? "Kelas $filter_kelas" : "Semua") ?>
            </button>
        </div>
    </form>
</div>

</body>
</html>