<?php
session_start();

// Hapus semua session variables
$_SESSION = array();

// Hapus session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hapus session data
session_destroy();

// Set pesan sukses dan redirect ke login
session_start();
$_SESSION['success'] = 'Anda telah berhasil logout!';

header('Location: login.php');
exit;
?>
