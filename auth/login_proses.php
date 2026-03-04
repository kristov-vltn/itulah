<?php
session_start();
require_once '../config/database.php';

// Cek jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data dari form
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validasi input
    if (empty($email) || empty($password)) {
        $_SESSION['error'] = 'Email dan password harus diisi!';
        header('Location: login.php');
        exit;
    }
    
    // Validasi format email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = 'Format email tidak valid!';
        header('Location: login.php');
        exit;
    }
    
    try {
        // Query untuk mencari user berdasarkan email
        $sql = "SELECT id, username, password, nama_lengkap, email, role, status FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt === false) {
            throw new Exception("Prepare statement failed: " . $conn->error);
        }
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Cek status user aktif
            if ($user['status'] !== 'aktif') {
                $_SESSION['error'] = 'Akun Anda tidak aktif. Silakan hubungi admin!';
                header('Location: login.php');
                exit;
            }
            
            // Verifikasi password
            if (password_verify($password, $user['password'])) {
                // Login berhasil, set session
                $_SESSION['login'] = true;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_time'] = time();
                
                // Update last login (optional)
                $update_sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("i", $user['id']);
                $update_stmt->execute();
                
                // Redirect berdasarkan role
                switch ($user['role']) {
                    case 'admin':
                        $_SESSION['success'] = 'Selamat datang, ' . $user['nama_lengkap'] . '!';
                        header('Location: ../admin/dashboard.php');
                        exit;
                        
                    case 'petugas':
                        $_SESSION['success'] = 'Selamat datang, ' . $user['nama_lengkap'] . '!';
                        header('Location: ../petugas/dashboard.php');
                        exit;
                        
                    case 'peminjam':
                        $_SESSION['success'] = 'Selamat datang, ' . $user['nama_lengkap'] . '!';
                        header('Location: ../peminjam/dashboard.php');
                        exit;
                        
                    default:
                        $_SESSION['error'] = 'Role tidak dikenali!';
                        header('Location: login.php');
                        exit;
                }
            } else {
                // Password salah
                $_SESSION['error'] = 'Password yang Anda masukkan salah!';
                header('Location: login.php');
                exit;
            }
        } else {
            // User tidak ditemukan
            $_SESSION['error'] = 'Email tidak terdaftar dalam sistem!';
            header('Location: login.php');
            exit;
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $_SESSION['error'] = 'Terjadi kesalahan: ' . $e->getMessage();
        header('Location: login.php');
        exit;
    }
    
} else {
    // Jika bukan method POST, redirect ke halaman login
    header('Location: login.php');
    exit;
}

// Tutup koneksi
closeConnection($conn);
?>
