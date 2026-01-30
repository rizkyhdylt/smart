<?php include('./config/koneksi.php'); 
// Pastikan session dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah user sudah login
if (!isset($_SESSION['username'])) {
    // Jika belum login, arahkan paksa ke halaman login
    header("Location: login.php");
    exit();
}
// ambil kelas dari URL
$kelas_terpilih = isset($_GET['kelas']) ? trim($_GET['kelas']) : '';

// default query (SEMUA DATA)
$sql = "SELECT * FROM siswa";
$params = [];
$types  = "";

// jika filter kelas dipilih
if ($kelas_terpilih !== '') {
    $sql .= " WHERE kelas = ?";
    $params[] = $kelas_terpilih;
    $types .= "s";
}

$sql .= " ORDER BY kode_alternatif ASC";

// eksekusi query
if (!empty($params)) {
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);
} else {
    $query = mysqli_query($koneksi, $sql);
}

// ambil daftar kelas
$kelas_list = mysqli_query(
    $koneksi,
    "SELECT DISTINCT kelas FROM siswa ORDER BY kelas ASC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data siswa</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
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

        .container {
            max-width: 100%;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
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
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2, #f093fb);
        }

        /* FILTER */
        .filter-box {
            margin: 15px 0;
        }

        .filter-box select {
            padding: 10px 16px;
            border-radius: 20px;
            border: 1px solid #ddd;
            font-weight: 500;
            cursor: pointer;
        }

        /* INFO FILTER */
        .info-filter {
            margin-bottom: 10px;
            color: #667eea;
            font-weight: 500;
        }

        .table-header {
            padding: 25px 30px 20px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            border-bottom: 1px solid rgba(102, 126, 234, 0.1);
        }

        .table-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .title-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .title-left i {
            font-size: 1.8rem;
            background: linear-gradient(45deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .title-left h2 {
            font-size: 1.6rem;
            color: #333;
            font-weight: 600;
        }

        .button-group {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        .back-btn, .add-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            color: white;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            white-space: nowrap;
        }

        .back-btn {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.3);
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.4);
            background: linear-gradient(135deg, #5a6268, #495057);
        }

        .add-btn {
            background: linear-gradient(135deg, #28a745, #20c997);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
        }

        .add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
            background: linear-gradient(135deg, #218838, #1ea085);
        }

        .stats {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            background: white;
            border-radius: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border: 1px solid rgba(102, 126, 234, 0.1);
            font-size: 0.9rem;
        }

        .stat-item i {
            color: #667eea;
        }

        .stat-item span {
            font-weight: 500;
            color: #555;
        }

        .table-container {
            padding: 20px 30px 30px;
            overflow-x: auto;
        }

        .table-wrapper {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            min-width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
            background: white;
            min-width: 1200px;
        }

        thead {
            background: linear-gradient(135deg, #667eea, #764ba2);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        th {
            padding: 16px 12px;
            text-align: left;
            color: white;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            white-space: nowrap;
        }

        th:not(:last-child)::after {
            content: '';
            position: absolute;
            right: 0;
            top: 25%;
            height: 50%;
            width: 1px;
            background: rgba(255, 255, 255, 0.2);
        }

        tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        tbody tr:hover {
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.05), rgba(118, 75, 162, 0.05));
            box-shadow: 0 2px 10px rgba(102, 126, 234, 0.1);
        }

        td {
            padding: 14px 12px;
            color: #555;
            font-weight: 400;
            position: relative;
            vertical-align: middle;
            font-size: 0.9rem;
        }

        .kode-alternatif {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            box-shadow: 0 3px 10px rgba(102, 126, 234, 0.3);
            white-space: nowrap;
        }

        .employee-name {
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .employee-name::before {
            content: '👤';
            font-size: 1rem;
        }

        .gender {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            white-space: nowrap;
        }

        .gender.male {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            color: #1976d2;
        }

        .gender.female {
            background: linear-gradient(135deg, #fce4ec, #f8bbd9);
            color: #c2185b;
        }

        .date {
            font-family: 'Courier New', monospace;
            background: #f5f5f5;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.85rem;
            white-space: nowrap;
        }

        .contact-info {
            font-size: 0.85rem;
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .email {
            color: #667eea;
            text-decoration: none;
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .email:hover {
            text-decoration: underline;
        }

        .department {
            display: inline-block;
            padding: 5px 12px;
            background: linear-gradient(135deg, #e8f5e8, #c8e6c9);
            color: #388e3c;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            white-space: nowrap;
        }

        .alamat-cell {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .alamat-cell:hover {
            white-space: normal;
            overflow: visible;
            background: #f8f9fa;
            z-index: 5;
            position: relative;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 8px;
            padding: 12px;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
            justify-content: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-edit {
            background: linear-gradient(135deg, #ffc107, #ffb300);
            color: white;
            box-shadow: 0 3px 12px rgba(255, 193, 7, 0.3);
        }

        .btn-edit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 193, 7, 0.4);
            background: linear-gradient(135deg, #e0a800, #e69500);
        }

        .btn-delete {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            box-shadow: 0 3px 12px rgba(220, 53, 69, 0.3);
        }

        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
            background: linear-gradient(135deg, #c82333, #bd2130);
        }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #888;
        }

        .no-data i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.3;
        }

        /* Custom Scrollbar */
        .table-container::-webkit-scrollbar {
            height: 8px;
        }

        .table-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .table-container::-webkit-scrollbar-thumb {
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 10px;
        }

        .table-container::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(90deg, #5a6fd8, #6a4190);
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .container {
                margin: 0 10px;
            }
            
            .table-container {
                padding: 15px 20px 25px;
            }

            table {
                min-width: 1100px;
            }

            th, td {
                padding: 12px 10px;
                font-size: 0.85rem;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .header p {
                font-size: 1rem;
            }

            .container {
                border-radius: 15px;
                margin: 0 5px;
            }

            .table-header {
                padding: 20px 15px;
            }

            .table-container {
                padding: 15px 10px 20px;
            }

            .table-title {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .title-left h2 {
                font-size: 1.4rem;
            }

            .button-group {
                width: 100%;
                justify-content: space-between;
            }

            .stats {
                gap: 10px;
                justify-content: flex-start;
            }

            .stat-item {
                padding: 8px 12px;
                font-size: 0.8rem;
            }

            th, td {
                padding: 10px 8px;
                font-size: 0.8rem;
            }

            .contact-info {
                max-width: 120px;
            }

            .alamat-cell {
                max-width: 150px;
            }
        }

        @media (max-width: 480px) {
            .header h1 {
                font-size: 1.6rem;
            }
            
            .title-left h2 {
                font-size: 1.2rem;
            }

            .button-group {
                flex-direction: column;
                width: 100%;
            }

            .back-btn, .add-btn {
                width: 100%;
                justify-content: center;
                padding: 12px 20px;
            }

            .stats {
                flex-direction: column;
                align-items: center;
            }

            .stat-item {
                width: 100%;
                justify-content: center;
            }

            th, td {
                padding: 8px 6px;
                font-size: 0.75rem;
            }

            .contact-info {
                max-width: 100px;
            }

            .alamat-cell {
                max-width: 120px;
            }

            .btn {
                width: 28px;
                height: 28px;
                font-size: 0.8rem;
            }
        }

        /* Loading Animation */
        .loading {
            text-align: center;
            padding: 40px;
            color: #667eea;
        }

        .loading i {
            font-size: 2rem;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Fade in animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeInUp 0.5s ease forwards;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="table-header">
            <div class="table-title">
                <div class="title-left">
                    <i class="fas fa-users"></i>
                    <h2>Data siswa</h2>
                </div>
                <div class="button-group">
                    <a href="dashboard.php" class="back-btn">
                        <i class="fas fa-arrow-left"></i>
                        Kembali ke Dashboard
                    </a>
                    <a href="tambah_siswa.php" class="add-btn">
                        <i class="fas fa-plus"></i>
                        Tambah siswa
                    </a>
                </div>
            </div>
            <!-- FILTER KELAS -->
            <form method="GET" action="dashboard.php" class="filter-box">
                <input type="hidden" name="page" value="siswa">
                <select name="kelas" onchange="this.form.submit()">
                    <option value="">🔍 Semua Kelas</option>
                    <?php while ($k = mysqli_fetch_assoc($kelas_list)) : ?>
                        <option value="<?= htmlspecialchars($k['kelas']); ?>"
                            <?= ($kelas_terpilih === $k['kelas']) ? 'selected' : ''; ?>>
                            Kelas <?= htmlspecialchars($k['kelas']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </form>


             <?php if ($kelas_terpilih): ?>
                <div class="info-filter">
                    Menampilkan siswa kelas <b><?= htmlspecialchars($kelas_terpilih); ?></b>
                </div>
            <?php endif; ?>
            <div class="stats">
                <?php
                $total_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa");
                $total_data = mysqli_fetch_assoc($total_query);
                
                $male_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa WHERE jenis_kelamin = 'L'");
                $male_data = mysqli_fetch_assoc($male_query);
                
                $female_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa WHERE jenis_kelamin = 'P'");
                $female_data = mysqli_fetch_assoc($female_query);
                ?>
                <div class="stat-item">
                    <i class="fas fa-users"></i>
                    <span>Total: <?php echo $total_data['total']; ?> siswa</span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-male"></i>
                    <span>Laki-laki: <?php echo $male_data['total']; ?></span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-female"></i>
                    <span>Perempuan: <?php echo $female_data['total']; ?></span>
                </div>
            </div>
        </div>

        <div class="table-container">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th><i class="fas fa-code"></i> Kode</th>
                            <th><i class="fas fa-user"></i> Nama</th>
                            <th><i class="fas fa-id-card"></i> NIS</th>
                            <th><i class="fas fa-venus-mars"></i> Gender</th>
                            <th><i class="fas fa-calendar"></i> Tgl Lahir</th>
                            <th><i class="fas fa-map-marker-alt"></i> Alamat</th>
                            <th><i class="fas fa-phone"></i> No Telp</th>
                            <th><i class="fas fa-envelope"></i> Email</th>
                            <th><i class="fas fa-briefcase"></i> Kelas</th>
                            <th><i class="fas fa-cogs"></i> Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (mysqli_num_rows($query) > 0) {
                            while ($data = mysqli_fetch_assoc($query)) {
                                $gender_class = ($data['jenis_kelamin'] == 'L') ? 'male' : 'female';
                                $gender_text = ($data['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan';
                                $gender_icon = ($data['jenis_kelamin'] == 'L') ? 'fas fa-male' : 'fas fa-female';
                                
                                echo "<tr class='fade-in'>";
                                
                                // Tampilkan kode alternatif
                                echo "<td><div class='kode-alternatif'><i class='fas fa-tag'></i> " . htmlspecialchars($data['kode_alternatif'] ?? 'N/A') . "</div></td>";
                                echo "<td><span class='date' style='background: #eef2ff; color: #4e73df; font-weight: bold;'>" . htmlspecialchars($data['nis'] ?? '-') . "</span></td>";
                                echo "<td><div class='employee-name'>" . htmlspecialchars($data['nama_siswa']) . "</div></td>";
                                echo "<td><span class='gender $gender_class'><i class='$gender_icon'></i> $gender_text</span></td>";
                                echo "<td><span class='date'>" . date('d/m/Y', strtotime($data['tanggal_lahir'])) . "</span></td>";
                                echo "<td class='alamat-cell' title='" . htmlspecialchars($data['alamat']) . "'>" . htmlspecialchars($data['alamat']) . "</td>";
                                echo "<td class='contact-info'>" . htmlspecialchars($data['no_telp']) . "</td>";
                                echo "<td class='contact-info'><a href='mailto:" . htmlspecialchars($data['email']) . "' class='email' title='" . htmlspecialchars($data['email']) . "'>" . htmlspecialchars($data['email']) . "</a></td>";
                                echo "<td><span class='department'>" . htmlspecialchars($data['kelas']) . "</span></td>";
                                echo "<td>";
                                echo "<div class='action-buttons'>";
                                
                                // Edit button
                                echo "<a href='edit_siswa.php?nama=" . urlencode($data['nama_siswa']) . "&email=" . urlencode($data['email']) . "' class='btn btn-edit' title='Edit siswa'>";
                                echo "<i class='fas fa-edit'></i>";
                                echo "</a>";
                                
                                // Delete button
                                echo "<a href='hapus_siswa.php?nama=" . urlencode($data['nama_siswa']) . "&email=" . urlencode($data['email']) . "' class='btn btn-delete' data-nama='" . htmlspecialchars($data['nama_siswa'], ENT_QUOTES) . "' title='Hapus siswa'>";
                                echo "<i class='fas fa-trash'></i>";
                                echo "</a>";
                                
                                echo "</div>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr>";
                            echo "<td colspan='9' class='no-data'>";
                            echo "<i class='fas fa-inbox'></i>";
                            echo "<h3>Belum Ada Data siswa</h3>";
                            echo "<p>Silakan tambahkan data siswa terlebih dahulu.</p>";
                            echo "</td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Enhanced loading animation
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    row.style.transition = 'all 0.6s ease';
                    row.style.opacity = '1';
                    row.style.transform = 'translateY(0)';
                }, index * 50);
            });

            // Add smooth scroll indicator for table
            const tableContainer = document.querySelector('.table-container');
            const table = document.querySelector('table');
            
            if (table.scrollWidth > tableContainer.clientWidth) {
                // Add scroll indicator
                const scrollIndicator = document.createElement('div');
                scrollIndicator.innerHTML = '<i class="fas fa-chevron-right"></i> Geser untuk melihat lebih banyak';
                scrollIndicator.style.cssText = `
                    position: absolute;
                    right: 20px;
                    top: 50%;
                    transform: translateY(-50%);
                    background: rgba(102, 126, 234, 0.9);
                    color: white;
                    padding: 8px 12px;
                    border-radius: 20px;
                    font-size: 0.8rem;
                    animation: pulse 2s infinite;
                    z-index: 100;
                `;
                
                tableContainer.style.position = 'relative';
                tableContainer.appendChild(scrollIndicator);
                
                // Hide indicator after scroll
                tableContainer.addEventListener('scroll', function() {
                    if (this.scrollLeft > 50) {
                        scrollIndicator.style.display = 'none';
                    }
                });
            }
        });

        // Add pulse animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes pulse {
                0% { opacity: 1; }
                50% { opacity: 0.7; }
                100% { opacity: 1; }
            }
        `;
        document.head.appendChild(style);

        // Enhanced row interaction
        document.querySelectorAll('tbody tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                if (!this.querySelector('.action-buttons').matches(':hover')) {
                    this.style.transform = 'translateX(3px)';
                }
            });

            row.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0)';
            });
        });

        // Smooth delete confirmation (use data-nama so we show a single helpful dialog)
        document.querySelectorAll('.btn-delete').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                // Prefer data-nama attribute; fallback to title if not present
                const nama = this.dataset.nama || this.getAttribute('title') || '';
                const display = nama ? ` ${nama}` : '';

                if (confirm(`⚠️ PERINGATAN!\n\nApakah Anda yakin ingin menghapus data${display}?\n\nData yang dihapus tidak dapat dikembalikan!`)) {
                    // Add loading state
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                    this.style.pointerEvents = 'none';
                    
                    // Navigate after short delay
                    setTimeout(() => {
                        window.location.href = this.href;
                    }, 500);
                }
            });
        });
    </script>
</body>
</html>