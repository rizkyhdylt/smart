<?php 
include('./config/koneksi.php'); 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Generate kode alternatif otomatis
    $count_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa");
    $count_data = mysqli_fetch_assoc($count_query);
    $next_number = $count_data['total'] + 1;
    $kode_alternatif = "A" . $next_number;
    
    // Ambil data dari form
    $nis = mysqli_real_escape_string($koneksi, $_POST['nis']); // TAMBAHAN NIS
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $no_telp = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $kelas = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    
    // Cek apakah NIS sudah ada untuk menghindari duplikat
    $cek_nis = mysqli_query($koneksi, "SELECT nis FROM siswa WHERE nis = '$nis'");
    if (mysqli_num_rows($cek_nis) > 0) {
        echo "<script>alert('Error: NIS sudah terdaftar di sistem!'); window.history.back();</script>";
    } else {
        // Query INSERT dengan kolom NIS
        $query = "INSERT INTO siswa (nis, kode_alternatif, nama_siswa, jenis_kelamin, tanggal_lahir, alamat, no_telp, email, kelas) 
                  VALUES ('$nis', '$kode_alternatif', '$nama', '$jenis_kelamin', '$tanggal_lahir', '$alamat', '$no_telp', '$email', '$kelas')";
        
        if (mysqli_query($koneksi, $query)) {
            echo "<script>alert('Data berhasil ditambahkan dengan NIS: $nis'); window.location='dashboard.php?page=siswa';</script>";
        } else {
            echo "<script>alert('Error Database: " . mysqli_error($koneksi) . "');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah siswa | </title>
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
            padding: 20px;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .form-container {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e1e5e9;
            border-radius: 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
            font-family: 'Poppins', sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-row {
            display: flex;
            gap: 20px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8, #6a4190);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            color: white;
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #5a6268, #495057);
            transform: translateY(-2px);
        }

        .required {
            color: #e74c3c;
        }

        /* Style khusus untuk field kode alternatif */
        .kode-alternatif-info {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            border: 1px solid #2196f3;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .kode-alternatif-info i {
            color: #1976d2;
            font-size: 1.2rem;
        }

        .kode-alternatif-info span {
            color: #1976d2;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }

            .form-container {
                padding: 30px 20px;
            }

            .btn-group {
                flex-direction: column;
                align-items: center;
            }

            .btn {
                width: 200px;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
   <div class="container">
        <div class="header">
            <h1><i class="fas fa-user-plus"></i> Tambah Siswa Baru</h1>
            <p>Silakan isi form di bawah untuk menambah siswa baru</p>
        </div>

        <div class="form-container">
            <div class="kode-alternatif-info">
                <i class="fas fa-info-circle"></i>
                <span>Kode alternatif akan digenerate otomatis (A1, A2, A3, dst.)</span>
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nis"><i class="fas fa-id-card nis-icon"></i> Nomor Induk Siswa (NIS) <span class="required">*</span></label>
                    <input type="text" id="nis" name="nis" required placeholder="Masukkan nomor induk siswa (Contoh: 2024001)">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="nama"><i class="fas fa-user"></i> Nama Lengkap <span class="required">*</span></label>
                        <input type="text" id="nama" name="nama" required placeholder="Masukkan nama lengkap">
                    </div>
                    <div class="form-group">
                        <label for="jenis_kelamin"><i class="fas fa-venus-mars"></i> Jenis Kelamin <span class="required">*</span></label>
                        <select id="jenis_kelamin" name="jenis_kelamin" required>
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="tanggal_lahir"><i class="fas fa-calendar"></i> Tanggal Lahir <span class="required">*</span></label>
                        <input type="date" id="tanggal_lahir" name="tanggal_lahir" required>
                    </div>
                    <div class="form-group">
                        <label for="kelas"><i class="fas fa-school"></i> Kelas <span class="required">*</span></label>
                        <select id="kelas" name="kelas" required>
                            <option value="">-- Kelas --</option>
                            <option value="8-1">8-1</option>
                            <option value="8-2">8-2</option>
                            <option value="8-3">8-3</option>
                            <option value="8-4">8-4</option>
                            <option value="8-5">8-5</option>
                            <option value="8-6">8-6</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="alamat"><i class="fas fa-map-marker-alt"></i> Alamat <span class="required">*</span></label>
                    <textarea id="alamat" name="alamat" required placeholder="Masukkan alamat lengkap"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="no_telp"><i class="fas fa-phone"></i> No. Telepon <span class="required">*</span></label>
                        <input type="tel" id="no_telp" name="no_telp" required placeholder="08123456789">
                    </div>
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Email <span class="required">*</span></label>
                        <input type="email" id="email" name="email" required placeholder="nama@email.com">
                    </div>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Data
                    </button>
                    <a href="dashboard.php?page=siswa" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const requiredFields = document.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = '#e74c3c';
                    isValid = false;
                } else {
                    field.style.borderColor = '#e1e5e9';
                }
            });

            if (!isValid) {
                e.preventDefault();
                alert('Mohon lengkapi semua field yang wajib diisi!');
            }
        });

        // Phone number formatting
        document.getElementById('no_telp').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 13) {
                value = value.substr(0, 13);
            }
            e.target.value = value;
        });
    </script>
</body>
</html>