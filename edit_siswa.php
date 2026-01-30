<?php 
include('./config/koneksi.php');

// Handle form submission
if ($_POST) {
    $nis = $_POST['nis'];
    $nama_siswa = $_POST['nama_siswa'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $alamat = $_POST['alamat'];
    $no_telp = $_POST['no_telp'];
    $email = $_POST['email'];
    $kelas = $_POST['kelas'];
    $original_name = $_POST['original_name'];
    
    $update_query = "UPDATE siswa SET 
                    nis = '$nis',
                    nama_siswa = '$nama_siswa',
                    jenis_kelamin = '$jenis_kelamin',
                    tanggal_lahir = '$tanggal_lahir',
                    alamat = '$alamat',
                    no_telp = '$no_telp',
                    email = '$email',
                    kelas = '$kelas'
                    WHERE nama_siswa = '$original_name'";
    
    if (mysqli_query($koneksi, $update_query)) {
        echo "<script>
                alert('Data siswa berhasil diperbarui!');
                window.location.href = 'dashboard.php?page=siswa';
              </script>";
    } else {
        echo "<script>alert('Error: " . mysqli_error($koneksi) . "');</script>";
    }
}

// Get employee data - FIXED: Handle both 'id' and 'nama' parameters
$employee_data = null;

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // First, let's check what columns exist in the table
    $columns_query = mysqli_query($koneksi, "SHOW COLUMNS FROM siswa");
    $columns = [];
    while($col = mysqli_fetch_assoc($columns_query)) {
        $columns[] = $col['Field'];
    }
    
    // Try different approaches to find the record
    
    // Method 1: Try if ID is numeric and there's an auto increment ID column
    if (is_numeric($id)) {
        foreach(['id', 'id_siswa', 'employee_id', 'siswa_id'] as $id_column) {
            if (in_array($id_column, $columns)) {
                $query = mysqli_query($koneksi, "SELECT * FROM siswa WHERE $id_column = '$id'");
                if ($query && mysqli_num_rows($query) > 0) {
                    $employee_data = mysqli_fetch_assoc($query);
                    break;
                }
            }
        }
    }
    
    // Method 2: If not found or ID is not numeric, try using name
    if (!$employee_data) {
        $query = mysqli_query($koneksi, "SELECT * FROM siswa WHERE nama_siswa = '$id'");
        if ($query && mysqli_num_rows($query) > 0) {
            $employee_data = mysqli_fetch_assoc($query);
        }
    }
} elseif (isset($_GET['nama'])) {
    // ADDED: Handle 'nama' parameter from URL
    $nama = urldecode($_GET['nama']); // Decode URL encoding (+ becomes space)
    $nama = str_replace('+', ' ', $nama); // Extra safety for + to space conversion
    
    $query = mysqli_query($koneksi, "SELECT * FROM siswa WHERE nama_siswa = '" . mysqli_real_escape_string($koneksi, $nama) . "'");
    if ($query && mysqli_num_rows($query) > 0) {
        $employee_data = mysqli_fetch_assoc($query);
    }
}

// Check if employee data was found
if (!$employee_data) {
    echo "<script>
            alert('Data siswa tidak ditemukan!');
            window.location.href = 'dashboard.php?page=siswa';
          </script>";
    exit;
}

