<?php

// Konfigurasi database
$host = "localhost";
$username = "root";
$password = "";
$database = "faqih"; // Ganti dengan nama database Anda

// Membuat koneksi
$koneksi = mysqli_connect($host, $username, $password, $database);

// Cek koneksi
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($koneksi, "utf8");

// Untuk kompatibilitas dengan kode lama
$conn = $koneksi;

// Test koneksi dengan debug info
if (!defined('DEBUG_MODE')) {
    define('DEBUG_MODE', false); 
}
if (DEBUG_MODE) {
    echo "<!-- DEBUG: Koneksi berhasil ke database '$database' -->\n";
    
    // Test query untuk memastikan tabel ada
    $test_tables = ['kriteria', 'siswa', 'penilaian'];
    foreach ($test_tables as $table) {
        $test = mysqli_query($koneksi, "SHOW TABLES LIKE '$table'");
        if (mysqli_num_rows($test) > 0) {
            $count = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM $table");
            $count_result = mysqli_fetch_assoc($count);
            echo "<!-- DEBUG: Table '$table' exists with {$count_result['total']} records -->\n";
        } else {
            echo "<!-- DEBUG: Table '$table' NOT FOUND -->\n";
        }
    }
}
?>
