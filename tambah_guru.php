<?php
include "./config/koneksi.php";
$conn = $koneksi;

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Proteksi Halaman: Cek apakah user login sebagai 'admin'
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    echo "<script>alert('Akses Ditolak! Menu ini khusus untuk Administrator.'); window.location='index.php';</script>";
    exit(); 
}

// 1. AMBIL DAFTAR KRITERIA UNTUK PILIHAN MAPEL
// Query ini akan mengambil semua nama_kriteria yang ada di database
$res_kriteria_list = mysqli_query($conn, "SELECT nama_kriteria FROM kriteria ORDER BY nama_kriteria ASC");

// Logika Simpan ke Tabel User
if (isset($_POST['simpan'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    
    // ENKRIPSI PASSWORD: Menggunakan algoritma BCRYPT (default saat ini)
    $password_plain = $_POST['password'];
    $password_hashed = password_hash($password_plain, PASSWORD_DEFAULT);
    
    $mapel = mysqli_real_escape_string($conn, $_POST['mapel']);
    $role  = 'guru';

    $cek = mysqli_query($conn, "SELECT * FROM user WHERE username = '$username'");
    if (mysqli_num_rows($cek) > 0) {
        echo "<script>alert('Username sudah digunakan.');</script>";
    } else {
        // Simpan $password_hashed ke dalam database, BUKAN password plain
        $query = "INSERT INTO user (username, password, role, mapel) 
                  VALUES ('$username', '$password_hashed', '$role', '$mapel')";
        
        if (mysqli_query($conn, $query)) {
            echo "<script>alert('Akun Guru Berhasil Ditambahkan!'); window.location='dashboard.php?page=data_guru';</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Akun Guru - Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-bg: linear-gradient(135deg, #6e8efb, #a777e3);
            --white: #ffffff;
            --text-dark: #2d3436;
        }

        body { 
            font-family: 'Inter', 'Segoe UI', sans-serif; 
            background: var(--primary-bg); 
            margin: 0; padding: 20px; 
            min-height: 100vh;
        }

        .container { 
            width: 100%; max-width: 500px; background: var(--white); 
            padding: 40px; border-radius: 25px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
            margin: 40px auto;
        }

        .header { text-align: center; margin-bottom: 30px; }
        .header-icon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 70px; height: 70px; background: #f0f2f5; 
            border-radius: 20px; color: #6e8efb; font-size: 30px; margin-bottom: 15px;
        }
        .header h2 { margin: 0; color: var(--text-dark); font-size: 24px; font-weight: 800; }
        .header p { font-size: 14px; color: #718096; margin-top: 5px; }

        .form-group { margin-bottom: 25px; }
        .form-group label { 
            display: block; font-size: 11px; font-weight: 800; 
            margin-bottom: 10px; color: #4a5568; text-transform: uppercase; 
            letter-spacing: 1px;
        }
        
        .form-control {
            width: 100%; padding: 14px 18px; border: 1.5px solid #e2e8f0; border-radius: 12px;
            font-size: 14px; outline: none; box-sizing: border-box; transition: 0.3s;
            background: #fafbfc;
        }
        .form-control:focus { 
            border-color: #a777e3; background: #fff;
            box-shadow: 0 0 0 4px rgba(167, 119, 227, 0.1); 
        }

        .role-badge {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 8px 18px; background: #f0f2f5; 
            border-radius: 10px; font-size: 13px; font-weight: 700; color: #5e5ce6;
        }

        .btn-save {
            width: 100%; padding: 16px; background: #5e5ce6; color: white; border: none;
            border-radius: 12px; font-weight: bold; cursor: pointer; transition: 0.3s; 
            margin-top: 10px; font-size: 15px; display: flex; align-items: center; justify-content: center; gap: 10px;
        }
        .btn-save:hover { background: #4d4bc7; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(94, 92, 230, 0.3); }
        
        .btn-back {
            display: block; text-align: center; margin-top: 25px; font-size: 14px;
            color: #a0aec0; text-decoration: none; font-weight: 600; transition: 0.2s;
        }
        .btn-back:hover { color: #718096; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div class="header-icon">
            <i class="fas fa-user-plus"></i>
        </div>
        <h2>Tambah Akun Guru</h2>
        <p>Input data login untuk guru baru</p>
    </div>

    <form method="POST">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" class="form-control" placeholder="Masukkan username guru" required autocomplete="off">
        </div>
        
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
        </div>

        <div class="form-group">
            <label>Role / Peran</label>
            <div class="role-badge"><i class="fas fa-user-tie"></i> GURU</div>
        </div>

        <div class="form-group">
            <label>Mata Pelajaran yang Diampu</label>
            <select name="mapel" class="form-control" required>
                <option value="">-- Pilih Mapel dari Kriteria --</option>
                <?php 
                // Loop data dari tabel kriteria
                if ($res_kriteria_list && mysqli_num_rows($res_kriteria_list) > 0) {
                    while ($row_k = mysqli_fetch_assoc($res_kriteria_list)) {
                        echo "<option value='".htmlspecialchars($row_k['nama_kriteria'])."'>".strtoupper($row_k['nama_kriteria'])."</option>";
                    }
                } else {
                    echo "<option value='' disabled>Kriteria belum ada / Tabel rusak</option>";
                }
                ?>
            </select>
            <small style="color: #888; font-size: 0.8em; margin-top: 5px; display: block;">
                *Pilihan ini diambil otomatis dari data Kriteria.
            </small>
        </div>

        <button type="submit" name="simpan" class="btn-save">
            <i class="fas fa-check-circle"></i> Daftarkan Guru
        </button>
        
        <a href="dashboard.php?page=data_guru" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Manajemen User</a>
    </form>
</div>

</body>
</html> 