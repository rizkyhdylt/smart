<?php
include "./config/koneksi.php";
$conn = $koneksi;
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Cek ID
if (!isset($_GET['id'])) { header("Location: dashboard.php?page=data_guru"); exit(); }
$id = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data guru yang akan diedit
$res = mysqli_query($conn, "SELECT * FROM user WHERE id='$id'");
$data = mysqli_fetch_assoc($res);

// Ambil daftar kriteria untuk dropdown mapel (Dinamis)
$res_kriteria_list = mysqli_query($conn, "SELECT nama_kriteria FROM kriteria ORDER BY nama_kriteria ASC");

if (isset($_POST['update'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $mapel    = mysqli_real_escape_string($conn, $_POST['mapel']);
    
    // Logika: Update password hanya jika diinputkan baru
    if (!empty($_POST['password'])) {
        // ENKRIPSI PASSWORD BARU
        $password_plain = $_POST['password'];
        $password_hashed = password_hash($password_plain, PASSWORD_DEFAULT);
        
        $sql = "UPDATE user SET username='$username', password='$password_hashed', mapel='$mapel' WHERE id='$id'";
    } else {
        // Jika password kosong, hanya update username dan mapel saja
        $sql = "UPDATE user SET username='$username', mapel='$mapel' WHERE id='$id'";
    }
    
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Data guru berhasil diperbarui!'); window.location='dashboard.php?page=data_guru';</script>";
    } else {
        echo "<script>alert('Gagal memperbarui data: " . mysqli_error($conn) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Guru - SMART</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root { --primary-bg: linear-gradient(135deg, #6e8efb, #a777e3); --white: #ffffff; }
        body { font-family: 'Inter', sans-serif; background: var(--primary-bg); padding: 20px; display:flex; align-items:center; min-height:100vh; margin:0; }
        .container { width: 100%; max-width: 450px; background: var(--white); padding: 40px; border-radius: 25px; margin: 0 auto; box-shadow: 0 15px 35px rgba(0,0,0,0.2); }
        .header { text-align: center; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display:block; font-size: 11px; font-weight:800; color:#4a5568; margin-bottom:8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-control { width:100%; padding:14px; border:1.5px solid #e2e8f0; border-radius:12px; box-sizing:border-box; outline:none; transition: 0.3s; background: #fafbfc; }
        .form-control:focus { border-color: #6e8efb; background: #fff; box-shadow: 0 0 0 4px rgba(110, 142, 251, 0.1); }
        .btn-update { width:100%; padding:16px; background:#5e5ce6; color:white; border:none; border-radius:12px; font-weight:bold; cursor:pointer; transition: 0.3s; font-size: 15px; }
        .btn-update:hover { background: #4d4bc7; transform: translateY(-2px); }
        .info-pass { font-size: 11px; color: #718096; margin-top: 5px; display: block; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 style="margin:0; color:#2d3436;">Edit Akun Guru</h2>
            <p style="color:#718096; font-size:14px;">Perbarui informasi akses guru</p>
        </div>

        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($data['username']); ?>" required>
            </div>

            <div class="form-group">
                <label>Password Baru</label>
                <input type="password" name="password" class="form-control" placeholder="Biarkan kosong jika tetap">
                <small class="info-pass">*Kosongkan jika tidak ingin mengganti password lama.</small>
            </div>

            <div class="form-group">
                <label>Mata Pelajaran (Kriteria)</label>
                <select name="mapel" class="form-control" required>
                    <?php 
                    if (mysqli_num_rows($res_kriteria_list) > 0) {
                        while ($row_k = mysqli_fetch_assoc($res_kriteria_list)) {
                            $selected = ($data['mapel'] == $row_k['nama_kriteria']) ? 'selected' : '';
                            echo "<option value='".htmlspecialchars($row_k['nama_kriteria'])."' $selected>".strtoupper($row_k['nama_kriteria'])."</option>";
                        }
                    } else {
                        echo "<option value='".htmlspecialchars($data['mapel'])."'>".strtoupper($data['mapel'])."</option>";
                    }
                    ?>
                </select>
            </div>

            <button type="submit" name="update" class="btn-update">
                <i class="fas fa-save"></i> Simpan Perubahan
            </button>

            <a href="dashboard.php?page=data_guru" style="display:block; text-align:center; margin-top:20px; color:#a0aec0; text-decoration:none; font-weight:600; font-size:14px;">
                <i class="fas fa-times"></i> Batal
            </a>
        </form>
    </div>
</body>
</html>