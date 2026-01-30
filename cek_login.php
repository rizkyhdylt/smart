<?php
session_start();
include "./config/koneksi.php"; // Pastikan jalur koneksi benar

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = $_POST['password']; // Password asli dari input user

    // 1. Ambil data user berdasarkan username saja
    $query = mysqli_query($koneksi, "SELECT * FROM user WHERE username = '$username'");
    
    if (mysqli_num_rows($query) === 1) {
        $data = mysqli_fetch_assoc($query);

        // 2. Verifikasi password hash
        // Fungsi ini otomatis membandingkan text biasa dengan kode acak (hash) di DB
        if (password_verify($password, $data['password'])) {
            
            // Login Berhasil
            $_SESSION['username'] = $data['username'];
            $_SESSION['role']     = $data['role'];
            $_SESSION['mapel']    = $data['mapel']; // Simpan mapel untuk filter otomatis guru
            
            header("location:dashboard.php");
        } else {
            // Password salah
            echo "<script>alert('Gagal Login: Password salah!'); window.location='login.php';</script>";
        }
    } else {
        // Username tidak ditemukan
        echo "<script>alert('Gagal Login: Username tidak terdaftar!'); window.location='login.php';</script>";
    }
} else {
    header("location:login.php");
}
?>