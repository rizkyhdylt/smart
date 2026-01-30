<?php
include('./config/koneksi.php');
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
// Get current page from URL parameter
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Hitung total kriteria
$q_kriteria = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kriteria");
$d_kriteria = mysqli_fetch_assoc($q_kriteria);
$total_kriteria = $d_kriteria['total'];

// Hitung total siswa
$q_siswa = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa");
$d_siswa = mysqli_fetch_assoc($q_siswa);
$total_siswa = $d_siswa['total'];

// Hitung total penilaian
$q_penilaian = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM penilaian");
$d_penilaian = mysqli_fetch_assoc($q_penilaian);
$total_penilaian = $d_penilaian['total'];

// Hitung akurasi keputusan (sementara 0, bisa disesuaikan logikanya)
$akurasi = 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPK System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        /* === RESET & BASE STYLES === */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
        }

        /* === SIDEBAR STYLES === */
        .sidebar {
            width: 280px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            padding: 30px 0;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            z-index: 100;
            transition: width 0.3s ease;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 30px;
            margin-bottom: 40px;
        }

        .brand-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #ff6b6b, #4ecdc4);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .brand-text h2 {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2d3748;
            margin: 0;
        }

        .brand-text p {
            font-size: 0.8rem;
            color: #718096;
            font-weight: 500;
            margin: 0;
        }

        .nav-menu {
            list-style: none;
            padding: 0 20px;
        }

        .nav-item {
            margin-bottom: 8px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 20px;
            text-decoration: none;
            color: #4a5568;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
            position: relative;
        }

        .nav-link.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .nav-link:hover:not(.active) {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
            transform: translateX(5px);
        }

        .nav-icon {
            width: 20px;
            text-align: center;
            flex-shrink: 0;
        }

        /* === MAIN CONTENT STYLES === */
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 30px;
            transition: margin-left 0.3s ease;
        }

        /* === HEADER STYLES === */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header-left {
            flex: 1;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
            margin-bottom: 5px;
        }

        .page-title h1 {
            font-size: 1.8rem;
            font-weight: 600;
            margin: 0;
        }

        .breadcrumb {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 12px 20px;
            border-radius: 50px;
            color: white;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #4ecdc4, #44a08d);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            font-size: 0.9rem;
            margin: 0;
        }

        .user-role {
            font-size: 0.8rem;
            opacity: 0.8;
            margin: 0;
        }

        .logout-btn {
            background: rgba(255, 107, 107, 0.9);
            color: white;
            padding: 12px 20px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background: #ff6b6b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.4);
        }

        /* === WELCOME CARD STYLES === */
        .welcome-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 35px;
            margin-bottom: 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
            animation: slideInDown 0.8s ease-out;
        }

        .welcome-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #ff6b6b, #4ecdc4, #45b7d1, #f093fb);
        }

        .welcome-title {
            font-size: 2rem;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 10px;
        }

        .welcome-subtitle {
            color: #718096;
            font-size: 1.1rem;
            margin-bottom: 0;
            line-height: 1.5;
        }

        /* === STATS GRID STYLES === */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: fadeInUp 0.8s ease-out forwards;
            opacity: 0;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 1.3rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #718096;
            font-size: 0.9rem;
            font-weight: 500;
            margin: 0;
        }

        /* Stat card gradient colors */
        .stat-card:nth-child(1) .stat-icon {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
        }

        .stat-card:nth-child(2) .stat-icon {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .stat-card:nth-child(3) .stat-icon {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        .stat-card:nth-child(4) .stat-icon {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }

        /* === QUICK ACTIONS STYLES === */
        .quick-actions {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .quick-action-btn {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: none;
            border-radius: 50px;
            padding: 15px 25px;
            color: #2d3748;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.3);
            font-size: 0.95rem;
        }

        .quick-action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            background: rgba(255, 255, 255, 1);
        }

        .quick-action-btn.primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
        }

        .quick-action-btn.primary:hover {
            background: linear-gradient(135deg, #5a67d8, #553c9a);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        .quick-action-btn.success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
        }

        .quick-action-btn.success:hover {
            background: linear-gradient(135deg, #0d9488, #047857);
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.4);
        }

        .quick-action-btn.warning {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            border: none;
        }

        .quick-action-btn.warning:hover {
            background: linear-gradient(135deg, #e2871b, #c2670a);
            box-shadow: 0 10px 30px rgba(245, 158, 11, 0.4);
        }

        /* === FEATURES GRID STYLES === */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
        }

        .feature-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 30px;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.8s ease-out forwards;
            opacity: 0;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--feature-gradient);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .feature-card:hover::before {
            opacity: 0.05;
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .feature-icon {
            width: 60px;
            height: 60px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            color: white;
            font-size: 1.5rem;
            background: var(--feature-gradient);
            position: relative;
            z-index: 1;
        }

        .feature-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 12px;
            position: relative;
            z-index: 1;
        }

        .feature-desc {
            color: #718096;
            line-height: 1.6;
            font-size: 0.95rem;
            position: relative;
            z-index: 1;
            margin: 0;
        }

        /* Feature card gradient colors */
        .feature-card:nth-child(1) {
            --feature-gradient: linear-gradient(135deg, #667eea, #764ba2);
        }

        .feature-card:nth-child(2) {
            --feature-gradient: linear-gradient(135deg, #f093fb, #f5576c);
        }

        .feature-card:nth-child(3) {
            --feature-gradient: linear-gradient(135deg, #4ecdc4, #44a08d);
        }

        .feature-card:nth-child(4) {
            --feature-gradient: linear-gradient(135deg, #ffecd2, #fcb69f);
        }

        /* === CONTENT AREA STYLES === */
        

        /* === ANIMATIONS === */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* === RESPONSIVE STYLES === */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .features-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 1024px) {
            .sidebar {
                width: 70px;
            }
            
            .main-content {
                margin-left: 70px;
            }
            
            .brand-text,
            .nav-text {
                display: none;
            }
            
            .nav-link {
                justify-content: center;
                padding: 15px;
            }
            
            .brand {
                justify-content: center;
                padding: 0 15px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px 15px;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .header-right {
                width: 100%;
                justify-content: space-between;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .welcome-card {
                padding: 25px 20px;
            }
            
            .welcome-title {
                font-size: 1.6rem;
            }
            
            .quick-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .quick-action-btn {
                width: 100%;
                justify-content: center;
                max-width: 300px;
            }
        }

        @media (max-width: 480px) {
            .user-profile {
                padding: 10px 15px;
            }
            
            .logout-btn {
                padding: 10px 15px;
                font-size: 0.9rem;
            }
            
            .page-title h1 {
                font-size: 1.5rem;
            }
        }

        /* === UTILITY CLASSES === */
        .fade-in {
            animation-delay: 0.2s;
        }

        .fade-in:nth-child(2) {
            animation-delay: 0.4s;
        }

        .fade-in:nth-child(3) {
            animation-delay: 0.6s;
        }
    </style>
</head>

<body>
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon">
                <i class="fas fa-chart-bar"></i>
            </div>
            <div class="brand-text">
                <h2>Smart System</h2>
                <p>Decision Support System</p>
            </div>
        </div>

        <ul class="nav-menu">
    <li class="nav-item">
        <a href="?page=dashboard" class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt nav-icon"></i>
            <span class="nav-text">Dashboard</span>
        </a>
    </li>

    <?php if ($_SESSION['role'] == 'admin'): ?>
    <li class="nav-item">
        <a href="?page=kriteria" class="nav-link <?= $page === 'kriteria' ? 'active' : '' ?>">
            <i class="fas fa-list-ul nav-icon"></i>
            <span class="nav-text">Kriteria</span>
        </a>
    </li>

    <li class="nav-item">
        <a href="?page=data_guru" class="nav-link <?= $page === 'data_guru' ? 'active' : '' ?>">
            <i class="fas fa-chalkboard-teacher nav-icon"></i>
            <span class="nav-text">Data guru</span>
        </a>
    </li>
    
    <li class="nav-item">
        <a href="?page=siswa" class="nav-link <?= $page === 'siswa' ? 'active' : '' ?>">
            <i class="fas fa-users nav-icon"></i>
            <span class="nav-text">Data siswa</span>
        </a>
    </li>
    <?php endif; ?> 
    <li class="nav-item">
        <a href="?page=penilaian" class="nav-link <?= $page === 'penilaian' ? 'active' : '' ?>">
            <i class="fas fa-clipboard-check nav-icon"></i>
            <span class="nav-text">Nilai Akademik</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="?page=hasil_smart" class="nav-link <?= $page === 'hasil_smart' ? 'active' : '' ?>">
            <i class="fas fa-chart-line nav-icon"></i>
            <span class="nav-text">Hasil SMART</span>
        </a>
    </li>
    <li class="nav-item">
        <a href="?page=pembagian_kelas" class="nav-link <?= $page === 'pembagian_kelas' ? 'active' : '' ?>">
            <i class="fas fa-layer-group nav-icon"></i>
            <span class="nav-text">Pembagian Kelas</span>
        </a>
    </li>
</ul>
    </aside>

    <!-- Main Content Area -->
    <main class="main-content">
        <!-- Header Section -->
        <header class="header">
            <div class="header-left">
                <div class="page-title">
                    <i class="fas fa-home"></i>
                    <h1><?= ucfirst(str_replace('_', ' ', $page)) ?></h1>
                </div>
                <div class="breadcrumb">
                    <?php if ($page === 'dashboard'): ?>
                        Selamat datang di Sistem Pendukung Keputusan
                    <?php else: ?>
                        Dashboard > <?= ucfirst(str_replace('_', ' ', $page)) ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="header-right">
                <div class="user-profile">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="user-info">
                        <div class="user-name" id="username">
                            <?= htmlspecialchars($_SESSION['username'] ?? 'Guest'); ?>
                        </div>
                        
                        <div class="user-role">
                            <?php 
                            $role = $_SESSION['role'] ?? 'Guest';
                            if ($role === 'admin') {
                                echo "Administrator";
                            } elseif ($role === 'guru') {
                                // Jika guru, tampilkan role beserta Mapelnya
                                echo "Guru " . htmlspecialchars($_SESSION['mapel'] ?? '');
                            } else {
                                echo ucfirst($role);
                            }
                            ?>
                        </div>
                    </div>
                </div>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
                    </header>

        <!-- Dynamic Content Area -->
        <?php if ($page === 'dashboard'): ?>
            <!-- Dashboard Content -->
           <div class="welcome-card">
                <h2 class="welcome-title">
                    Selamat datang, 
                    <span id="username"><?= $_SESSION['username']; ?></span>! 👋
                </h2>
                <p class="welcome-subtitle">
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        Anda login sebagai Administrator. Kelola seluruh sistem pendukung keputusan melalui dashboard ini.
                    <?php else: ?>
                        Anda login sebagai Guru Pengajar. Silakan kelola data siswa dan input penilaian pada menu yang tersedia.
                    <?php endif; ?>
                </p>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="?page=kriteria" class="quick-action-btn primary">
                    <i class="fas fa-plus"></i>
                    <span>Tambah Kriteria</span>
                </a>
                <a href="?page=siswa" class="quick-action-btn success">
                    <i class="fas fa-user-plus"></i>
                    <span>Tambah siswa</span>
                </a>
                <a href="?page=penilaian" class="quick-action-btn warning">
                    <i class="fas fa-edit"></i>
                    <span>Input Penilaian</span>
                </a>
            </div>

            <!-- Statistics Grid -->
            <div class="stats-grid fade-in">
                <div class="stat-card" onclick="location.href='?page=kriteria'">
                    <div class="stat-icon">
                        <i class="fas fa-list-ul"></i>
                    </div>
                    <div class="stat-number" data-count="<?php echo $total_kriteria; ?>">0</div>
                    <div class="stat-label">Total Kriteria</div>
                </div>
                <div class="stat-card" onclick="location.href='?page=siswa'">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number" data-count="<?php echo $total_siswa; ?>">0</div>
                    <div class="stat-label">Total siswa</div>
                </div>
                <div class="stat-card" onclick="location.href='?page=penilaian'">
                    <div class="stat-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <div class="stat-number" data-count="<?php echo $total_penilaian; ?>">0</div>
                    <div class="stat-label">Penilaian Selesai</div>
                </div>
                <div class="stat-card" onclick="location.href='?page=hasil_smart'">
                    <div class="stat-icon">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div class="stat-number" data-count="100" data-suffix="%">0</div>
                    <div class="stat-label">Akurasi Keputusan</div>
                </div>
            </div>

            <!-- Features Grid -->
            <div class="features-grid fade-in">
                <a href="?page=kriteria" class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-list-ul"></i>
                    </div>
                    <h3 class="feature-title">Kelola Kriteria</h3>
                    <p class="feature-desc">Atur kriteria penilaian yang akan digunakan dalam proses pengambilan keputusan SMART</p>
                </a>

                <a href="?page=siswa" class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-database"></i>
                    </div>
                    <h3 class="feature-title">Kelola Data</h3>
                    <p class="feature-desc">Tambah, edit, atau hapus data siswa yang akan digunakan dalam proses pengambilan keputusan</p>
                </a>

                <a href="?page=penilaian" class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <h3 class="feature-title">Input Penilaian</h3>
                    <p class="feature-desc">Masukkan penilaian berdasarkan kriteria yang telah ditentukan untuk setiap siswa</p>
                </a>

                <a href="?page=hasil_smart" class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-area"></i>
                    </div>
                    <h3 class="feature-title">Analisis SMART</h3>
                    <p class="feature-desc">Lihat hasil perhitungan metode SMART dan ranking keputusan yang optimal</p>
                </a>
            </div>
        <?php else: ?>
            <!-- Include other pages -->
            <div class="content-area">
                <?php
                switch($page) {
                    case 'kriteria':
                        if (file_exists('kriteria.php')) {
                            include 'kriteria.php';
                        } else {
                            echo '<div class="alert alert-danger">File kriteria.php tidak ditemukan!</div>';
                        }
                        break;
                    case 'data_guru':
                        if (file_exists('data_guru.php')) {
                            include 'data_guru.php';
                        } else {
                            echo '<div class="alert alert-danger">File data_guru.php tidak ditemukan!</div>';
                        }
                        break;
                    case 'siswa':
                        if (file_exists('siswa.php')) {
                            include 'siswa.php';
                        } else {
                            echo '<div class="alert alert-danger">File siswa.php tidak ditemukan!</div>';
                        }
                        break;
                    case 'penilaian':
                        if (file_exists('nilaiakademik.php')) {
                            include 'nilaiakademik.php';
                        } else {
                            echo '<div class="alert alert-danger">File nilaiaka.php tidak ditemukan!</div>';
                        }
                        break;
                    case 'hasil_smart':
                        if (file_exists('hasil_smart.php')) {
                            include 'hasil_smart.php';
                        } else {
                            echo '<div class="alert alert-danger">File hasil_smart.php tidak ditemukan!</div>';
                        }
                        break;
                    case 'pembagian_kelas':
                        if (file_exists('pembagian_kelas.php')) {
                            include 'pembagian_kelas.php';
                        } else {
                            echo '<div class="alert alert-danger">File pembagian_kelas.php tidak ditemukan!</div>';
                        }
                        break;
                    default:
                        echo '<div class="alert alert-warning">Halaman tidak ditemukan!</div>';
                        break;
                }
                ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- JavaScript -->
    <script>
        /**
         * Dashboard JavaScript Functions
         */
        
        // Initialize dashboard when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            initializeDashboard();
        });

        /**
         * Main dashboard initialization function
         */
        function initializeDashboard() {
            // Set session data (uncomment when PHP session is available)
            // setUserData();
            
            // Initialize animations
            initializeAnimations();
            
            // Animate statistics counters (only on dashboard page)
            if (window.location.search.includes('page=dashboard') || !window.location.search) {
                animateStatistics();
            }
            
            // Initialize responsive navigation
            initializeResponsiveNav();
            
            // Add click effects to interactive elements
            addClickEffects();
        }

        /**
         * Set user data from PHP session
         * Uncomment when PHP session is implemented
         */
        function setUserData() {
            // const username = '<?php echo isset($_SESSION["username"]) ? $_SESSION["username"] : "admin"; ?>';
            // document.getElementById('username').textContent = username;
            // document.getElementById('username2').textContent = username;
        }

        /**
         * Initialize stagger animations for elements
         */
        function initializeAnimations() {
            const fadeElements = document.querySelectorAll('.fade-in');
            const statCards = document.querySelectorAll('.stat-card');
            const featureCards = document.querySelectorAll('.feature-card');
            
            // Stagger stat cards animation
            statCards.forEach((card, index) => {
                card.style.animationDelay = `${0.2 + (index * 0.1)}s`;
            });
            
            // Stagger feature cards animation
            featureCards.forEach((card, index) => {
                card.style.animationDelay = `${0.8 + (index * 0.1)}s`;
            });
        }

        /**
         * Animate statistics numbers with counter effect
         */
        function animateStatistics() {
            const statNumbers = document.querySelectorAll('.stat-number');
            
            statNumbers.forEach(stat => {
                const targetValue = parseInt(stat.dataset.count) || 0;
                const suffix = stat.dataset.suffix || '';
                
                if (targetValue > 0) {
                    animateCounter(stat, 0, targetValue, suffix);
                }
            });
        }

        /**
         * Counter animation function
         * @param {HTMLElement} element - Target element
         * @param {number} start - Starting value
         * @param {number} end - Ending value
         * @param {string} suffix - Suffix to append (e.g., '%')
         */
        function animateCounter(element, start, end, suffix = '') {
            const duration = 2000;
            const increment = (end - start) / (duration / 16);
            let current = start;
            
            const timer = setInterval(() => {
                current += increment;
                
                if (current >= end) {
                    element.textContent = end + suffix;
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current) + suffix;
                }
            }, 16);
        }

        /**
         * Add click effects to interactive elements
         */
        function addClickEffects() {
            const quickActionBtns = document.querySelectorAll('.quick-action-btn');
            const statCards = document.querySelectorAll('.stat-card');
            
            // Add ripple effect to buttons
            quickActionBtns.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    createRippleEffect(e, this);
                });
            });
            
            // Add hover effects to stat cards
            statCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        }

        /**
         * Create ripple effect on button click
         * @param {Event} e - Click event
         * @param {HTMLElement} element - Target element
         */
        function createRippleEffect(e, element) {
            const ripple = document.createElement('span');
            const rect = element.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.style.position = 'absolute';
            ripple.style.borderRadius = '50%';
            ripple.style.background = 'rgba(255, 255, 255, 0.5)';
            ripple.style.transform = 'scale(0)';
            ripple.style.animation = 'ripple 0.6s linear';
            ripple.style.pointerEvents = 'none';
            
            element.style.position = 'relative';
            element.style.overflow = 'hidden';
            element.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        }

        /**
         * Initialize responsive navigation
         */
        function initializeResponsiveNav() {
            // Add mobile menu toggle if needed
            if (window.innerWidth <= 768) {
                addMobileMenuToggle();
            }
            
            window.addEventListener('resize', function() {
                if (window.innerWidth <= 768) {
                    addMobileMenuToggle();
                } else {
                    removeMobileMenuToggle();
                }
            });
        }

        /**
         * Add mobile menu toggle functionality
         */
        function addMobileMenuToggle() {
            let menuToggle = document.querySelector('.menu-toggle');
            
            if (!menuToggle) {
                menuToggle = document.createElement('button');
                menuToggle.className = 'menu-toggle';
                menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
                menuToggle.style.cssText = `
                    position: fixed;
                    top: 20px;
                    left: 20px;
                    z-index: 101;
                    background: rgba(255, 255, 255, 0.9);
                    border: none;
                    padding: 12px;
                    border-radius: 8px;
                    color: #2d3748;
                    font-size: 1.2rem;
                    cursor: pointer;
                    transition: all 0.3s ease;
                `;
                
                document.body.appendChild(menuToggle);
                
                menuToggle.addEventListener('click', function() {
                    const sidebar = document.querySelector('.sidebar');
                    sidebar.classList.toggle('open');
                });
                
                // Close sidebar when clicking outside
                document.addEventListener('click', function(e) {
                    const sidebar = document.querySelector('.sidebar');
                    const menuToggle = document.querySelector('.menu-toggle');
                    
                    if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                        sidebar.classList.remove('open');
                    }
                });
            }
        }

        /**
         * Remove mobile menu toggle
         */
        function removeMobileMenuToggle() {
            const menuToggle = document.querySelector('.menu-toggle');
            if (menuToggle) {
                menuToggle.remove();
            }
        }

        /**
         * Add ripple animation CSS
         */
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
            
            .alert {
                padding: 20px;
                margin: 20px 0;
                border-radius: 10px;
                font-weight: 500;
            }
            
            .alert-danger {
                background: #fee2e2;
                color: #991b1b;
                border: 1px solid #fecaca;
            }
            
            .alert-warning {
                background: #fef3c7;
                color: #92400e;
                border: 1px solid #fde68a;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>