// Check if required parameters are missing
if (!isset($_GET['id']) && !isset($_GET['nama'])) {
    echo "<script>
            alert('ID siswa tidak ditemukan!');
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
    <title>Edit siswa</title>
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

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            color: white;
        }

        .header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 0 4px 15px rgba(0,0,0,0.2);
            background: linear-gradient(45deg, #fff, #e3f2fd);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
            font-weight: 300;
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

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #667eea, #764ba2, #f093fb);
        }

        .form-header {
            padding: 30px 40px 20px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-bottom: 1px solid rgba(102, 126, 234, 0.1);
        }

        .form-title {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 10px;
        }

        .form-title i {
            font-size: 2rem;
            background: linear-gradient(45deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .form-title h2 {
            font-size: 1.8rem;
            color: #333;
            font-weight: 600;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            color: #5a6fd8;
            transform: translateX(-5px);
        }

        .form-container {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 0.95rem;
        }

        .form-group label i {
            margin-right: 8px;
            color: #667eea;
            width: 16px;
        }

        .form-control {
            width: 100%;
            padding: 15px 18px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
        }

        .form-control:hover {
            border-color: #c1c7d0;
        }

        select.form-control {
            cursor: pointer;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 80px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e1e5e9;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 30px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            font-family: 'Poppins', sans-serif;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.4);
            background: linear-gradient(135deg, #5a6fd8, #6a4190);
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

        .required {
            color: #dc3545;
            margin-left: 3px;
        }

        @media (max-width: 768px) {
            .container {
                margin: 0 10px;
                border-radius: 15px;
            }

            .form-header, .form-container {
                padding: 20px 25px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .form-buttons {
                flex-direction: column;
            }

            .btn {
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px 5px;
            }

            .form-header, .form-container {
                padding: 15px 20px;
            }

            .header h1 {
                font-size: 1.7rem;
            }

            .form-title h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-header">
            <div class="form-title">
                <i class="fas fa-user-edit"></i>
                <h2>Edit siswa</h2>
            </div>
            <a href="dashboard.php?page=siswa" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Data siswa
            </a>
        </div>

        <div class="form-container">
            <form method="POST" action="">
                <input type="hidden" name="original_name" value="<?php echo htmlspecialchars($employee_data['nama_siswa']); ?>">
                <div class="form-group">
                    <label for="nis">
                        <i class="fas fa-id-card"></i>
                        NIS (Nomor Induk Siswa) <span class="required">*</span>
                    </label>
                    <input type="text" 
                        id="nis" 
                        name="nis" 
                        class="form-control" 
                        value="<?php echo htmlspecialchars($siswa_data['nis'] ?? ''); ?>"
                        placeholder="Masukkan NIS"
                        required>
                </div>
                <div class="form-group">
                    <label for="nama_siswa">
                        <i class="fas fa-user"></i>
                        Nama Lengkap <span class="required">*</span>
                    </label>
                    <input type="text" 
                           id="nama_siswa" 
                           name="nama_siswa" 
                           class="form-control" 
                           value="<?php echo htmlspecialchars($employee_data['nama_siswa']); ?>"
                           required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="jenis_kelamin">
                            <i class="fas fa-venus-mars"></i>
                            Jenis Kelamin <span class="required">*</span>
                        </label>
                        <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                            <option value="">Pilih Jenis Kelamin</option>
                            <option value="L" <?php echo ($employee_data['jenis_kelamin'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                            <option value="P" <?php echo ($employee_data['jenis_kelamin'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="tanggal_lahir">
                            <i class="fas fa-calendar"></i>
                            Tanggal Lahir <span class="required">*</span>
                        </label>
                        <input type="date" 
                               id="tanggal_lahir" 
                               name="tanggal_lahir" 
                               class="form-control" 
                               value="<?php echo $employee_data['tanggal_lahir']; ?>"
                               required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="alamat">
                        <i class="fas fa-map-marker-alt"></i>
                        Alamat <span class="required">*</span>
                    </label>
                    <textarea id="alamat" 
                              name="alamat" 
                              class="form-control" 
                              required><?php echo htmlspecialchars($employee_data['alamat'] ?? ''); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="no_telp">
                            <i class="fas fa-phone"></i>
                            No. Telepon <span class="required">*</span>
                        </label>
                        <input type="tel" 
                               id="no_telp" 
                               name="no_telp" 
                               class="form-control" 
                               value="<?php echo htmlspecialchars($employee_data['no_telp'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="email">
                            <i class="fas fa-envelope"></i>
                            Email <span class="required">*</span>
                        </label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-control" 
                               value="<?php echo htmlspecialchars($employee_data['email'] ?? ''); ?>"
                               required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="kelas">
                        <i class="fas fa-briefcase"></i>
                        kelas/Departemen <span class="required">*</span>
                    </label>
                    <input type="text" 
                           id="kelas" 
                           name="kelas" 
                           class="form-control" 
                           value="<?php echo htmlspecialchars($employee_data['kelas'] ?? ''); ?>"
                           required>
                </div>

                <div class="form-buttons">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Update Data
                    </button>
                    <a href="dashboard.php?page=siswa" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Add form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            
            form.addEventListener('submit', function(e) {
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.style.borderColor = '#dc3545';
                        field.focus();
                    } else {
                        field.style.borderColor = '#e1e5e9';
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    alert('Mohon lengkapi semua field yang wajib diisi!');
                }
            });
            
            // Add smooth focus animations
            const inputs = document.querySelectorAll('.form-control');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                
                input.addEventListener('blur', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>