<?php
session_start();
require_once '../config/database.php';

/**
 * Cek apakah user sudah login
 * Jika belum, redirect ke halaman login
 */
function cekLogin() {
    if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
        $_SESSION['error'] = 'Anda harus login terlebih dahulu!';
        header('Location: ../auth/login.php');
        exit;
    }
    
    // Optional: cek session timeout (30 menit)
    $max_idle_time = 1800; // 30 menit dalam detik
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > $max_idle_time)) {
        // Hapus session dan redirect ke login
        session_unset();
        session_destroy();
        $_SESSION['error'] = 'Sesi Anda telah berakhir. Silakan login kembali!';
        header('Location: ../auth/login.php');
        exit;
    }
    
    // Update login time
    $_SESSION['login_time'] = time();
}

/**
 * Cek role user
 * @param string|array $allowedRoles - Role yang diizinkan
 * @param string $redirectUrl - URL redirect jika tidak memiliki akses
 */
function cekRole($allowedRoles, $redirectUrl = '../auth/login.php') {
    cekLogin(); // Pastikan sudah login
    
    $userRole = $_SESSION['role'];
    
    // Jika allowedRoles adalah array, cek apakah role user ada dalam array
    if (is_array($allowedRoles)) {
        if (!in_array($userRole, $allowedRoles)) {
            $_SESSION['error'] = 'Anda tidak memiliki akses ke halaman ini!';
            header('Location: ' . $redirectUrl);
            exit;
        }
    } else {
        // Jika allowedRoles adalah string
        if ($userRole !== $allowedRoles) {
            $_SESSION['error'] = 'Anda tidak memiliki akses ke halaman ini!';
            header('Location: ' . $redirectUrl);
            exit;
        }
    }
}

/**
 * Cek apakah user adalah admin
 */
function isAdmin() {
    cekLogin();
    cekRole('admin');
}

/**
 * Cek apakah user adalah petugas atau admin
 */
function isPetugasOrAdmin() {
    cekLogin();
    cekRole(['petugas', 'admin']);
}

/**
 * Cek apakah user adalah peminjam, petugas, atau admin
 */
function isUser() {
    cekLogin();
    cekRole(['peminjam', 'petugas', 'admin']);
}

/**
 * Logout function
 */
function logout() {
    session_unset();
    session_destroy();
    $_SESSION['success'] = 'Anda telah berhasil logout!';
    header('Location: ../auth/login.php');
    exit;
}

/**
 * Get user data from session
 * @return array|null
 */
function getUserData() {
    if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'nama_lengkap' => $_SESSION['nama_lengkap'],
            'email' => $_SESSION['email'],
            'role' => $_SESSION['role']
        ];
    }
    return null;
}

/**
 * Refresh session timeout
 */
function refreshSession() {
    if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
        $_SESSION['login_time'] = time();
    }
}
?>
