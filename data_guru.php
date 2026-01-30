<?php
include "./config/koneksi.php";
$conn = $koneksi;

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Proteksi Halaman: Hanya Admin yang boleh masuk
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: index.php");
    exit(); 
}

// Fitur DELETE (Hapus Guru)
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $delete = mysqli_query($conn, "DELETE FROM user WHERE id='$id' AND role='guru'");
    if ($delete) {
        echo "<script>alert('Akun guru berhasil dihapus!'); window.location='dashboard.php?page=data_guru';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Guru - SMART</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-bg: linear-gradient(135deg, #6e8efb, #a777e3);
            --white: #ffffff;
        }

        body { 
            font-family: 'Inter', sans-serif; 
            background: var(--primary-bg); 
            margin: 0; padding: 20px; 
            min-height: 100vh;
        }

        .container { 
            max-width: 1000px; margin: 40px auto; background: var(--white); 
            padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        .btn-tambah {
            background: #5e5ce6; color: white; padding: 12px 20px; border-radius: 10px;
            text-decoration: none; font-weight: bold; transition: 0.3s;
        }
        .btn-tambah:hover { background: #4d4bc7; }

        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f8fafc; padding: 15px; text-align: left; color: #4a5568; font-size: 13px; border-bottom: 2px solid #edf2f7; }
        td { padding: 15px; border-bottom: 1px solid #edf2f7; color: #2d3436; font-size: 14px; }

        .badge-mapel {
            background: #e0e7ff; color: #4338ca; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: bold;
        }

        .action-btns a { margin-right: 10px; text-decoration: none; font-size: 18px; }
        .btn-edit { color: #f59e0b; }
        .btn-hapus { color: #ef4444; }
        
        .top-nav { display: flex; justify-content: space-between; color: white; max-width: 1000px; margin: 0 auto; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2>Daftar Akun Guru</h2>
        <a href="tambah_guru.php" class="btn-tambah"><i class="fas fa-plus"></i> Tambah Guru Baru</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Username</th>
                <th>Mata Pelajaran</th>
                <th>Role</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            // Hanya memunculkan user yang rolenya 'guru'
            $query = mysqli_query($conn, "SELECT * FROM user WHERE role='guru' ORDER BY id DESC");
            while ($row = mysqli_fetch_assoc($query)) {
            ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><strong><?= $row['username']; ?></strong></td>
                <td><span class="badge-mapel"><?= $row['mapel']; ?></span></td>
                <td><i class="fas fa-user-tie"></i> <?= ucfirst($row['role']); ?></td>
                <td class="action-btns">
                    <a href="edit_guru.php?id=<?= $row['id']; ?>" class="btn-edit" title="Edit Data"><i class="fas fa-edit"></i></a>
                    <a href="data_guru.php?hapus=<?= $row['id']; ?>" class="btn-hapus" title="Hapus Akun" onclick="return confirm('Apakah Anda yakin ingin menghapus guru ini?')"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</div>

</body>
</html>