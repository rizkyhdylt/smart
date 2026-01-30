<?php 
include('./config/koneksi.php');

// Handle deletion request
if (isset($_POST['confirm_delete'])) {
    $nama_siswa = mysqli_real_escape_string($koneksi, $_POST['nama_siswa']);
    
    // Start transaction
    mysqli_autocommit($koneksi, false);
    
    try {
        // 1. Hapus data penilaian yang terkait
        $delete_penilaian = "DELETE FROM penilaian WHERE nama_siswa = '$nama_siswa'";
        $result1 = mysqli_query($koneksi, $delete_penilaian);
        
        if (!$result1) {
            throw new Exception("Error deleting penilaian: " . mysqli_error($koneksi));
        }
        
        // 2. Hapus data siswa
        $delete_siswa = "DELETE FROM siswa WHERE nama_siswa = '$nama_siswa'";
        $result2 = mysqli_query($koneksi, $delete_siswa);
        
        if (!$result2) {
            throw new Exception("Error deleting siswa: " . mysqli_error($koneksi));
        }
        
        // Commit transaction
        mysqli_commit($koneksi);
        
        echo "<script>
                alert('Data siswa dan penilaian terkait berhasil dihapus!');
                window.location.href = 'dashboard.php?page=siswa';
              </script>";
        exit;
        
    } catch (Exception $e) {
        // Rollback transaction
        mysqli_rollback($koneksi);
        echo "<script>alert('Error: " . $e->getMessage() . "');</script>";
    }
    
    // Reset autocommit
    mysqli_autocommit($koneksi, true);
}

// Get employee data and check related records
$employee_data = null;
$related_records = [];

if (isset($_GET['nama'])) {
    $nama = mysqli_real_escape_string($koneksi, $_GET['nama']);
    
    // Get employee data
    $query = "SELECT * FROM siswa WHERE nama_siswa = '$nama'";
    $result = mysqli_query($koneksi, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $employee_data = mysqli_fetch_assoc($result);
        
        // Check for related records
        $check_penilaian = "SELECT COUNT(*) as count FROM penilaian WHERE nama_siswa = '$nama'";
        $penilaian_result = mysqli_query($koneksi, $check_penilaian);
        if ($penilaian_result) {
            $penilaian_count = mysqli_fetch_assoc($penilaian_result)['count'];
            if ($penilaian_count > 0) {
                $related_records[] = "Penilaian ($penilaian_count record)";
            }
        }
    }
}

if (!$employee_data) {
    echo "<script>
            alert('Data siswa tidak ditemukan!');
            window.location.href = 'dashboard.php?page=siswa';
          </script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus siswa</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            min-height: 100vh;
            padding: 20px 10px;
            position: relative;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
        }

        .header {
            padding: 30px 40px;
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(220, 53, 69, 0.05));
            border-bottom: 1px solid rgba(220, 53, 69, 0.1);
            text-align: center;
        }

        .header i {
            font-size: 3rem;
            color: #dc3545;
            margin-bottom: 15px;
        }

        .header h2 {
            color: #dc3545;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .content {
            padding: 30px 40px;
        }

        .employee-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            border: 2px solid #e9ecef;
        }

        .employee-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .employee-details {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .related-records {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .related-records h4 {
            color: #856404;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .related-records ul {
            color: #856404;
            margin-left: 20px;
        }

        .warning-text {
            color: #6c757d;
            margin-bottom: 30px;
            line-height: 1.6;
            text-align: center;
        }

        .danger-text {
            color: #dc3545;
            font-weight: 600;
        }

        .form-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 25px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            font-family: 'Poppins', sans-serif;
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            box-shadow: 0 8px 25px rgba(220, 53, 69, 0.3);
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(220, 53, 69, 0.4);
            background: linear-gradient(135deg, #c82333, #bd2130);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.3);
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(108, 117, 125, 0.4);
            background: #5a6268;
        }

        @media (max-width: 768px) {
            .container {
                margin: 0 10px;
                border-radius: 15px;
            }

            .header, .content {
                padding: 20px 25px;
            }

            .form-buttons {
                flex-direction: column;
            }

            .btn {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <i class="fas fa-exclamation-triangle"></i>
            <h2>Konfirmasi Hapus siswa</h2>
        </div>

        <div class="content">
            <div class="employee-info">
                <div class="employee-name">
                    <?php echo htmlspecialchars($employee_data['nama_siswa']); ?>
                </div>
                <div class="employee-details">
                    <?php if ($employee_data['kelas']): ?>
                        kelas: <?php echo htmlspecialchars($employee_data['kelas']); ?><br>
                    <?php endif; ?>
                    <?php if ($employee_data['email']): ?>
                        Email: <?php echo htmlspecialchars($employee_data['email']); ?>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($related_records)): ?>
            <div class="related-records">
                <h4>
                    <i class="fas fa-link"></i>
                    Data Terkait yang Akan Ikut Terhapus:
                </h4>
                <ul>
                    <?php foreach ($related_records as $record): ?>
                        <li><?php echo $record; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <p class="warning-text">
                <strong class="danger-text">PERINGATAN!</strong><br>
                Data siswa yang sudah dihapus tidak dapat dikembalikan lagi.
                <?php if (!empty($related_records)): ?>
                    <br><br>Menghapus siswa ini juga akan menghapus <strong class="danger-text">semua data terkait</strong> seperti penilaian, riwayat, dll.
                <?php endif; ?>
                <br><br>Apakah Anda yakin ingin menghapus data siswa ini?
            </p>

            <div class="form-buttons">
                <form method="POST" action="" style="display: inline;">
                    <input type="hidden" name="nama_siswa" value="<?php echo htmlspecialchars($employee_data['nama_siswa']); ?>">
                    <button type="submit" name="confirm_delete" class="btn btn-danger" onclick="return confirm('PERINGATAN: Semua data terkait juga akan terhapus!\n\nApakah Anda benar-benar yakin?')">
                        <i class="fas fa-trash"></i>
                        Ya, Hapus Semua Data
                    </button>
                </form>
                <a href="dashboard.php?page=siswa" class="btn btn-secondary">
                    <i class="fas fa-times"></i>
                    Batal
                </a>
            </div>
        </div>
    </div>
</body>
</html>